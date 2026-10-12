<?php

namespace Database\Factories;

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
        $channel = fake()->randomElement(['sms', 'telegram', 'max', 'email', 'push']);

        return [
            'user_id' => User::factory(),
            'channel' => $channel,
            'address' => match ($channel) {
                'sms' => fake()->e164PhoneNumber(),
                'telegram', 'max' => (string) fake()->numberBetween(1, 2_147_483_647),
                'email' => fake()->safeEmail(),
                'push' => Str::random(64),
            },
            'is_active' => true,
        ];
    }
}
