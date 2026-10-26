<?php

namespace App\Services\Jivo;

use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use App\Models\User;
use App\Policies\ChatPolicy;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Предоставляет операции чтения данных чатов Jivo.
 */
class JivoChatService
{
    public function __construct(
        private readonly ChatPolicy $chatPolicy,
    ) {}

    /**
     * Возвращает последние чаты вместе с краткими данными клиентов.
     *
     * @param  User  $user  Пользователь, от имени которого выполняется запрос.
     * @return Collection<int, array{
     *      id: int,
     *      jivo_chat_id: int,
     *      assigned_user_id: int|null,
     *      can_accept: bool,
     *      department_id: int|null,
     *      status: string,
     *      url: string,
     *      channel_id: string,
     *      channel_type: string,
     *      accepted_at: string|null,
     *      finished_at: string|null,
     *      updated_at: string|null,
     *      rating_pending: bool,
     *      rating: array{
     *          value: string,
     *          comment: string|null
     *      }|null,
     *      client: array{
     *          name: string,
     *          description: string,
     *          has_contacts: bool
     *      }|null
     * }> Список разрешённых чатов.
     */
    public function getLatestChats(User $user): Collection
    {
        return $this->chatPolicy->scopeFor($user, JivoChat::query())
            ->select([
                'id',
                'jivo_chat_id',
                'assigned_user_id',
                'department_id',
                'jivo_client_id',
                'client_id',
                'channel_id',
                'channel_type',
                'url',
                'status',
                'accepted_at',
                'finished_at',
                'updated_at',
                'meta',
            ])
            ->with('client:id,name,description,has_contacts')
            ->with([
                'ratings' => fn (HasMany $query) => $query
                    ->select(['id', 'jivo_chat_id', 'rating', 'comment', 'created_at'])
                    ->latest('created_at')
                    ->latest('id'),
            ])
            ->latest('updated_at')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(function (JivoChat $chat) use ($user): array {
                $latestRating = $chat->ratings->first();

                /** @var array{
                 *      id: int,
                 *      jivo_chat_id: int,
                 *      assigned_user_id: int|null,
                 *      can_accept: bool,
                 *      department_id: int|null,
                 *      status: string,
                 *      url: string,
                 *      channel_id: string,
                 *      channel_type: string,
                 *      accepted_at: string|null,
                 *      finished_at: string|null,
                 *      updated_at: string|null,
                 *      rating_pending: bool,
                 *      rating: array{value: string, comment: string|null}|null,
                 *      client: array{name: string, description: string, has_contacts: bool}|null
                 * } $data
                 */
                $data = [
                    'id' => $chat->id,
                    'jivo_chat_id' => $chat->jivo_chat_id,
                    'assigned_user_id' => $chat->assigned_user_id,
                    'can_accept' => $chat->status === 'active'
                        && $chat->assigned_user_id === $user->id,
                    'department_id' => $chat->department_id,
                    'status' => $chat->status,
                    'url' => $chat->url,
                    'channel_id' => $chat->channel_id,
                    'channel_type' => $chat->channel_type,
                    'accepted_at' => $chat->accepted_at?->toIso8601String(),
                    'finished_at' => $chat->finished_at?->toIso8601String(),
                    'updated_at' => $chat->updated_at?->toIso8601String(),
                    'rating_pending' => $chat->status === 'closed'
                        && ($chat->meta['close_event_sent'] ?? false)
                        && ! ($chat->meta['init_rate_sent'] ?? false),
                    'rating' => in_array($chat->status, ['closed', 'finished'], true)
                        && $latestRating !== null
                        ? [
                            'value' => (string) $latestRating->rating->value,
                            'comment' => $latestRating->comment,
                        ]
                        : null,
                    'client' => $chat->client === null ? null : [
                        'name' => $chat->client->name,
                        'description' => $chat->client->description,
                        'has_contacts' => $chat->client->has_contacts,
                    ],
                ];

                return $data;
            });
    }

    /**
     * Возвращает сообщения выбранного чата в хронологическом порядке.
     *
     * @param  JivoChat  $chat  Выбранный чат.
     * @return Collection<int, array{id: int, type: string, text: string, button_id: string, file: string, fileName: string, file_size: int, mime_type: string, thumb: string, latitude: string, longitude: string, direction: JivoMessageDirection, status: JivoMessageStatus, sender_name: string, agent_id: int, timestamp: int, created_at: string|null}> Список сообщений для API.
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
                'status',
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
                'status' => $message->status,
                'sender_name' => $message->sender_name,
                'agent_id' => $message->agent_id,
                'timestamp' => $message->timestamp,
                'created_at' => $message->created_at?->toIso8601String(),
            ]);
    }
}
