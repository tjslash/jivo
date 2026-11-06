<?php

use App\Models\Department;
use App\Services\Distribution\DistributionRuleAiResponseParser;
use App\Services\Distribution\DistributionRuleDescriptionFallback;
use App\Services\Distribution\DistributionRuleParser;
use App\Services\Distribution\DistributionRuleValidator;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

function availableRuleDepartment(): Department
{
    $department = new Department([
        'name' => 'Отдел ремонта',
        'slug' => 'repair',
    ]);
    $department->id = 7;

    return $department;
}

it('parses structured AI responses and fenced JSON fallback', function (): void {
    $parser = new DistributionRuleAiResponseParser(
        new DistributionRuleParser(new DistributionRuleValidator),
    );
    $department = availableRuleDepartment();
    $response = [
        'name' => 'Ремонт в Москве',
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
            ],
        ],
        'actions' => ['department_id' => 7, 'user_id' => null],
        'priority' => 2,
        'explanation' => 'Учитываются город и тема обращения.',
    ];

    $parsed = $parser->parse(
        "```json\n".json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n```",
        new Collection([$department]),
    );

    expect($parsed['conditions']['match'])->toBe('all')
        ->and($parsed['conditions']['items'][0]['value'])->toBe('Москва')
        ->and($parsed['actions']['department_id'])->toBe(7)
        ->and($parsed['priority'])->toBe(2);
});

it('falls back to parsing the example from the technical specification', function (): void {
    $fallback = new DistributionRuleDescriptionFallback;
    $department = availableRuleDepartment();

    $parsed = $fallback->parse(
        'Если клиент из Москвы и пишет по поводу ремонта — направлять в отдел ремонта, кроме случаев, когда менеджер в отпуске',
        new Collection([$department]),
    );

    expect($parsed['conditions']['match'])->toBe('all')
        ->and($parsed['conditions']['items'])->toBe([
            ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
            ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
            ['field' => 'employee_status', 'operator' => 'not_equals', 'value' => 'vacation'],
        ])
        ->and($parsed['actions']['department_id'])->toBe(7)
        ->and($parsed['actions']['user_id'])->toBeNull();
});

it('rejects a response that references an unavailable department', function (): void {
    $parser = new DistributionRuleAiResponseParser(
        new DistributionRuleParser(new DistributionRuleValidator),
    );

    expect(fn () => $parser->parse([
        'name' => 'Несуществующий отдел',
        'conditions' => [
            'match' => 'all',
            'items' => [['field' => 'city', 'operator' => 'equals', 'value' => 'Москва']],
        ],
        'actions' => ['department_id' => 99, 'user_id' => null],
        'priority' => 1,
        'explanation' => '',
    ], new Collection([availableRuleDepartment()])))
        ->toThrow(InvalidArgumentException::class, 'AI выбрал отдел, недоступный текущему пользователю.');
});

it('accepts a response with assignment to any department', function (): void {
    $parser = new DistributionRuleAiResponseParser(
        new DistributionRuleParser(new DistributionRuleValidator),
    );

    $parsed = $parser->parse([
        'name' => 'Свободное распределение',
        'conditions' => [
            'match' => 'all',
            'items' => [['field' => 'city', 'operator' => 'equals', 'value' => 'Москва']],
        ],
        'actions' => ['department_id' => null, 'user_id' => null],
        'priority' => 1,
        'explanation' => 'Использовать общий подбор сотрудника.',
    ], new Collection([availableRuleDepartment()]));

    expect($parsed['actions']['department_id'])->toBeNull()
        ->and($parsed['actions']['user_id'])->toBeNull();
});
