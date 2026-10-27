<?php

namespace App\Jobs;

use App\Models\AuditLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class PersistAuditLog implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * @param  array<string, mixed>  $payload  Дополнительные сведения о действии.
     */
    public function __construct(
        public ?int $userId,
        public ?int $departmentId,
        public string $action,
        public ?string $entityType,
        public int|string|null $entityId,
        public array $payload,
        public string $occurredAt,
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        AuditLog::query()->create([
            'user_id' => $this->userId,
            'department_id' => $this->departmentId,
            'action' => $this->action,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'payload' => $this->payload,
            'created_at' => $this->occurredAt,
        ]);
    }
}
