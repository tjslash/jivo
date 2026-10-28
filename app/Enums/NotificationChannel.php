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

    /**
     * Возвращает каналы, доступные для настройки в профиле менеджера.
     *
     * @return list<self>
     */
    public static function profileCases(): array
    {
        return [
            self::Telegram,
            self::Sms,
            self::Max,
            self::Email,
            self::Push,
        ];
    }
}
