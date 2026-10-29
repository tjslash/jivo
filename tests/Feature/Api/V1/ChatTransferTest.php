<?php

use App\Enums\JivoChatStatus;
use App\Enums\JivoChatTransferReason;
use App\Enums\JivoMessageDirection;
use App\Events\JivoMessageCreated;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;

it('lists available department managers by active chat load', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $leastLoadedManager = User::factory()->create(['status' => 'available']);
    $mostLoadedManager = User::factory()->create(['status' => 'available']);
    $unavailableManager = User::factory()->create(['status' => 'pause']);
    $otherDepartmentManager = User::factory()->create(['status' => 'available']);

    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([
        $currentManager->id,
        $leastLoadedManager->id,
        $mostLoadedManager->id,
        $unavailableManager->id,
    ]);
    $otherDepartment = Department::factory()->create();
    $otherDepartment->users()->attach($otherDepartmentManager);

    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);
    JivoChat::factory()->count(2)->create([
        'assigned_user_id' => $mostLoadedManager->id,
        'status' => JivoChatStatus::Active->value,
    ]);

    $this->actingAs($currentManager)
        ->getJson(route('api.v1.chats.transfer-options', $chat))
        ->assertOk()
        ->assertJsonPath('managers.0.id', $leastLoadedManager->id)
        ->assertJsonPath('managers.0.active_chats_count', 0)
        ->assertJsonPath('managers.1.id', $mostLoadedManager->id)
        ->assertJsonPath('managers.1.active_chats_count', 2)
        ->assertJsonCount(2, 'managers')
        ->assertJsonPath('reasons.2.value', 'Менеджер перегружен');
});

it('transfers the chat and lets the selected manager accept it', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $targetManager = User::factory()->create(['status' => 'available']);
    $department = Department::factory()->create([
        'rop_id' => $currentManager->id,
        'acceptance_timeout_seconds' => 45,
    ]);
    $department->users()->attach([$currentManager->id, $targetManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
        'accepted_at' => now()->subMinute(),
        'meta' => ['escalation_retries' => 1],
    ]);
    Bus::fake([PersistAuditLog::class, EscalateUnacceptedJivoChat::class]);
    Event::fake([JivoMessageCreated::class]);

    $this->actingAs($currentManager)
        ->postJson(route('api.v1.chats.transfer', $chat), [
            'manager_id' => $targetManager->id,
            'reason' => JivoChatTransferReason::ClientRequestedAnotherSpecialist->value,
            'comment' => 'Нужна консультация специалиста по документам.',
        ])
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    $transferredChat = $chat->fresh();
    $assignmentToken = $transferredChat->meta['assignment_token'];

    expect($transferredChat->assigned_user_id)->toBe($targetManager->id)
        ->and($transferredChat->status)->toBe(JivoChatStatus::Active->value)
        ->and(JivoChatStatus::from($transferredChat->status)->title($targetManager->id))
        ->toBe('Требуется принять чат')
        ->and($transferredChat->accepted_at)->toBeNull()
        ->and($transferredChat->meta['escalation_retries'])->toBe(0)
        ->and($transferredChat->meta['assignment_user_ids'])
        ->toBe([$currentManager->id, $targetManager->id]);

    $transferMessage = $chat->messages()->firstOrFail();

    expect($transferMessage->direction)->toBe(JivoMessageDirection::System)
        ->and($transferMessage->text)->toBe(sprintf(
            'Сотрудник %s передал чат сотруднику %s. Причина: %s, Комментарий: %s',
            $currentManager->name,
            $targetManager->name,
            JivoChatTransferReason::ClientRequestedAnotherSpecialist->value,
            'Нужна консультация специалиста по документам.',
        ));

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($transferMessage),
    );

    Bus::assertDispatched(
        EscalateUnacceptedJivoChat::class,
        fn (EscalateUnacceptedJivoChat $job): bool => $job->chatId === $chat->id
            && $job->assignedUserId === $targetManager->id
            && $job->assignmentToken === $assignmentToken,
    );
    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.transferred'
            && $job->userId === $currentManager->id
            && $job->departmentId === $department->id
            && $job->entityId === $chat->id,
    );

    $this->actingAs($targetManager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->status)->toBe(JivoChatStatus::Accepted->value)
        ->and($chat->fresh()->accepted_at)->not->toBeNull();
});

