<?php

namespace Database\Factories;

use App\Enums\CrmRequestStatus;
use App\Models\CrmRequest;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CrmRequest>
 */
class CrmRequestFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chat_id' => JivoChat::factory(),
            'user_id' => User::factory(),
            'phone' => fake()->numerify('+7##########'),
            'name' => fake()->name(),
            'title' => 'Обращение в Jivo №'.fake()->numberBetween(1, 99999),
            'city' => fake()->city(),
            'email' => fake()->safeEmail(),
            'comment' => fake()->sentence(),
            'status' => CrmRequestStatus::Pending,
        ];
    }
}
