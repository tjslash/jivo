<?php

namespace App\Notifications\Jivo;

use App\Notifications\Channels\SmsNotificationChannel;

class SmsNotification extends ChatLifecycleNotification
{
    protected function channel(): string
    {
        return SmsNotificationChannel::class;
    }
}
