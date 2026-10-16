<?php

namespace Database\Factories;

use App\Enums\JivoMessageStatus;
use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JivoMessage>
 */
class JivoMessageFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jivoChatId = fake()->unique()->numberBetween(1, 2_147_483_647);

        return [
            'chat_id' => JivoChat::factory()->state([
                'jivo_chat_id' => $jivoChatId,
            ]),
            'jivo_chat_id' => $jivoChatId,
            'type' => 'text',
            'text' => fake()->sentence(),
            'direction' => fake()->randomElement(['incoming', 'outgoing']),
            'sender_id' => fake()->numerify('client-########'),
            'sender_name' => fake()->name(),
            'status' => JivoMessageStatus::Sended,
            'timestamp' => now()->timestamp,
            'meta' => [],
        ];
    }
}
