<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DistributionRule;
use Illuminate\Database\Seeder;

class DistributionRuleSeeder extends Seeder
{
    /**
     * Создаёт тестовые правила распределения сообщений.
     */
    public function run(): void
    {
        DistributionRule::factory()
            ->count(10)
            ->create([
                'department_id' => Department::query()->inRandomOrder()->value('id'),
            ]);
    }
}
