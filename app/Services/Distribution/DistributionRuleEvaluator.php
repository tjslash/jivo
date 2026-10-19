<?php

namespace App\Services\Distribution;

class DistributionRuleEvaluator
{
    /**
     * Проверяет, выполняется ли хотя бы одно или каждое условие группы.
     *
     * @param  array{match: string, items: list<array{field: string, operator: string, value: string}>}  $conditions  Нормализованная группа условий.
     * @param  array<string, int|float|string|null>  $context  Значения полей чата и кандидата.
     */
    public function matches(array $conditions, array $context): bool
    {
        $results = array_map(
            fn (array $condition): bool => $this->matchesCondition($condition, $context[$condition['field']] ?? null),
            $conditions['items'],
        );

        return $conditions['match'] === 'all'
            ? ! in_array(false, $results, true)
            : in_array(true, $results, true);
    }

    /**
     * Сравнивает одно поле контекста с ожидаемым значением.
     *
     * @param  array{field: string, operator: string, value: string}  $condition  Проверенное условие.
     * @param  int|float|string|null  $actual  Фактическое значение поля.
     */
    private function matchesCondition(array $condition, int|float|string|null $actual): bool
    {
        $expected = mb_strtolower(trim($condition['value']));

        if ($actual === null) {
            return in_array($condition['operator'], ['not_equals', 'not_contains'], true);
        }

        $actualValue = mb_strtolower(trim((string) $actual));

        return match ($condition['operator']) {
            'equals' => $actualValue === $expected,
            'not_equals' => $actualValue !== $expected,
            'contains' => str_contains($actualValue, $expected),
            'not_contains' => ! str_contains($actualValue, $expected),
            default => false,
        };
    }
}
