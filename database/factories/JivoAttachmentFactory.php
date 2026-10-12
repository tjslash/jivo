<?php

namespace Database\Factories;

use App\Enums\JivoAttachment as EnumsJivoAttachment;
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
        /** @var EnumsJivoAttachment $type */
        $type = fake()->randomElement(EnumsJivoAttachment::cases());

        return [
            'jivo_message_id' => JivoMessage::factory(),
            'type' => $type,
            'url' => fake()->url(),
            'preview_url' => null,
            'mime_type' => match ($type) {
                EnumsJivoAttachment::Video => 'video/mp4',
                EnumsJivoAttachment::Photo, EnumsJivoAttachment::Sticker => 'image/jpeg',
                EnumsJivoAttachment::Audio, EnumsJivoAttachment::Voice => 'audio/mpeg',
                EnumsJivoAttachment::Document => 'application/octet-stream',
            },
            'size' => fake()->numberBetween(1, 10_485_760),
        ];
    }
}
