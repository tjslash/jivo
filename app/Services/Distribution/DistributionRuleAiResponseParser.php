<?php

namespace App\Services\Distribution;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use JsonException;

class DistributionRuleAiResponseParser
{
    public function __construct(
        private readonly DistributionRuleParser $ruleParser,
    ) {}

    /**
     * Проверяет и нормализует структурированный ответ AI.
     *
     * @param  mixed  $response  Структурированный ответ SDK либо JSON-строка.
     * @param  Collection<int, Department>  $departments  Отделы, доступные пользователю.
     * @return array{name: string, conditions: array{match: string, items: list<array{field: string, operator: string, value: string}>}, actions: array{department_id: int|null, user_id: int|null}, priority: int, explanation: string}
     *
     * @throws InvalidArgumentException Если ответ не соответствует поддерживаемой модели правила.
     */
    public function parse(mixed $response, Collection $departments): array
    {
        $data = $this->decode($response);

        if (
            ! is_string($data['name'] ?? null)
            || trim($data['name']) === ''
            || mb_strlen(trim($data['name'])) > 255
            || ! is_array($data['conditions'] ?? null)
            || ! is_array($data['actions'] ?? null)
            || ! is_int($data['priority'] ?? null)
            || $data['priority'] < 1
            || $data['priority'] > 1000000
            || ! is_string($data['explanation'] ?? null)
        ) {
            throw new InvalidArgumentException('AI вернул неполное или некорректное описание правила.');
        }

        $conditions = $this->ruleParser->parse($data['conditions']);
        $departmentId = $data['actions']['department_id'] ?? null;
        $userId = $data['actions']['user_id'] ?? null;

        if (
            $departmentId !== null
            && (! is_int($departmentId) || ! $departments->contains('id', $departmentId))
        ) {
            throw new InvalidArgumentException('AI выбрал отдел, недоступный текущему пользователю.');
        }

        if ($userId !== null) {
            if (! is_int($userId)) {
                throw new InvalidArgumentException('AI выбрал сотрудника с некорректным идентификатором.');
            }

            if (
                $departmentId !== null
                && (
                    ! ($department = $departments->firstWhere('id', $departmentId)) instanceof Department
                    || ! $department->users->contains('id', $userId)
                )
            ) {
                throw new InvalidArgumentException('AI выбрал сотрудника, который не состоит в целевом отделе.');
            }
        }

        foreach ($conditions['items'] as $condition) {
            if (
                $condition['field'] === 'department'
                && ! $departments->contains('id', (int) $condition['value'])
            ) {
                throw new InvalidArgumentException('Условие AI ссылается на недоступный отдел.');
            }
        }

        return [
            'name' => trim($data['name']),
            'conditions' => $conditions,
            'actions' => [
                'department_id' => $departmentId,
                'user_id' => $userId,
            ],
            'priority' => $data['priority'],
            'explanation' => trim($data['explanation']),
        ];
    }

    /**
     * Декодирует обычный JSON и JSON внутри блока форматирования.
     *
     * @param  mixed  $response  Ответ AI, который нужно декодировать.
     * @return array<string, mixed> Декодированные данные из ответа AI.
     */
    private function decode(mixed $response): array
    {
        if (is_array($response)) {
            return $response;
        }

        if (! is_string($response)) {
            throw new InvalidArgumentException('Ответ AI должен быть объектом или JSON-строкой.');
        }

        $json = trim($response);

        if (preg_match('/\A```(?:json)?\s*(.*?)\s*```\z/isu', $json, $matches) === 1) {
            $json = $matches[1];
        }

        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('AI вернул ответ в формате, который не удалось прочитать.', previous: $exception);
        }

        if (! is_array($data)) {
            throw new InvalidArgumentException('Ответ AI должен содержать JSON-объект.');
        }

        return $data;
    }
}
