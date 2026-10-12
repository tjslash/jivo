<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Создаёт тестовые отделы.
     */
    public function run(): void
    {
        Department::factory()
            ->count(5)
            ->create([
                'rop_id' => User::query()->inRandomOrder()->value('id'),
            ]);
    }
}
