<?php

namespace App\Services\Distribution;

use App\Enums\UserStatus;
use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DistributionRuleDescriptionFallback
{
    /**
     * Разбирает базовое описание правила без внешнего AI-провайдера.
     *
     * @param  string  $description  Естественно-языковое описание.
     * @param  Collection<int, Department>  $departments  Отделы, доступные пользователю.
     * @return array{name: string, conditions: array{match: string, items: list<array{field: string, operator: string, value: string}>}, actions: array{department_id: int, user_id: null}, priority: int, explanation: string}
     *
     * @throws InvalidArgumentException Если описание не входит в поддерживаемый резервный набор.
     */
    public function parse(string $description, Collection $departments): array
    {
        $department = $this->findDepartment($description, $departments);
        $city = $this->findCity($description);
        $items = [];

        if ($city !== null) {
            $items[] = [
                'field' => 'city',
                'operator' => 'equals',
                'value' => $city,
            ];
        }

        if (preg_match('/ремонт/iu', $description) === 1) {
            $items[] = [
                'field' => 'topic',
                'operator' => 'contains',
                'value' => 'ремонт',
            ];
        }

        if (
            preg_match('/отпуск/iu', $description) === 1
            && preg_match('/кроме|за исключением|не в отпуске/iu', $description) === 1
        ) {
            $items[] = [
                'field' => 'employee_status',
                'operator' => 'not_equals',
                'value' => UserStatus::Vacation->value,
            ];
        }

        if ($items === [] || $department === null) {
            throw new InvalidArgumentException(
                'Резервный разбор не смог определить поддерживаемое условие и целевой отдел. Настройте AI-провайдера или уточните текст.',
            );
        }

        return [
            'name' => sprintf('%s — %s', $city ?? 'Новое правило', $department->name),
            'conditions' => [
                'match' => 'all',
                'items' => $items,
            ],
            'actions' => [
                'department_id' => $department->id,
                'user_id' => null,
            ],
            'priority' => 1,
            'explanation' => 'Черновик создан резервным разбором без AI. Проверьте условия и действие перед сохранением.',
        ];
    }

    /**
     * Определяет известный город клиента.
     *
     * @param  string  $description  Текст описания правила.
     * @return string|null Название города, если найдено, иначе null.
     */
    private function findCity(string $description): ?string
    {
        if (preg_match('/(?:из|в городе|город)\s+москв(?:а|ы|е|у|ой)/iu', $description) === 1) {
            return 'Москва';
        }

        return null;
    }

    /**
     * Находит целевой отдел по его названию или алиасу в тексте.
     *
     * @param  string  $description  Текст описания правила.
     * @param  Collection<int, Department>  $departments  Отделы, доступные пользователю.
     * @return Department|null Найденный отдел или null, если не найден.
     */
    private function findDepartment(string $description, Collection $departments): ?Department
    {
        $matches = [];

        foreach ($departments as $department) {
            $aliases = [
                $department->name,
                Str::slug($department->name),
                preg_replace('/^отдел\s+/iu', '', $department->name) ?? $department->name,
            ];

            foreach ($aliases as $alias) {
                $alias = str_replace('-', ' ', $alias);

                if ($alias !== '' && mb_stripos($description, $alias) !== false) {
                    $matches[$department->id] = [
                        'department' => $department,
                        'length' => mb_strlen($alias),
                    ];

                    break;
                }
            }
        }

        usort($matches, fn (array $first, array $second): int => $second['length'] <=> $first['length']);

        return $matches[0]['department'] ?? null;
    }
}
