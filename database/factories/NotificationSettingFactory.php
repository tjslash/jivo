<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NotificationSetting>
 */
class NotificationSettingFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var NotificationChannel $channel */
        $channel = fake()->randomElement(NotificationChannel::cases());

        return [
            'user_id' => User::factory(),
            'channel' => $channel,
            'address' => match ($channel) {
                NotificationChannel::Sms => fake()->e164PhoneNumber(),
                NotificationChannel::Telegram, NotificationChannel::Max => (string) fake()->numberBetween(1, 2_147_483_647),
                NotificationChannel::Email => fake()->safeEmail(),
                NotificationChannel::Push => Str::random(64),
            },
            'is_active' => true,
        ];
    }
}
