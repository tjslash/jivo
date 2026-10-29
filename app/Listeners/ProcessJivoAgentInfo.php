<?php

namespace App\Listeners;

use App\Events\JivoAgentInfo;
use App\Services\Jivo\JivoChatProcessor;

class ProcessJivoAgentInfo
{
    /**
     * Создаёт экземпляр обработчика.
     *
     * @param  JivoChatProcessor  $processor  Обработчик чата Jivo.
     */
    public function __construct(protected JivoChatProcessor $processor)
    {
        //
    }

    /**
     * Событие с информацией об агенте,
     * которую требуется отобразить в виджете (имя, позиция, аватарка).
     *
     * @param  JivoAgentInfo  $event  Событие
     */
    public function handle(JivoAgentInfo $event): void
    {
        $this->processor->sendAgentInfo($event->chat);
    }
}
