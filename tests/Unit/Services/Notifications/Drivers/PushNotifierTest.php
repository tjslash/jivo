<?php

use App\Events\BrowserPushNotificationSent;
use App\Services\Notifications\Drivers\PushNotifier;
use Illuminate\Support\Facades\Event;

it('broadcasts the push event for the recipient user', function (): void {
    Event::fake([BrowserPushNotificationSent::class]);

    (new PushNotifier)->send('15', 'Новый чат', 'Текст уведомления');

    Event::assertDispatched(
        BrowserPushNotificationSent::class,
        fn (BrowserPushNotificationSent $event): bool => $event->userId === 15
            && $event->broadcastAs() === 'browser.push'
            && $event->broadcastWith() === ['title' => 'Новый чат', 'message' => 'Текст уведомления'],
    );
});

it('rejects a recipient that is not a user identifier', function (): void {
    expect(fn () => (new PushNotifier)->send('abc', 'Новый чат', 'Текст'))
        ->toThrow(InvalidArgumentException::class);
});
