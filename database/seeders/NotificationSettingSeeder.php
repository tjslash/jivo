<?php

namespace Database\Seeders;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSettingSeeder extends Seeder
{
    /**
     * Создаёт настройки уведомлений для пользователя.
     */
    public function run(): void
    {
        $userId = User::query()->inRandomOrder()->value('id')
            ?? User::factory()->create()->id;

        NotificationSetting::factory()
            ->count(5)
            ->create([
                'user_id' => $userId,
            ]);
    }
}
