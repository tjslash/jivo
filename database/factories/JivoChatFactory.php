<?php

namespace Database\Factories;

use App\Enums\ChatChannel;
use App\Enums\JivoChatStatus;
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
                ChatChannel::Widget->value,
                ChatChannel::Drom->value,
                ChatChannel::Avito->value,
            ]),
            'url' => fake()->url(),
            'status' => fake()->randomElement([
                JivoChatStatus::Active->value,
                JivoChatStatus::Accepted->value,
                JivoChatStatus::Closed->value,
                JivoChatStatus::Offline->value,
            ]),
            'accepted_at' => now(),
            'finished_at' => null,
            'meta' => [],
        ];
    }
}
