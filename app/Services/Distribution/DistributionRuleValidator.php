<?php

namespace App\Services\Distribution;

use App\Enums\ChatChannel;
use App\Enums\UserStatus;
use InvalidArgumentException;

class DistributionRuleValidator
{
    /**
     * Список полей, доступных для условий правила.
     *
     * @var list<string>
     */
    public const FIELDS = [
        'channel',
        'topic',
        'city',
        'region',
        'employee_load',
        'employee_status',
        'employee_rating',
        'department',
    ];

    /**
     * Список операторов, доступных для условий правила.
     *
     * @var list<string>
     */
    public const OPERATORS = [
        'equals',
        'not_equals',
        'contains',
        'not_contains',
    ];

    /**
     * Проверяет и нормализует группу условий правила.
     *
     * @param  array<string, mixed>  $conditions  Группа условий из визуального конструктора.
     * @return array{match: string, items: list<array{field: string, operator: string, value: string}>} Проверенная группа условий.
     *
     * @throws InvalidArgumentException Если структура или значение условия некорректны.
     */
    public function validate(array $conditions): array
    {
        if (
            array_diff(array_keys($conditions), ['match', 'items']) !== []
            || ! in_array($conditions['match'] ?? null, ['all', 'any'], true)
            || ! is_array($conditions['items'] ?? null)
            || ! array_is_list($conditions['items'])
            || count($conditions['items']) < 1
            || count($conditions['items']) > 20
        ) {
            throw new InvalidArgumentException('Задайте группу условий с объединением И/ИЛИ и от 1 до 20 условий.');
        }

        $items = [];

        foreach ($conditions['items'] as $index => $condition) {
            if (
                ! is_array($condition)
                || array_diff(array_keys($condition), ['field', 'operator', 'value']) !== []
                || ! in_array($condition['field'] ?? null, self::FIELDS, true)
                || ! in_array($condition['operator'] ?? null, self::OPERATORS, true)
                || (! is_string($condition['value'] ?? null) && ! is_int($condition['value'] ?? null) && ! is_float($condition['value'] ?? null))
            ) {
                throw new InvalidArgumentException('Условие №'.($index + 1).' имеет некорректные поле, оператор или значение.');
            }

            $value = trim((string) $condition['value']);

            if ($value === '' || mb_strlen($value) > 255) {
                throw new InvalidArgumentException('Значение условия №'.($index + 1).' должно содержать от 1 до 255 символов.');
            }

            $field = $condition['field'];

            if ($field === 'channel' && ChatChannel::tryFrom($value) === null) {
                throw new InvalidArgumentException('Выбран неизвестный канал обращения.');
            }

            if ($field === 'employee_load' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException('Загрузка сотрудника должна быть целым числом.');
            }

            if ($field === 'employee_load' && (int) $value < 0) {
                throw new InvalidArgumentException('Загрузка сотрудника не может быть отрицательной.');
            }

            if ($field === 'employee_rating' && (! is_numeric($value) || (float) $value < 1 || (float) $value > 5)) {
                throw new InvalidArgumentException('Оценка сотрудника должна быть числом от 1 до 5.');
            }

            if ($field === 'employee_status' && ! in_array($value, array_column(UserStatus::cases(), 'value'), true)) {
                throw new InvalidArgumentException('Выбран неизвестный статус сотрудника.');
            }

            if ($field === 'department' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                throw new InvalidArgumentException('Укажите существующий отдел.');
            }

            $items[] = [
                'field' => $field,
                'operator' => $condition['operator'],
                'value' => $value,
            ];
        }

        return [
            'match' => $conditions['match'],
            'items' => $items,
        ];
    }
}
