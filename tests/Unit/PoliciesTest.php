<?php

use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use App\Policies\ChatPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\SettingsPolicy;
use App\Policies\StatisticsPolicy;
use App\Policies\UserPolicy;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('applies chat visibility policies to each role', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);

    $ownChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'department_id' => $department->id,
    ]);
    $colleagueChat = JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'department_id' => $department->id,
    ]);
    $unassignedChat = JivoChat::factory()->create();

    $policy = new ChatPolicy;

    expect($policy->view($manager, $ownChat))->toBeTrue()
        ->and($policy->accept($manager, $ownChat))->toBeTrue()
        ->and($policy->accept($otherManager, $ownChat)->denied())->toBeTrue()
        ->and($policy->view($manager, $colleagueChat)->denied())->toBeTrue()
        ->and($policy->view($salesManager, $colleagueChat))->toBeTrue()
        ->and($policy->view($administrator, $unassignedChat))->toBeTrue()
        ->and($policy->scopeFor($manager, JivoChat::query())->pluck('id')->all())
        ->toBe([$ownChat->id])
        ->and($policy->scopeFor($salesManager, JivoChat::query())->count())->toBe(2)
        ->and($policy->scopeFor($administrator, JivoChat::query())->count())->toBe(3);
});

it('limits user and department policies to assigned departments', function (): void {
    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $otherDepartment = Department::factory()->create();

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $department->users()->attach($manager);

    $otherUser = User::factory()->create();
    $otherDepartment->users()->attach($otherUser);

    $userPolicy = new UserPolicy;
    $departmentPolicy = new DepartmentPolicy;

    expect($userPolicy->view($manager, $manager))->toBeTrue()
        ->and($userPolicy->view($salesManager, $manager))->toBeTrue()
        ->and($userPolicy->view($salesManager, $otherUser))->toBeFalse()
        ->and($departmentPolicy->view($salesManager, $department))->toBeTrue()
        ->and($departmentPolicy->view($salesManager, $otherDepartment))->toBeFalse()
        ->and($departmentPolicy->view($manager, $department))->toBeFalse();
});

it('applies settings audit and statistics policies by permission scope', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $otherDepartment = Department::factory()->create();

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $settingsPolicy = new SettingsPolicy;
    $auditLogPolicy = new AuditLogPolicy;
    $statisticsPolicy = new StatisticsPolicy;

    expect($settingsPolicy->view($salesManager))->toBeTrue()
        ->and($settingsPolicy->update($salesManager))->toBeTrue()
        ->and($settingsPolicy->view($manager))->toBeFalse()
        ->and($settingsPolicy->update($administrator))->toBeTrue()
        ->and($auditLogPolicy->viewAny($manager))->toBeTrue()
        ->and($auditLogPolicy->view($manager, $manager->id, null))->toBeTrue()
        ->and($auditLogPolicy->view($manager, $salesManager->id, null))->toBeFalse()
        ->and($auditLogPolicy->view($salesManager, $manager->id, $department->id))->toBeTrue()
        ->and($auditLogPolicy->view($salesManager, $manager->id, $otherDepartment->id))->toBeFalse()
        ->and($statisticsPolicy->view($administrator, null, null))->toBeTrue()
        ->and($statisticsPolicy->view($manager, $manager->id, null))->toBeTrue()
        ->and($statisticsPolicy->view($manager, $salesManager->id, null))->toBeFalse();
});
