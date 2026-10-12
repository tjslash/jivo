<?php

namespace App\Models;

use Database\Factories\JivoClientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Представляет клиента Jivo.
 */
class JivoClient extends Model
{
    /** @use HasFactory<JivoClientFactory> */
    use HasFactory;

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
        'description',
        'has_contacts',
        'meta',
    ];

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'meta' => 'array',
        'has_contacts' => 'boolean',
    ];

    /**
     * Возвращает все чаты, связанные с клиентом.
     */
    public function chats(): HasMany
    {
        return $this->hasMany(JivoChat::class, 'client_id');
    }
}
