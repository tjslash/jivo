<?php

namespace Database\Factories;

use App\Models\JivoChat;
use App\Models\JivoClient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JivoChat>
 */
class JivoChatFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jivoClientId = fake()->unique()->numerify('##########');

        return [
            'jivo_chat_id' => fake()->unique()->numberBetween(1, 2_147_483_647),
            'jivo_client_id' => $jivoClientId,
            'client_id' => JivoClient::factory()->state([
                'jivo_client_id' => $jivoClientId,
            ]),
            'channel_id' => fake()->numerify('########'),
            'channel_type' => fake()->randomElement([
                'widget',
                'drom',
                'avito',
            ]),
            'url' => fake()->url(),
            'status' => fake()->randomElement([
                'active',
                'accepted',
                'closed',
                'offline',
            ]),
            'accepted_at' => now(),
            'finished_at' => null,
            'meta' => [],
        ];
    }
}
