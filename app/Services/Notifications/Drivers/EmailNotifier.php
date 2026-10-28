<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class EmailNotifier implements Notifier
{
    /**
     * Отправляет уведомление по электронной почте.
     *
     * @param  string  $recipient  Получатель уведомления (email).
     * @param  string  $subject  Тема уведомления.
     * @param  string  $message  Сообщение уведомления.
     *
     * @throws \RuntimeException Если произошла ошибка при отправке.
     */
    public function send(string $recipient, string $subject, string $message): void
    {
        Mail::raw($message, function (Message $mail) use ($recipient, $subject): void {
            $mail->to($recipient)->subject($subject);
        });
    }
}
