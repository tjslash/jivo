<?php

namespace App\Models;

use Database\Factories\JivoMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Представляет сообщение, полученное или отправленное через Jivo.
 */
class JivoMessage extends Model
{
    /** @use HasFactory<JivoMessageFactory> */
    use HasFactory;

    /**
     * Наименование таблицы, связанной с моделью.
     *
     * @var string
     */
    protected $table = 'jivo_messages';

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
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
        'delivered',
        'sender_id',
        'sender_name',
        'agent_id',
        'timestamp',
        'meta',
    ];

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
        'timestamp' => 'integer',
        'agent_id' => 'integer',
        'delivered' => 'boolean',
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
     * Скоуп для выборки входящих сообщений (direction = 'incoming').
     *
     * @param  Builder  $query  Построитель запроса Eloquent.
     * @return Builder Возвращает тот же построитель для цепочек вызовов.
     */
    public function scopeIncoming(Builder $query): Builder
    {
        return $query->where('direction', 'incoming');
    }

    /**
     * Скоуп для выборки исходящих сообщений (direction = 'outgoing').
     *
     * @param  Builder  $query  Построитель запроса Eloquent.
     * @return Builder Возвращает тот же построитель для цепочек вызовов.
     */
    public function scopeOutgoing(Builder $query): Builder
    {
        return $query->where('direction', 'outgoing');
    }
}
