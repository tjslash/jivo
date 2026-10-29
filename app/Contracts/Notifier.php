<?php

namespace App\Contracts;

interface Notifier
{
    /**
     * Отправляет уведомление.
     *
     * @param  string  $recipient  Получатель уведомления.
     * @param  string  $subject  Тема уведомления.
     * @param  string  $message  Сообщение уведомления.
     */
    public function send(string $recipient, string $subject, string $message): void;
}
