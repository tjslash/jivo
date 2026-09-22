<?php

namespace App\Events;

use App\Models\JivoChat;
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
     */
    public function __construct(
        public JivoChat $chat,
        public string $text,
        public array $agent = [],
    ) {
        //
    }
}
