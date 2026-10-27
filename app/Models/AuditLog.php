<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $department_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|string|null $entity_id
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read Department|null $department
 * @property-read Model|null $entity
 */
#[Fillable(['user_id', 'department_id', 'action', 'entity_type', 'entity_id', 'payload', 'created_at'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** @use HasFactory<AuditLogFactory> */
    use HasFactory;

    /**
     * Возвращает сотрудника, совершившего действие.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Возвращает отдел, к которому относится действие.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Возвращает модель, с которой связано действие.
     *
     * @return MorphTo<Model, $this>
     */
    public function entity(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Приводит дополнительные сведения и время к типам модели.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
