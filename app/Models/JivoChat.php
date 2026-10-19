<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\JivoChatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $jivo_chat_id
 * @property string $jivo_client_id
 * @property int $client_id
 * @property int|null $assigned_user_id
 * @property int|null $department_id
 * @property string $channel_id
 * @property string $channel_type
 * @property string $url
 * @property string $status
 * @property Carbon|null $accepted_at
 * @property Carbon|null $finished_at
 * @property array<string, mixed> $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['jivo_chat_id', 'jivo_client_id', 'client_id', 'assigned_user_id', 'department_id', 'channel_id', 'channel_type', 'url', 'status', 'accepted_at', 'finished_at', 'meta'])]
class JivoChat extends Model
{
    /** @use HasFactory<JivoChatFactory> */
    use HasFactory;

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'jivo_chat_id' => 'integer',
        'client_id' => 'integer',
        'assigned_user_id' => 'integer',
        'department_id' => 'integer',
        'meta' => 'array',
        'accepted_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * Возвращает клиента, которому принадлежит чат.
     *
     * @return BelongsTo<JivoClient, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(JivoClient::class, 'client_id', 'id');
    }

    /**
     * Возвращает назначенного менеджера.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Возвращает отдел, которому принадлежит чат.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Возвращает все сообщения, связанные с чатом.
     *
     * @return HasMany<JivoMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(JivoMessage::class, 'chat_id');
    }

    /**
     * Возвращает оценки, оставленные для чата.
     *
     * @return HasMany<JivoChatRating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(JivoChatRating::class, 'jivo_chat_id', 'jivo_chat_id');
    }
}
