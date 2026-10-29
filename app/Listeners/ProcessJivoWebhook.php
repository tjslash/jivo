<?php

namespace App\Listeners;

use App\Events\JivoWebhookReceived;
use App\Services\Jivo\JivoWebhookProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Перенаправляет событие Jivo в сервис обработки.
 */
class ProcessJivoWebhook implements ShouldQueue
{
    /**
     * Создаёт экземпляр обработчика.
     *
     * @param  JivoWebhookProcessor  $processor  Сервис обработки webhook Jivo.
     */
    public function __construct(protected JivoWebhookProcessor $processor)
    {
        //
    }

    /**
     * Обрабатывает входящее событие webhook Jivo.
     *
     * @param  JivoWebhookReceived  $event  Событие с payload webhook.
     */
    public function handle(JivoWebhookReceived $event): void
    {
        $this->processor->handle($event->payload);
    }
}
