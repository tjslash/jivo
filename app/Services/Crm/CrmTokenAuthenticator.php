<?php

namespace App\Services\Crm;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class CrmTokenAuthenticator
{
    /**
     * Проверяет одноразовый токен через CRM и возвращает подтверждённые данные пользователя.
     *
     * @param  string  $token  Одноразовый токен для проверки в CRM.
     * @return array{id: int, name: string, email: string, order_group?: int|null, phone?: string|null, position?: string|null, avatar?: string|null}|null
     */
    public function authenticate(string $token): ?array
    {
        $url = config('services.crm.token_validation_url');
        $clientId = config('services.crm.client_id');
        $clientSecret = config('services.crm.client_secret');

        if (empty($url) || empty($clientId) || empty($clientSecret)) {
            throw new CrmAuthenticationException('Не настроено серверное подключение к CRM.');
        }

        $response = Http::acceptJson()
            ->asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->timeout(5)
            ->post($url, ['token' => $token]);

        if (! $response->successful()) {
            throw new CrmAuthenticationException('CRM не смогла проверить токен.');
        }

        $payload = $response->json();

        if (! is_array($payload) || ! array_key_exists('active', $payload) || ! is_bool($payload['active'])) {
            throw new CrmAuthenticationException('CRM вернула некорректный ответ проверки токена.');
        }

        if (! $payload['active']) {
            return null;
        }

        if (! is_int($payload['exp'] ?? null)
            || ! is_array($payload['user'] ?? null)
            || ! is_int($payload['user']['id'] ?? null)) {
            throw new CrmAuthenticationException('CRM вернула некорректные данные токена или пользователя.');
        }

        $validator = Validator::make($payload, [
            'exp' => ['required', 'integer'],
            'user' => ['required', 'array'],
            'user.id' => ['required', 'integer', 'min:1'],
            'user.name' => ['required', 'string', 'max:255'],
            'user.email' => ['required', 'email', 'max:255'],
            'user.order_group' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'user.phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'user.position' => ['sometimes', 'nullable', 'string', 'max:64'],
            'user.avatar' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ]);

        if ($validator->fails()) {
            throw new CrmAuthenticationException('CRM вернула некорректные данные пользователя.');
        }

        $validated = $validator->validated();

        if ($validated['exp'] <= now()->timestamp) {
            return null;
        }

        return $validated['user'];
    }
}
