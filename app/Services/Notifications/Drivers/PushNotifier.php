<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use App\Events\BrowserPushNotificationSent;
use InvalidArgumentException;

class PushNotifier implements Notifier
{
    /**
     * Отправляет push в браузер менеджера через приватный канал Reverb.
     *
     * @param  string  $recipient  Идентификатор пользователя-получателя.
     * @param  string  $subject  Заголовок оповещения.
     * @param  string  $message  Текст оповещения.
     *
     * @throws InvalidArgumentException Если идентификатор пользователя некорректен.
     */
    public function send(string $recipient, string $subject, string $message): void
    {
        if (! ctype_digit($recipient)) {
            throw new InvalidArgumentException('Для push-оповещения требуется идентификатор пользователя.');
        }

        BrowserPushNotificationSent::dispatch((int) $recipient, $subject, $message);
    }
}
