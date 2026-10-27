<?php

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('redirects guests and forbids users without journal permissions', function (): void {
    $this->get(route('audit-logs.index'))->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('audit-logs.index'))
        ->assertForbidden();
});

it('limits journal records to the role scope', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $department->users()->attach($manager);

    $colleague = User::factory()->create();
    $colleague->assignRole(AccessControl::MANAGER);
    $department->users()->attach($colleague);

    $otherDepartment = Department::factory()->create();

    AuditLog::factory()->create([
        'user_id' => $manager->id,
        'department_id' => $department->id,
        'action' => 'scope.manager_own',
    ]);
    AuditLog::factory()->create([
        'user_id' => $colleague->id,
        'department_id' => $department->id,
        'action' => 'scope.department',
    ]);
    AuditLog::factory()->create([
        'user_id' => $colleague->id,
        'department_id' => $otherDepartment->id,
        'action' => 'scope.other_department',
    ]);
    AuditLog::factory()->create([
        'user_id' => null,
        'department_id' => $department->id,
        'action' => 'scope.system_department',
    ]);

    $this->actingAs($manager)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('scope.manager_own')
        ->assertDontSee('scope.department')
        ->assertDontSee('scope.system_department')
        ->assertDontSee('scope.other_department');

    $this->actingAs($salesManager)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('scope.manager_own')
        ->assertSee('scope.department')
        ->assertSee('scope.system_department')
        ->assertDontSee('scope.other_department');

    $this->actingAs($administrator)
        ->get(route('audit-logs.index'))
        ->assertOk()
        ->assertSee('scope.manager_own')
        ->assertSee('scope.department')
        ->assertSee('scope.system_department')
        ->assertSee('scope.other_department');
});

it('filters journal rows by time, employee, department, action, IP, object, and payload', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $employee = User::factory()->create(['name' => 'Иванов Иван']);
    $department = Department::factory()->create(['name' => 'Продажи']);

    AuditLog::factory()->create([
        'user_id' => $employee->id,
        'department_id' => $department->id,
        'action' => 'chat.accepted',
        'entity_type' => JivoChat::class,
        'entity_id' => 314,
        'payload' => [
            'ip_address' => '10.1.2.3',
            'client_id' => 42,
            'reason' => 'VIP клиент',
        ],
        'created_at' => '2026-10-10 10:15:00',
    ]);
    AuditLog::factory()->create([
        'user_id' => $employee->id,
        'department_id' => $department->id,
        'action' => 'chat.closed',
        'entity_type' => JivoChat::class,
        'entity_id' => 314,
        'payload' => ['ip_address' => '10.1.2.30', 'reason' => 'обычное обращение'],
        'created_at' => '2026-10-10 09:59:00',
    ]);

    $this->actingAs($administrator)
        ->get(route('audit-logs.index', [
            'from' => '2026-10-10T10:00',
            'to' => '2026-10-10T10:30',
            'user_id' => $employee->id,
            'department_id' => $department->id,
            'action' => 'chat.accepted',
            'ip_address' => '10.1.2',
            'entity_type' => JivoChat::class,
            'entity_id' => 314,
            'search' => 'VIP клиент',
        ]))
        ->assertOk()
        ->assertSee('chat.accepted')
        ->assertSee('10.1.2.3')
        ->assertSee('VIP клиент')
        ->assertSee('Иванов Иван')
        ->assertSee('Продажи')
        ->assertDontSee('10.1.2.30');
});
