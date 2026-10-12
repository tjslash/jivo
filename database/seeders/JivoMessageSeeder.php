<?php

namespace Database\Seeders;

use App\Models\JivoChat;
use App\Models\JivoMessage;
use Illuminate\Database\Seeder;

class JivoMessageSeeder extends Seeder
{
    /**
     * Создаёт тестовые сообщения для чатов Jivo.
     */
    public function run(): void
    {
        $chats = JivoChat::query()->get();

        if ($chats->isEmpty()) {
            $chats = JivoChat::factory()->count(10)->create();
        }

        foreach ($chats as $chat) {
            JivoMessage::factory()
                ->count(3)
                ->for($chat, 'chat')
                ->create([
                    'jivo_chat_id' => $chat->jivo_chat_id,
                ]);
        }
    }
}
