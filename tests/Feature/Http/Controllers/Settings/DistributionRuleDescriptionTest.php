<?php

use App\Ai\Agents\DistributionRuleDescription;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Laravel\Ai\Prompts\AgentPrompt;

it('builds a rule draft from natural language and persists it only after confirmation', function (): void {
    $this->seed(AccessControlSeeder::class);
    config(['ai.default' => 'openai', 'ai.providers.openai.key' => 'test-key']);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $department = Department::factory()->create(['name' => 'Отдел ремонта']);

    DistributionRuleDescription::fake([[
        'name' => 'Москва — ремонт',
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
                ['field' => 'employee_status', 'operator' => 'not_equals', 'value' => 'vacation'],
            ],
        ],
        'actions' => ['department_id' => $department->id, 'user_id' => null],
        'priority' => 1,
        'explanation' => 'Направить обращения из Москвы о ремонте в отдел ремонта.',
    ]])->preventStrayPrompts();

    $description = 'Если клиент из Москвы и пишет по поводу ремонта — направлять в отдел ремонта, кроме случаев, когда менеджер в отпуске';

    $response = $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.describe'), [
            'description' => $description,
            'department_id' => null,
        ])
        ->assertOk()
        ->assertJsonPath('source', 'ai')
        ->assertJsonPath('draft.name', 'Москва — ремонт')
        ->assertJsonPath('draft.conditions.items.0.value', 'Москва')
        ->assertJsonPath('draft.actions.department_id', $department->id)
        ->assertJsonPath('draft.ai_description', $description);

    $this->assertDatabaseCount('distribution_rules', 0);

    DistributionRuleDescription::assertPrompted(
        fn (AgentPrompt $prompt): bool => $prompt->contains($description)
            && $prompt->contains('Отдел ремонта'),
    );

    $draft = $response->json('draft');
    $this->postJson(route('settings.distribution-rules.store'), [
        'name' => $draft['name'],
        'department_id' => $draft['department_id'],
        'conditions' => $draft['conditions'],
        'actions' => $draft['actions'],
        'ai_description' => $draft['ai_description'],
        'is_active' => $draft['is_active'],
        'priority' => $draft['priority'],
    ])->assertCreated();

    $rule = DistributionRule::query()->firstOrFail();

    expect($rule->ai_description)->toBe($description)
        ->and($rule->conditions['items'])->toHaveCount(3)
        ->and($rule->actions['department_id'])->toBe($department->id);
});

it('validates descriptions and denies users without rule-management permission', function (): void {
    $this->seed(AccessControlSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($manager)
        ->postJson(route('settings.distribution-rules.describe'), [
            'description' => '',
            'department_id' => null,
        ])
        ->assertForbidden();

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.describe'), [
            'description' => '',
            'department_id' => null,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('description');

    $this->assertDatabaseCount('distribution_rules', 0);
});

it('returns a clearly marked fallback draft when the AI provider is not configured', function (): void {
    $this->seed(AccessControlSeeder::class);
    config(['ai.providers.openai.key' => null]);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $department = Department::factory()->create(['name' => 'Отдел ремонта']);

    $this->actingAs($administrator)
        ->postJson(route('settings.distribution-rules.describe'), [
            'description' => 'Если клиент из Москвы и пишет по поводу ремонта — направлять в отдел ремонта, кроме случаев, когда менеджер в отпуске',
            'department_id' => null,
        ])
        ->assertOk()
        ->assertJsonPath('source', 'fallback')
        ->assertJsonPath('draft.actions.department_id', $department->id)
        ->assertJsonPath('draft.conditions.items.2.value', 'vacation')
        ->assertJsonPath('draft.ai_description', 'Если клиент из Москвы и пишет по поводу ремонта — направлять в отдел ремонта, кроме случаев, когда менеджер в отпуске');

    $this->assertDatabaseCount('distribution_rules', 0);
});
