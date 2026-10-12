<?php

namespace Database\Seeders;

use App\Models\JivoAttachment;
use App\Models\JivoMessage;
use Illuminate\Database\Seeder;

class JivoAttachmentSeeder extends Seeder
{
    /**
     * Создаёт тестовые вложения для сообщений Jivo.
     */
    public function run(): void
    {
        $messageIds = JivoMessage::query()
            ->inRandomOrder()
            ->limit(10)
            ->pluck('id');

        foreach ($messageIds as $messageId) {
            JivoAttachment::factory()->create([
                'jivo_message_id' => $messageId,
            ]);
        }
    }
}
