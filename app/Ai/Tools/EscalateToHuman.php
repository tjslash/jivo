<?php

namespace App\Ai\Tools;

use App\Enums\BotSessionState;
use App\Models\BotSession;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Stringable;

class EscalateToHuman extends SupportBotTool
{
    /**
     * Возвращает описание инструмента.
     */
    public function description(): Stringable|string
    {
        return 'Передает диалог менеджеру при отсутствии подтвержденного ответа или по триггеру эскалации.';
    }

    /**
     * Обрабатывает запрос на эскалацию диалога к менеджеру.
     *
     * @param  Request  $request  Запрос с аргументами инструмента.
     * @return Stringable|string JSON-строка с результатом эскалации.
     */
    public function handle(Request $request): Stringable|string
    {
        $arguments = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'summary' => ['required', 'string', 'max:2000'],
        ]);
        $session = BotSession::query()->firstOrCreate(
            ['chat_id' => $this->chat->id],
            ['state' => BotSessionState::Discovery],
        );
        $session->update([
            'state' => BotSessionState::Escalated,
            'escalated_at' => now(),
            'context' => array_merge($session->context ?? [], ['escalation' => $arguments]),
        ]);
        $this->audit($arguments, ['escalated' => true]);

        return json_encode(['escalated' => true], JSON_THROW_ON_ERROR);
    }

    /**
     * Возвращает схему аргументов инструмента.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'reason' => $schema->string()->required(),
            'summary' => $schema->string()->required(),
        ];
    }
}
