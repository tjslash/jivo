<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Заполняет базу данных начальными данными приложения.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $this->call([
            AccessControlSeeder::class,
            JivoClientSeeder::class,
            DepartmentSeeder::class,
            JivoChatSeeder::class,
            JivoMessageSeeder::class,
            JivoAttachmentSeeder::class,
            DistributionRuleSeeder::class,
            NotificationTemplateSeeder::class,
            NotificationSettingSeeder::class,
        ]);
    }
}
