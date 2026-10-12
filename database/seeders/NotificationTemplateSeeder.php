<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    /**
     * Создаёт тестовые шаблоны уведомлений.
     */
    public function run(): void
    {
        NotificationTemplate::factory()->count(5)->create();
    }
}
