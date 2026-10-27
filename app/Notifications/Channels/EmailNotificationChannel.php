<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;

class EmailNotificationChannel extends NotificationChannelAdapter
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::Email;
    }
}
