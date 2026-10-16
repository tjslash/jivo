<?php

namespace App\Events;

use App\Models\JivoChat;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Уведомляет клиентов Reverb о том, что клиент начал писать сообщение.
 */
class JivoMessageTyping implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    /**
     * Создаёт событие, что клиент начал писать сообщение.
     *
     * @param  JivoChat  $chat  Чат для уведомлений.
     */
    public function __construct(public JivoChat $chat) {}

    /**
     * Возвращает канал конкретного чата.
     *
     * @return array<int, Channel> Каналы публикации события.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('jivo-chat.'.$this->chat->id),
        ];
    }

    /**
     * Задаёт имя события на клиенте.
     */
    public function broadcastAs(): string
    {
        return 'message.typing';
    }

    /**
     * Формирует безопасную структуру сообщения для клиента.
     *
     * @return array<string, mixed> Данные сообщения.
     */
    public function broadcastWith(): array
    {
        return [];
    }
}
