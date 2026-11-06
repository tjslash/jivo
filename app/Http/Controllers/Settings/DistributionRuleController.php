<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DescribeDistributionRuleRequest;
use App\Http\Requests\Settings\SaveDistributionRuleRequest;
use App\Logging\AuditLogger;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Services\Distribution\DistributionRuleDescriptionService;
use App\Services\Distribution\DistributionRuleParser;
use App\Support\AccessControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use JsonException;

class DistributionRuleController extends Controller
{
    /**
     * Показывает визуальный конструктор правил распределения.
     */
    public function index(): View
    {
        return view('settings.distribution-rules');
    }

    /**
     * Возвращает правила и доступные для настройки отделы и сотрудников.
     *
     * @param  Request  $request  Запрос с информацией о пользователе.
     */
    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', DistributionRule::class);

        $user = $request->user();
        $canManageAll = AccessControl::hasPermission($user, 'settings.manage.all');
        $departments = Department::query()
            ->when(! $canManageAll, fn (Builder $query) => $query->where('rop_id', $user->id))
            ->with('users:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'rop_id']);
        $departmentIds = $departments->modelKeys();

        $rules = DistributionRule::query()
            ->when(
                $canManageAll,
                fn (Builder $query) => $query->where(function (Builder $query): void {
                    $query->whereNull('department_id')
                        ->orWhereIn('department_id', Department::query()->select('id'));
                }),
                fn (Builder $query) => $query->whereIn('department_id', $departmentIds),
            )
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->map(function (DistributionRule $rule): array {
                $conditions = $rule->conditions ?? [];
                $actions = $rule->actions ?? [];
                $targetDepartmentId = filter_var($actions['department_id'] ?? null, FILTER_VALIDATE_INT);
                $targetUserId = filter_var($actions['user_id'] ?? null, FILTER_VALIDATE_INT);

                return [
                    'id' => $rule->id,
                    'name' => $rule->name,
                    'department_id' => $rule->department_id,
                    'ai_description' => $rule->ai_description,
                    'conditions' => [
                        'match' => $conditions['match'] ?? 'all',
                        'items' => $conditions['items'] ?? [],
                    ],
                    'actions' => [
                        'department_id' => $targetDepartmentId !== false && $targetDepartmentId > 0
                            ? $targetDepartmentId
                            : null,
                        'user_id' => $targetUserId !== false && $targetUserId > 0
                            ? $targetUserId
                            : null,
                    ],
                    'is_active' => $rule->is_active,
                    'priority' => $rule->priority,
                ];
            });

        $employees = $departments->flatMap(
            fn (Department $department) => $department->users->map(fn (User $employee): array => [
                'id' => $employee->id,
                'name' => $employee->name,
                'department_id' => $department->id,
            ]),
        )->values();

        return response()->json([
            'rules' => $rules,
            'departments' => $departments->map(fn (Department $department): array => [
                'id' => $department->id,
                'name' => $department->name,
            ])->values(),
            'employees' => $employees,
            'can_manage_all' => $canManageAll,
        ]);
    }

