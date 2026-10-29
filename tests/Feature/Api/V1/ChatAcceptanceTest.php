<?php

use App\Enums\JivoMessageDirection;
use App\Events\JivoMessageCreated;
use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

it('lets the assigned manager accept their chat and stops its escalation state', function (): void {
    $manager = User::factory()->create();
    $department = Department::factory()->create(['rop_id' => $manager->id]);
    $department->users()->attach($manager);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);
    Bus::fake([PersistAuditLog::class]);
    Event::fake([JivoMessageCreated::class]);
    Http::preventStrayRequests();

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->status)->toBe('accepted')
        ->and($chat->fresh()->accepted_at)->not->toBeNull();

    $message = $chat->messages()->firstOrFail();

    expect($message->direction)->toBe(JivoMessageDirection::System)
        ->and($message->text)->toBe('Сотрудник '.$manager->name.' принял чат');

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($message),
    );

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

it('lets a department manager accept a chat waiting for assignment', function (): void {
    $this->seed(AccessControlSeeder::class);
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $manager->id]);
    $department->users()->attach($manager);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => null,
        'status' => 'offline',
    ]);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.accept', $chat))
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->status)->toBe('accepted')
        ->and($chat->fresh()->assigned_user_id)->toBe($manager->id)
        ->and($chat->fresh()->accepted_at)->not->toBeNull();
});
