<?php

namespace App\Models;

use Database\Factories\JivoChatFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Представляет чат в системе Jivo.
 */
class JivoChat extends Model
{
    /** @use HasFactory<JivoChatFactory> */
    use HasFactory;

    /**
     * Наименование таблицы, связанной с моделью.
     *
     * @var string
     */
    protected $table = 'jivo_chats';

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'jivo_chat_id',
        'jivo_client_id',
        'client_id',
        'channel_id',
        'channel_type',
        'url',
        'agent_id',
        'agent_name',
        'agent_email',
        'status',
        'accepted_at',
        'finished_at',
        'meta',
    ];

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
        'accepted_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * Возвращает клиента, которому принадлежит чат.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(JivoClient::class, 'client_id', 'id');
    }

    /**
     * Возвращает все сообщения, связанные с чатом.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(JivoMessage::class, 'chat_id');
    }
}
