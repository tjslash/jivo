<?php

use App\Services\Distribution\DistributionRuleEvaluator;

it('requires every condition in an И group and supports all four operators', function (): void {
    $conditions = [
        'match' => 'all',
        'items' => [
            ['field' => 'channel', 'operator' => 'equals', 'value' => 'avito'],
            ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
            ['field' => 'city', 'operator' => 'not_equals', 'value' => 'Казань'],
            ['field' => 'region', 'operator' => 'not_contains', 'value' => 'Татарстан'],
        ],
    ];

    expect((new DistributionRuleEvaluator)->matches($conditions, [
        'channel' => 'Avito',
        'topic' => 'Нужен ремонт двигателя',
        'city' => 'Москва',
        'region' => 'Московская область',
    ]))->toBeTrue()
        ->and((new DistributionRuleEvaluator)->matches($conditions, [
            'channel' => 'Avito',
            'topic' => 'Нужен ремонт двигателя',
            'city' => 'Казань',
            'region' => 'Московская область',
        ]))->toBeFalse();
});

it('matches any condition in an ИЛИ group and handles missing values', function (): void {
    $conditions = [
        'match' => 'any',
        'items' => [
            ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
            ['field' => 'region', 'operator' => 'not_contains', 'value' => 'Крым'],
        ],
    ];

    expect((new DistributionRuleEvaluator)->matches($conditions, [
        'city' => null,
        'region' => 'Московская область',
    ]))->toBeTrue()
        ->and((new DistributionRuleEvaluator)->matches([
            'match' => 'all',
            'items' => [
                ['field' => 'city', 'operator' => 'contains', 'value' => 'Москва'],
            ],
        ], ['city' => null]))->toBeFalse();
});
