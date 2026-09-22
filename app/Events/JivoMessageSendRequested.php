<?php

namespace App\Events;

use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Содержит запрос на отправку сообщения через Chat API Jivo.
 */
class JivoMessageSendRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Создаёт событие отправки сообщения Jivo.
     *
     * @param  JivoChat  $chat  Чат, в который отправляется сообщение.
     * @param  string  $text  Текст сообщения.
     * @param  array<string, mixed>  $agent  Данные оператора-отправителя.
     * @param  JivoMessage|null  $message  Существующее сообщение для повторной отправки.
     */
    public function __construct(
        public JivoChat $chat,
        public string $text,
        public array $agent = [],
        public ?JivoMessage $message = null,
    ) {
        //
    }
}
