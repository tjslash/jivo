<?php

use App\Enums\JivoMessageDirection;
use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Enums\UserStatus;
use App\Events\JivoChatListUpdated;
use App\Events\JivoMessageCreated;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Jobs\PersistAuditLog;
use App\Jobs\ProcessBotConversation;
use App\Logging\AuditLogger;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\Jivo\SmsNotification;
use App\Notifications\Jivo\TelegramNotification;
use App\Services\Distribution\DistributionRuleEngine;
use App\Services\Jivo\JivoSystemMessageService;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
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
    Event::fake([JivoMessageCreated::class]);

    $assignedManager = app(DistributionRuleEngine::class)->apply($chat, 'Входящее сообщение');

    expect($assignedManager?->id)->toBe($manager->id)
        ->and($chat->fresh()->assigned_user_id)->toBe($manager->id);

    $systemMessage = $chat->messages()->firstOrFail();

    expect($systemMessage->direction)->toBe(JivoMessageDirection::System)
        ->and($systemMessage->text)->toBe('Системой назначен сотрудник '.$manager->name);

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($systemMessage),
    );

    Queue::assertPushed(
        EscalateUnacceptedJivoChat::class,
        fn (EscalateUnacceptedJivoChat $job): bool => $job->chatId === $chat->id
            && $job->assignedUserId === $manager->id
            && $job->delay->toDateTimeString() === '2026-10-20 00:01:15',
    );
});

it('reassigns an unaccepted chat and starts the next timeout for its department', function (): void {
    Bus::fake([PersistAuditLog::class]);
    $this->travelTo('2026-10-20 00:00:00');

    $department = Department::factory()->create([
        'acceptance_timeout_seconds' => 45,
        'manager_search_retries' => 2,
    ]);
    $firstManager = User::factory()->create(['status' => UserStatus::Available]);
    $nextManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$firstManager->id, $nextManager->id]);
    NotificationSetting::factory()->for($firstManager)->create([
        'channel' => NotificationChannel::Sms,
        'address' => '+79990000001',
    ]);
    NotificationSetting::factory()->for($nextManager)->create([
        'channel' => NotificationChannel::Telegram,
        'address' => '123456789',
    ]);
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
    Event::fake([JivoChatListUpdated::class, JivoMessageCreated::class]);
    Notification::fake();

    (new EscalateUnacceptedJivoChat($chat->id, $firstManager->id, $assignmentToken))
        ->handle(
            app(DistributionRuleEngine::class),
            app(JivoChatNotificationDispatcher::class),
            app(AuditLogger::class),
            app(JivoSystemMessageService::class)
        );

    $chat->refresh();

    expect($chat->assigned_user_id)->toBe($nextManager->id)
        ->and($chat->status)->toBe('active')
        ->and($chat->meta['escalation_retries'])->toBe(1)
        ->and($chat->meta['assignment_user_ids'])->toBe([$firstManager->id, $nextManager->id])
        ->and($chat->meta['assignment_token'])->not->toBe($assignmentToken);

    $systemMessage = $chat->messages()->firstOrFail();

    expect($systemMessage->direction)->toBe(JivoMessageDirection::System)
        ->and($systemMessage->text)->toBe('Системой переназначен сотрудник '.$nextManager->name);

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($systemMessage),
    );

    Queue::assertPushed(
        EscalateUnacceptedJivoChat::class,
        fn (EscalateUnacceptedJivoChat $job): bool => $job->chatId === $chat->id
            && $job->assignedUserId === $nextManager->id
            && $job->delay->toDateTimeString() === '2026-10-20 00:00:45',
    );
    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.escalation_attempted'
            && $job->entityId === $chat->id
            && $job->payload['previous_user_id'] === $firstManager->id
            && $job->payload['reason'] === 'acceptance_timeout'
            && $job->payload['escalation_retries'] === 0,
    );
    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.assignment_selected'
            && $job->entityId === $chat->id
            && $job->payload['source'] === 'escalation'
            && $job->payload['selected_user_id'] === $nextManager->id,
    );
    Event::assertDispatched(
        JivoChatListUpdated::class,
        fn (JivoChatListUpdated $event): bool => $event->chatId === $chat->id,
    );
    Notification::assertSentTo(
        $firstManager,
        SmsNotification::class,
        fn (SmsNotification $notification): bool => $notification->templateSubject === NotificationTemplateSubject::UnansweredChatReminder,
    );
    Notification::assertSentTo(
        $nextManager,
        TelegramNotification::class,
        fn (TelegramNotification $notification): bool => $notification->templateSubject === NotificationTemplateSubject::NewManagerAssigned,
    );
});

