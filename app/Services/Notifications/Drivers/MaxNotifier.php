<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MaxNotifier implements Notifier
{
    private const BASE_URL = 'https://app.api-messenger.com/max-v1';

    /**
     * Отправляет уведомление через MAX API.
     *
     * @param  string  $recipient  Получатель уведомления (номер телефона).
     * @param  string  $subject  Тема уведомления.
     * @param  string  $message  Сообщение уведомления.
     *
     * @throws RuntimeException Если не задан токен API или произошла ошибка при отправке.
     */
    public function send(string $recipient, string $subject, string $message): void
    {
        $apiToken = $this->apiToken();
        $chatId = $this->chatId($recipient, $apiToken);

        $response = $this->request($apiToken)
            ->post(self::BASE_URL.'/sendMessage', [
                [
                    'chatId' => $chatId,
                    'message' => $message,
                ],
            ])
            ->throw();

        if ($response->json('status') !== 'OK') {
            $description = $response->json('message');
            $error = is_string($description) ? ': '.$description : '';

            throw new RuntimeException('MAX API вернул некорректный статус отправки'.$error);
        }
    }

    /**
     * Возвращает токен API из конфигурации.
     *
     * @throws RuntimeException Если токен не задан.
     */
    private function apiToken(): string
    {
        $apiToken = config('services.max.api_token');

        if (! is_string($apiToken) || trim($apiToken) === '') {
            throw new RuntimeException('Не задан токен API MAX.');
        }

        return $apiToken;
    }

    /**
     * Создаёт HTTP-запрос к MAX API с таймаутами и токеном.
     *
     * @param  string  $apiToken  Токен API.
     * @param  array<string, string>  $query  Дополнительные параметры запроса.
     */
    private function request(string $apiToken, array $query = []): PendingRequest
    {
        return Http::asJson()
            ->connectTimeout(5)
            ->timeout(10)
            ->withQueryParameters(['token' => $apiToken, ...$query]);
    }

    /**
     * Возвращает chatId получателя, кэшируя только успешный результат.
     *
     * @param  string  $recipient  Номер телефона получателя.
     * @param  string  $apiToken  Токен API.
     *
     * @throws RuntimeException Если номер не найден в MAX.
     */
    private function chatId(string $recipient, string $apiToken): int
    {
        $cacheKey = 'max_chat_id_'.$recipient;
        $cached = Cache::get($cacheKey);

        if (is_int($cached)) {
            return $cached;
        }

        $response = $this->request($apiToken, ['phone' => $recipient])
            ->get(self::BASE_URL.'/checkNumber')
            ->throw();

        if ($response->json('status') !== 'OK') {
            $description = $response->json('message');
            $error = is_string($description) ? ': '.$description : '';

            throw new RuntimeException('MAX API вернул ошибку'.$error);
        }

        $chatId = $response->json('result.chatId');

        if (! is_numeric($chatId) || (int) $chatId === 0) {
            throw new RuntimeException('MAX API не нашёл чат для указанного номера.');
        }

        Cache::forever($cacheKey, (int) $chatId);

        return (int) $chatId;
    }
}
