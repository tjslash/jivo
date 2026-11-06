<?php

use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

it('creates, updates, and deletes a distribution rule', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $department = Department::factory()->create();
    $employee = User::factory()->create();
    $department->users()->attach($employee);

    $payload = [
        'name' => 'Канал Авито',
        'department_id' => null,
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
            ],
        ],
        'actions' => [
            'department_id' => $department->id,
            'user_id' => $employee->id,
        ],
        'is_active' => true,
        'priority' => 1,
    ];

    $this->actingAs($administrator)
        ->get(route('settings.distribution-rules.index'))
        ->assertOk()
        ->assertViewIs('settings.distribution-rules')
        ->assertSee('distribution-rules-app');

    $this->getJson(route('settings.distribution-rules.data'))
        ->assertOk()
        ->assertJsonStructure([
            'rules',
            'departments' => [['id', 'name']],
            'employees' => [['id', 'name', 'department_id']],
            'can_manage_all',
        ]);

    $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('rule.name', 'Канал Авито');

    $rule = DistributionRule::query()->firstOrFail();

    expect($rule->conditions['match'])->toBe('all')
        ->and($rule->actions['department_id'])->toBe($department->id)
        ->and($rule->actions['user_id'])->toBe($employee->id);

    $this->patchJson(route('settings.distribution-rules.update', $rule), [
        ...$payload,
        'name' => 'Канал Авито и ремонт',
        'priority' => 4,
    ])->assertOk();

    expect($rule->fresh()->name)->toBe('Канал Авито и ремонт')
        ->and($rule->fresh()->priority)->toBe(4);

    $this->deleteJson(route('settings.distribution-rules.destroy', $rule))
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    $this->assertDatabaseMissing('distribution_rules', ['id' => $rule->id]);
});

it('rejects invalid conditions before saving a rule', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $department = Department::factory()->create();

    $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.store'), [
            'name' => 'Некорректное правило',
            'department_id' => null,
            'conditions' => [
                'match' => 'all',
                'items' => [
                    ['field' => 'employee_rating', 'operator' => 'equals', 'value' => '6'],
                ],
            ],
            'actions' => [
                'department_id' => $department->id,
                'user_id' => null,
            ],
            'is_active' => true,
            'priority' => 1,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('conditions');

    $this->assertDatabaseCount('distribution_rules', 0);
});

it('prevents department managers from routing chats outside their department', function (): void {
    $this->seed(AccessControlSeeder::class);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $ownDepartment = Department::factory()->for($salesManager, 'rop')->create();
    $foreignDepartment = Department::factory()->create();
    $foreignEmployee = User::factory()->create();
    $foreignDepartment->users()->attach($foreignEmployee);

    $this->actingAs($salesManager)
        ->postJson(route('settings.distribution-rules.store'), [
            'name' => 'Чужой отдел',
            'department_id' => $ownDepartment->id,
            'conditions' => [
                'match' => 'all',
                'items' => [
                    ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ],
            ],
            'actions' => [
                'department_id' => $foreignDepartment->id,
                'user_id' => $foreignEmployee->id,
            ],
            'is_active' => true,
            'priority' => 1,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('distribution_rules', 0);
});

it('allows administrators to create a rule with assignment to any department', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.store'), [
            'name' => 'Глобальный автоподбор',
            'department_id' => null,
            'conditions' => [
                'match' => 'all',
                'items' => [
                    ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ],
            ],
            'actions' => [
                'department_id' => null,
                'user_id' => null,
            ],
            'is_active' => true,
            'priority' => 3,
        ])
        ->assertCreated()
        ->assertJsonPath('rule.actions.department_id', null);

    $rule = DistributionRule::query()->firstOrFail();

    expect($rule->actions['department_id'])->toBeNull()
        ->and($rule->actions['user_id'])->toBeNull();
});

it('prevents department managers from routing chats to any department without explicit target', function (): void {
    $this->seed(AccessControlSeeder::class);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $ownDepartment = Department::factory()->for($salesManager, 'rop')->create();

    $this->actingAs($salesManager)
        ->postJson(route('settings.distribution-rules.store'), [
            'name' => 'Общий автоподбор',
            'department_id' => $ownDepartment->id,
            'conditions' => [
                'match' => 'all',
                'items' => [
                    ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ],
            ],
            'actions' => [
                'department_id' => null,
                'user_id' => null,
            ],
            'is_active' => true,
            'priority' => 5,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('distribution_rules', 0);
});

it('requires authentication to view distribution rules', function (): void {
    $this->get(route('settings.distribution-rules.index'))
        ->assertRedirect('/');
});
