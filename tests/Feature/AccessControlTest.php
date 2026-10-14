<?php

use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('requires authentication to access the chat API', function (): void {
    $this->getJson('/api/v1/chats')
        ->assertUnauthorized();
});

it('bootstraps the configured existing user as the initial administrator', function (): void {
    $administrator = User::factory()->create();
    config(['permission.bootstrap_admin_email' => $administrator->email]);

    $this->seed(AccessControlSeeder::class);

    expect($administrator->fresh()->hasRole(AccessControl::ADMINISTRATOR))->toBeTrue();
});

it('limits chat API results and message access by role scope', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $salesDepartment = Department::factory()->create(['rop_id' => $salesManager->id]);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $salesDepartment->users()->attach($manager);

    $colleague = User::factory()->create();
    $colleague->assignRole(AccessControl::MANAGER);
    $salesDepartment->users()->attach($colleague);

    $otherDepartment = Department::factory()->create();
    $assignedChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'department_id' => $salesDepartment->id,
    ]);
    $colleagueChat = JivoChat::factory()->create([
        'assigned_user_id' => $colleague->id,
        'department_id' => $salesDepartment->id,
    ]);
    $otherDepartmentChat = JivoChat::factory()->create([
        'assigned_user_id' => $colleague->id,
        'department_id' => $otherDepartment->id,
    ]);

    $this->actingAs($manager)
        ->getJson('/api/v1/chats')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $assignedChat->id);

    $this->getJson("/api/v1/chats/{$colleagueChat->id}/messages")
        ->assertNotFound();

    $this->actingAs($salesManager)
        ->getJson('/api/v1/chats')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonMissing(['id' => $otherDepartmentChat->id]);

    $this->getJson("/api/v1/chats/{$otherDepartmentChat->id}/messages")
        ->assertNotFound();

    $this->actingAs($administrator)
        ->getJson('/api/v1/chats')
        ->assertOk()
        ->assertJsonCount(3, 'data');

    $this->getJson("/api/v1/chats/{$otherDepartmentChat->id}/messages")
        ->assertOk();
});

it('allows administrators to manage roles, permissions, and user assignments', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $manager = User::factory()->create();
    $this->actingAs($administrator);

    $this->get(route('access.roles.index'))
        ->assertOk()
        ->assertSee('Роли и права доступа');

    expect($administrator->fresh()->getAllPermissions())->toHaveCount(count(AccessControl::PERMISSIONS));

    $ownChatPermission = Permission::findByName('chats.view.own', 'web');
    $roleResponse = $this->postJson(route('access.roles.store'), [
        'name' => 'Старший менеджер',
        'permissions' => [$ownChatPermission->id],
    ]);

    $roleResponse->assertCreated();
    $role = Role::findByName('Старший менеджер', 'web');
    $this->assertDatabaseHas('role_has_permissions', [
        'role_id' => $role->id,
        'permission_id' => $ownChatPermission->id,
    ]);

    $this->putJson(route('access.users.role', $manager), [
        'role_id' => $role->id,
    ])->assertOk();
    expect($manager->fresh()->hasRole($role))->toBeTrue();

    $newPermission = $this->postJson(route('access.permissions.store'), [
        'name' => 'reports.export',
    ])->assertCreated();

    $permissionId = $newPermission->json('id');
    expect($administrator->fresh()->can('reports.export'))->toBeTrue();
    $rolePermissions = [$ownChatPermission->id, $permissionId];
    $this->patchJson(route('access.roles.update', $role), [
        'name' => 'Старший менеджер',
        'permissions' => $rolePermissions,
    ])->assertOk();

    $this->assertDatabaseHas('role_has_permissions', [
        'role_id' => $role->id,
        'permission_id' => $permissionId,
    ]);

    $this->deleteJson(route('access.permissions.destroy', $permissionId))
        ->assertOk();
    $this->deleteJson(route('access.roles.destroy', $role))
        ->assertUnprocessable();
});

it('provides separate role, permission, and employee pages and data endpoints', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $role = Role::findByName(AccessControl::MANAGER, 'web');
    $this->actingAs($administrator);

    $this->get(route('access.roles.index'))
        ->assertViewIs('access.roles')
        ->assertSee('access-roles-app');
    $this->get(route('access.roles.create'))
        ->assertViewIs('access.role-create')
        ->assertSee('access-role-create-app');
    $this->get(route('access.roles.edit', $role))
        ->assertViewIs('access.role-edit')
        ->assertSee('access-role-edit-app')
        ->assertSee('data-role-id="'.$role->id.'"', false);
    $this->get(route('access.permissions.index'))
        ->assertViewIs('access.permissions')
        ->assertSee('access-permissions-app');
    $this->get(route('access.users.index'))
        ->assertViewIs('access.users')
        ->assertSee('access-users-app');

    $this->getJson(route('access.roles.data'))
        ->assertOk()
        ->assertJsonStructure(['roles' => [['id', 'name', 'permission_count', 'is_system']]]);
    $this->getJson(route('access.roles.show', $role))
        ->assertOk()
        ->assertJsonStructure([
            'role' => ['id', 'name', 'permission_ids'],
            'permissions' => [['id', 'name', 'description', 'is_system']],
        ]);
    $this->getJson(route('access.permissions.data'))
        ->assertOk()
        ->assertJsonStructure(['permissions' => [['id', 'name', 'description', 'is_system']]]);
    $this->getJson(route('access.users.data'))
        ->assertOk()
        ->assertJsonStructure([
            'roles' => [['id', 'name']],
            'users' => [['id', 'name', 'email', 'role_id', 'role_name']],
        ]);
});

it('denies the role management screen to users without access.manage', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($manager)
        ->get(route('access.roles.index'))
        ->assertForbidden();

    $this->get(route('access.roles.create'))->assertForbidden();
    $this->get(route('access.permissions.index'))->assertForbidden();
    $this->get(route('access.users.index'))->assertForbidden();
    $this->getJson(route('access.roles.data'))->assertForbidden();
    $this->getJson(route('access.permissions.data'))->assertForbidden();
    $this->getJson(route('access.users.data'))->assertForbidden();
});

it('protects the administrator role and its access permission', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $role = Role::findByName(AccessControl::ADMINISTRATOR, 'web');
    $permission = Permission::findByName('access.manage', 'web');

    $this->actingAs($administrator)
        ->patchJson(route('access.roles.update', $role), [
            'name' => 'Обычная роль',
            'permissions' => [$permission->id],
        ])
        ->assertUnprocessable();

    $this->deleteJson(route('access.roles.destroy', $role))
        ->assertUnprocessable();
    $this->deleteJson(route('access.permissions.destroy', $permission))
        ->assertUnprocessable();

    $this->deleteJson(route(
        'access.permissions.destroy',
        Permission::findByName('chats.view.all', 'web'),
    ))->assertUnprocessable();
});
