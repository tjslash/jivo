<?php

namespace Database\Factories;

use App\Enums\NotificationTemplateSubject;
use App\Models\NotificationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationTemplate>
 */
class NotificationTemplateFactory extends Factory
{
    /**
     * Определяет состояние модели по умолчанию.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel' => fake()->randomElement(['sms', 'telegram', 'max', 'email', 'push']),
            'subject' => fake()->randomElement(NotificationTemplateSubject::cases()),
            'body' => fake()->paragraphs(3, true),
        ];
    }
}
