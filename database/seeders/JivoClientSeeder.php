<?php

namespace Database\Seeders;

use App\Models\JivoClient;
use Illuminate\Database\Seeder;

class JivoClientSeeder extends Seeder
{
    /**
     * Создаёт тестовые записи клиентов Jivo.
     */
    public function run(): void
    {
        JivoClient::factory()->count(10)->create();
    }
}
