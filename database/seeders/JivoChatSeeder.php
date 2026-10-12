<?php

namespace Database\Seeders;

use App\Models\JivoChat;
use Illuminate\Database\Seeder;

class JivoChatSeeder extends Seeder
{
    /**
     * Создаёт тестовые чаты Jivo.
     */
    public function run(): void
    {
        JivoChat::factory()->count(10)->create();
    }
}
