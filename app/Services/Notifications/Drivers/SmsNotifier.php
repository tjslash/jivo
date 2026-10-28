<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SmsNotifier implements Notifier
{
    /**
     * Отправляет уведомление по SMS.
     *
     * @param  string  $recipient  Номер телефона получателя.
     * @param  string  $subject  Заголовок уведомления (не используется в SMS).
     * @param  string  $message  Текст уведомления.
     *
     * @throws RuntimeException Если произошла ошибка при отправке.
     */
    public function send(string $recipient, string $subject, string $message): void
    {
        $apiKey = config('services.sms.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new RuntimeException('Не задан ключ API для отправки СМС.');
        }

        $response = Http::asForm()
            ->connectTimeout(5)
            ->timeout(10)
            ->post('https://htmlweb.ru/sendsms/api.php', [
                'send_sms' => 1,
                'json' => 1,
                'api_key' => $apiKey,
                'sms_to' => $recipient,
                'sms_text' => $message,
            ])
            ->throw();

        $result = $response->json();

        if (! is_array($result)) {
            throw new RuntimeException('SMS API вернул ответ в неподдерживаемом формате.');
        }

        $errors = [];

        if (is_string($result['error'] ?? null) && $result['error'] !== '') {
            $errors[] = $result['error'];
        }

        foreach ($result['sms'] ?? [] as $smsResult) {
            if (is_array($smsResult) && is_string($smsResult['error'] ?? null) && $smsResult['error'] !== '') {
                $errors[] = $smsResult['error'];
            }
        }

        if ($errors !== []) {
            throw new RuntimeException('SMS API отклонил отправку: '.implode('; ', $errors));
        }
    }
}
