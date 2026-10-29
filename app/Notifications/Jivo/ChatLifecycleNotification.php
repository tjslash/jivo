<?php

namespace App\Notifications\Jivo;

use App\Enums\NotificationTemplateSubject;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

abstract class ChatLifecycleNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Создаёт уведомление о жизненном цикле чата.
     *
     * @param  int  $chatId  Идентификатор чата.
     * @param  NotificationTemplateSubject  $templateSubject  Тема шаблона уведомления.
     */
    public function __construct(
        public int $chatId,
        public NotificationTemplateSubject $templateSubject,
    ) {}

    abstract protected function channel(): string;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return [$this->channel()];
    }

    /**
     * Возвращает массив плейсхолдеров для уведомления.
     *
     * @param  User  $recipient  Получатель уведомления.
     * @return array<string, int|string>
     */
    public function placeholders(User $recipient): array
    {
        $chat = JivoChat::query()
            ->with('client')
            ->findOrFail($this->chatId);

        return [
            'client_name' => $chat->client->name,
            'channel' => $chat->channel_type ?: $chat->channel_id,
            'minutes' => $chat->created_at === null
                ? 0
                : max(0, (int) $chat->created_at->diffInMinutes(now())),
            'user_name' => $recipient->name,
        ];
    }
}
