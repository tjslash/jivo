<?php

namespace App\Http\Controllers;

use App\Http\Requests\Access\AssignUserRoleRequest;
use App\Http\Requests\Access\StorePermissionRequest;
use App\Http\Requests\Access\StoreRoleRequest;
use App\Http\Requests\Access\UpdateRoleRequest;
use App\Logging\AuditLogger;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlController extends Controller
{
    /**
     * Отображает список ролей.
     */
    public function roles(): View
    {
        return view('access.roles');
    }

    /**
     * Отображает форму создания роли.
     */
    public function createRole(): View
    {
        return view('access.role-create');
    }

    /**
     * Отображает форму изменения роли.
     *
     * @param  Role  $role  Роль, которую требуется изменить.
     */
    public function editRole(Role $role): View
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === AccessControl::ADMINISTRATOR, 404);

        return view('access.role-edit', ['roleId' => $role->id]);
    }

    /**
     * Отображает список разрешений.
     */
    public function permissions(): View
    {
        return view('access.permissions');
    }

    /**
     * Отображает список сотрудников.
     */
    public function users(): View
    {
        return view('access.users');
    }

    /**
     * Возвращает роли со связанными разрешениями.
     */
    public function rolesData(): JsonResponse
    {
        return response()->json([
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->with('permissions:id,name')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permission_count' => $role->permissions->count(),
                    'is_system' => $role->name === AccessControl::ADMINISTRATOR,
                ]),
        ]);
    }

    /**
     * Возвращает роль и разрешения для формы создания или редактирования.
     *
     * @param  Role  $role  Роль, данные которой необходимо получить.
     */
    public function roleData(Role $role): JsonResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === AccessControl::ADMINISTRATOR, 404);
        $role->load('permissions:id,name');

        return response()->json([
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'permission_ids' => $role->permissions->pluck('id'),
            ],
            'permissions' => $this->permissionList(),
        ]);
    }

    /**
     * Возвращает список разрешений.
     */
    public function permissionsData(): JsonResponse
    {
        return response()->json(['permissions' => $this->permissionList()]);
    }

    /**
     * Возвращает сотрудников с назначенными ролями.
     */
    public function usersData(): JsonResponse
    {
        return response()->json([
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->get(['id', 'name']),
            'users' => User::query()
                ->select(['id', 'name', 'email'])
                ->with('roles:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role_id' => $user->roles->first()?->id,
                    'role_name' => $user->roles->first()?->name,
                ]),
        ]);
    }

    /**
     * Создаёт роль и связывает её с выбранными разрешениями.
     *
     * @param  StoreRoleRequest  $request  Проверенные данные создаваемой роли.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function storeRole(StoreRoleRequest $request, AuditLogger $auditLogger): JsonResponse
    {
        $validated = $request->validated();

        $role = DB::transaction(function () use ($validated): Role {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($validated['permissions']);

            return $role->load('permissions:id,name');
        });
        $auditLogger->record('access.role_created', $role, [
            'name' => $role->name,
            'permission_ids' => $validated['permissions'],
        ]);

        return response()->json([
            'id' => $role->id,
            'name' => $role->name,
        ], 201);
    }

    /**
     * Обновляет имя роли и назначенный ей набор разрешений.
     *
     * @param  UpdateRoleRequest  $request  Проверенные данные роли.
     * @param  Role  $role  Роль, которую необходимо обновить.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function updateRole(
        UpdateRoleRequest $request,
        Role $role,
        AuditLogger $auditLogger,
    ): JsonResponse {
        abort_unless($role->guard_name === 'web', 404);

        $validated = $request->validated();
        $previousName = $role->name;

        if ($role->name === AccessControl::ADMINISTRATOR) {
            $allPermissionIds = Permission::query()
                ->where('guard_name', 'web')
                ->pluck('id')
                ->all();
            $requestedPermissionIds = $validated['permissions'];
            sort($allPermissionIds);
            sort($requestedPermissionIds);

            if ($validated['name'] !== AccessControl::ADMINISTRATOR
                || $requestedPermissionIds !== $allPermissionIds) {
                abort(422, 'Роль администратора должна сохранять все разрешения и исходное название.');
            }
        }

        DB::transaction(function () use ($role, $validated): void {
            $role->update(['name' => $validated['name']]);
            $role->syncPermissions($validated['permissions']);
        });
        $auditLogger->record('access.role_updated', $role, [
            'old_name' => $previousName,
            'new_name' => $role->name,
            'permission_ids' => $validated['permissions'],
        ]);

        return response()->json(['message' => 'Роль обновлена.']);
    }

    /**
     * Удаляет незащищённую роль, если она не назначена пользователям.
     *
     * @param  Role  $role  Роль, которую требуется удалить.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function destroyRole(Role $role, AuditLogger $auditLogger): JsonResponse
    {
        abort_unless($role->guard_name === 'web', 404);
        abort_if($role->name === AccessControl::ADMINISTRATOR, 422, 'Роль администратора нельзя удалить.');
        abort_if(User::role($role)->exists(), 422, 'Сначала снимите эту роль со всех пользователей.');

        $auditLogger->record('access.role_deleted', $role, ['name' => $role->name]);
        $role->delete();

        return response()->json(['message' => 'Роль удалена.']);
    }

    /**
     * Создаёт разрешение для последующего назначения ролям.
     *
     * @param  StorePermissionRequest  $request  Проверенные данные создаваемого разрешения.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function storePermission(
        StorePermissionRequest $request,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $validated = $request->validated();

        $permission = Permission::query()->create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);
        Role::findByName(AccessControl::ADMINISTRATOR, 'web')->givePermissionTo($permission);
        $auditLogger->record('access.permission_created', $permission, [
            'name' => $permission->name,
        ]);

        return response()->json([
            'id' => $permission->id,
            'name' => $permission->name,
        ], 201);
    }

    /**
     * Удаляет разрешение, если оно не управляет самим доступом.
     *
     * @param  Permission  $permission  Разрешение, которое требуется удалить.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function destroyPermission(
        Permission $permission,
        AuditLogger $auditLogger,
    ): JsonResponse {
        abort_unless($permission->guard_name === 'web', 404);
        abort_if(
            array_key_exists($permission->name, AccessControl::PERMISSIONS),
            422,
            'Системные разрешения нельзя удалить.',
        );

        $auditLogger->record('access.permission_deleted', $permission, [
            'name' => $permission->name,
        ]);
        $permission->delete();

        return response()->json(['message' => 'Разрешение удалено.']);
    }

    /**
     * Назначает пользователю выбранную роль.
     *
     * @param  AssignUserRoleRequest  $request  Проверенный идентификатор назначаемой роли.
     * @param  User  $user  Сотрудник, которому назначается роль.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений.
     */
    public function assignUserRole(
        AssignUserRoleRequest $request,
        User $user,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $validated = $request->validated();
        $role = Role::query()->whereKey($validated['role_id'])->firstOrFail();
        $previousRoles = $user->getRoleNames()->values()->all();

        if ($user->hasRole(AccessControl::ADMINISTRATOR)
            && $role->name !== AccessControl::ADMINISTRATOR
            && User::role(AccessControl::ADMINISTRATOR)->count() === 1) {
            abort(422, 'Нельзя снять роль с последнего администратора.');
        }

        $user->syncRoles($role);
        $auditLogger->record('access.user_role_assigned', $user, [
            'previous_roles' => $previousRoles,
            'new_role' => $role->name,
        ]);

        return response()->json(['message' => 'Роль пользователя обновлена.']);
    }

    /**
     * Формирует список разрешений с системными описаниями.
     *
     * @return Collection<int, array{id: int, name: string, description: string|null, is_system: bool}>
     */
    private function permissionList(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(
                /**
                 * @return array{id: int, name: string, description: string|null, is_system: bool} Данные разрешения для JSON-ответа.
                 */
                fn (Permission $permission): array => [
                    'id' => (int) $permission->id,
                    'name' => $permission->name,
                    'description' => $this->permissionDescription($permission->name),
                    'is_system' => array_key_exists($permission->name, AccessControl::PERMISSIONS),
                ],
            );
    }

    /**
     * Возвращает описание разрешения по его имени.
     *
     * @param  string  $name  Системное имя разрешения.
     */
    private function permissionDescription(string $name): ?string
    {
        return AccessControl::PERMISSIONS[$name] ?? null;
    }
}
