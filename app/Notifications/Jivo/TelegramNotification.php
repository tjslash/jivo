<?php

namespace App\Notifications\Jivo;

use App\Notifications\Channels\TelegramNotificationChannel;

class TelegramNotification extends ChatLifecycleNotification
{
    protected function channel(): string
    {
        return TelegramNotificationChannel::class;
    }
}
