<?php

use App\Contracts\Notifier;
use App\Enums\NotificationChannel;
use App\Services\Notifications\Drivers\EmailNotifier;
use App\Services\Notifications\Drivers\MaxNotifier;
use App\Services\Notifications\Drivers\PushNotifier;
use App\Services\Notifications\Drivers\SmsNotifier;
use App\Services\Notifications\Drivers\TelegramNotifier;
use App\Services\Notifications\NotifierManager;

dataset('notifier driver mappings', [
    'SMS' => [NotificationChannel::Sms, SmsNotifier::class],
    'Telegram' => [NotificationChannel::Telegram, TelegramNotifier::class],
    'MAX' => [NotificationChannel::Max, MaxNotifier::class],
    'e-mail' => [NotificationChannel::Email, EmailNotifier::class],
    'push' => [NotificationChannel::Push, PushNotifier::class],
]);

it('returns the notifier implementing the channel contract', function (
    NotificationChannel $channel,
    string $notifierClass,
): void {
    expect(app(NotifierManager::class)->forChannel($channel))
        ->toBeInstanceOf($notifierClass)
        ->toBeInstanceOf(Notifier::class);
})->with('notifier driver mappings');
