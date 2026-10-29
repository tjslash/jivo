<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Support\AccessControl;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Метки действий для отображения в интерфейсе.
     */
    private const array ACTION_LABELS = [
        'auth.login' => 'Вошёл в систему',
        'auth.logout' => 'Вышел из системы',
        'chat.created' => 'Новое обращение',
        'chat.notification_sent' => 'Оповещение о новом чате',
        'chat.assignment_selected' => 'Сотрудник назначен автоматически',
        'chat.assignment_not_found' => 'Не найден сотрудник для чата',
        'chat.escalation_attempted' => 'Запущена эскалация чата',
        'chat.accepted' => 'Принял чат',
        'chat.closed' => 'Закрыл диалог',
        'chat.reassigned' => 'Передал чат',
        'chat.unassigned' => 'Снял назначение чата',
        'message.received' => 'Получено сообщение',
        'message.sent' => 'Написал клиенту',
        'jivo.webhook_received' => 'Получено событие Jivo',
        'jivo.chat_api_message_received' => 'Получено сообщение через API Jivo',
        'contact.synchronized' => 'Синхронизировал контакт',
        'user.profile_updated' => 'Изменил профиль',
        'user.status_changed' => 'Изменил статус',
        'department.created' => 'Создал отдел',
        'department.updated' => 'Изменил отдел',
        'department.deleted' => 'Удалил отдел',
        'distribution_rule.created' => 'Создал правило распределения',
        'distribution_rule.updated' => 'Изменил правило распределения',
        'distribution_rule.deleted' => 'Удалил правило распределения',
        'notification_template.created' => 'Создал шаблон уведомления',
        'notification_template.updated' => 'Изменил шаблон уведомления',
        'notification_template.deleted' => 'Удалил шаблон уведомления',
        'access.role_created' => 'Создал роль',
        'access.role_updated' => 'Изменил роль',
        'access.role_deleted' => 'Удалил роль',
        'access.permission_created' => 'Создал разрешение',
        'access.permission_deleted' => 'Удалил разрешение',
        'access.user_role_assigned' => 'Изменил роль сотрудника',
    ];

    /**
     * Типы сущностей для отображения в интерфейсе.
     */
    private const array ENTITY_TYPES = [
        JivoChat::class => 'Диалог',
        JivoMessage::class => 'Сообщение',
        JivoClient::class => 'Контакт',
        User::class => 'Сотрудник',
        Department::class => 'Отдел',
        DistributionRule::class => 'Правило распределения',
        NotificationTemplate::class => 'Шаблон уведомления',
    ];

    /**
     * Показывает доступные пользователю записи журнала с фильтрами.
     *
     * @param  Request  $request  HTTP-запрос с фильтрами.
     * @param  AuditLogPolicy  $policy  Политика доступа к записям журнала.
     */
    public function index(Request $request, AuditLogPolicy $policy): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer'],
            'department_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:191'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'search' => ['nullable', 'string', 'max:255'],
            'entity_type' => ['nullable', 'string', 'max:255'],
            'entity_id' => ['nullable', 'integer'],
        ]);

        $logs = $policy->scopeFor($user, AuditLog::query())
            ->with(['user:id,name', 'department:id,name'])
            ->when(
                filled($filters['from'] ?? null),
                fn (Builder $query) => $query->where(
                    'created_at',
                    '>=',
                    CarbonImmutable::parse($filters['from']),
                ),
            )
            ->when(
                filled($filters['to'] ?? null),
                fn (Builder $query) => $query->where(
                    'created_at',
                    '<=',
                    CarbonImmutable::parse($filters['to'])->endOfMinute(),
                ),
            )
            ->when(
                filled($filters['user_id'] ?? null),
                fn (Builder $query) => $query->where('user_id', $filters['user_id']),
            )
            ->when(
                filled($filters['department_id'] ?? null),
                fn (Builder $query) => $query->where('department_id', $filters['department_id']),
            )
            ->when(
                filled($filters['action'] ?? null),
                fn (Builder $query) => $query->where('action', 'like', '%'.$filters['action'].'%'),
            )
            ->when(
                filled($filters['ip_address'] ?? null),
                fn (Builder $query) => $query->where(
                    'payload->ip_address',
                    'like',
                    '%'.$filters['ip_address'].'%',
                ),
            )
            ->when(
                filled($filters['search'] ?? null),
                function (Builder $query) use ($filters): void {
                    $search = $filters['search'];
                    $encodedSearch = json_encode($search, JSON_THROW_ON_ERROR);
                    $encodedSearch = substr($encodedSearch, 1, -1);

                    $query->where(function (Builder $payloadQuery) use ($search, $encodedSearch): void {
                        $payloadQuery
                            ->whereRaw('CAST(payload AS CHAR) LIKE ?', ['%'.$search.'%'])
                            ->orWhereRaw('CAST(payload AS CHAR) LIKE ?', ['%'.$encodedSearch.'%']);
                    });
                },
            )
            ->when(
                filled($filters['entity_type'] ?? null),
                fn (Builder $query) => $query->where('entity_type', $filters['entity_type']),
            )
            ->when(
                filled($filters['entity_id'] ?? null),
                fn (Builder $query) => $query->where('entity_id', $filters['entity_id']),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        $canViewAll = AccessControl::hasPermission($user, 'audit-logs.view.all');
        $departmentIds = $user->ledDepartments()->pluck('departments.id');
        $departments = Department::query()
            ->when(! $canViewAll, fn (Builder $query) => $query->whereIn('id', $departmentIds))
            ->orderBy('name')
            ->get(['id', 'name']);
        $users = User::query()
            ->when(! $canViewAll, function (Builder $query) use ($departmentIds, $user): void {
                $query->where(function (Builder $scope) use ($departmentIds, $user): void {
                    $scope->whereRaw('1 = 0');

                    if (
                        AccessControl::hasPermission($user, 'audit-logs.view.department')
                        && $departmentIds->isNotEmpty()
                    ) {
                        $scope->orWhereHas('departments', fn (Builder $departments) => $departments->whereIn(
                            'departments.id',
                            $departmentIds,
                        ));
                    }

                    if (AccessControl::hasPermission($user, 'audit-logs.view.own')) {
                        $scope->orWhereKey($user->id);
                    }
                });
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('audit-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => $users,
            'departments' => $departments,
            'actionLabels' => self::ACTION_LABELS,
            'entityTypes' => self::ENTITY_TYPES,
        ]);
    }
}
