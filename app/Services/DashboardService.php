<?php

namespace App\Services;

use App\Enums\JivoChatStatus;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\User;
use App\Policies\ChatPolicy;
use App\Support\AccessControl;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class DashboardService
{
    public function __construct(
        private readonly ChatPolicy $chatPolicy,
    ) {}

    /**
     * Собирает показатели и списки, доступные текущему пользователю.
     *
     *
     * @return array{
     *     summary: array{
     *         new_chats: array{today: int, week: int, month: int},
     *         active_chats: int,
     *         closed_today: int,
     *         average_rating: float|null
     *     },
     *     active_chats: list<array{
     *         id: int,
     *         client_name: string,
     *         channel_type: string|null,
     *         status: string,
     *         status_title: string,
     *         last_message_at: string|null
     *     }>,
     *     availability_scope: 'own'|'department'|'all'|'none',
     *     managers: list<array{
     *         id: int,
     *         name: string,
     *         status: 'available'|'pause'|'sick'|'vacation',
     *         departments: list<string>,
     *         can_change_status: bool
     *     }>
     * }
     */
    public function getDashboardData(User $user): array
    {
        $now = now();
        $todayStart = $now->startOfDay();
        $todayEnd = $now->endOfDay();
        $weekStart = $todayStart->subDays(6);
        $monthStart = $todayStart->subMonth();
        $chatQuery = $this->chatPolicy->scopeFor($user, JivoChat::query());

        $counts = (clone $chatQuery)
            ->toBase()
            ->selectRaw(
                'COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN id END) AS new_today,
                COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN id END) AS new_week,
                COUNT(CASE WHEN created_at BETWEEN ? AND ? THEN id END) AS new_month,
                COUNT(CASE WHEN status IN (?, ?) THEN id END) AS active_chats,
                COUNT(CASE WHEN status IN (?, ?) AND finished_at BETWEEN ? AND ? THEN id END) AS closed_today',
                [
                    $todayStart,
                    $todayEnd,
                    $weekStart,
                    $todayEnd,
                    $monthStart,
                    $todayEnd,
                    JivoChatStatus::Active->value,
                    JivoChatStatus::Accepted->value,
                    JivoChatStatus::Closed->value,
                    JivoChatStatus::Finished->value,
                    $todayStart,
                    $todayEnd,
                ],
            )
            ->firstOrFail();

        $averageRating = JivoChatRating::query()
            ->whereHas('chat', function (Builder $query) use ($user): void {
                $this->chatPolicy->scopeFor($user, $query);
            })
            ->selectRaw(
                "AVG(CASE rating
                    WHEN 'bad' THEN 1
                    WHEN 'badnormal' THEN 2
                    WHEN 'normal' THEN 3
                    WHEN 'goodnormal' THEN 4
                    WHEN 'good' THEN 5
                    ELSE NULL
                END) AS average_rating",
            )
            ->value('average_rating');

        /** @var list<array{id:int, client_name:string, channel_type:string|null, status:string, status_title:string, last_message_at:string|null}> $activeChats */
        $activeChats = (clone $chatQuery)
            ->whereIn('status', [
                JivoChatStatus::Active->value,
                JivoChatStatus::Accepted->value,
            ])
            ->select([
                'id',
                'jivo_chat_id',
                'assigned_user_id',
                'client_id',
                'channel_type',
                'status',
            ])
            ->with('client:id,name')
            ->withMax('messages', 'timestamp')
            ->orderByDesc('messages_max_timestamp')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function (JivoChat $chat): array {
                $messageTimestamp = $chat->getAttribute('messages_max_timestamp');

                /** @var string|null $channelType */
                $channelType = $chat->getAttribute('channel_type');

                return [
                    'id' => (int) $chat->id,
                    'client_name' => $chat->client->name ?? sprintf('Чат #%d', $chat->jivo_chat_id),
                    'channel_type' => $channelType,
                    'status' => (string) $chat->status,
                    'status_title' => JivoChatStatus::tryFrom($chat->status)
                        ?->title($chat->assigned_user_id)
                        ?? (string) $chat->status,
                    'last_message_at' => $messageTimestamp === null
                        ? null
                        : Carbon::createFromTimestamp(
                            (int) $messageTimestamp,
                            config('app.timezone'),
                        )->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        [$availabilityScope, $managers] = $this->availabilityData($user);
        /** @var list<int> $manageableDepartmentIds */
        $manageableDepartmentIds = AccessControl::hasPermission($user, 'users.manage.department')
            ? array_values(array_map('intval', $user->ledDepartments()->pluck('departments.id')->all()))
            : [];

        return [
            'summary' => [
                'new_chats' => [
                    'today' => (int) $counts->new_today,
                    'week' => (int) $counts->new_week,
                    'month' => (int) $counts->new_month,
                ],
                'active_chats' => (int) $counts->active_chats,
                'closed_today' => (int) $counts->closed_today,
                'average_rating' => $averageRating === null
                    ? null
                    : round((float) $averageRating, 1),
            ],
            'active_chats' => $activeChats,
            'availability_scope' => $availabilityScope,
            'managers' => array_values(
                $managers->map(fn (User $manager): array => [
                    'id' => (int) $manager->id,
                    'name' => (string) $manager->name,
                    'status' => (string) $manager->status->value,
                    'departments' => array_values(
                        $manager->departments
                            ->pluck('name')
                            ->map(fn ($name): string => (string) $name)
                            ->all()
                    ),
                    'can_change_status' => (bool) $this->canChangeStatus(
                        $user,
                        $manager,
                        $manageableDepartmentIds,
                    ),
                ])->all()
            ),
        ];
    }

    /**
     * Проверяет право менять статус менеджера по его доступным отделам.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  User  $manager  Менеджер, статус которого проверяется.
     * @param  list<int>  $manageableDepartmentIds  Идентификаторы отделов под управлением пользователя.
     * @return bool Возвращает true, если пользователь может менять статус менеджера, иначе false.
     */
    private function canChangeStatus(
        User $user,
        User $manager,
        array $manageableDepartmentIds,
    ): bool {
        if (AccessControl::hasPermission($user, 'users.manage.all')) {
            return true;
        }

        if ($user->id === $manager->id
            && AccessControl::hasPermission($user, 'users.manage.own')) {
            return true;
        }

        if (! AccessControl::hasPermission($user, 'users.manage.department')) {
            return false;
        }

        return array_intersect(
            $manager->departments->modelKeys(),
            $manageableDepartmentIds,
        ) !== [];
    }

    /**
     * Возвращает менеджеров, статусы которых может просматривать пользователь.
     *
     * @param  User  $user  Пользователь, для которого определяется доступность менеджеров.
     * @return array{0: 'own'|'department'|'all'|'none', 1: Collection<int, User>}
     */
    private function availabilityData(User $user): array
    {
        $query = User::query()
            ->whereHas('roles', fn (Builder $roles): Builder => $roles
                ->where('name', AccessControl::MANAGER)
                ->where('guard_name', 'web'));

        if (AccessControl::hasPermission($user, 'users.view.all')) {
            $scope = 'all';
        } elseif (AccessControl::hasPermission($user, 'users.view.department')) {
            $scope = 'department';
            $query->whereHas('departments', fn (Builder $departments): Builder => $departments
                ->whereIn(
                    'departments.id',
                    $user->ledDepartments()->select('departments.id'),
                ));
        } elseif (AccessControl::hasPermission($user, 'users.view.own')) {
            $scope = 'own';
            $query->whereKey($user->id);
        } else {
            $scope = 'none';
            $query->whereRaw('1 = 0');
        }

        return [
            $scope,
            $query->with('departments:id,name')
                ->orderBy('name')
                ->get(),
        ];
    }
}
