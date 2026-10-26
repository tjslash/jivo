<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $rop_id
 * @property int $acceptance_timeout_seconds
 * @property int $manager_search_retries
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'slug', 'rop_id', 'acceptance_timeout_seconds', 'manager_search_retries'])]
class Department extends Model
{
    public const int DEFAULT_ACCEPTANCE_TIMEOUT_SECONDS = 30;

    public const int DEFAULT_MANAGER_SEARCH_RETRIES = 2;

    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Возвращает руководителя отдела.
     *
     * @return BelongsTo<User, $this>
     */
    public function rop(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rop_id');
    }

    /**
     * Возвращает пользователей, состоящих в отделе.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * Возвращает правила распределения отдела.
     *
     * @return HasMany<DistributionRule, $this>
     */
    public function distributionRules(): HasMany
    {
        return $this->hasMany(DistributionRule::class);
    }

    /**
     * Возвращает чаты отдела.
     *
     * @return HasMany<JivoChat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(JivoChat::class);
    }

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rop_id' => 'integer',
            'acceptance_timeout_seconds' => 'integer',
            'manager_search_retries' => 'integer',
        ];
    }
}
