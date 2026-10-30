<?php

namespace App\Services\Jivo;

use App\Enums\JivoAttachment;
use App\Enums\JivoChatStatus;
use App\Enums\JivoMessageStatus;
use App\Enums\JivoRating;
use App\Enums\JivoWebhookEvent;
use App\Events\JivoAgentInfo;
use App\Events\JivoChatListUpdated;
use App\Events\JivoMessageCreated;
use App\Events\JivoMessageTyping;
use App\Events\JivoMessageUnfinished;
use App\Jobs\ProcessBotConversation;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Services\Distribution\DistributionRuleEngine;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Выполняет бизнес-обработку webhook-событий Jivo.
 */
class JivoWebhookProcessor
{
    /**
     * Конструктор процессора webhook-событий Jivo.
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
     * Обрабатывает payload события Jivo.
     *
     * @param  array<string, mixed>  $payload  Данные webhook-события.
     */
    public function handle(array $payload): void
    {
        $event = $payload['event'] ?? null;
        $webhookEvent = is_string($event) ? JivoWebhookEvent::tryFrom($event) : null;

        try {
            match ($webhookEvent) {
                JivoWebhookEvent::ClientMessage => $this->handleClientMessage($payload),
                JivoWebhookEvent::AgentUnavailable => $this->handleAgentUnavailable($payload),
                JivoWebhookEvent::ChatClosed => $this->handleChatClosed($payload),
                JivoWebhookEvent::ClientRated => $this->handleClientRated($payload),
                JivoWebhookEvent::ClientTyping => $this->handleClientTyping($payload),
                JivoWebhookEvent::ClientUnfinishedMessage => $this->handleClientUnfinishedMessage($payload),
                JivoWebhookEvent::ClientUpdated => $this->handleClientUpdated($payload),
                JivoWebhookEvent::ClientStatusMessage => $this->handleClientStatusMessage($payload),
                default => Log::channel('jivo')->debug('Unhandled Jivo event', ['event' => $event]),
            };
        } catch (\Throwable $e) {
            Log::channel('jivo')->error('Jivo Webhook Processing Error', [
                'event' => $event,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Обрабатывает событие отправки сообщения клиентом.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleClientMessage(array $payload): void
    {
        $chatModel = DB::transaction(function () use ($payload): JivoChat {
            $sender = is_array($payload['sender'] ?? null) ? $payload['sender'] : [];
            $visitor = is_array($payload['visitor'] ?? null) ? $payload['visitor'] : [];
            $sender = [...$visitor, ...$sender];
            $sender['id'] ??= $sender['number'] ?? $payload['client_id'] ?? null;

            $session = is_array($payload['session'] ?? null) ? $payload['session'] : [];
            $geoip = is_array($session['geoip'] ?? null) ? $session['geoip'] : [];
            $sender['city'] ??= $geoip['city'] ?? null;
            $sender['region'] ??= $geoip['region'] ?? $geoip['region_name'] ?? null;

            $channel = is_array($payload['channel'] ?? null) ? $payload['channel'] : [];
            $message = is_array($payload['message'] ?? null) ? $payload['message'] : [];

            $clientModel = $this->upsertClient($sender);
            $chatModel = $this->upsertChat($payload, $sender, $channel, $clientModel);
            $messageModel = JivoMessage::create($this->buildMessageData($chatModel, $clientModel, $message));

            if ($chatModel->wasRecentlyCreated) {
                $this->auditLogger->record('chat.created', $chatModel, [
                    'jivo_chat_id' => $chatModel->jivo_chat_id,
                    'client_id' => $clientModel->id,
                    'channel_type' => $chatModel->channel_type,
                ], departmentId: $chatModel->department_id);
            }

            if ($chatModel->wasRecentlyCreated) {
                $assignee = $this->distributionRuleEngine->apply(
                    $chatModel,
                    is_string($message['text'] ?? null) ? $message['text'] : '',
                );

                if ($assignee !== null) {
                    $chatModel->refresh();
                    $this->auditLogger->record('chat.notification_sent', $chatModel, [
                        'recipient_user_id' => $assignee->id,
                        'channel_type' => $chatModel->channel_type,
                    ], departmentId: $chatModel->department_id);
                } elseif ($chatModel->botSession()->exists()) {
                    ProcessBotConversation::dispatch(
                        $chatModel->id,
                        is_string($message['text'] ?? null) ? $message['text'] : '',
                    );
                }
            }

            $this->auditLogger->record('message.received', $chatModel, [
                'message_id' => $messageModel->id,
                'message_type' => $messageModel->type,
                'direction' => 'incoming',
                'client_id' => $clientModel->id,
            ], departmentId: $chatModel->department_id);

            broadcast(new JivoMessageCreated($messageModel->fresh()));

            event(new JivoAgentInfo($chatModel->fresh()));

            return $chatModel;
        });

        broadcast(new JivoChatListUpdated($chatModel->id));
    }

    /**
     * Обрабатывает событие недоступности агента.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleAgentUnavailable(array $payload): void
    {
        // Логика обработки события AGENT_UNAVAILABLE
        Log::channel('jivo')->info('Agent unavailable event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие закрытия чата.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleChatClosed(array $payload): void
    {
        $chat = JivoChat::firstWhere('jivo_chat_id', $payload['chat_id'] ?? null);
        $previousStatus = $chat?->status;

        if ($chat !== null && $chat->status !== JivoChatStatus::Closed->value) {
            $chat->update([
                'status' => JivoChatStatus::Closed->value,
                'finished_at' => Carbon::now(),
            ]);
            $agent = $payload['agent'] ?? $payload['assigned_agent'] ?? [];
            $agentName = is_array($agent) && is_string($agent['name'] ?? null)
                ? $agent['name']
                : $chat->assignedUser?->name;
            $this->systemMessageService->create(
                $chat,
                sprintf('Сотрудник %s закрыл чат', $agentName ?? 'Неизвестный сотрудник'),
            );
            $this->auditLogger->record('chat.closed', $chat, [
                'previous_status' => $previousStatus,
                'status' => JivoChatStatus::Closed->value,
                'source' => 'jivo',
            ], departmentId: $chat->department_id);
        }

        broadcast(new JivoChatListUpdated($chat->id ?? null));
        Log::channel('jivo')->info('Chat closed event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие оценки клиента.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleClientRated(array $payload): void
    {
        $ratingId = $payload['id'] ?? null;
        $chatId = $payload['chat_id'] ?? null;
        $clientId = $payload['client_id'] ?? null;
        $ratingData = $payload['rate'] ?? null;

        $ratingValue = is_array($ratingData) ? ($ratingData['rating'] ?? null) : null;
        $comment = is_array($ratingData) ? ($ratingData['comment'] ?? null) : null;

        if ($ratingId === null || $chatId === null || $clientId === null || ! is_string($ratingValue)) {
            Log::channel('jivo')->warning('Invalid CLIENT_RATED event payload', [
                'rating_id' => $ratingId,
                'chat_id' => $chatId,
            ]);

            return;
        }

        $rating = JivoRating::tryFrom($ratingValue);
        if ($rating === null) {
            Log::channel('jivo')->warning('Unsupported Jivo client rating', [
                'rating_id' => $ratingId,
                'rating' => $ratingValue,
            ]);

            return;
        }

        $chat = JivoChat::query()
            ->where('jivo_chat_id', (int) $chatId)
            ->where('jivo_client_id', $clientId)
            ->first();

        if ($chat === null) {
            Log::channel('jivo')->warning('CLIENT_RATED event references an unknown chat', [
                'rating_id' => $ratingId,
                'chat_id' => $chatId,
                'client_id' => $clientId,
            ]);

            return;
        }

        $chat->ratings()->updateOrCreate(
            ['jivo_rating_id' => $ratingId],
            [
                'rating' => $rating,
                'comment' => $comment,
            ],
        );

        broadcast(new JivoChatListUpdated($chat->id));

        Log::channel('jivo')->info('Client rating stored', [
            'rating_id' => $ratingId,
            'chat_id' => $chat->jivo_chat_id,
            'rating' => $rating->value,
        ]);
    }

    /**
     * Обрабатывает событие, когда клиент печатает сообщение.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleClientTyping(array $payload): void
    {
        // Логика обработки события CLIENT_TYPING
        Log::channel('jivo')->info('Client typing event received', ['payload' => $payload]);

        $chat = JivoChat::firstWhere('jivo_chat_id', $payload['chat_id'] ?? null);
        if ($chat) {
            broadcast(new JivoMessageTyping($chat->fresh()));
        }
    }

    /**
     * Обрабатывает событие незавершённого сообщения клиента.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleClientUnfinishedMessage(array $payload): void
    {
        // Логика обработки события CLIENT_UNFINISHED_MESSAGE
        Log::channel('jivo')->info('Client unfinished message event received', ['payload' => $payload]);

        $chat = JivoChat::firstWhere('jivo_chat_id', $payload['chat_id'] ?? null);
        if ($chat) {
            broadcast(new JivoMessageUnfinished($chat->fresh(), $payload));
        }
    }

    /**
     * Обрабатывает событие статуса клиента.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    protected function handleClientStatusMessage(array $payload): void
    {
        // Логика обработки события CLIENT_STATUS_MESSAGE
        Log::channel('jivo')->info('Client status message event received', ['payload' => $payload]);

    }

    /**
     * Создаёт или обновляет клиента Jivo.
     *
     * @param  array<string, mixed>  $sender  Данные отправителя.
     * @return JivoClient Сохранённый клиент.
     */
    private function upsertClient(array $sender): JivoClient
    {
        $clientMeta = [];

        foreach (['user_token', 'custom_data'] as $metaKey) {
            if (array_key_exists($metaKey, $sender)) {
                $clientMeta[$metaKey] = $sender[$metaKey];
            }
        }

        $region = $sender['region'] ?? null;

        if (is_string($region) && trim($region) !== '') {
            $clientMeta['region'] = trim($region);
        }

        $city = $sender['city'] ?? null;
        $city = is_string($city) && trim($city) !== ''
            ? mb_substr(trim($city), 0, 32)
            : null;

        $client = JivoClient::query()->firstOrCreate(
            ['jivo_client_id' => (string) $sender['id']],
            [
                'name' => $sender['name'] ?? null,
                'description' => $sender['description'] ?? null,
                'has_contacts' => (bool) ($sender['has_contacts'] ?? false),
                'city' => $city,
                'meta' => $clientMeta,
            ],
        );

        if (! $client->wasRecentlyCreated) {
            $client->fill([
                'name' => $sender['name'] ?? $client->name,
                'description' => $sender['description'] ?? $client->description,
                'has_contacts' => (bool) ($sender['has_contacts'] ?? $client->has_contacts),
                'city' => $city ?? $client->city,
                'meta' => [...($client->meta ?? []), ...$clientMeta],
            ])->save();
        }

        return $client;
    }

    /**
     * Создаёт или обновляет чат Jivo.
     *
     * @param  array<string, mixed>  $payload  Полные данные события.
     * @param  array<string, mixed>  $sender  Данные отправителя.
     * @param  array<string, mixed>  $channel  Данные канала.
     * @param  JivoClient  $client  Клиент, связанный с чатом.
     * @return JivoChat Сохранённый чат.
     */
    private function upsertChat(
        array $payload,
        array $sender,
        array $channel,
        JivoClient $client
    ): JivoChat {

        $chatData = [
            'jivo_chat_id' => (string) $payload['chat_id'],
            'jivo_client_id' => $client->jivo_client_id,
            'client_id' => $client->id,
            'channel_id' => $channel['id'] ?? null,
            'channel_type' => $channel['type'] ?? null,
            'url' => $sender['url'] ?? null,
            'status' => JivoChatStatus::Active->value,
            'accepted_at' => Carbon::now(),
            'meta' => [],
        ];

        $chat = JivoChat::query()->firstOrNew([
            'jivo_chat_id' => $chatData['jivo_chat_id'],
        ]);

        $chat->fill($chat->exists
            ? Arr::except($chatData, ['status', 'accepted_at', 'meta'])
            : $chatData);
        $chat->save();

        return $chat;
    }

    /**
     * Формирует данные сообщения для сохранения.
     *
     * @param  JivoChat  $chat  Чат, которому принадлежит сообщение.
     * @param  JivoClient  $client  Клиент, отправивший сообщение.
     * @param  array<string, mixed>  $message  Данные сообщения из webhook.
     * @return array<string, mixed> Данные для создания записи сообщения.
     */
    private function buildMessageData(JivoChat $chat, JivoClient $client, array $message): array
    {
        $type = strtoupper((string) ($message['type'] ?? 'TEXT'));

        return [
            'chat_id' => $chat->id,
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => $type,
            'text' => $message['text'] ?? null,
            'button_id' => $message['button_id'] ?? null,
            ...$this->buildMediaData($type, $message),
            'direction' => 'incoming',
            'status' => JivoMessageStatus::Delivered,
            'sender_id' => $client->jivo_client_id,
            'sender_name' => $client->name,
            'timestamp' => $message['timestamp'] ?? now()->timestamp,
            'meta' => $this->encodeMeta([]),
        ];
    }

    /**
     * Формирует данные вложения или геопозиции. Файлы не скачиваются: сохраняется только ссылка на сервер Jivo.
     *
     * @param  string  $type  Тип сообщения в верхнем регистре.
     * @param  array<string, mixed>  $message  Данные сообщения из webhook.
     * @return array<string, mixed> Поля вложения для записи сообщения.
     */
    private function buildMediaData(string $type, array $message): array
    {
        if ($type === 'LOCATION') {
            return [
                'latitude' => isset($message['latitude']) ? (string) $message['latitude'] : null,
                'longitude' => isset($message['longitude']) ? (string) $message['longitude'] : null,
            ];
        }

        if (JivoAttachment::tryFrom($type) === null) {
            return [];
        }

        return [
            'file' => $message['file'] ?? null,
            'fileName' => $message['fileName'] ?? $message['file_name'] ?? null,
            'file_size' => $message['file_size'] ?? null,
            'mime_type' => $message['mime_type'] ?? null,
            'thumb' => $message['thumb'] ?? null,
        ];
    }

    /**
     * Кодирует метаданные в JSON-строку.
     *
     * @param  mixed  $data  Данные для сериализации.
     * @return string JSON-строка метаданных.
     */
    private function encodeMeta(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * Обрабатывает событие обновления клиента.
     *
     * @param  array<string, mixed>  $payload  Данные события.
     */
    private function handleClientUpdated(array $payload): void
    {
        $visitor = $payload['visitor'] ?? [];
        $clientId = $payload['client_id'] ?? $visitor['number'] ?? null;

        if (! $clientId) {
            return;
        }

        $client = JivoClient::updateOrCreate(
            ['jivo_client_id' => (string) $clientId],
            [
                'name' => $visitor['name'] ?? null,
                'description' => $visitor['description'] ?? null,
                'has_contacts' => (bool) ($visitor['has_contacts'] ?? false),
            ],
        );

        $departmentId = $client->chats()
            ->whereNotNull('department_id')
            ->latest('updated_at')
            ->value('department_id');

        $this->auditLogger->record('contact.synchronized', $client, [
            'client_id' => $client->id,
            'changed_fields' => array_keys($client->getChanges()),
        ], departmentId: $departmentId === null ? null : (int) $departmentId);
    }
}
