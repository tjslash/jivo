<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Передаёт в браузер менеджера текст push-оповещения.
 */
class BrowserPushNotificationSent implements ShouldBroadcastNow
{
    use Dispatchable;

    /**
     * Создаёт событие push-оповещения.
     *
     * @param  int  $userId  Идентификатор менеджера-получателя.
     * @param  string  $title  Заголовок оповещения.
     * @param  string  $message  Текст оповещения.
     */
    public function __construct(
        public int $userId,
        public string $title,
        public string $message,
    ) {}

    /**
     * Возвращает приватный канал менеджера.
     *
     * @return array<int, PrivateChannel> Каналы публикации события.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->userId),
        ];
    }

    /**
     * Задаёт имя события на клиенте.
     */
    public function broadcastAs(): string
    {
        return 'browser.push';
    }

    /**
     * Возвращает данные для показа оповещения в браузере.
     *
     * @return array<string, string> Данные события.
     */
    public function broadcastWith(): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
        ];
    }
}
