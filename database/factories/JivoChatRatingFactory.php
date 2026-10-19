<?php

namespace Database\Factories;

use App\Enums\JivoRating;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JivoChatRating>
 */
class JivoChatRatingFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jivo_rating_id' => fake()->uuid(),
            'rating' => fake()->randomElement(JivoRating::cases()),
            'comment' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Связывает создаваемую оценку с чатом.
     *
     * @return static Фабрика с созданной связью чата.
     */
    public function configure(): static
    {
        return $this->for(JivoChat::factory(), 'chat');
    }
}
