<?php

use App\Enums\UserStatus;
use App\Events\JivoChatListUpdated;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\User;
use App\Services\Distribution\DistributionRuleEngine;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('schedules the initial acceptance timeout from department settings', function (): void {
    $this->travelTo('2026-10-20 00:00:00');

    $department = Department::factory()->create([
        'acceptance_timeout_seconds' => 75,
    ]);
    $manager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach($manager);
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

    $assignedManager = app(DistributionRuleEngine::class)->apply($chat, 'Входящее сообщение');

    expect($assignedManager?->id)->toBe($manager->id)
        ->and($chat->fresh()->assigned_user_id)->toBe($manager->id);

    Queue::assertPushed(
        EscalateUnacceptedJivoChat::class,
        fn (EscalateUnacceptedJivoChat $job): bool => $job->chatId === $chat->id
            && $job->assignedUserId === $manager->id
            && $job->delay->toDateTimeString() === '2026-10-20 00:01:15',
    );
});

it('reassigns an unaccepted chat and starts the next timeout for its department', function (): void {
    $this->travelTo('2026-10-20 00:00:00');

    $department = Department::factory()->create([
        'acceptance_timeout_seconds' => 45,
        'manager_search_retries' => 2,
    ]);
    $firstManager = User::factory()->create(['status' => UserStatus::Available]);
    $nextManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$firstManager->id, $nextManager->id]);
    $assignmentToken = Str::uuid()->toString();
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $firstManager->id,
        'status' => 'active',
        'meta' => [
            'assignment_token' => $assignmentToken,
            'escalation_retries' => 0,
            'assignment_user_ids' => [$firstManager->id],
        ],
    ]);

    Queue::fake([EscalateUnacceptedJivoChat::class]);
    Event::fake([JivoChatListUpdated::class]);

    (new EscalateUnacceptedJivoChat($chat->id, $firstManager->id, $assignmentToken))
        ->handle(app(DistributionRuleEngine::class));

    $chat->refresh();

    expect($chat->assigned_user_id)->toBe($nextManager->id)
        ->and($chat->status)->toBe('active')
        ->and($chat->meta['escalation_retries'])->toBe(1)
        ->and($chat->meta['assignment_user_ids'])->toBe([$firstManager->id, $nextManager->id])
        ->and($chat->meta['assignment_token'])->not->toBe($assignmentToken);

    Queue::assertPushed(
        EscalateUnacceptedJivoChat::class,
        fn (EscalateUnacceptedJivoChat $job): bool => $job->chatId === $chat->id
            && $job->assignedUserId === $nextManager->id
            && $job->delay->toDateTimeString() === '2026-10-20 00:00:45',
    );
    Event::assertDispatched(
        JivoChatListUpdated::class,
        fn (JivoChatListUpdated $event): bool => $event->chatId === $chat->id,
    );
});

it('unassigns the chat after the configured number of repeated searches', function (): void {
    $department = Department::factory()->create([
        'manager_search_retries' => 1,
    ]);
    $firstManager = User::factory()->create(['status' => UserStatus::Available]);
    $lastManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$firstManager->id, $lastManager->id]);
    $assignmentToken = Str::uuid()->toString();
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $lastManager->id,
        'status' => 'active',
        'meta' => [
            'assignment_token' => $assignmentToken,
            'escalation_retries' => 1,
            'assignment_user_ids' => [$firstManager->id, $lastManager->id],
        ],
    ]);

    Queue::fake([EscalateUnacceptedJivoChat::class]);

    (new EscalateUnacceptedJivoChat($chat->id, $lastManager->id, $assignmentToken))
        ->handle(app(DistributionRuleEngine::class));

    expect($chat->fresh()->assigned_user_id)->toBeNull()
        ->and($chat->fresh()->status)->toBe('offline')
        ->and($chat->fresh()->meta['escalation_retries'])->toBe(1);

    Queue::assertNotPushed(EscalateUnacceptedJivoChat::class);
});

it('does not reassign a chat that was accepted before its timeout', function (): void {
    $department = Department::factory()->create();
    $manager = User::factory()->create(['status' => UserStatus::Available]);
    $anotherManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$manager->id, $anotherManager->id]);
    $assignmentToken = Str::uuid()->toString();
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
        'meta' => [
            'assignment_token' => $assignmentToken,
            'escalation_retries' => 0,
            'assignment_user_ids' => [$manager->id],
        ],
    ]);

    Queue::fake([EscalateUnacceptedJivoChat::class]);

    (new EscalateUnacceptedJivoChat($chat->id, $manager->id, $assignmentToken))
        ->handle(app(DistributionRuleEngine::class));

    expect($chat->fresh()->assigned_user_id)->toBe($manager->id)
        ->and($chat->fresh()->status)->toBe('accepted');

    Queue::assertNotPushed(EscalateUnacceptedJivoChat::class);
});
