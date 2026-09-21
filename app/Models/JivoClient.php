<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Представляет клиента Jivo.
 */
class JivoClient extends Model
{
    /**
     * Наименование таблицы, связанной с моделью.
     *
     * @var string
     */
    protected $table = 'jivo_clients';

    /**
     * Атрибуты, доступные для массового заполнения.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'jivo_client_id',
        'name',
        'email',
        'phone',
        'description',
        'chats_count',
        'assigned_agent_id',
        'assigned_agent_name',
        'assigned_agent_email',
        'meta',
    ];

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
        'chats_count' => 'integer',
    ];

    /**
     * Возвращает все чаты, связанные с клиентом.
     */
    public function chats(): HasMany
    {
        return $this->hasMany(JivoChat::class, 'jivo_client_id');
    }

    /**
     * Возвращает все сообщения клиента через связанные чаты.
     *
     * @return HasManyThrough
     */
    // public function messages(): HasManyThrough
    // {
    //     return $this->hasManyThrough(JivoMessage::class, JivoChat::class, 'jivo_client_id', 'jivo_chat_id');
    // }
}
