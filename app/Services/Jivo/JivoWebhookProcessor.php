<?php

namespace App\Services\Jivo;

use App\Enums\JivoWebhookEvent;
use App\Events\JivoMessageCreated;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Выполняет бизнес-обработку webhook-событий Jivo.
 */
class JivoWebhookProcessor
{
    /**
     * Обрабатывает payload события Jivo.
     *
     * @param  array  $payload  Данные webhook-события.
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
     * @param  array  $payload  Данные события.
     */
    protected function handleClientMessage(array $payload): void
    {
        DB::transaction(function () use ($payload) {
            $sender = $payload['sender'] ?? [];
            $channel = $payload['channel'] ?? [];
            $message = $payload['message'] ?? [];

            $clientModel = $this->upsertClient($sender);
            $chatModel = $this->upsertChat($payload, $sender, $channel, $clientModel);
            $messageModel = JivoMessage::create($this->buildMessageData($chatModel, $clientModel, $message));

            broadcast(new JivoMessageCreated($messageModel));
        });
    }

    /**
     * Обрабатывает событие недоступности агента.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleAgentUnavailable(array $payload): void
    {
        // Логика обработки события AGENT_UNAVAILABLE
        Log::channel('jivo')->info('Agent unavailable event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие закрытия чата.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleChatClosed(array $payload): void
    {
        // Логика обработки события CHAT_CLOSED
        Log::channel('jivo')->info('Chat closed event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие оценки клиента.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleClientRated(array $payload): void
    {
        // Логика обработки события CLIENT_RATED
        Log::channel('jivo')->info('Client rated event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие, когда клиент печатает сообщение.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleClientTyping(array $payload): void
    {
        // Логика обработки события CLIENT_TYPING
        Log::channel('jivo')->info('Client typing event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие незавершённого сообщения клиента.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleClientUnfinishedMessage(array $payload): void
    {
        // Логика обработки события CLIENT_UNFINISHED_MESSAGE
        Log::channel('jivo')->info('Client unfinished message event received', ['payload' => $payload]);
    }

    /**
     * Обрабатывает событие статуса клиента.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleClientStatusMessage(array $payload): void
    {
        // Логика обработки события CLIENT_STATUS_MESSAGE
        Log::channel('jivo')->info('Client status message event received', ['payload' => $payload]);
    }

    /**
     * Создаёт или обновляет клиента Jivo.
     *
     * @param  array  $sender  Данные отправителя.
     * @return JivoClient Сохранённый клиент.
     */
    private function upsertClient(array $sender): JivoClient
    {
        $clientData = [
            'jivo_client_id' => (string) ($sender['id'] ?? uniqid('jivo_client_')),
            'name' => $sender['name'] ?? null,
            'description' => $sender['description'] ?? null,
            'has_contacts' => (bool) ($sender['has_contacts'] ?? false),
            'meta' => $this->encodeMeta([
                'user_token' => $sender['user_token'] ?? null,
                'custom_data' => $sender['custom_data'] ?? null,
            ]),
        ];

        JivoClient::query()->upsert([$clientData], ['jivo_client_id']);

        return JivoClient::query()
            ->where('jivo_client_id', $clientData['jivo_client_id'])
            ->firstOrFail();
    }

    /**
     * Создаёт или обновляет чат Jivo.
     *
     * @param  array  $payload  Полный payload события.
     * @param  array  $sender  Данные отправителя.
     * @param  array  $channel  Данные канала.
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
            'jivo_chat_id' => (string) ($payload['chat_id'] ?? uniqid('jivo_chat_')),
            'jivo_client_id' => $client->id,
            'channel_id' => $channel['id'] ?? null,
            'channel_type' => $channel['type'] ?? null,
            'url' => $sender['url'] ?? null,
            'status' => 'accepted',
            'accepted_at' => Carbon::now(),
            'meta' => $this->encodeMeta([]),
        ];

        JivoChat::query()->upsert([$chatData], ['jivo_chat_id']);

        return JivoChat::query()
            ->where('jivo_chat_id', $chatData['jivo_chat_id'])
            ->firstOrFail();
    }

    /**
     * Формирует данные сообщения для сохранения.
     *
     * @param  JivoChat  $chat  Чат, которому принадлежит сообщение.
     * @param  JivoClient  $client  Клиент, отправивший сообщение.
     * @param  array  $message  Данные сообщения из webhook.
     * @return array<string, mixed> Данные для создания записи сообщения.
     */
    private function buildMessageData(JivoChat $chat, JivoClient $client, array $message): array
    {
        return [
            'jivo_chat_id' => $chat->id,
            'type' => $message['type'] ?? 'TEXT',
            'text' => $message['text'] ?? null,
            'button_id' => $message['button_id'] ?? null,
            'file' => $message['file'] ?? null,
            'fileName' => $message['fileName'] ?? null,
            'file_size' => $message['file_size'] ?? null,
            'mime_type' => $message['mime_type'] ?? null,
            'thumb' => $message['thumb'] ?? null,
            'latitude' => $message['latitude'] ?? null,
            'longitude' => $message['longitude'] ?? null,
            'direction' => 'incoming',
            'sender_id' => $client->jivo_client_id,
            'sender_name' => $client->name,
            'timestamp' => $message['timestamp'] ?? now()->timestamp,
            'meta' => $this->encodeMeta([]),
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
     * @param  array  $payload  Данные события.
     */
    private function handleClientUpdated(array $payload): void
    {
        $visitor = $payload['visitor'] ?? [];
        $assignedAgent = $payload['assigned_agent'] ?? [];
        $clientId = $payload['client_id'] ?? $visitor['number'] ?? null;

        if (! $clientId) {
            return;
        }

        JivoClient::updateOrCreate(
            ['jivo_client_id' => (string) $clientId],
            [
                'name' => $visitor['name'] ?? null,
                'email' => $visitor['email'] ?? null,
                'phone' => $visitor['phone'] ?? null,
                'description' => $visitor['description'] ?? null,
                'chats_count' => $visitor['chats_count'] ?? 0,
                'assigned_agent_id' => $assignedAgent['id'] ?? null,
                'assigned_agent_name' => $assignedAgent['name'] ?? null,
                'assigned_agent_email' => $assignedAgent['email'] ?? null,
            ],
        );
    }
}
