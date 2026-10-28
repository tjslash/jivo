<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Models\JivoChat;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\Jivo\EmailNotification;
use App\Notifications\Jivo\MaxNotification;
use App\Notifications\Jivo\PushNotification;
use App\Notifications\Jivo\SmsNotification;
use App\Notifications\Jivo\TelegramNotification;

class JivoChatNotificationDispatcher
{
    /**
     * Отправляет уведомление пользователю о событии в JivoChat.
     *
     * @param  User  $recipient  Получатель уведомления.
     * @param  JivoChat  $chat  Чат Jivo.
     * @param  NotificationTemplateSubject  $subject  Тема уведомления.
     */
    public function send(
        User $recipient,
        JivoChat $chat,
        NotificationTemplateSubject $subject,
    ): void {
        $supportedChannels = array_map(
            static fn (NotificationChannel $channel): string => $channel->value,
            NotificationChannel::profileCases(),
        );

        $channels = $recipient->notificationSettings()
            ->where('is_active', true)
            ->whereIn('channel', $supportedChannels)
            ->orderBy('id')
            ->get()
            ->map(static fn (NotificationSetting $setting): NotificationChannel => $setting->channel)
            ->unique();

        foreach ($channels as $channel) {
            $notification = match ($channel) {
                NotificationChannel::Sms => new SmsNotification($chat->id, $subject),
                NotificationChannel::Telegram => new TelegramNotification($chat->id, $subject),
                NotificationChannel::Max => new MaxNotification($chat->id, $subject),
                NotificationChannel::Email => new EmailNotification($chat->id, $subject),
                NotificationChannel::Push => new PushNotification($chat->id, $subject),
            };

            $recipient->notify($notification->afterCommit());
        }
    }
}
