<?php

namespace App\Events;

use App\Models\JivoChat;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Событие с информацией об агенте,
 * которую требуется отобразить в виджете (имя, позиция, аватарка).
 */
class JivoAgentInfo
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Создаёт событие
     *
     * @param  JivoChat  $chat  Чат, к которому относится агент.
     */
    public function __construct(
        public JivoChat $chat
    ) {
        //
    }
}
