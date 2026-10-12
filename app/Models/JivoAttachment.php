<?php

namespace App\Models;

use App\Enums\JivoAttachment as JivoAttachmentType;
use Carbon\Carbon;
use Database\Factories\JivoAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $jivo_message_id
 * @property JivoAttachmentType $type
 * @property string $url
 * @property string $preview_url
 * @property string|null $mime_type
 * @property int $size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['jivo_message_id', 'type', 'url', 'preview_url', 'mime_type', 'size'])]
class JivoAttachment extends Model
{
    /** @use HasFactory<JivoAttachmentFactory> */
    use HasFactory;

    /**
     * Возвращает сообщение, к которому относится вложение.
     *
     * @return BelongsTo<JivoMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(JivoMessage::class, 'jivo_message_id');
    }

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'jivo_message_id' => 'integer',
        'type' => JivoAttachmentType::class,
        'size' => 'integer',
    ];
}
