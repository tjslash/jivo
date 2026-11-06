<?php

use App\Enums\JivoRating;
use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Enums\UserStatus;
use App\Events\JivoChatListUpdated;
use App\Events\JivoMessageCreated;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\Jivo\EmailNotification;
use App\Services\Distribution\DistributionRuleEngine;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('applies the first matching rule by priority and evaluates chat and employee data', function (): void {
    Bus::fake([PersistAuditLog::class]);
    Event::fake([JivoChatListUpdated::class, JivoMessageCreated::class]);
    Queue::fake([EscalateUnacceptedJivoChat::class]);

    $priorityDepartment = Department::factory()->create();
    $fallbackDepartment = Department::factory()->create();

    $qualifiedEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $employeeWithoutRating = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $fallbackEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);

    $priorityDepartment->users()->attach([$qualifiedEmployee->id, $employeeWithoutRating->id]);
    $fallbackDepartment->users()->attach($fallbackEmployee);

    $ratedChat = JivoChat::factory()->create([
        'assigned_user_id' => $qualifiedEmployee->id,
        'department_id' => $priorityDepartment->id,
        'status' => 'closed',
    ]);
    JivoChatRating::factory()->for($ratedChat, 'chat')->create([
        'rating' => JivoRating::Good,
    ]);

    JivoChat::factory()->create([
        'assigned_user_id' => $qualifiedEmployee->id,
        'department_id' => $priorityDepartment->id,
        'status' => 'active',
    ]);

    $rule = DistributionRule::factory()->create([
        'name' => 'Основное правило',
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
                ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
                ['field' => 'region', 'operator' => 'equals', 'value' => 'Московская область'],
                ['field' => 'employee_load', 'operator' => 'equals', 'value' => '1'],
                ['field' => 'employee_status', 'operator' => 'equals', 'value' => 'available'],
                ['field' => 'employee_rating', 'operator' => 'equals', 'value' => '5'],
                ['field' => 'department', 'operator' => 'equals', 'value' => (string) $priorityDepartment->id],
            ],
        ],
        'actions' => [
            'department_id' => $priorityDepartment->id,
            'user_id' => null,
        ],
        'priority' => 1,
        'is_active' => true,
    ]);

    DistributionRule::factory()->create([
        'name' => 'Резервное правило',
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => 'contains', 'value' => 'avito'],
            ],
        ],
        'actions' => [
            'department_id' => $fallbackDepartment->id,
            'user_id' => $fallbackEmployee->id,
        ],
        'priority' => 2,
        'is_active' => true,
    ]);

    app(JivoChatProcessor::class)->handle([
        'chat_id' => '90210',
        'channel_type' => 'avito',
        'sender' => [
            'id' => 'client-90210',
            'name' => 'Клиент',
            'city' => 'Москва',
            'region' => 'Московская область',
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Нужен ремонт двигателя',
        ],
    ], 'public-channel');

    $chat = JivoChat::query()->where('jivo_chat_id', 90210)->firstOrFail();

    expect($chat->department_id)->toBe($priorityDepartment->id)
        ->and($chat->assigned_user_id)->toBe($qualifiedEmployee->id)
        ->and($chat->channel_type)->toBe('avito')
        ->and($chat->client->meta['region'])->toBe('Московская область');

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.assignment_selected'
            && $job->entityId === $chat->id
            && $job->departmentId === $priorityDepartment->id
            && $job->payload['source'] === 'distribution_rule'
            && $job->payload['distribution_rule_id'] === $rule->id
            && $job->payload['selected_user_id'] === $qualifiedEmployee->id
            && $job->payload['candidate_count'] === 1,
    );
});

it('logs when no distribution rule can assign a new chat', function (): void {
    Bus::fake([PersistAuditLog::class]);
    $chat = JivoChat::factory()->create(['status' => 'active']);

    $assignedManager = app(DistributionRuleEngine::class)->apply($chat, 'Нужна консультация');

    expect($assignedManager)->toBeNull()
        ->and($chat->fresh()->assigned_user_id)->toBeNull();

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.assignment_not_found'
            && $job->entityId === $chat->id
            && $job->payload['source'] === 'distribution_rule'
            && $job->payload['reason'] === 'no_matching_rule_or_available_employee',
    );
});

