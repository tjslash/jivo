<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Уведомляет интерфейс о необходимости обновить список чатов.
 */
class JivoChatListUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * Создаёт событие обновления списка чатов.
     *
     * @param  int  $chatId  Идентификатор чата в приложении.
     */
    public function __construct(public int $chatId) {}

    /**
     * Возвращает общий канал списка чатов.
     *
     * @return array<int, Channel> Канал публикации события.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('jivo-chats'),
        ];
    }

    /**
     * Задаёт имя события на клиенте.
     */
    public function broadcastAs(): string
    {
        return 'chat.updated';
    }

    /**
     * Возвращает идентификатор чата для уведомления клиента.
     *
     * @return array<string, int> Данные события.
     */
    public function broadcastWith(): array
    {
        return [
            'chat_id' => $this->chatId,
        ];
    }
}
