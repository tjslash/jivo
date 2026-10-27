<?php

use App\Contracts\Notifier;
use App\Enums\NotificationChannel;
use App\Services\Notifications\Drivers\EmailNotifier;
use App\Services\Notifications\Drivers\MaxNotifier;
use App\Services\Notifications\Drivers\SmsNotifier;
use App\Services\Notifications\Drivers\TelegramNotifier;
use App\Services\Notifications\NotifierManager;
use LogicException;

dataset('notifier driver mappings', [
    'SMS' => [NotificationChannel::Sms, SmsNotifier::class],
    'Telegram' => [NotificationChannel::Telegram, TelegramNotifier::class],
    'MAX' => [NotificationChannel::Max, MaxNotifier::class],
    'e-mail' => [NotificationChannel::Email, EmailNotifier::class],
]);

it('returns the notifier implementing the channel contract', function (
    NotificationChannel $channel,
    string $notifierClass,
): void {
    expect(app(NotifierManager::class)->forChannel($channel))
        ->toBeInstanceOf($notifierClass)
        ->toBeInstanceOf(Notifier::class);
})->with('notifier driver mappings');

it('rejects the push channel until its notifier is implemented', function (): void {
    expect(fn () => app(NotifierManager::class)->forChannel(NotificationChannel::Push))
        ->toThrow(LogicException::class);
});
