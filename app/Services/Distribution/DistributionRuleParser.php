<?php

namespace App\Services\Distribution;

use InvalidArgumentException;
use JsonException;

class DistributionRuleParser
{
    /**
     * Конструктор парсера правил распределения.
     *
     * @param  DistributionRuleValidator  $validator  Валидатор условий правил.
     */
    public function __construct(
        private readonly DistributionRuleValidator $validator,
    ) {}

    /**
     * Преобразует визуальное описание в нормализованную группу условий.
     *
     * @param  mixed  $conditions  Условия из формы или JSON-хранилища.
     * @return array{match: string, items: list<array{field: string, operator: string, value: string}>} Нормализованное дерево условий.
     *
     * @throws InvalidArgumentException Если JSON или структура условий некорректны.
     */
    public function parse(mixed $conditions): array
    {
        if (is_string($conditions)) {
            try {
                $conditions = json_decode($conditions, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidArgumentException('Условия правила содержат некорректный JSON.', previous: $exception);
            }
        }

        if (! is_array($conditions)) {
            throw new InvalidArgumentException('Условия правила должны быть объектом.');
        }

        return $this->validator->validate($conditions);
    }
}
