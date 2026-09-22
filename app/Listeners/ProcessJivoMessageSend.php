<?php

namespace App\Listeners;

use App\Events\JivoMessageSendRequested;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Передаёт запрос на отправку сообщения Jivo в сервис обработки.
 */
class ProcessJivoMessageSend implements ShouldQueue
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
     * Обрабатывает запрос на отправку сообщения Jivo.
     *
     * @param  JivoMessageSendRequested  $event  Событие с данными сообщения.
     */
    public function handle(JivoMessageSendRequested $event): void
    {
        $this->processor->send(
            $event->chat,
            $event->text,
            $event->agent,
            $event->message,
        );
    }
}
