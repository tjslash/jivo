<?php

namespace App\Listeners;

use App\Events\JivoChatMessageReceived;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Передаёт входящее сообщение Jivo в сервис обработки.
 */
class ProcessJivoChatMessage implements ShouldQueue
{
    /**
     * Создаёт экземпляр обработчика.
     *
     * @param  JivoChatProcessor  $processor  Сервис обработки сообщений Jivo.
     */
    public function __construct(protected JivoChatProcessor $processor)
    {
        //
    }

    /**
     * Обрабатывает событие входящего сообщения Jivo.
     *
     * @param  JivoChatMessageReceived  $event  Событие с данными сообщения.
     */
    public function handle(JivoChatMessageReceived $event): void
    {
        $this->processor->handle($event->payload, $event->publicId);
    }
}
