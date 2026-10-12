<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\JivoClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $joomla_client_id
 * @property string $jivo_client_id
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $city
 * @property string $description
 * @property bool $has_contacts
 * @property array<string, mixed> $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['joomla_client_id', 'jivo_client_id', 'name', 'email', 'phone', 'city', 'description', 'has_contacts', 'meta'])]
class JivoClient extends Model
{
    /** @use HasFactory<JivoClientFactory> */
    use HasFactory;

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'joomla_client_id' => 'integer',
        'meta' => 'array',
        'has_contacts' => 'boolean',
    ];

    /**
     * Возвращает все чаты, связанные с клиентом.
     *
     * @return HasMany<JivoChat, $this>
     */
    public function chats(): HasMany
    {
        return $this->hasMany(JivoChat::class, 'client_id');
    }
}
