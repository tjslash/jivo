<?php

namespace App\Services\Notifications;

use App\Contracts\Notifier;
use App\Enums\NotificationChannel;
use App\Services\Notifications\Drivers\EmailNotifier;
use App\Services\Notifications\Drivers\MaxNotifier;
use App\Services\Notifications\Drivers\PushNotifier;
use App\Services\Notifications\Drivers\SmsNotifier;
use App\Services\Notifications\Drivers\TelegramNotifier;

class NotifierManager
{
    public function __construct(
        private readonly SmsNotifier $sms,
        private readonly TelegramNotifier $telegram,
        private readonly MaxNotifier $max,
        private readonly EmailNotifier $email,
        private readonly PushNotifier $push,
    ) {}

    /**
     * Возвращает объект-уведомитель для указанного канала.
     *
     * @param  NotificationChannel  $channel  Канал уведомления.
     */
    public function forChannel(NotificationChannel $channel): Notifier
    {
        return match ($channel) {
            NotificationChannel::Sms => $this->sms,
            NotificationChannel::Telegram => $this->telegram,
            NotificationChannel::Max => $this->max,
            NotificationChannel::Email => $this->email,
            NotificationChannel::Push => $this->push,
        };
    }
}
