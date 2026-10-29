<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SaveDepartmentRequest;
use App\Logging\AuditLogger;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    /**
     * Показывает страницу управления отделами.
     */
    public function index(): View
    {
        return view('settings.departments');
    }

    /**
     * Возвращает отделы, доступные пользователю, и список сотрудников.
     *
     * @param  Request  $request  Запрос с информацией о пользователе.
     */
    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Department::class);

        $user = $request->user();
        $canViewAll = AccessControl::hasPermission($user, 'departments.view.all');

        $departments = Department::query()
            ->when(! $canViewAll, fn (Builder $query) => $query->where('rop_id', $user->id))
            ->with('users:id')
            ->withCount(['distributionRules', 'chats'])
            ->orderBy('name')
            ->get()
            ->map(fn (Department $department): array => [
                ...$this->present($department),
                'user_ids' => $department->users->modelKeys(),
                'rules_count' => $department->distribution_rules_count,
                'chats_count' => $department->chats_count,
                'can_update' => $user->can('update', $department),
                'can_delete' => $user->can('delete', $department),
            ]);

        return response()->json([
            'departments' => $departments,
            'users' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $employee): array => ['id' => $employee->id, 'name' => $employee->name]),
            'can_create' => $user->can('create', Department::class),
            'can_assign_rop' => AccessControl::hasPermission($user, 'departments.manage.all'),
        ]);
    }

    /**
     * Создаёт отдел.
     *
     * @param  SaveDepartmentRequest  $request  Запрос с информацией о новом отделе.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function store(SaveDepartmentRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validated();

        $department = Department::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'rop_id' => $validated['rop_id'] ?? null,
            'acceptance_timeout_seconds' => $validated['acceptance_timeout_seconds']
                ?? Department::DEFAULT_ACCEPTANCE_TIMEOUT_SECONDS,
            'manager_search_retries' => $validated['manager_search_retries']
                ?? Department::DEFAULT_MANAGER_SEARCH_RETRIES,
        ]);
        $department->users()->sync($validated['user_ids'] ?? []);
        $auditLogger->record('department.created', $department, [
            'name' => $department->name,
            'rop_id' => $department->rop_id,
            'user_ids' => $validated['user_ids'] ?? [],
        ], departmentId: $department->id);

        return response()->json(['department' => $this->present($department)], 201);
    }

    /**
     * Изменяет отдел. Назначать руководителя может только пользователь с правом управления всеми отделами.
     *
     * @param  SaveDepartmentRequest  $request  Запрос с информацией об изменениях отдела.
     * @param  Department  $department  Отдел, который изменяется.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function update(
        SaveDepartmentRequest $request,
        Department $department,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $validated = $request->validated();
        $attributes = ['name' => $validated['name'], 'slug' => $validated['slug']];

        foreach (['acceptance_timeout_seconds', 'manager_search_retries'] as $setting) {
            if (array_key_exists($setting, $validated)) {
                $attributes[$setting] = $validated[$setting];
            }
        }

        if (AccessControl::hasPermission($request->user(), 'departments.manage.all')) {
            $attributes['rop_id'] = $validated['rop_id'] ?? null;
        }

        $department->update($attributes);
        $department->users()->sync($validated['user_ids'] ?? []);
        $auditLogger->record('department.updated', $department, [
            'changed_fields' => array_keys($attributes),
            'user_ids' => $validated['user_ids'] ?? [],
        ], departmentId: $department->id);

        return response()->json(['department' => $this->present($department)]);
    }

    /**
     * Удаляет отдел, если с ним не связаны сотрудники, правила и чаты.
     *
     * @param  Department  $department  Отдел, который удаляется.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function destroy(Department $department, AuditLogger $auditLogger): JsonResponse
    {
        Gate::authorize('delete', $department);

        if ($department->users()->exists() || $this->hasRules($department) || $department->chats()->exists()) {
            return response()->json([
                'message' => 'Нельзя удалить отдел, пока в нём есть сотрудники, правила распределения или чаты.',
            ], 422);
        }

        $auditLogger->record('department.deleted', $department, [
            'name' => $department->name,
        ], departmentId: $department->id);
        $department->delete();

        return response()->json(['message' => 'Отдел удалён.']);
    }

    /**
     * Проверяет, принадлежит ли отделу правило или указывает ли правило на него как на цель.
     *
     * @param  Department  $department  Отдел для проверки.
     */
    private function hasRules(Department $department): bool
    {
        return DistributionRule::query()
            ->where(fn (Builder $query) => $query
                ->where('department_id', $department->id)
                ->orWhere('actions->department_id', $department->id))
            ->exists();
    }

    /**
     * Формирует краткое представление отдела.
     *
     * @return array{
     *      id: int,
     *      name: string,
     *      slug: string,
     *      rop_id: int|null,
     *      acceptance_timeout_seconds: int,
     *      manager_search_retries: int
     * }
     */
    private function present(Department $department): array
    {
        return [
            'id' => $department->id,
            'name' => $department->name,
            'slug' => $department->slug,
            'rop_id' => $department->rop_id,
            'acceptance_timeout_seconds' => $department->acceptance_timeout_seconds,
            'manager_search_retries' => $department->manager_search_retries,
        ];
    }
}