it('hides a transfer request from a manager who does not own the chat', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $otherManager = User::factory()->create(['status' => 'available']);
    $targetManager = User::factory()->create(['status' => 'available']);
    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([
        $currentManager->id,
        $otherManager->id,
        $targetManager->id,
    ]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);

    $this->actingAs($otherManager)
        ->postJson(route('api.v1.chats.transfer', $chat), [
            'manager_id' => $targetManager->id,
            'reason' => JivoChatTransferReason::Other->value,
        ])
        ->assertNotFound();

    expect($chat->fresh()->assigned_user_id)->toBe($currentManager->id)
        ->and($chat->fresh()->status)->toBe(JivoChatStatus::Accepted->value)
        ->and($chat->messages()->count())->toBe(0);
});

it('returns a conflict and leaves the chat unchanged when the selected manager is unavailable', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $unavailableManager = User::factory()->create(['status' => 'pause']);
    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([$currentManager->id, $unavailableManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);
    Bus::fake([PersistAuditLog::class, EscalateUnacceptedJivoChat::class]);
    Event::fake([JivoMessageCreated::class]);

    $this->actingAs($currentManager)
        ->postJson(route('api.v1.chats.transfer', $chat), [
            'manager_id' => $unavailableManager->id,
            'reason' => JivoChatTransferReason::ManagerOverloaded->value,
        ])
        ->assertConflict()
        ->assertJson([
            'message' => 'Чат изменён или выбранный менеджер больше недоступен для передачи.',
        ]);

    expect($chat->fresh()->assigned_user_id)->toBe($currentManager->id)
        ->and($chat->fresh()->status)->toBe(JivoChatStatus::Accepted->value)
        ->and($chat->messages()->count())->toBe(0);

    Event::assertNotDispatched(JivoMessageCreated::class);
    Bus::assertNotDispatched(EscalateUnacceptedJivoChat::class);
    Bus::assertNotDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.transferred',
    );
});

it('rejects a transfer reason that is not supported', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $targetManager = User::factory()->create(['status' => 'available']);
    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([$currentManager->id, $targetManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);

    $this->actingAs($currentManager)
        ->postJson(route('api.v1.chats.transfer', $chat), [
            'manager_id' => $targetManager->id,
            'reason' => 'Неизвестная причина',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['reason']);

    expect($chat->fresh()->assigned_user_id)->toBe($currentManager->id)
        ->and($chat->messages()->count())->toBe(0);
});

it('does not expose transfer options to a manager who does not own the chat', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $otherManager = User::factory()->create(['status' => 'available']);
    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([$currentManager->id, $otherManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);

    $this->actingAs($otherManager)
        ->getJson(route('api.v1.chats.transfer-options', $chat))
        ->assertNotFound();
});

it('requires a valid destination manager and a supported reason', function (): void {
    $currentManager = User::factory()->create(['status' => 'available']);
    $targetManager = User::factory()->create(['status' => 'available']);
    $department = Department::factory()->create(['rop_id' => $currentManager->id]);
    $department->users()->attach([$currentManager->id, $targetManager->id]);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $currentManager->id,
        'status' => JivoChatStatus::Accepted->value,
    ]);

    $this->actingAs($currentManager)
        ->postJson(route('api.v1.chats.transfer', $chat), [
            'manager_id' => 'invalid',
            'reason' => JivoChatTransferReason::Other->value,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['manager_id']);

    expect($chat->fresh()->assigned_user_id)->toBe($currentManager->id)
        ->and($chat->messages()->count())->toBe(0);
});
