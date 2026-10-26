<?php

use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('lets an administrator create, update, and delete a department', function (): void {
    $administrator = userWithRole(AccessControl::ADMINISTRATOR);
    $rop = User::factory()->create();
    $employee = User::factory()->create();

    $this->actingAs($administrator)
        ->get(route('settings.departments.index'))
        ->assertOk()
        ->assertViewIs('settings.departments')
        ->assertSee('departments-app');

    $this->postJson(route('settings.departments.store'), [
        'name' => 'Отдел продаж',
        'slug' => '',
        'rop_id' => $rop->id,
        'user_ids' => [$employee->id],
        'acceptance_timeout_seconds' => 75,
        'manager_search_retries' => 3,
    ])->assertCreated()->assertJsonPath('department.slug', 'otdel-prodaz');
    $this->assertSame(75, $this->getJson(route('settings.departments.data'))
        ->assertOk()
        ->json('departments.0.acceptance_timeout_seconds'));

    $department = Department::query()->firstOrFail();

    expect($department->rop_id)->toBe($rop->id)
        ->and($department->acceptance_timeout_seconds)->toBe(75)
        ->and($department->manager_search_retries)->toBe(3)
        ->and($department->users->modelKeys())->toBe([$employee->id]);

    $this->patchJson(route('settings.departments.update', $department), [
        'name' => 'Продажи',
        'slug' => 'sales',
        'rop_id' => null,
        'user_ids' => [],
        'acceptance_timeout_seconds' => 90,
        'manager_search_retries' => 0,
    ])->assertOk();

    expect($department->fresh()->name)->toBe('Продажи')
        ->and($department->fresh()->rop_id)->toBeNull()
        ->and($department->fresh()->acceptance_timeout_seconds)->toBe(90)
        ->and($department->fresh()->manager_search_retries)->toBe(0)
        ->and($department->users()->count())->toBe(0);

    $this->deleteJson(route('settings.departments.destroy', $department))->assertOk();

    $this->assertSoftDeleted($department);
});

it('rejects invalid escalation settings for a department', function (): void {
    $administrator = userWithRole(AccessControl::ADMINISTRATOR);
    $department = Department::factory()->create();

    $this->actingAs($administrator)
        ->patchJson(route('settings.departments.update', $department), [
            'name' => $department->name,
            'slug' => $department->slug,
            'acceptance_timeout_seconds' => 0,
            'manager_search_retries' => 21,
        ])
        ->assertJsonValidationErrors([
            'acceptance_timeout_seconds',
            'manager_search_retries',
        ]);

    expect($department->fresh()->acceptance_timeout_seconds)->toBe(30)
        ->and($department->fresh()->manager_search_retries)->toBe(2);
});

it('rejects a duplicate slug and a missing name', function (): void {
    $administrator = userWithRole(AccessControl::ADMINISTRATOR);
    Department::factory()->create(['slug' => 'sales']);

    $this->actingAs($administrator)
        ->postJson(route('settings.departments.store'), ['name' => 'Новый', 'slug' => 'sales'])
        ->assertJsonValidationErrors('slug');

    $this->postJson(route('settings.departments.store'), ['name' => ''])
        ->assertJsonValidationErrors('name');
});

it('refuses to delete a department that has employees or rules', function (): void {
    $administrator = userWithRole(AccessControl::ADMINISTRATOR);
    $withEmployee = Department::factory()->create();
    $withEmployee->users()->attach(User::factory()->create());
    $withRule = Department::factory()->create();
    DistributionRule::query()->create([
        'name' => 'Правило',
        'department_id' => null,
        'conditions' => ['match' => 'all', 'items' => []],
        'actions' => ['department_id' => $withRule->id, 'user_id' => null],
        'is_active' => true,
        'priority' => 1,
    ]);

    $this->actingAs($administrator)
        ->deleteJson(route('settings.departments.destroy', $withEmployee))
        ->assertUnprocessable();
    $this->deleteJson(route('settings.departments.destroy', $withRule))
        ->assertUnprocessable();

    $this->assertNotSoftDeleted($withEmployee);
    $this->assertNotSoftDeleted($withRule);
});

it('limits a sales manager to their own department', function (): void {
    $rop = userWithRole(AccessControl::SALES_MANAGER);
    $own = Department::factory()->create(['rop_id' => $rop->id]);
    $foreign = Department::factory()->create();
    $newRop = User::factory()->create();

    $this->actingAs($rop)
        ->getJson(route('settings.departments.data'))
        ->assertOk()
        ->assertJsonCount(1, 'departments')
        ->assertJsonPath('departments.0.id', $own->id)
        ->assertJsonPath('can_create', false);

    $this->patchJson(route('settings.departments.update', $own), [
        'name' => 'Новое имя',
        'slug' => $own->slug,
        'rop_id' => $newRop->id,
    ])->assertOk();

    expect($own->fresh()->name)->toBe('Новое имя')
        ->and($own->fresh()->rop_id)->toBe($rop->id);

    $this->patchJson(route('settings.departments.update', $foreign), ['name' => 'X', 'slug' => 'x'])
        ->assertForbidden();
    $this->postJson(route('settings.departments.store'), ['name' => 'X'])->assertForbidden();
    $this->deleteJson(route('settings.departments.destroy', $own))->assertForbidden();
});

it('denies access to managers and guests', function (): void {
    $this->get(route('settings.departments.index'))->assertRedirect();

    $this->actingAs(userWithRole(AccessControl::MANAGER))
        ->getJson(route('settings.departments.data'))
        ->assertForbidden();
});
