<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramNotifier implements Notifier
{
    /**
     * Отправляет уведомление пользователю по Telegram.
     *
     * @param  string  $recipient  Идентификатор чата получателя.
     * @param  string  $subject  Заголовок уведомления (не используется в Telegram).
     * @param  string  $message  Текст уведомления.
     *
     * @throws RuntimeException Если произошла ошибка при отправке.
     */
    public function send(string $recipient, string $subject, string $message): void
    {
        $botToken = config('services.telegram.bot_token');

        if (! is_string($botToken) || trim($botToken) === '') {
            throw new RuntimeException('Не задан токен Telegram-бота.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(10)
            ->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $recipient,
                'text' => $message,
            ])
            ->throw();

        if ($response->json('ok') !== true) {
            $description = $response->json('description');
            $error = is_string($description) ? ': '.$description : '';

            throw new RuntimeException('Telegram API отклонил отправку'.$error);
        }
    }
}
