<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * Определяет состояние журнала действий по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'department_id' => null,
            'action' => 'chat.created',
            'entity_type' => null,
            'entity_id' => null,
            'payload' => [
                'ip_address' => fake()->ipv4(),
            ],
            'created_at' => now(),
        ];
    }
}
