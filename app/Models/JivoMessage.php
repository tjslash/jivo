<?php

namespace App\Models;

use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use Carbon\Carbon;
use Database\Factories\JivoMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $chat_id
 * @property int $jivo_chat_id
 * @property string $type
 * @property string $text
 * @property string $button_id
 * @property string $file
 * @property string $fileName
 * @property int $file_size
 * @property string $mime_type
 * @property string $thumb
 * @property string $latitude
 * @property string $longitude
 * @property JivoMessageDirection $direction
 * @property string $sender_id
 * @property string $sender_name
 * @property JivoMessageStatus $status
 * @property int $agent_id
 * @property int $timestamp
 * @property array<string, mixed> $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'chat_id',
    'jivo_chat_id',
    'type',
    'text',
    'button_id',
    'file',
    'fileName',
    'file_size',
    'mime_type',
    'thumb',
    'latitude',
    'longitude',
    'direction',
    'sender_id',
    'sender_name',
    'status',
    'agent_id',
    'timestamp',
    'meta',
])]
class JivoMessage extends Model
{
    /** @use HasFactory<JivoMessageFactory> */
    use HasFactory;

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'chat_id' => 'integer',
        'jivo_chat_id' => 'integer',
        'file_size' => 'integer',
        'meta' => 'array',
        'direction' => JivoMessageDirection::class,
        'timestamp' => 'integer',
        'agent_id' => 'integer',
        'status' => JivoMessageStatus::class,
    ];

    /**
     * Возвращает чат, к которому относится сообщение.
     *
     * @return BelongsTo<JivoChat, $this> Связь сообщения с чатом.
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(JivoChat::class, 'chat_id');
    }

    /**
     * Возвращает вложения сообщения.
     *
     * @return HasMany<JivoAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(JivoAttachment::class);
    }

    /**
     * Скоуп для выборки входящих сообщений (direction = 'incoming').
     *
     * @param  Builder<JivoMessage>  $query  Построитель запроса Eloquent.
     * @return Builder<JivoMessage> Возвращает тот же построитель для цепочек вызовов.
     */
    public function scopeIncoming(Builder $query): Builder
    {
        return $query->where('direction', JivoMessageDirection::Incoming->value);
    }

    /**
     * Скоуп для выборки исходящих сообщений (direction = 'outgoing').
     *
     * @param  Builder<JivoMessage>  $query  Построитель запроса Eloquent.
     * @return Builder<JivoMessage> Возвращает тот же построитель для цепочек вызовов.
     */
    public function scopeOutgoing(Builder $query): Builder
    {
        return $query->where('direction', JivoMessageDirection::Outgoing->value);
    }
}
