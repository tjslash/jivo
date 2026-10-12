<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\DistributionRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $department_id
 * @property array $conditions
 * @property array $actions
 * @property string $ai_description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['department_id', 'name', 'conditions', 'actions', 'ai_description', 'is_active', 'priority'])]
class DistributionRule extends Model
{
    /** @use HasFactory<DistributionRuleFactory> */
    use HasFactory;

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
