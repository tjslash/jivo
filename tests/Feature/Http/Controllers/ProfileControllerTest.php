<?php

use App\Enums\NotificationChannel;
use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
    Storage::fake('public');
});

it('показывает страницу профиля авторизованному менеджеру', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($manager)
        ->get(route('profile.index'))
        ->assertOk()
        ->assertViewIs('profile')
        ->assertSee('profile-app');
});

it('возвращает данные профиля вместе с отделом и каналами оповещений', function (): void {
    $manager = User::factory()->create([
        'name' => 'Иванов Иван',
        'position' => 'Менеджер отдела ремонта',
    ]);
    $manager->assignRole(AccessControl::MANAGER);

    $department = Department::factory()->create(['name' => 'Ремонт']);
    $manager->departments()->attach($department);

    NotificationSetting::factory()->create([
        'user_id' => $manager->id,
        'channel' => NotificationChannel::Telegram,
        'address' => '123456789',
        'is_active' => true,
    ]);
    NotificationSetting::factory()->create([
        'user_id' => $manager->id,
        'channel' => NotificationChannel::Sms,
        'address' => '+7 900 000-00-00',
        'is_active' => false,
    ]);

    $this->actingAs($manager)
        ->getJson(route('profile.data'))
        ->assertOk()
        ->assertJsonPath('profile.name', 'Иванов Иван')
        ->assertJsonPath('profile.position', 'Менеджер отдела ремонта')
        ->assertJsonPath('profile.departments.0', 'Ремонт')
        ->assertJsonPath('profile.channels.telegram.is_active', true)
        ->assertJsonPath('profile.channels.telegram.address', '123456789')
        ->assertJsonPath('profile.channels.sms.is_active', false)
        ->assertJsonPath('profile.channels.sms.address', '+7 900 000-00-00')
        ->assertJsonPath('profile.channels.max.is_active', false)
        ->assertJsonPath('profile.channels.max.address', null);
});

it('сохраняет данные профиля, каналы оповещений и статус доступности', function (): void {
    Queue::fake([PersistAuditLog::class]);

    $manager = User::factory()->create(['status' => 'available']);
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => 'Петров Пётр',
            'email' => 'petrov@example.com',
            'phone' => '+7 900 111-22-33',
            'position' => 'Менеджер отдела продаж',
            'status' => 'pause',
            'channels' => ['telegram', 'email'],
            'channel_addresses' => [
                'telegram' => '111222333',
                'email' => 'petrov@example.com',
            ],
        ])
        ->assertOk()
        ->assertJsonPath('profile.name', 'Петров Пётр')
        ->assertJsonPath('profile.phone', '+7 900 111-22-33')
        ->assertJsonPath('profile.position', 'Менеджер отдела продаж')
        ->assertJsonPath('profile.status', 'pause')
        ->assertJsonPath('profile.channels.telegram.is_active', true)
        ->assertJsonPath('profile.channels.telegram.address', '111222333')
        ->assertJsonPath('profile.channels.email.is_active', true)
        ->assertJsonPath('profile.channels.email.address', 'petrov@example.com')
        ->assertJsonPath('profile.channels.sms.is_active', false);

    expect($manager->fresh()->name)->toBe('Петров Пётр')
        ->and($manager->fresh()->status->value)->toBe('pause')
        ->and($manager->fresh()->phone)->toBe('+7 900 111-22-33')
        ->and(
            $manager->notificationSettings()
                ->where('channel', NotificationChannel::Telegram)
                ->value('address'),
        )->toBe('111222333');

    Queue::assertPushed(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'user.profile_updated'
            && $job->userId === $manager->id,
    );
    Queue::assertPushed(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'user.status_changed'
            && $job->payload['old'] === 'available'
            && $job->payload['new'] === 'pause',
    );
});

it('загружает аватар и возвращает его URL при сохранении', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $response = $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'available',
            'channels' => [],
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 100, 100),
        ])
        ->assertOk();

    $avatar = $manager->fresh()->avatar;

    expect($avatar)->toBeString();
    Storage::disk('public')->assertExists($avatar);
    $response->assertJsonPath('profile.avatar_url', Storage::disk('public')->url($avatar));
});

it('отклоняет неверные данные профиля', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $other = User::factory()->create();

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $other->email,
            'status' => 'available',
            'channels' => [],
        ], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('email');

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'unknown-status',
            'channels' => [],
        ], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('status');

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'available',
            'channels' => [],
            'avatar' => UploadedFile::fake()->create('avatar.txt', 100),
        ], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('avatar');
});

it('требует идентификатор для включённого канала оповещений', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'available',
            'channels' => ['sms'],
            'channel_addresses' => ['sms' => ''],
        ], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('channel_addresses.sms');

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'available',
            'channels' => ['email'],
            'channel_addresses' => ['email' => 'not-an-email'],
        ], ['Accept' => 'application/json'])
        ->assertJsonValidationErrors('channel_addresses.email');
});

it('не показывает профиль неавторизованному пользователю', function (): void {
    $this->get(route('profile.index'))->assertRedirect();
    $this->getJson(route('profile.data'))->assertUnauthorized();
});

it('отключает канал и очищает адрес, даже если для канала есть дубликаты настроек', function (): void {
    Queue::fake([PersistAuditLog::class]);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Telegram,
        'address' => '1949926739',
        'is_active' => true,
    ]);
    NotificationSetting::factory()->for($manager)->create([
        'channel' => NotificationChannel::Telegram,
        'address' => '555',
        'is_active' => true,
    ]);

    $this->actingAs($manager)
        ->patch(route('profile.update'), [
            'name' => $manager->name,
            'email' => $manager->email,
            'status' => 'available',
            'channels' => ['email'],
            'channel_addresses' => [
                'telegram' => '',
                'email' => 'petrov@example.com',
            ],
        ])
        ->assertOk()
        ->assertJsonPath('profile.channels.telegram.is_active', false)
        ->assertJsonPath('profile.channels.telegram.address', null);

    expect($manager->notificationSettings()->where('channel', NotificationChannel::Telegram)->count())->toBe(1);
});
