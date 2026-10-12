<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class JivoWebhookReceived
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Создаёт событие Jivo webhook.
     *
     * @param  array<string, mixed>  $payload  Данные webhook-события.
     */
    public function __construct(
        public array $payload
    ) {
        //
    }
}
