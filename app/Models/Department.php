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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'slug', 'rop_id'])]
class Department extends Model
{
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
        ];
    }
}
