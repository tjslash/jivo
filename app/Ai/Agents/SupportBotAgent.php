<?php

namespace App\Ai\Agents;

use App\Ai\Tools\CheckContactExists;
use App\Ai\Tools\EscalateToHuman;
use App\Ai\Tools\GetKnowledgeBase;
use App\Ai\Tools\NotifyManager;
use App\Ai\Tools\SearchCatalog;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\MaxSteps;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Promptable;
use Stringable;

#[MaxSteps(8)]
class SupportBotAgent implements Agent, Conversational, HasProviderOptions, HasStructuredOutput, HasTools
{
    use Promptable;
    use RemembersConversations;

    /**
     * Модель провайдера AI, используемая агентом.
     */
    public function model(): string
    {
        return 'deepseek/deepseek-v4-pro';
    }

    /**
     * Возвращает параметры совместимости с провайдером AI.
     *
     * OpenAI-compatible endpoint не поддерживает JSON Schema response format,
     * но сохраняет структурированный JSON-ответ в режиме json_object.
     *
     * @param  Lab|string  $provider  Имя провайдера AI.
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        $providerName = $provider instanceof Lab ? $provider->value : $provider;

        if ($providerName !== 'openai-compatible') {
            return [];
        }

        return [
            'response_format' => [
                'type' => (string) config(
                    'ai.providers.openai-compatible.response_format',
                    'json_object',
                ),
            ],
        ];
    }

    /**
     * @param  JivoChat  $chat  Чат, в котором работает бот.
     * @param  AuditLogger  $auditLogger  Логгер аудита действий бота.
     */
    public function __construct(
        private readonly JivoChat $chat,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Возвращает утвержденные инструкции поведения бота.
     */
    public function instructions(): Stringable|string
    {
        $prompt = file_get_contents(base_path('docs/ai/system_prompt.md'));
        $tools = file_get_contents(base_path('docs/ai/tools.md'));
        $catalog = file_get_contents(base_path('docs/ai/catalog.md'));

        if ($prompt === false || $tools === false || $catalog === false) {
            throw new \RuntimeException('Не удалось загрузить инструкции AI-бота.');
        }

        return $prompt
            ."\n\n## Инструменты\n\n".$tools
            ."\n\n## Каталог\n\n".$catalog
            ."\n\n## Формат ответа\n\n"
            .'Всегда возвращай только один JSON-объект без пояснений и markdown со всеми полями: '
            .'"reply" (string, текст клиенту, не пустой), '
            .'"intent" (одно из: discovery, catalog_search, no_match, purchase, leasing, delivery, warranty, company, contact_collection), '
            .'"state" (одно из: discovery, catalog_search, no_match, purchase, leasing, delivery, warranty, company, contact_collection, escalated, handed_off, completed), '
            .'"escalate" (boolean), "escalation_reason" (string или null), "summary" (string), "contact_requested" (boolean). '
            .'Текст для клиента записывай только в поле "reply".';
    }

    /**
     * Возвращает доступные боту инструменты.
     *
     * @return iterable<int, object>
     */
    public function tools(): iterable
    {
        return [
            new SearchCatalog($this->chat, $this->auditLogger),
            new GetKnowledgeBase($this->chat, $this->auditLogger),
            new CheckContactExists($this->chat, $this->auditLogger),
            new EscalateToHuman($this->chat, $this->auditLogger),
            new NotifyManager($this->chat, $this->auditLogger),
        ];
    }

    /**
     * Возвращает структуру ответа и решения об эскалации.
     *
     * @param  JsonSchema  $schema  Схема для валидации структуры ответа бота.
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            // Ответ бота на запрос пользователя.
            'reply' => $schema->string()->required(),
            // Возможные намерения бота, определяющие тип запроса пользователя.
            'intent' => $schema->string()->enum([
                'discovery', 'catalog_search', 'no_match', 'purchase', 'leasing',
                'delivery', 'warranty', 'company', 'contact_collection',
            ])->required(),
            // Возможные состояния сессии бота, определяющие текущий этап взаимодействия.
            'state' => $schema->string()->enum([
                'discovery', 'catalog_search', 'no_match', 'purchase', 'leasing',
                'delivery', 'warranty', 'company', 'contact_collection',
                'escalated', 'handed_off', 'completed',
            ])->required(),
            // Флаг, указывающий, требуется ли эскалация к живому менеджеру.
            'escalate' => $schema->boolean()->required(),
            // Причина эскалации, если она произошла (например, "не найдено решение", "требуется контакт").
            'escalation_reason' => $schema->string()->nullable()->required(),
            // Краткое резюме диалога, полезное для менеджера при эскалации.
            'summary' => $schema->string()->required(),
            // Флаг, указывающий, был ли запрошен контакт пользователя.
            'contact_requested' => $schema->boolean()->required(),
        ];
    }
}