it('unassigns the chat after the configured number of repeated searches', function (): void {
    $department = Department::factory()->create([
        'manager_search_retries' => 1,
    ]);
    $firstManager = User::factory()->create(['status' => UserStatus::Available]);
    $lastManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$firstManager->id, $lastManager->id]);
    NotificationSetting::factory()->for($lastManager)->create([
        'channel' => NotificationChannel::Sms,
        'address' => '+79990000002',
    ]);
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
    Notification::fake();

    (new EscalateUnacceptedJivoChat($chat->id, $lastManager->id, $assignmentToken))
        ->handle(
            app(DistributionRuleEngine::class),
            app(JivoChatNotificationDispatcher::class),
            app(AuditLogger::class),
            app(JivoSystemMessageService::class),
        );

    expect($chat->fresh()->assigned_user_id)->toBeNull()
        ->and($chat->fresh()->status)->toBe('offline')
        ->and($chat->fresh()->meta['escalation_retries'])->toBe(1);

    Queue::assertNotPushed(EscalateUnacceptedJivoChat::class);
    Notification::assertSentTo(
        $lastManager,
        SmsNotification::class,
        fn (SmsNotification $notification): bool => $notification->templateSubject === NotificationTemplateSubject::UnansweredChatReminder,
    );
    Notification::assertNotSentTo($firstManager, TelegramNotification::class);
});

it('connects the bot after both assigned managers do not accept the chat', function (): void {
    $department = Department::factory()->create([
        'acceptance_timeout_seconds' => 45,
        'manager_search_retries' => 1,
    ]);
    $firstManager = User::factory()->create(['status' => UserStatus::Available]);
    $secondManager = User::factory()->create(['status' => UserStatus::Available]);
    $department->users()->attach([$firstManager->id, $secondManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'status' => 'active',
        'assigned_user_id' => $firstManager->id,
        'meta' => [
            'assignment_token' => $firstToken = Str::uuid()->toString(),
            'escalation_retries' => 0,
            'assignment_user_ids' => [$firstManager->id],
        ],
    ]);
    $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'type' => 'TEXT',
        'text' => 'Нужен погрузчик',
        'direction' => JivoMessageDirection::Incoming,
        'timestamp' => now()->timestamp,
        'sender_id' => 'client',
        'meta' => [],
    ]);

    Queue::fake([EscalateUnacceptedJivoChat::class, ProcessBotConversation::class]);
    Event::fake([JivoMessageCreated::class, JivoChatListUpdated::class]);
    Notification::fake();

    (new EscalateUnacceptedJivoChat($chat->id, $firstManager->id, $firstToken))
        ->handle(
            app(DistributionRuleEngine::class),
            app(JivoChatNotificationDispatcher::class),
            app(AuditLogger::class),
            app(JivoSystemMessageService::class),
        );

    $chat->refresh();
    $secondAssignment = $chat->meta['assignment_token'];

    expect($chat->assigned_user_id)->toBe($secondManager->id)
        ->and($chat->status)->toBe('active');

    (new EscalateUnacceptedJivoChat($chat->id, $secondManager->id, $secondAssignment))
        ->handle(
            app(DistributionRuleEngine::class),
            app(JivoChatNotificationDispatcher::class),
            app(AuditLogger::class),
            app(JivoSystemMessageService::class),
        );

    $chat->refresh();

    expect($chat->assigned_user_id)->toBeNull()
        ->and($chat->status)->toBe('offline')
        ->and($chat->messages()->where('direction', JivoMessageDirection::System)->pluck('text')->all())
        ->toContain('К чату автоматически подключился бот');

    Queue::assertPushed(
        ProcessBotConversation::class,
        fn (ProcessBotConversation $job): bool => $job->chatId === $chat->id
            && $job->message === 'Нужен погрузчик',
    );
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
        ->handle(
            app(DistributionRuleEngine::class),
            app(JivoChatNotificationDispatcher::class),
            app(AuditLogger::class),
            app(JivoSystemMessageService::class),
        );

    expect($chat->fresh()->assigned_user_id)->toBe($manager->id)
        ->and($chat->fresh()->status)->toBe('accepted');

    Queue::assertNotPushed(EscalateUnacceptedJivoChat::class);
});
