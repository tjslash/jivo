<?php

namespace App\Models;

use App\Enums\JivoRating;
use Carbon\Carbon;
use Database\Factories\JivoChatRatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $jivo_rating_id
 * @property int $jivo_chat_id
 * @property JivoRating $rating
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['jivo_rating_id', 'jivo_chat_id', 'rating', 'comment'])]
class JivoChatRating extends Model
{
    /** @use HasFactory<JivoChatRatingFactory> */
    use HasFactory;

    /**
     * Приводит поля модели к соответствующим типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'jivo_chat_id' => 'integer',
        'rating' => JivoRating::class,
    ];

    /**
     * Возвращает чат, к которому относится оценка.
     *
     * @return BelongsTo<JivoChat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(JivoChat::class, 'jivo_chat_id', 'jivo_chat_id');
    }
}
