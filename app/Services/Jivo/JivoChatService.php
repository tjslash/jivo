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
                'client_id',
                'channel_id',
                'channel_type',
                'url',
                'status',
                'accepted_at',
                'finished_at',
                'updated_at',
            ])
            ->with('client:id,name,description,has_contacts')
            ->latest('updated_at')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (JivoChat $chat): array => [
                'id' => $chat->id,
                'jivo_chat_id' => $chat->jivo_chat_id,
                'status' => $chat->status,
                'url' => $chat->url,
                'channel_id' => $chat->channel_id,
                'channel_type' => $chat->channel_type,
                'accepted_at' => $chat->accepted_at?->toIso8601String(),
                'finished_at' => $chat->finished_at?->toIso8601String(),
                'updated_at' => $chat->updated_at?->toIso8601String(),
                'client' => $chat->client === null ? null : [
                    'name' => $chat->client->name,
                    'description' => $chat->client->description,
                    'has_contacts' => $chat->client->has_contacts,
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
                'type',
                'text',
                'button_id',
                'file',
                'fileName',
                'file_size',
                'mime_type',
                'thumb',
                'latitude',
                'longitude',
                'direction',
                'delivered',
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
                'type' => $message->type,
                'text' => $message->text,
                'button_id' => $message->button_id,
                'file' => $message->file,
                'fileName' => $message->fileName,
                'file_size' => $message->file_size,
                'mime_type' => $message->mime_type,
                'thumb' => $message->thumb,
                'latitude' => $message->latitude,
                'longitude' => $message->longitude,
                'direction' => $message->direction,
                'delivered' => $message->delivered,
                'sender_name' => $message->sender_name,
                'agent_id' => $message->agent_id,
                'timestamp' => $message->timestamp,
                'created_at' => $message->created_at?->toIso8601String(),
            ]);
    }
}
