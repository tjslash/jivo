<?php

namespace App\Notifications\Jivo;

use App\Notifications\Channels\PushNotificationChannel;

class PushNotification extends ChatLifecycleNotification
{
    protected function channel(): string
    {
        return PushNotificationChannel::class;
    }
}
