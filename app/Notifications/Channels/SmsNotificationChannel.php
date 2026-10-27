<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;

class SmsNotificationChannel extends NotificationChannelAdapter
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::Sms;
    }
}
