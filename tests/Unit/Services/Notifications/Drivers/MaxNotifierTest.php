<?php

use App\Services\Notifications\Drivers\MaxNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

it('sends a MAX message using the configured API token', function (): void {
    config(['services.max.api_token' => 'max-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'app.api-messenger.com/max-v1/checkNumber*' => Http::response(['status' => 'OK', 'result' => ['chatId' => 555]]),
        'app.api-messenger.com/max-v1/sendMessage*' => Http::response([
            'status' => 'OK',
            'message' => 'Successfully added 1',
            'internalId' => ['message-id'],
        ]),
    ]);

    (new MaxNotifier)->send('123456789', 'Новый чат', 'Текст уведомления');

    Http::assertSent(fn (Request $request): bool => str_starts_with(
        $request->url(),
        'https://app.api-messenger.com/max-v1/sendMessage?token=max-test-token',
    )
        && $request->data() === [[
            'chatId' => 555,
            'message' => 'Текст уведомления',
        ]]);
});

it('throws when the MAX API rejects a message', function (): void {
    config(['services.max.api_token' => 'max-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'app.api-messenger.com/max-v1/checkNumber*' => Http::response(['status' => 'OK', 'result' => ['chatId' => 555]]),
        'app.api-messenger.com/max-v1/sendMessage*' => Http::response([
            'status' => 'ERROR',
            'message' => 'Чат не найден',
        ]),
    ]);

    expect(fn () => (new MaxNotifier)->send('123456789', 'Тема', 'Текст'))
        ->toThrow(RuntimeException::class, 'Чат не найден');
});

it('throws when the phone number is not registered in MAX', function (): void {
    config(['services.max.api_token' => 'max-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'app.api-messenger.com/max-v1/checkNumber*' => Http::response(['status' => 'OK', 'result' => []]),
    ]);

    expect(fn () => (new MaxNotifier)->send('79990000000', 'Тема', 'Текст'))
        ->toThrow(RuntimeException::class, 'не нашёл чат');

    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'sendMessage'));
});

it('throws when the MAX API fails to check the phone number', function (): void {
    config(['services.max.api_token' => 'max-test-token']);
    Http::preventStrayRequests();
    Http::fake([
        'app.api-messenger.com/max-v1/checkNumber*' => Http::response(['status' => 'ERROR', 'message' => 'Неверный токен']),
    ]);

    expect(fn () => (new MaxNotifier)->send('79990000000', 'Тема', 'Текст'))
        ->toThrow(RuntimeException::class, 'Неверный токен');
});
