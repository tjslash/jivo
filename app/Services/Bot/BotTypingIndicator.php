<?php

namespace App\Services\Bot;

use App\Models\JivoChat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class BotTypingIndicator
{
    public const INTERVAL_SECONDS = 3;

    public const MAX_SECONDS = 180;

    /**
     * Запускает фоновый процесс, повторно отправляющий BOT_TYPING.
     *
     * @param  JivoChat  $chat  Чат, в котором бот готовит ответ.
     * @return string Токен для остановки индикатора.
     */
    public function start(JivoChat $chat): string
    {
        $token = (string) Str::uuid();
        Cache::put(self::cacheKey($token), true, self::MAX_SECONDS + 30);

        if (! app()->runningUnitTests()) {
            Process::timeout(self::MAX_SECONDS + 30)->start([
                PHP_BINARY,
                base_path('artisan'),
                'bot:typing',
                (string) $chat->id,
                $token,
            ]);
        }

        return $token;
    }

    /**
     * Останавливает отправку BOT_TYPING.
     *
     * @param  string  $token  Токен, полученный при запуске.
     */
    public function stop(string $token): void
    {
        Cache::forget(self::cacheKey($token));
    }

    /**
     * Проверяет, что индикатор еще должен отправляться.
     *
     * @param  string  $token  Токен индикатора.
     * @return bool Признак активности индикатора.
     */
    public function isActive(string $token): bool
    {
        return Cache::has(self::cacheKey($token));
    }

    /**
     * Формирует ключ кеша для токена.
     *
     * @param  string  $token  Токен индикатора.
     * @return string Ключ кеша.
     */
    private static function cacheKey(string $token): string
    {
        return 'bot-typing:'.$token;
    }
}
