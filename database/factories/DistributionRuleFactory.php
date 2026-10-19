<?php

namespace Database\Factories;

use App\Models\DistributionRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DistributionRule>
 */
class DistributionRuleFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => null,
            'name' => fake()->words(3, true),
            'conditions' => json_encode([], JSON_THROW_ON_ERROR),
            'actions' => json_encode([], JSON_THROW_ON_ERROR),
            'ai_description' => fake()->paragraph(),
            'is_active' => false,
            'priority' => fake()->numberBetween(0, 100),
        ];
    }
}
