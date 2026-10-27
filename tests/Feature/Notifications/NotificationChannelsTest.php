<?php

use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Models\JivoChat;
use App\Models\NotificationSetting;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Notifications\Channels\EmailNotificationChannel;
use App\Notifications\Channels\MaxNotificationChannel;
use App\Notifications\Channels\SmsNotificationChannel;
use App\Notifications\Channels\TelegramNotificationChannel;
use App\Notifications\Jivo\EmailNotification;
use App\Notifications\Jivo\MaxNotification;
use App\Notifications\Jivo\SmsNotification;
use App\Notifications\Jivo\TelegramNotification;
use App\Services\Notifications\Drivers\EmailNotifier;
use App\Services\Notifications\Drivers\MaxNotifier;
use App\Services\Notifications\Drivers\SmsNotifier;
use App\Services\Notifications\Drivers\TelegramNotifier;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Support\Facades\Notification;
use Mockery;

dataset('configured notification channels', [
    'SMS' => [NotificationChannel::Sms, SmsNotificationChannel::class, SmsNotification::class, SmsNotifier::class, '+79990000001'],
    'Telegram' => [NotificationChannel::Telegram, TelegramNotificationChannel::class, TelegramNotification::class, TelegramNotifier::class, '123456789'],
    'MAX' => [NotificationChannel::Max, MaxNotificationChannel::class, MaxNotification::class, MaxNotifier::class, '987654321'],
    'e-mail' => [NotificationChannel::Email, EmailNotificationChannel::class, EmailNotification::class, EmailNotifier::class, 'manager@example.com'],
]);

it('renders and delivers a chat notification through the manager configured channel', function (
    NotificationChannel $channel,
    string $channelClass,
    string $notificationClass,
    string $notifierClass,
    string $address,
): void {
    $this->travelTo('2026-10-20 00:10:00');

    $manager = User::factory()->create(['name' => 'Менеджер']);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => $channel,
        'address' => $address,
        'is_active' => true,
    ]);
    $chat = JivoChat::factory()->create([
        'channel_type' => 'avito',
        'created_at' => now()->subMinutes(7),
    ]);
    $chat->client()->update(['name' => 'Клиент']);
    NotificationTemplate::factory()->create([
        'channel' => $channel,
        'subject' => NotificationTemplateSubject::NewChat,
        'body' => 'Оповещение: {client_name} — {channel}, {minutes}, {user_name}.',
    ]);

    $notifier = Mockery::mock($notifierClass);
    $notifier->shouldReceive('send')
        ->once()
        ->with($address, NotificationTemplateSubject::NewChat->value, 'Оповещение: Клиент — avito, 7, Менеджер.');
    $this->app->instance($notifierClass, $notifier);

    $notification = new $notificationClass($chat->id, NotificationTemplateSubject::NewChat);

    expect($notification->via($manager))->toBe([$channelClass]);

    Notification::sendNow($manager, $notification);
})->with('configured notification channels');

it('does not route chat notifications to the not-yet-supported push channel', function (): void {
    $manager = User::factory()->create();
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Push,
        'is_active' => true,
    ]);
    $chat = JivoChat::factory()->create();
    Notification::fake();

    app(JivoChatNotificationDispatcher::class)->send(
        $manager,
        $chat,
        NotificationTemplateSubject::NewChat,
    );

    Notification::assertNothingSent();
});

it('dispatches separate notifications for each active manager channel only', function (): void {
    $manager = User::factory()->create();
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Sms,
        'address' => '+79990000001',
        'is_active' => true,
    ]);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Telegram,
        'address' => '123456789',
        'is_active' => true,
    ]);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Email,
        'address' => 'manager@example.com',
        'is_active' => false,
    ]);
    $chat = JivoChat::factory()->create();
    Notification::fake();

    app(JivoChatNotificationDispatcher::class)->send(
        $manager,
        $chat,
        NotificationTemplateSubject::NewChat,
    );

    Notification::assertSentTo($manager, SmsNotification::class);
    Notification::assertSentTo($manager, TelegramNotification::class);
    Notification::assertNotSentTo($manager, EmailNotification::class);
});
