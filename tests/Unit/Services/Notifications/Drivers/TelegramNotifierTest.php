<?php

use App\Services\Notifications\Drivers\TelegramNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

it('sends a Telegram message to the configured chat', function (): void {
    config(['services.telegram.bot_token' => 'telegram-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bottelegram-test-token/sendMessage' => Http::response([
            'ok' => true,
            'result' => ['message_id' => 7],
        ]),
    ]);

    (new TelegramNotifier)->send('123456789', 'Новый чат', 'Текст уведомления');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/bottelegram-test-token/sendMessage'
        && $request->data() === [
            'chat_id' => '123456789',
            'text' => 'Текст уведомления',
        ]);
});

it('throws when the Telegram API rejects a message', function (): void {
    config(['services.telegram.bot_token' => 'telegram-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/bottelegram-test-token/sendMessage' => Http::response([
            'ok' => false,
            'description' => 'Чат не найден',
        ]),
    ]);

    expect(fn () => (new TelegramNotifier)->send('123456789', 'Тема', 'Текст'))
        ->toThrow(RuntimeException::class, 'Чат не найден');
});
