<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;

class MaxNotificationChannel extends NotificationChannelAdapter
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::Max;
    }
}
