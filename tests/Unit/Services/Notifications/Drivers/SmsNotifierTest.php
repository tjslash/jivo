<?php

use App\Services\Notifications\Drivers\SmsNotifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

it('sends an SMS using the configured HTMLWeb API key', function (): void {
    config(['services.sms.api_key' => 'sms-test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'htmlweb.ru/sendsms/api.php' => Http::response([
            'phone' => '+79990000001',
            'sms_id' => 42,
            'cost' => 1,
        ]),
    ]);

    (new SmsNotifier)->send('+79990000001', 'Новый чат', 'Текст уведомления');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://htmlweb.ru/sendsms/api.php'
        && $request->data()['api_key'] === 'sms-test-key'
        && $request->data()['sms_to'] === '+79990000001'
        && $request->data()['sms_text'] === 'Текст уведомления'
        && (int) $request->data()['send_sms'] === 1);
});

it('throws when the HTMLWeb API rejects an SMS', function (): void {
    config(['services.sms.api_key' => 'sms-test-key']);
    Http::preventStrayRequests();
    Http::fake([
        'htmlweb.ru/sendsms/api.php' => Http::response([
            'sms' => [['error' => 'Некорректный номер']],
        ]),
    ]);

    expect(fn () => (new SmsNotifier)->send('+79990000001', 'Тема', 'Текст'))
        ->toThrow(RuntimeException::class, 'Некорректный номер');
});
