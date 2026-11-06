<?php

use App\Services\Distribution\DistributionRuleValidator;

it('normalizes valid conditions for the evaluator', function (): void {
    $conditions = [
        'match' => 'all',
        'items' => [
            ['field' => 'channel', 'operator' => 'equals', 'value' => ' avito '],
            ['field' => 'employee_load', 'operator' => 'not_equals', 'value' => 3],
            ['field' => 'employee_status', 'operator' => 'equals', 'value' => 'available'],
        ],
    ];

    expect((new DistributionRuleValidator)->validate($conditions))->toBe([
        'match' => 'all',
        'items' => [
            ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
            ['field' => 'employee_load', 'operator' => 'not_equals', 'value' => '3'],
            ['field' => 'employee_status', 'operator' => 'equals', 'value' => 'available'],
        ],
    ]);
});

it('rejects unsupported operators and malformed employee values', function (): void {
    $validator = new DistributionRuleValidator;

    expect(fn () => $validator->validate([
        'match' => 'all',
        'items' => [
            ['field' => 'channel', 'operator' => 'starts_with', 'value' => 'avi'],
        ],
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $validator->validate([
        'match' => 'all',
        'items' => [
            ['field' => 'employee_rating', 'operator' => 'equals', 'value' => '6'],
        ],
    ]))->toThrow(InvalidArgumentException::class, 'от 1 до 5');
});

it('rejects channels that are not defined in the channel enum', function (): void {
    $validator = new DistributionRuleValidator;

    foreach (['equals', 'contains'] as $operator) {
        expect(fn () => $validator->validate([
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => $operator, 'value' => 'avi'],
            ],
        ]))->toThrow(InvalidArgumentException::class, 'неизвестный канал');
    }
});
