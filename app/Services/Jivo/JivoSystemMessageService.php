<?php

namespace App\Services\Jivo;

use App\Enums\JivoMessageDirection;
use App\Events\JivoMessageCreated;
use App\Models\JivoChat;
use App\Models\JivoMessage;

/**
 * Сохраняет системные сообщения чата только в локальной базе данных.
 */
class JivoSystemMessageService
{
    /**
     * Создаёт системное сообщение и уведомляет подключённых операторов.
     *
     * @param  JivoChat  $chat  Чат, к которому относится сообщение.
     * @param  string  $text  Текст системного сообщения.
     * @return JivoMessage Созданное системное сообщение.
     */
    public function create(JivoChat $chat, string $text): JivoMessage
    {
        $message = $chat->messages()->create([
            'jivo_chat_id' => $chat->jivo_chat_id,
            'type' => 'SYSTEM',
            'text' => $text,
            'direction' => JivoMessageDirection::System,
            'timestamp' => now()->timestamp,
            'meta' => [],
        ]);

        broadcast(new JivoMessageCreated($message->fresh()));

        return $message;
    }
}
