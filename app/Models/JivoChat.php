<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Представляет чат в системе Jivo.
 */
class JivoChat extends Model
{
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
        'page_url',
        'page_title',
        'utm_source',
        'utm_campaign',
        'utm_medium',
        'utm_content',
        'utm_term',
        'geo_country',
        'geo_city',
        'geo_ip',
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
        return $this->belongsTo(JivoClient::class, 'jivo_client_id');
    }

    /**
     * Возвращает все сообщения, связанные с чатом.
     *
     * @return HasMany
     */
    // public function messages(): HasMany
    // {
    //     return $this->hasMany(JivoMessage::class, 'jivo_chat_id');
    // }
}