    /**
     * Преобразует текст в черновик правила, не сохраняя его до подтверждения.
     *
     * @param  DescribeDistributionRuleRequest  $request  Проверенные описание и область правила.
     * @param  DistributionRuleDescriptionService  $descriptionService  Сервис для генерации описания правила.
     */
    public function describe(
        DescribeDistributionRuleRequest $request,
        DistributionRuleDescriptionService $descriptionService,
    ): JsonResponse {
        Gate::authorize('viewAny', DistributionRule::class);

        $validated = $request->validated();
        $user = $request->user();
        $scopeDepartmentId = $validated['department_id'] ?? null;

        Gate::forUser($user)->authorize('manageRuleScope', [
            DistributionRule::class,
            $scopeDepartmentId,
        ]);

        $canManageAll = AccessControl::hasPermission($user, 'settings.manage.all');
        $departments = Department::query()
            ->when(! $canManageAll, fn (Builder $query) => $query->where('rop_id', $user->id))
            ->with('users:id,name')
            ->orderBy('name')
            ->get();

        try {
            $proposal = $descriptionService->describe($validated['description'], $departments);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'description' => $exception->getMessage(),
            ]);
        } catch (JsonException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Не удалось подготовить список отделов для AI.',
            ], 500);
        }

        if (
            ($proposal['actions']['department_id'] ?? null) === null
            && ! $canManageAll
        ) {
            throw ValidationException::withMessages([
                'description' => 'Только администратор может направлять обращения в любой отдел.',
            ]);
        }

        return response()->json([
            'draft' => [
                'id' => null,
                'name' => $proposal['name'],
                'department_id' => $scopeDepartmentId,
                'conditions' => $proposal['conditions'],
                'actions' => $proposal['actions'],
                'is_active' => true,
                'priority' => $proposal['priority'],
                'ai_description' => $validated['description'],
            ],
            'explanation' => $proposal['explanation'],
            'source' => $proposal['source'],
        ]);
    }

    /**
     * Создаёт правило после проверки условий и доступных отделов.
     *
     * @param  SaveDistributionRuleRequest  $request  Проверенные данные правила.
     * @param  DistributionRuleParser  $parser  Парсер условий правила.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function store(
        SaveDistributionRuleRequest $request,
        DistributionRuleParser $parser,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $validated = $request->validated();
        $validated['conditions'] = $this->parseConditions($validated['conditions'], $parser);
        $this->authorizeDepartments($request->user(), $validated);

        $rule = DistributionRule::query()->create($validated);
        $auditLogger->record('distribution_rule.created', $rule, [
            'name' => $rule->name,
        ]);

        return response()->json(['rule' => $rule], 201);
    }

    /**
     * Обновляет существующее правило.
     *
     * @param  SaveDistributionRuleRequest  $request  Проверенные данные правила.
     * @param  DistributionRule  $distributionRule  Изменяемое правило.
     * @param  DistributionRuleParser  $parser  Парсер условий правила.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function update(
        SaveDistributionRuleRequest $request,
        DistributionRule $distributionRule,
        DistributionRuleParser $parser,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $validated = $request->validated();
        $validated['conditions'] = $this->parseConditions($validated['conditions'], $parser);
        $this->authorizeDepartments($request->user(), $validated);

        $distributionRule->update($validated);
        $auditLogger->record('distribution_rule.updated', $distributionRule, [
            'changed_fields' => array_keys($distributionRule->getChanges()),
        ]);

        return response()->json(['rule' => $distributionRule->fresh()], 200);
    }

    /**
     * Удаляет выбранное правило.
     *
     * @param  DistributionRule  $distributionRule  Удаляемое правило.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function destroy(
        Request $request,
        DistributionRule $distributionRule,
        AuditLogger $auditLogger,
    ): JsonResponse {
        Gate::authorize('delete', $distributionRule);
        $auditLogger->record('distribution_rule.deleted', $distributionRule, [
            'name' => $distributionRule->name,
        ]);
        $distributionRule->delete();

        return response()->json(['result' => 'ok']);
    }

    /**
     * Проверяет доступ к области правила, целевому отделу и назначенному сотруднику.
     *
     * @param  User  $user  Пользователь, выполняющий изменение.
     * @param  array<string, mixed>  $data  Проверенные данные правила.
     *
     * @throws ValidationException Если сотрудник не состоит в целевом отделе.
     */
    private function authorizeDepartments(User $user, array $data): void
    {
        Gate::forUser($user)->authorize('manageRuleScope', [
            DistributionRule::class,
            $data['department_id'],
        ]);

        $targetDepartmentId = $data['actions']['department_id'];
        $employeeId = $data['actions']['user_id'] ?? null;

        if ($targetDepartmentId === null) {
            Gate::forUser($user)->authorize('assignToAnyDepartment', DistributionRule::class);

            if (
                $employeeId !== null
                && ! User::query()->whereKey($employeeId)->whereHas('departments')->exists()
            ) {
                throw ValidationException::withMessages([
                    'actions.user_id' => 'Выбранный сотрудник не состоит ни в одном отделе.',
                ]);
            }

            return;
        }

        /** @var Department $targetDepartment */
        $targetDepartment = Department::query()->findOrFail($targetDepartmentId);
        Gate::forUser($user)->authorize('manageDepartment', [
            DistributionRule::class,
            $targetDepartment,
        ]);

        if (
            $employeeId !== null
            && ! $targetDepartment->users()->whereKey($employeeId)->exists()
        ) {
            throw ValidationException::withMessages([
                'actions.user_id' => 'Выбранный сотрудник не состоит в целевом отделе.',
            ]);
        }
    }

    /**
     * Проверяет условия и существование выбранного отдела.
     *
     * @param  array<string, mixed>  $conditions  Введённые условия.
     * @return array{match: string, items: list<array{field: string, operator: string, value: string}>} Нормализованные условия.
     */
    private function parseConditions(array $conditions, DistributionRuleParser $parser): array
    {
        try {
            $parsedConditions = $parser->parse($conditions);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'conditions' => $exception->getMessage(),
            ]);
        }

        foreach ($parsedConditions['items'] as $index => $condition) {
            if (
                $condition['field'] === 'department'
                && ! Department::query()->whereKey($condition['value'])->exists()
            ) {
                throw ValidationException::withMessages([
                    "conditions.items.{$index}.value" => 'Выбранный отдел не существует.',
                ]);
            }
        }

        return $parsedConditions;
    }
}
