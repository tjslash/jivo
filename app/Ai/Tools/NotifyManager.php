<?php

namespace App\Ai\Tools;

use App\Enums\NotificationTemplateSubject;
use App\Models\User;
use App\Services\Notifications\JivoChatNotificationDispatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Stringable;

class NotifyManager extends SupportBotTool
{
    /**
     * Возвращает описание инструмента.
     */
    public function description(): Stringable|string
    {
        return 'Фиксирует срочное уведомление менеджеру для претензий и сообщений о поломке.';
    }

    /**
     * Обрабатывает запрос на уведомление менеджера.
     *
     * @param  Request  $request  Запрос с аргументами инструмента.
     * @return Stringable|string JSON-строка с результатом уведомления.
     */
    public function handle(Request $request): Stringable|string
    {
        $arguments = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $manager = User::query()->whereKey($arguments['user_id'])->firstOrFail();
        app(JivoChatNotificationDispatcher::class)->send(
            $manager,
            $this->chat,
            NotificationTemplateSubject::NewChat,
        );
        $result = ['notified' => true, 'user_id' => $manager->id];
        $this->audit($arguments, $result);

        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Возвращает схему аргументов инструмента.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'user_id' => $schema->integer()->required(),
            'message' => $schema->string()->required(),
        ];
    }
}
