<?php

namespace App\Models;

use App\Enums\CrmRequestStatus;
use Carbon\Carbon;
use Database\Factories\CrmRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $chat_id
 * @property int|null $client_id
 * @property int|null $user_id
 * @property string $phone
 * @property string $name
 * @property string $title
 * @property string|null $city
 * @property string|null $email
 * @property string|null $comment
 * @property CrmRequestStatus $status
 * @property int|null $response_status
 * @property array<string, mixed>|null $response
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['chat_id', 'client_id', 'user_id', 'phone', 'name', 'title', 'city', 'email', 'comment', 'status', 'response_status', 'response', 'error', 'sent_at'])]
class CrmRequest extends Model
{
    /** @use HasFactory<CrmRequestFactory> */
    use HasFactory;

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'status' => CrmRequestStatus::class,
        'response' => 'array',
        'sent_at' => 'datetime',
    ];

    /**
     * Возвращает чат, из которого создано обращение.
     *
     * @return BelongsTo<JivoChat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(JivoChat::class, 'chat_id');
    }

    /**
     * Возвращает клиента, для которого создано обращение.
     *
     * @return BelongsTo<JivoClient, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(JivoClient::class, 'client_id');
    }

    /**
     * Возвращает менеджера, создавшего обращение.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
