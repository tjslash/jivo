<?php

namespace Database\Factories;

use App\Models\JivoClient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JivoClient>
 */
class JivoClientFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jivo_client_id' => fake()->unique()->numerify('##########'),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->e164PhoneNumber(),
            'city' => fake()->randomElement(['Москва', 'Санкт-Петербург', 'Казань']),
            'description' => fake()->sentence(),
            'has_contacts' => true,
            'meta' => [],
        ];
    }
}
