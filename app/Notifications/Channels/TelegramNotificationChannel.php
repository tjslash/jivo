<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;

class TelegramNotificationChannel extends NotificationChannelAdapter
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::Telegram;
    }
}
