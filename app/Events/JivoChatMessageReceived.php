<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Содержит входящее сообщение из Chat API Jivo.
 */
class JivoChatMessageReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Создаёт событие входящего сообщения Jivo.
     *
     * @param  array<string, mixed>  $payload  Данные входящего сообщения.
     * @param  string  $publicId  Публичный идентификатор канала Jivo.
     */
    public function __construct(
        public array $payload,
        public string $publicId,
    ) {
        //
    }
}
