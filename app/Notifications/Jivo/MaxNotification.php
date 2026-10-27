<?php

namespace App\Notifications\Jivo;

use App\Notifications\Channels\MaxNotificationChannel;

class MaxNotification extends ChatLifecycleNotification
{
    protected function channel(): string
    {
        return MaxNotificationChannel::class;
    }
}
