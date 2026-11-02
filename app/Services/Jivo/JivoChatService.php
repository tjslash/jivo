<?php

namespace App\Services\Jivo;

use App\Enums\JivoChatStatus;
use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use App\Models\User;
use App\Policies\ChatPolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;

/**
 * Предоставляет операции чтения данных чатов Jivo.
 */
class JivoChatService
{
    /**
     * Конструктор сервиса чатов Jivo.
     *
     * @param  ChatPolicy  $chatPolicy  Политика доступа к чатам.
     */
    public function __construct(
        private readonly ChatPolicy $chatPolicy,
    ) {}

    /**
     * Возвращает последние чаты вместе с краткими данными клиентов.
     *
     * @param  User  $user  Пользователь, от имени которого выполняется запрос.
     * @param  array{status: string, channel: string, period: string, search: string}  $filters  Фильтры списка.
     * @param  int  $page  Номер страницы.
     * @return Paginator<int, array{
     *      id: int,
     *      jivo_chat_id: int,
     *      assigned_user_id: int|null,
     *      can_use_chat_actions: bool,
     *      can_accept: bool,
     *      can_transfer: bool,
     *      department_id: int|null,
     *      status: string,
     *      status_title: string,
     *      last_message_at: string|null,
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
     *          phone: string,
     *          email: string,
     *          city: string,
     *          description: string,
     *          has_contacts: bool
     *      }|null,
     *      assigned_user: array{name: string}|null
     * }> Страница списка разрешённых чатов.
     */
    public function getLatestChats(User $user, array $filters, int $page = 1): Paginator
    {
        return $this->chatPolicy->scopeFor($user, JivoChat::query())
            ->filterForList($filters)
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
            ->withExists('botSession')
            ->with('client:id,name,phone,email,city,description,has_contacts')
            ->with('assignedUser:id,name')
            ->withMax('messages', 'timestamp')
            ->with([
                'ratings' => fn (HasMany $query) => $query
                    ->select(['id', 'jivo_chat_id', 'rating', 'comment', 'created_at'])
                    ->latest('created_at')
                    ->latest('id'),
            ])
            ->latest('updated_at')
            ->latest('id')
            ->simplePaginate(20, ['*'], 'page', $page)
            ->through(function (JivoChat $chat) use ($user): array {
                $latestRating = $chat->ratings->first();
                $messageTimestamp = $chat->getAttribute('messages_max_timestamp');

                /** @var array{
                 *      id: int,
                 *      jivo_chat_id: int,
                 *      assigned_user_id: int|null,
                 *      can_use_chat_actions: bool,
                 *      can_accept: bool,
                 *      can_transfer: bool,
                 *      department_id: int|null,
                 *      status: string,
                 *      status_title: string,
                 *      last_message_at: string|null,
                 *      url: string,
                 *      channel_id: string,
                 *      channel_type: string,
                 *      accepted_at: string|null,
                 *      finished_at: string|null,
                 *      updated_at: string|null,
                 *      rating_pending: bool,
                 *      rating: array{value: string, comment: string|null}|null,
                 *      client: array{name: string, phone: string, email: string, city: string, description: string, has_contacts: bool}|null,
                 *      assigned_user: array{name: string}|null
                 * } $data
                 */
                $data = [
                    'id' => $chat->id,
                    'jivo_chat_id' => $chat->jivo_chat_id,
                    'assigned_user_id' => $chat->assigned_user_id,
                    'can_use_chat_actions' => $this->canUseChatActions($chat),
                    'can_accept' => (
                        ($chat->status === JivoChatStatus::Active->value
                            && $chat->assigned_user_id === $user->id)
                        || ($chat->status === JivoChatStatus::Offline->value
                            && $chat->assigned_user_id === null)
                    ) && $this->chatPolicy->accept($user, $chat) === true,
                    'can_transfer' => $this->chatPolicy->transfer($user, $chat) === true,
                    'department_id' => $chat->department_id,
                    'status' => $chat->status,
                    'url' => $chat->url,
                    'channel_id' => $chat->channel_id,
                    'channel_type' => $chat->channel_type,
                    'accepted_at' => $chat->accepted_at?->toIso8601String(),
                    'finished_at' => $chat->finished_at?->toIso8601String(),
                    'updated_at' => $chat->updated_at?->toIso8601String(),
                    'status_title' => JivoChatStatus::tryFrom($chat->status)
                        ?->title($chat->assigned_user_id)
                        ?? $chat->status,
                    'last_message_at' => $messageTimestamp === null
                        ? null
                        : Carbon::createFromTimestamp(
                            (int) $messageTimestamp,
                            config('app.timezone'),
                        )->toIso8601String(),
                    'rating_pending' => $chat->status === JivoChatStatus::Closed->value
                        && ($chat->meta['close_event_sent'] ?? false)
                        && ! ($chat->meta['init_rate_sent'] ?? false),
                    'rating' => in_array($chat->status, [
                        JivoChatStatus::Closed->value,
                        JivoChatStatus::Finished->value,
                    ], true)
                        && $latestRating !== null
                        ? [
                            'value' => (string) $latestRating->rating->value,
                            'comment' => $latestRating->comment,
                        ]
                        : null,
                    'client' => $chat->client === null ? null : [
                        'name' => $chat->client->name,
                        'phone' => $chat->client->phone,
                        'email' => $chat->client->email,
                        'city' => $chat->client->city,
                        'description' => $chat->client->description,
                        'has_contacts' => $chat->client->has_contacts,
                    ],
                    'assigned_user' => $chat->assignedUser === null ? null : [
                        'name' => $chat->assignedUser->name,
                    ],
                ];

                return $data;
            });
    }

