<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

class DistributionRuleDescription implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * Модель провайдера AI, используемая агентом.
     */
    public function model(): string
    {
        return 'deepseek/deepseek-v4-pro';
    }

    /**
     * Возвращает инструкции по преобразованию текста в правило распределения.
     */
    public function instructions(): string
    {
        return <<<'INSTRUCTIONS'
            Преобразуй запрос пользователя в черновик правила распределения чатов.
            Возвращай только данные, соответствующие заданной схеме. Не придумывай
            идентификаторы отделов и сотрудников: выбирай их только из переданного
            списка. Условия объединяй И (all), если пользователь явно не указал ИЛИ.
            Используй только перечисленные поля и операторы. Статусы сотрудников:
            available, pause, vacation, sick. Если требование нельзя выразить
            поддерживаемыми условиями, укажи его в объяснении и не создавай
            неподтверждённое условие. Не активируй и не сохраняй правило.
            INSTRUCTIONS;
    }

    /**
     * Возвращает схему результата преобразования.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'conditions' => $schema->object(fn (JsonSchema $schema): array => [
                'match' => $schema->string()->enum(['all', 'any'])->required(),
                'items' => $schema->array()
                    ->items($schema->object(fn (JsonSchema $schema): array => [
                        'field' => $schema->string()->enum([
                            'channel',
                            'topic',
                            'city',
                            'region',
                            'employee_load',
                            'employee_status',
                            'employee_rating',
                            'department',
                        ])->required(),
                        'operator' => $schema->string()->enum([
                            'equals',
                            'not_equals',
                            'contains',
                            'not_contains',
                        ])->required(),
                        'value' => $schema->string()->required(),
                    ]))
                    ->required(),
            ])->required(),
            'actions' => $schema->object(fn (JsonSchema $schema): array => [
                'department_id' => $schema->integer()->required(),
                'user_id' => $schema->integer()->nullable()->required(),
            ])->required(),
            'priority' => $schema->integer()->min(1)->max(1000000)->required(),
            'explanation' => $schema->string()->required(),
        ];
    }
}
