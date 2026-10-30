<?php

namespace App\Console\Commands;

use App\Ai\Agents\SupportBotAgent;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use App\Services\BotConversationService;
use Illuminate\Console\Command;
use Throwable;

class TestSupportBot extends Command
{
    /**
     * @var string
     */
    protected $signature = 'bot:test
        {message : Текст сообщения клиента}
        {--chat= : Идентификатор существующего чата (jivo_chats.id)}
        {--send : Выполнить полный цикл: сессия, память, отправка ответа в Jivo}';

    /**
     * @var string
     */
    protected $description = 'Проверяет AI-бота на произвольном сообщении без запуска полного сценария';

    /**
     * Выполняет запрос к боту и выводит сырой структурированный ответ.
     *
     * @param  BotConversationService  $service  Сервис для работы с диалогами бота.
     * @param  AuditLogger  $auditLogger  Логгер аудита действий бота.
     */
    public function handle(BotConversationService $service, AuditLogger $auditLogger): int
    {
        $chat = $this->option('chat') !== null
            ? JivoChat::query()->with('client')->find((int) $this->option('chat'))
            : new JivoChat;

        if ($chat === null) {
            $this->error('Чат не найден.');

            return self::FAILURE;
        }

        $message = $this->stringArgument('message');

        try {
            if ($this->option('send')) {
                if (! $chat->exists) {
                    $this->error('Для --send необходимо указать --chat.');

                    return self::FAILURE;
                }

                $service->respond($chat, $message);
                $this->info('Полный цикл выполнен, ответ отправлен.');

                return self::SUCCESS;
            }

            $response = (new SupportBotAgent($chat, $auditLogger))->prompt(json_encode([
                'state' => 'discovery',
                'message' => $message,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } catch (Throwable $exception) {
            $this->error($exception::class.': '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line('Сырой текст ответа модели:');
        $this->line($response->text === '' ? '(пусто)' : $response->text);
        $this->newLine();
        $this->line('Структурированный ответ:');
        $this->line(json_encode($response->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    /**
     * Возвращает строковый аргумент команды.
     *
     * @param  string  $name  Имя аргумента команды.
     */
    private function stringArgument(string $name): string
    {
        $value = $this->argument($name);

        return is_string($value) ? $value : '';
    }
}
