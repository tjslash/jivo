<?php

namespace Database\Factories;

use App\Models\JivoAttachment;
use App\Models\JivoMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JivoAttachment>
 */
class JivoAttachmentFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(['VIDEO', 'PHOTO', 'AUDIO', 'VOICE', 'DOCUMENT', 'STICKER']);

        return [
            'jivo_message_id' => JivoMessage::factory(),
            'type' => $type,
            'url' => fake()->url(),
            'preview_url' => null,
            'mime_type' => match ($type) {
                'VIDEO' => 'video/mp4',
                'PHOTO', 'STICKER' => 'image/jpeg',
                'AUDIO', 'VOICE' => 'audio/mpeg',
                'DOCUMENT' => 'application/octet-stream',
            },
            'size' => fake()->numberBetween(1, 10_485_760),
        ];
    }
}
