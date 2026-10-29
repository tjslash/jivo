<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Models\NotificationSetting;
use App\Models\User;

class PushNotificationChannel extends NotificationChannelAdapter
{
    protected function channel(): NotificationChannel
    {
        return NotificationChannel::Push;
    }

    /**
     * Push адресуется самому пользователю, отдельный адрес не нужен.
     *
     * @param  User  $user  Пользователь, которому отправляется уведомление.
     * @param  NotificationSetting  $setting  Настройка уведомлений для пользователя.
     */
    protected function recipientAddress(User $user, NotificationSetting $setting): string
    {
        return (string) $user->id;
    }
}