    /**
     * Возвращает краткие данные активного чата для открытия из дашборда.
     *
     * @param  User  $user  Пользователь, для которого возвращаются данные чата.
     * @param  JivoChat  $chat  Активный чат, для которого возвращаются данные.
     * @return array{
     *      id: int,
     *      jivo_chat_id: int,
     *      assigned_user_id: int|null,
     *      can_use_chat_actions: bool,
     *      can_accept: bool,
     *      can_transfer: bool,
     *      status: string,
     *      status_title: string,
     *      last_message_at: string|null,
     *      url: string|null,
     *      channel_type: string|null,
     *      rating: null,
     *      client: array{name: string, phone: string, email: string, city: string, description: string, has_contacts: bool}|null,
     *      assigned_user: array{name: string}|null
     * }
     */
    public function getActiveChatSummary(User $user, JivoChat $chat): array
    {
        $chat = $this->chatPolicy->scopeFor($user, JivoChat::query())
            ->whereKey($chat->getKey())
            ->whereIn('status', [
                JivoChatStatus::Active->value,
                JivoChatStatus::Accepted->value,
                JivoChatStatus::Offline->value,
            ])
            ->with('client:id,name,phone,email,city,description,has_contacts')
            ->with('assignedUser:id,name')
            ->withExists('botSession')
            ->withMax('messages', 'timestamp')
            ->firstOrFail();
        $messageTimestamp = $chat->getAttribute('messages_max_timestamp');

        return [
            'id' => $chat->id,
            'jivo_chat_id' => $chat->jivo_chat_id,
            'assigned_user_id' => $chat->assigned_user_id,
            'can_use_chat_actions' => $this->canUseChatActions($chat),
            'can_accept' => (
                ($chat->status === JivoChatStatus::Active->value
                    && $chat->assigned_user_id === $user->id)
                || ($chat->status === JivoChatStatus::Offline->value
                    && $chat->assigned_user_id === null)
            ) && $this->chatPolicy->accept($user, $chat) === true,
            'can_transfer' => $this->chatPolicy->transfer($user, $chat) === true,
            'status' => $chat->status,
            'status_title' => JivoChatStatus::from($chat->status)
                ->title($chat->assigned_user_id),
            'last_message_at' => $messageTimestamp === null
                ? null
                : Carbon::createFromTimestamp(
                    (int) $messageTimestamp,
                    config('app.timezone'),
                )->toIso8601String(),
            'url' => $chat->url,
            'channel_type' => $chat->channel_type,
            'rating' => null,
            'client' => $chat->client === null ? null : [
                'name' => $chat->client->name,
                'phone' => $chat->client->phone,
                'email' => $chat->client->email,
                'city' => $chat->client->city,
                'description' => $chat->client->description,
                'has_contacts' => $chat->client->has_contacts,
            ],
            'assigned_user' => $chat->assignedUser === null ? null : [
                'name' => $chat->assignedUser->name,
            ],
        ];
    }

    /**
     * Проверяет, принял ли чат менеджер или подключился бот.
     */
    private function canUseChatActions(JivoChat $chat): bool
    {
        return $chat->accepted_at !== null
            || ($chat->assigned_user_id === null
                && $chat->status !== JivoChatStatus::Closed->value
                && (bool) $chat->getAttribute('bot_session_exists'));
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
