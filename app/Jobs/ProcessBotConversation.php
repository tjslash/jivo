<?php

namespace App\Jobs;

use App\Models\JivoChat;
use App\Services\BotConversationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBotConversation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Создает задание обработки сообщения ботом.
     *
     * @return void
     */
    public function __construct(
        public int $chatId,
        public string $message,
    ) {
        $this->afterCommit();
    }

    /**
     * Запускает автономного бота для чата.
     *
     * @param  BotConversationService  $service  Сервис для обработки диалога ботом.
     */
    public function handle(BotConversationService $service): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $chat = JivoChat::query()->with('client')->findOrFail($this->chatId);
        $service->respond($chat, $this->message);
    }
}
