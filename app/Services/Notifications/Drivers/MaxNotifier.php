<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MaxNotifier implements Notifier
{
    public function send(string $recipient, string $subject, string $message): void
    {
        $apiToken = config('services.max.api_token');

        if (! is_string($apiToken) || trim($apiToken) === '') {
            throw new RuntimeException('Не задан токен API MAX.');
        }

        $response = Http::asJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->withQueryParameters(['token' => $apiToken])
            ->post('https://app.api-messenger.com/max-v1/sendMessage', [
                [
                    'chatId' => $recipient,
                    'message' => $message,
                ],
            ])
            ->throw();

        $status = $response->json('status');

        if ($status !== 'OK') {
            $description = $response->json('message');
            $error = is_string($description) ? ': '.$description : '';

            throw new RuntimeException('MAX API вернул некорректный статус отправки'.$error);
        }
    }
}