it('skips an unavailable employee and continues to the next matching rule', function (): void {
    Event::fake([JivoChatListUpdated::class, JivoMessageCreated::class]);
    Queue::fake([EscalateUnacceptedJivoChat::class]);

    $unavailableDepartment = Department::factory()->create();
    $availableDepartment = Department::factory()->create();
    $unavailableEmployee = User::factory()->create([
        'status' => UserStatus::Vacation,
    ]);
    $availableEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $unavailableDepartment->users()->attach($unavailableEmployee);
    $availableDepartment->users()->attach($availableEmployee);

    foreach ([
        [
            'priority' => 1,
            'department' => $unavailableDepartment,
            'employee' => $unavailableEmployee,
        ],
        [
            'priority' => 2,
            'department' => $availableDepartment,
            'employee' => $availableEmployee,
        ],
    ] as $ruleData) {
        DistributionRule::factory()->create([
            'conditions' => [
                'match' => 'all',
                'items' => [
                    ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
                ],
            ],
            'actions' => [
                'department_id' => $ruleData['department']->id,
                'user_id' => $ruleData['employee']->id,
            ],
            'priority' => $ruleData['priority'],
            'is_active' => true,
        ]);
    }

    app(JivoChatProcessor::class)->handle([
        'chat_id' => '90211',
        'channel_type' => 'avito',
        'sender' => ['id' => 'client-90211'],
        'message' => ['type' => 'TEXT', 'text' => 'Вопрос по детали'],
    ], 'public-channel');

    $chat = JivoChat::query()->where('jivo_chat_id', 90211)->firstOrFail();

    expect($chat->department_id)->toBe($availableDepartment->id)
        ->and($chat->assigned_user_id)->toBe($availableEmployee->id);
});

it('assigns chats to the best available employee across all departments when target department is not specified', function (): void {
    Queue::fake([EscalateUnacceptedJivoChat::class]);

    $firstDepartment = Department::factory()->create();
    $secondDepartment = Department::factory()->create();
    $thirdDepartment = Department::factory()->create();

    $multiDepartmentEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $loadedEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);

    $firstDepartment->users()->attach($multiDepartmentEmployee);
    $thirdDepartment->users()->attach($multiDepartmentEmployee);
    $secondDepartment->users()->attach($loadedEmployee);

    JivoChat::factory()->create([
        'assigned_user_id' => $loadedEmployee->id,
        'department_id' => $secondDepartment->id,
        'status' => 'active',
    ]);

    DistributionRule::factory()->create([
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
        'priority' => 1,
        'is_active' => true,
    ]);

    $chat = JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
    ]);

    $assignee = app(DistributionRuleEngine::class)->apply($chat, 'Вопрос по доставке');

    expect($assignee?->id)->toBe($multiDepartmentEmployee->id)
        ->and($chat->fresh()->assigned_user_id)->toBe($multiDepartmentEmployee->id)
        ->and($chat->fresh()->department_id)->toBe(min($firstDepartment->id, $thirdDepartment->id));
});

it('marks the new-chat notification for queued after-commit delivery', function (): void {
    $department = Department::factory()->create();
    $manager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach($manager);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Email,
        'address' => 'manager@example.com',
    ]);
    DistributionRule::factory()->create([
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
            ],
        ],
        'actions' => ['department_id' => $department->id, 'user_id' => null],
        'is_active' => true,
        'priority' => 1,
    ]);
    $chat = JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
    ]);
    Queue::fake([EscalateUnacceptedJivoChat::class]);
    Notification::fake();

    $assignedManager = app(DistributionRuleEngine::class)->apply($chat, 'Входящее сообщение');

    expect($assignedManager?->id)->toBe($manager->id);

    Notification::assertSentTo(
        $manager,
        EmailNotification::class,
        fn (EmailNotification $notification): bool => $notification instanceof ShouldQueue
            && $notification->afterCommit === true
            && $notification->templateSubject === NotificationTemplateSubject::NewChat,
    );
});
