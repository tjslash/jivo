<?php

namespace App\Enums;

enum NotificationChannel: string
{
    /**
     * СМС
     */
    case Sms = 'sms';

    /**
     * Телеграм
     */
    case Telegram = 'telegram';

    /**
     * Макс
     */
    case Max = 'max';

    /**
     * E-mail
     */
    case Email = 'email';

    /**
     * Пуш в браузер
     */
    case Push = 'push';
}
