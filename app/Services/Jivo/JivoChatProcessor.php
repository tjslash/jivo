<?php

namespace App\Services\Jivo;

use App\Actions\Profile\UpdateManagerProfile;
use App\Enums\JivoChatStatus;
use App\Enums\JivoMessageStatus;
use App\Events\JivoChatListUpdated;
use App\Events\JivoMessageCreated;
use App\Exceptions\JivoDeliveryException;
use App\Jobs\ProcessBotConversation;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Services\Distribution\DistributionRuleEngine;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Выполняет бизнес-обработку сообщений Chat API Jivo.
 */
class JivoChatProcessor
{
    /**
     * Конструктор процессора чатов Jivo.
     *
     * @param  DistributionRuleEngine  $distributionRuleEngine  Движок правил распределения.
     * @param  AuditLogger  $auditLogger  Логгер аудита действий.
     * @param  JivoSystemMessageService  $systemMessageService  Сервис системных сообщений Jivo.
     */
    public function __construct(
        private readonly DistributionRuleEngine $distributionRuleEngine,
        private readonly AuditLogger $auditLogger,
        private readonly JivoSystemMessageService $systemMessageService,
    ) {}

    /**
     * Закрывает чат через Bot API Jivo и обновляет его локальное состояние.
     *
     * @param  JivoChat  $chat  Закрываемый чат.
     * @param  User  $user  Сотрудник, закрывающий чат.
     */
    public function close(JivoChat $chat, User $user): void
    {
        $meta = $chat->meta ?? [];
        if ($chat->status === JivoChatStatus::Closed->value && ($meta['init_rate_sent'] ?? false)) {
            return;
        }

        $client = $chat->client;

        if ($client === null) {
            throw new RuntimeException('У чата отсутствует связанный клиент Jivo.');
        }

        if (! ($meta['close_event_sent'] ?? false)) {
            if (! isset($meta['close_event_id'])) {
                $meta['close_event_id'] = uuid_create();
                $chat->update(['meta' => $meta]);
            }

            $this->sendChatEvent($chat, [
                'id' => $meta['close_event_id'],
                'client_id' => (string) $client->jivo_client_id,
                'chat_id' => (string) $chat->jivo_chat_id,
                'event' => 'CLOSE_CHAT',
            ]);

            $meta['close_event_sent'] = true;
            $meta['init_rate_event_id'] = uuid_create();
            $meta['init_rate_sent'] = false;

            $chat->update([
                'status' => JivoChatStatus::Closed->value,
                'finished_at' => now(),
                'meta' => $meta,
            ]);
            $this->systemMessageService->create($chat, sprintf('Сотрудник %s закрыл чат', $user->name));

            broadcast(new JivoChatListUpdated($chat->id));
        }

        if (! ($meta['init_rate_sent'] ?? false)) {
            if (! isset($meta['init_rate_event_id'])) {
                $meta['init_rate_event_id'] = uuid_create();
                $chat->update(['meta' => $meta]);
            }

            $this->sendChatEvent($chat, [
                'id' => $meta['init_rate_event_id'],
                'client_id' => (string) $client->jivo_client_id,
                'chat_id' => (string) $chat->jivo_chat_id,
                'event' => 'INIT_RATE',
            ]);

            $meta['init_rate_sent'] = true;
            $chat->update(['meta' => $meta]);
            broadcast(new JivoChatListUpdated($chat->id));
        }
    }

    /**
     * Отправляет в Jivo запрос оценки для чата независимо от его закрытия.
     *
     * @param  JivoChat  $chat  Чат, для которого запрашивается оценка.
     */
    public function requestRating(JivoChat $chat): void
    {
        $client = $chat->client;

        if ($client === null) {
            throw new RuntimeException('У чата отсутствует связанный клиент Jivo.');
        }

        $eventId = uuid_create();

        $this->sendChatEvent($chat, [
            'id' => $eventId,
            'client_id' => (string) $client->jivo_client_id,
            'chat_id' => (string) $chat->jivo_chat_id,
            'event' => 'INIT_RATE',
        ]);

        $meta = $chat->meta ?? [];
        $meta['init_rate_event_id'] = $eventId;
        $meta['init_rate_sent'] = true;
        $chat->update(['meta' => $meta]);

        broadcast(new JivoChatListUpdated($chat->id));
    }

