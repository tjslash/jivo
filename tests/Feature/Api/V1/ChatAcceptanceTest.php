<?php

use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

it('lets the assigned manager accept their chat and stops its escalation state', function (): void {
    $manager = User::factory()->create();
    $department = Department::factory()->create();
    $department->users()->attach($manager);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);
    Bus::fake([PersistAuditLog::class]);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->status)->toBe('accepted')
        ->and($chat->fresh()->accepted_at)->not->toBeNull();

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.accepted'
            && $job->userId === $manager->id
            && $job->departmentId === $department->id
            && $job->entityId === $chat->id,
    );
});

it('hides another manager chat when the manager tries to accept it', function (): void {
    $manager = User::factory()->create();
    $assignedManager = User::factory()->create();
    $chat = JivoChat::factory()->create([
        'assigned_user_id' => $assignedManager->id,
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertNotFound();

    expect($chat->fresh()->status)->toBe('active')
        ->and($chat->fresh()->assigned_user_id)->toBe($assignedManager->id);
});

it('returns a conflict when the assigned manager attempts to accept an already accepted chat', function (): void {
    $manager = User::factory()->create();
    $chat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertConflict();

    expect($chat->fresh()->status)->toBe('accepted');
});
