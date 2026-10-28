<?php

use App\Actions\Profile\UpdateManagerProfile;
use App\Enums\NotificationChannel;
use App\Enums\UserStatus;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('сохраняет данные профиля и загружает аватар', function (): void {
    Storage::fake('public');

    $user = User::factory()->create(['avatar' => null]);

    $updated = (new UpdateManagerProfile)->update(
        user: $user,
        name: 'Иванов Иван',
        email: 'ivanov@example.com',
        phone: '+7 900 000-00-00',
        position: 'Менеджер отдела ремонта',
        status: 'available',
        channels: [],
        avatar: UploadedFile::fake()->image('avatar.jpg', 120, 120),
    );

    expect($updated->name)->toBe('Иванов Иван')
        ->and($updated->email)->toBe('ivanov@example.com')
        ->and($updated->phone)->toBe('+7 900 000-00-00')
        ->and($updated->position)->toBe('Менеджер отдела ремонта')
        ->and($updated->status)->toBe(UserStatus::Available)
        ->and($updated->avatar)->toBeString();

    Storage::disk('public')->assertExists($updated->avatar);
});

it('заменяет предыдущий файл аватара при загрузке нового', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('avatars/old.jpg', 'старый аватар');

    $user = User::factory()->create(['avatar' => 'avatars/old.jpg']);

    $updated = (new UpdateManagerProfile)->update(
        user: $user,
        name: $user->name,
        email: $user->email,
        phone: null,
        position: null,
        status: 'available',
        channels: [],
        avatar: UploadedFile::fake()->image('new.jpg', 120, 120),
    );

    Storage::disk('public')->assertMissing('avatars/old.jpg');
    Storage::disk('public')->assertExists($updated->avatar);
});

it('возвращает публичный URL для локального аватара и внешней ссылки', function (): void {
    Storage::fake('public');

    $localUser = User::factory()->create(['avatar' => 'avatars/photo.jpg']);
    $externalUser = User::factory()->create(['avatar' => 'https://cdn.example.com/photo.jpg']);
    $emptyUser = User::factory()->create(['avatar' => null]);

    expect(UpdateManagerProfile::avatarUrl($localUser))
        ->toBe(Storage::disk('public')->url('avatars/photo.jpg'))
        ->and(UpdateManagerProfile::avatarUrl($externalUser))
        ->toBe('https://cdn.example.com/photo.jpg')
        ->and(UpdateManagerProfile::avatarUrl($emptyUser))
        ->toBeNull();
});

it('синхронизирует каналы оповещений и их идентификаторы', function (): void {
    Storage::fake('public');

    $user = User::factory()->create();

    NotificationSetting::factory()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Telegram,
        'address' => '111222333',
        'is_active' => true,
    ]);

    (new UpdateManagerProfile)->update(
        user: $user,
        name: $user->name,
        email: $user->email,
        phone: null,
        position: null,
        status: 'pause',
        channels: ['sms', 'email'],
        channelAddresses: [
            'telegram' => '111222333',
            'sms' => '+7 900 111-22-33',
            'email' => 'manager@example.com',
        ],
    );

    $settings = NotificationSetting::query()
        ->where('user_id', $user->id)
        ->get()
        ->keyBy(fn (NotificationSetting $setting): string => $setting->channel->value);

    expect($settings)->toHaveCount(5)
        ->and($settings['sms']->is_active)->toBeTrue()
        ->and($settings['sms']->address)->toBe('+7 900 111-22-33')
        ->and($settings['email']->is_active)->toBeTrue()
        ->and($settings['email']->address)->toBe('manager@example.com')
        ->and($settings['telegram']->is_active)->toBeFalse()
        ->and($settings['telegram']->address)->toBe('111222333')
        ->and($settings['max']->is_active)->toBeFalse()
        ->and($settings['max']->address)->toBeNull()
        ->and($settings['push']->is_active)->toBeFalse()
        ->and($user->fresh()->status)->toBe(UserStatus::Pause);
});
