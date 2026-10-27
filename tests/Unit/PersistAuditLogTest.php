<?php

use App\Jobs\PersistAuditLog;
use App\Logging\AuditLogger;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('dispatches structured audit records through the custom log channel', function (): void {
    Bus::fake([PersistAuditLog::class]);

    $user = User::factory()->create();
    $department = Department::factory()->create();
    $chat = JivoChat::factory()->create(['department_id' => $department->id]);

    app(AuditLogger::class)->record(
        'chat.accepted',
        $chat,
        ['reason' => 'manager accepted'],
        $user,
        $department->id,
    );

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.accepted'
            && $job->userId === $user->id
            && $job->departmentId === $department->id
            && $job->entityType === JivoChat::class
            && $job->entityId === $chat->id
            && $job->payload['reason'] === 'manager accepted',
    );
});

it('persists the event timestamp, polymorphic entity, and payload', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();
    $chat = JivoChat::factory()->create(['department_id' => $department->id]);

    (new PersistAuditLog(
        $user->id,
        $department->id,
        'chat.accepted',
        JivoChat::class,
        $chat->id,
        ['ip_address' => '192.0.2.10', 'old_status' => 'active', 'new_status' => 'accepted'],
        '2026-10-10T10:15:00+00:00',
    ))->handle();

    $log = AuditLog::query()->with(['user', 'department', 'entity'])->firstOrFail();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $user->id,
        'department_id' => $department->id,
        'action' => 'chat.accepted',
        'entity_type' => JivoChat::class,
        'entity_id' => $chat->id,
    ]);

    expect($log->payload)
        ->toBe(['ip_address' => '192.0.2.10', 'old_status' => 'active', 'new_status' => 'accepted'])
        ->and($log->created_at->toIso8601String())->toBe('2026-10-10T10:15:00+00:00')
        ->and($log->user->is($user))->toBeTrue()
        ->and($log->department->is($department))->toBeTrue()
        ->and($log->entity->is($chat))->toBeTrue();
});
