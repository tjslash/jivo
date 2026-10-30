<?php

namespace App\Models;

use App\Enums\BotSessionState;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Хранит состояние автоматического диалога по чату.
 *
 * @property int $id
 * @property int $chat_id
 * @property string|null $conversation_id
 * @property BotSessionState $state
 * @property array<string, mixed> $context
 * @property string|null $last_intent
 * @property Carbon|null $escalated_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['chat_id', 'conversation_id', 'state', 'context', 'last_intent', 'escalated_at'])]
class BotSession extends Model
{
    /**
     * Возвращает массив типов для приведения атрибутов модели.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'state' => BotSessionState::class,
            'context' => 'array',
            'escalated_at' => 'datetime',
        ];
    }

    /**
     * Возвращает чат, для которого запущен бот.
     *
     * @return BelongsTo<JivoChat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(JivoChat::class);
    }
}