    /**
     * Отправляет событие чата в Bot API Jivo.
     *
     * @param  JivoChat  $chat  Чат, к которому относится событие.
     * @param  array<string, string>  $payload  Данные события Jivo.
     */
    private function sendChatEvent(JivoChat $chat, array $payload): void
    {
        Log::channel('jivo')->info('Jivo Webhook Sending', [
            'event' => $payload['event'],
            'payload' => $payload,
        ]);

        if (! app()->environment('production')) {
            return;
        }

        try {
            $providerId = config('services.jivo.provider_id');
            $botToken = config('services.jivo.bot_token');
            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->post(
                    "https://bot.jivosite.com/webhooks/{$providerId}/{$botToken}",
                    $payload,
                );
        } catch (ConnectionException $exception) {
            Log::channel('jivo')->error('Jivo chat event request failed', [
                'chat_id' => $chat->id,
                'event' => $payload['event'],
                'exception' => $exception->getMessage(),
            ]);

            throw new HttpException(502, 'Не удалось связаться с Jivo. Повторите попытку.', $exception);
        }

        if (! $response->successful()) {
            Log::channel('jivo')->error('Jivo rejected chat event request', [
                'chat_id' => $chat->id,
                'event' => $payload['event'],
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            $eventName = $payload['event'] === 'INIT_RATE' ? 'запрос оценки' : 'закрытие чата';
            throw new HttpException(502, "Jivo не подтвердил {$eventName}. Повторите попытку.");
        }
    }

    /**
     * Сохраняет входящее сообщение и связывает его с чатом.
     *
     * @param  array<string, mixed>  $payload  Данные входящего сообщения.
     * @param  string  $publicId  Публичный идентификатор канала Jivo.
     */
    public function handle(array $payload, string $publicId): void
    {
        $sender = $payload['sender'] ?? [];
        $senderId = $sender['id'] ?? null;
        $jivoChatId = $payload['chat_id'] ?? null;
        $channel = is_array($payload['channel'] ?? null) ? $payload['channel'] : [];
        $channelIdValue = $payload['channel_id'] ?? $channel['id'] ?? $publicId;
        $channelTypeValue = $payload['channel_type'] ?? $channel['type'] ?? null;
        $channelId = is_string($channelIdValue) || is_int($channelIdValue)
            ? (string) $channelIdValue
            : $publicId;
        $channelType = is_string($channelTypeValue) ? $channelTypeValue : null;
        $incomingMessage = $payload['message'] ?? [];
        $messageType = strtoupper((string) ($incomingMessage['type'] ?? 'TEXT'));
        $messageText = $incomingMessage['text'] ?? null;
        $messageFile = $incomingMessage['file'] ?? null;
        $messageLatitude = $incomingMessage['latitude'] ?? null;
        $messageLongitude = $incomingMessage['longitude'] ?? null;

        $client = JivoClient::firstOrNew(['jivo_client_id' => (string) $senderId]);
        $client->name = is_string($sender['name'] ?? null) ? $sender['name'] : $client->name;
        $client->has_contacts = (bool) ($sender['has_contacts'] ?? $client->has_contacts ?? false);

        if (is_string($sender['city'] ?? null)) {
            $client->city = mb_substr(trim($sender['city']), 0, 32);
        }

        $clientMeta = $client->meta ?? [];
        $region = $sender['region'] ?? null;

        if (is_string($region) && trim($region) !== '') {
            $clientMeta['region'] = trim($region);
        }

        $client->meta = $clientMeta;
        $client->save();

        $chat = JivoChat::firstOrCreate(
            ['jivo_chat_id' => (string) $jivoChatId],
            [
                'jivo_client_id' => $client->jivo_client_id,
                'client_id' => $client->id,
                'channel_id' => $channelId,
                'channel_type' => $channelType,
                'url' => $sender['url'] ?? null,
                'status' => JivoChatStatus::Active->value,
                'accepted_at' => now(),
                'meta' => ['public_id' => $publicId],
            ],
        );
        $isNewChat = $chat->wasRecentlyCreated;

        if ($isNewChat) {
            $this->auditLogger->record('chat.created', $chat, [
                'jivo_chat_id' => $chat->jivo_chat_id,
                'client_id' => $client->id,
                'channel_type' => $chat->channel_type,
            ], departmentId: $chat->department_id);
        }

        if (
            (! is_string($messageText) || $messageText === '')
            && ! is_string($messageFile)
            && ($messageType !== 'LOCATION' || $messageLatitude === null || $messageLongitude === null)
        ) {
            return;
        }

        $message = $chat->messages()->create([
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => $messageType,
            'text' => is_string($messageText) ? $messageText : null,
            'file' => is_string($messageFile) ? $messageFile : null,
            'fileName' => $incomingMessage['file_name'] ?? $incomingMessage['fileName'] ?? null,
            'file_size' => $incomingMessage['file_size'] ?? null,
            'mime_type' => $incomingMessage['mime_type'] ?? null,
            'thumb' => $incomingMessage['thumb'] ?? null,
            'latitude' => $messageLatitude,
            'longitude' => $messageLongitude,
            'direction' => 'incoming',
            'timestamp' => $incomingMessage['timestamp'] ?? now()->timestamp,
            'sender_id' => (string) $senderId,
            'sender_name' => $sender['name'] ?? null,
            'meta' => [],
        ]);

        $chat->touch();

        $text = is_string($messageText) ? $messageText : '';

        if ($isNewChat) {
            $assignee = $this->distributionRuleEngine->apply($chat, $text);

            if ($assignee !== null) {
                $chat->refresh();
                $this->auditLogger->record('chat.notification_sent', $chat, [
                    'recipient_user_id' => $assignee->id,
                    'channel_type' => $chat->channel_type,
                ], departmentId: $chat->department_id);
            } elseif ($text !== '') {
                ProcessBotConversation::dispatch($chat->id, $text);
            }
        } elseif ($text !== '' && $chat->isHandledByBot()) {
            ProcessBotConversation::dispatch($chat->id, $text);
        }

        $this->auditLogger->record('message.received', $chat, [
            'message_id' => $message->id,
            'message_type' => $message->type,
            'direction' => 'incoming',
            'client_id' => $client->id,
        ], departmentId: $chat->department_id);

        broadcast(new JivoMessageCreated($message->fresh()));
        broadcast(new JivoChatListUpdated($chat->id));
    }

    /**
     * Событие с информацией об агенте,
     * которую требуется отобразить в виджете (имя, позиция, аватарка).
     *
     * @param  JivoChat  $chat  Чат, для которого требуется отправить информацию об агенте.
     */
    public function sendAgentInfo(JivoChat $chat): void
    {
        $client = $chat->client;
        $agent = $chat->assignedUser;

        if ($client === null) {
            throw new RuntimeException('У чата отсутствует связанный клиент Jivo.');
        }

        if ($agent === null) {
            Log::channel('jivo')->warning('Jivo agent info skipped because the chat has no assigned manager', [
                'chat_id' => $chat->id,
            ]);

            return;
        }

        $payload = [
            'id' => uuid_create(),
            'client_id' => (string) $client->jivo_client_id,
            'chat_id' => (string) $chat->jivo_chat_id,
            'agents_online' => true,
            'agent' => [
                'display_name' => $agent->name,
                'title' => $agent->position,
                'avatar_url' => UpdateManagerProfile::avatarUrl($agent),
            ],
            'event' => 'AGENT_INFO',
        ];

        Log::channel('jivo')->info('Jivo Webhook Sending', [
            'event' => $payload['event'],
            'payload' => $payload,
        ]);

        if (app()->environment('production')) {
            try {
                $provider_id = config('services.jivo.provider_id');
                $bot_token = config('services.jivo.bot_token');
                $response = Http::post(
                    "https://bot.jivosite.com/webhooks/{$provider_id}/{$bot_token}",
                    $payload,
                );

            } catch (ConnectionException $exception) {
                Log::channel('jivo')->error('Jivo message delivery failed', [
                    'exception' => $exception->getMessage(),
                ]);

                return;
            }
        }
    }

    /**
     * Отправляет в Jivo сигнал BOT_TYPING о том, что бот готовит ответ.
     *
     * @param  JivoChat  $chat  Чат, в котором бот готовит ответ.
     */
    public function sendBotTyping(JivoChat $chat): void
    {
        $client = $chat->client;

        if ($client === null) {
            return;
        }

        $payload = [
            'event' => 'BOT_TYPING',
            'id' => (string) Str::uuid(),
            'client_id' => (string) $client->jivo_client_id,
            'chat_id' => (string) $chat->jivo_chat_id,
        ];

        Log::channel('jivo')->info('Jivo Webhook Sending', [
            'event' => $payload['event'],
            'payload' => $payload,
        ]);

        if (! app()->environment('production')) {
            return;
        }

        try {
            $providerId = config('services.jivo.provider_id');
            $botToken = config('services.jivo.bot_token');
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->post("https://bot.jivosite.com/webhooks/{$providerId}/{$botToken}", $payload);

            if (! $response->successful()) {
                Log::channel('jivo')->warning('Jivo rejected BOT_TYPING', [
                    'chat_id' => $chat->id,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);
            }
        } catch (ConnectionException $exception) {
            Log::channel('jivo')->warning('Jivo BOT_TYPING delivery failed', [
                'chat_id' => $chat->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Отправляет исходящее сообщение через Chat API Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  JivoMessage  $message  Существующее сообщение для повторной отправки.
     */
    public function send(
        JivoChat $chat,
        JivoMessage $message,
    ): void {
        if ((string) $message->chat_id !== (string) $chat->id) {
            throw new RuntimeException('Сообщение не принадлежит указанному чату.');
        }

        $client = $chat->client;

        if ($client === null) {
            throw new RuntimeException('У чата отсутствует связанный клиент Jivo.');
        }

        $messagePayload = [
            'type' => $message->type,
            'timestamp' => $message->timestamp,
        ];

        if ($message->text !== '') {
            $messagePayload['text'] = $message->text;
        }

        if ($message->file !== '') {
            $messagePayload['file'] = $message->file;
            $messagePayload['file_name'] = $message->fileName;
            $messagePayload['file_size'] = $message->file_size;
        }

        if ($message->thumb !== '') {
            $messagePayload['thumb'] = $message->thumb;
        }

        if ($message->type === 'LOCATION') {
            $messagePayload['latitude'] = (float) $message->latitude;
            $messagePayload['longitude'] = (float) $message->longitude;
        }

        $payload = [
            'id' => (string) $message->id,
            'client_id' => (string) $client->jivo_client_id,
            'chat_id' => (string) $chat->jivo_chat_id,
            'message' => $messagePayload,
            'event' => 'BOT_MESSAGE',
        ];

        Log::channel('jivo')->info('Jivo Webhook Sending', [
            'event' => $payload['event'],
            'payload' => $payload,
        ]);

        if (app()->environment('production')) {
            try {
                $providerId = config('services.jivo.provider_id');
                $botToken = config('services.jivo.bot_token');
                $response = Http::connectTimeout(5)
                    ->timeout(15)
                    ->post(
                        "https://bot.jivosite.com/webhooks/{$providerId}/{$botToken}",
                        $payload,
                    );
            } catch (ConnectionException $exception) {
                Log::channel('jivo')->error('Jivo message delivery failed', [
                    'message_id' => $message->id,
                    'exception' => $exception->getMessage(),
                ]);

                throw new JivoDeliveryException('Jivo недоступен.', $exception);
            }

            if (! $response->successful()) {
                Log::channel('jivo')->error('Jivo rejected message', [
                    'message_id' => $message->id,
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);

                if ($response->serverError() || $response->status() === 429) {
                    throw new JivoDeliveryException("Jivo вернул статус {$response->status()}.");
                }

                broadcast(new JivoMessageCreated($message->fresh()));

                return;
            }

            $message->update(['status' => JivoMessageStatus::Delivered]);
        } else {
            $message->update(['status' => JivoMessageStatus::Delivered]);
        }

        broadcast(new JivoMessageCreated($message->fresh()));
    }
}
