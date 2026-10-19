<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\DistributionRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $department_id
 * @property string $name
 * @property array<string, mixed> $conditions
 * @property array<string, mixed> $actions
 * @property string|null $ai_description
 * @property bool $is_active
 * @property int $priority
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['department_id', 'name', 'conditions', 'actions', 'ai_description', 'is_active', 'priority'])]
class DistributionRule extends Model
{
    /** @use HasFactory<DistributionRuleFactory> */
    use HasFactory;

    /**
     * Возвращает отдел, к которому относится правило.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'department_id' => 'integer',
        'conditions' => 'array',
        'actions' => 'array',
        'is_active' => 'boolean',
        'priority' => 'integer',
    ];
}
