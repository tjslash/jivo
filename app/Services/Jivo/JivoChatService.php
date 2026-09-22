<?php

namespace App\Services\Jivo;

use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Support\Collection;

/**
 * Предоставляет операции чтения данных чатов Jivo.
 */
class JivoChatService
{
    /**
     * Возвращает последние чаты вместе с краткими данными клиентов.
     *
     * @return Collection<int, array<string, mixed>> Список чатов для API.
     */
    public function getLatestChats(): Collection
    {
        return JivoChat::query()
            ->select([
                'id',
                'jivo_chat_id',
                'jivo_client_id',
                'status',
                'updated_at',
            ])
            ->with('client:id,name,email')
            ->latest('updated_at')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (JivoChat $chat): array => [
                'id' => $chat->id,
                'jivo_chat_id' => $chat->jivo_chat_id,
                'status' => $chat->status,
                'updated_at' => $chat->updated_at?->toIso8601String(),
                'client' => $chat->client === null ? null : [
                    'name' => $chat->client->name,
                    'email' => $chat->client->email,
                ],
            ]);
    }

    /**
     * Возвращает сообщения выбранного чата в хронологическом порядке.
     *
     * @param  JivoChat  $chat  Выбранный чат.
     * @return Collection<int, array<string, mixed>> Список сообщений для API.
     */
    public function getChatMessages(JivoChat $chat): Collection
    {
        return $chat->messages()
            ->select([
                'id',
                'jivo_chat_id',
                'jivo_message_id',
                'type',
                'text',
                'attachment_url',
                'direction',
                'sender_id',
                'sender_name',
                'agent_id',
                'timestamp',
                'created_at',
            ])
            ->latest('timestamp')
            ->latest('id')
            ->limit(100)
            ->get()
            ->sortBy([
                ['timestamp', 'asc'],
                ['id', 'asc'],
            ])
            ->values()
            ->map(fn (JivoMessage $message): array => [
                'id' => $message->id,
                'jivo_message_id' => $message->jivo_message_id,
                'type' => $message->type,
                'text' => $message->text,
                'attachment_url' => $message->attachment_url,
                'direction' => $message->direction,
                'delivered' => $message->delivered,
                'sender_name' => $message->sender_name,
                'agent_id' => $message->agent_id,
                'timestamp' => $message->timestamp,
                'created_at' => $message->created_at?->toIso8601String(),
            ]);
    }
}
