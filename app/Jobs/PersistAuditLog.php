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
     * Создает задание для сохранения записи аудита.
     *
     * @param  int|null  $userId  Идентификатор пользователя, совершившего действие.
     * @param  int|null  $departmentId  Идентификатор отдела, к которому относится действие.
     * @param  string  $action  Действие, которое нужно зафиксировать.
     * @param  string|null  $entityType  Тип сущности, к которой относится действие.
     * @param  int|string|null  $entityId  Идентификатор сущности, к которой относится действие.
     * @param  array<string, mixed>  $payload  Дополнительные сведения о действии.
     * @param  string  $occurredAt  Время совершения действия.
     * @return void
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
