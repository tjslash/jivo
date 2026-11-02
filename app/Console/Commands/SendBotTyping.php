<?php

namespace App\Console\Commands;

use App\Models\JivoChat;
use App\Services\Bot\BotTypingIndicator;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bot:typing {chat : ID чата} {token : Токен индикатора}')]
#[Description('Отправляет BOT_TYPING каждые 3 секунды, пока бот готовит ответ')]
class SendBotTyping extends Command
{
    /**
     * Повторяет отправку сигнала, пока индикатор не остановлен.
     *
     * @param  BotTypingIndicator  $indicator  Состояние индикатора.
     * @param  JivoChatProcessor  $processor  Отправитель событий Jivo.
     * @return int Код завершения команды.
     */
    public function handle(BotTypingIndicator $indicator, JivoChatProcessor $processor): int
    {
        $token = $this->argument('token');
        $chatId = $this->argument('chat');
        $chat = is_numeric($chatId) ? JivoChat::query()->with('client')->find((int) $chatId) : null;

        if (! is_string($token) || $chat === null) {
            return self::FAILURE;
        }

        $deadline = time() + BotTypingIndicator::MAX_SECONDS;

        while (time() < $deadline && $indicator->isActive($token)) {
            $processor->sendBotTyping($chat);
            sleep(BotTypingIndicator::INTERVAL_SECONDS);
        }

        return self::SUCCESS;
    }
}
