<?php

namespace App\Notifications\Jivo;

use App\Notifications\Channels\EmailNotificationChannel;

class EmailNotification extends ChatLifecycleNotification
{
    protected function channel(): string
    {
        return EmailNotificationChannel::class;
    }
}
