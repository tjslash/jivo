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
        $departmentId = Department::query()->inRandomOrder()->value('id');

        if ($departmentId === null) {
            return;
        }

        DistributionRule::factory()
            ->count(10)
            ->create([
                'department_id' => $departmentId,
                'conditions' => [
                    'match' => 'all',
                    'items' => [
                        ['field' => 'channel', 'operator' => 'equals', 'value' => '__unconfigured__'],
                    ],
                ],
                'actions' => [
                    'department_id' => $departmentId,
                    'user_id' => null,
                ],
                'is_active' => false,
            ]);
    }
}
