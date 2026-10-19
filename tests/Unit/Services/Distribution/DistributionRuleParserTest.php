<?php

use App\Services\Distribution\DistributionRuleParser;
use App\Services\Distribution\DistributionRuleValidator;

it('parses a JSON condition group into normalized fields', function (): void {
    $parser = new DistributionRuleParser(new DistributionRuleValidator);

    expect($parser->parse('{"match":"any","items":[{"field":"topic","operator":"contains","value":"ремонт"}]}'))
        ->toBe([
            'match' => 'any',
            'items' => [
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'ремонт'],
            ],
        ]);
});

it('rejects malformed JSON and invalid condition groups', function (): void {
    $parser = new DistributionRuleParser(new DistributionRuleValidator);

    expect(fn () => $parser->parse('{broken'))
        ->toThrow(InvalidArgumentException::class, 'некорректный JSON');

    expect(fn () => $parser->parse(['match' => 'all', 'items' => []]))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $parser->parse(7))
        ->toThrow(InvalidArgumentException::class, 'должны быть объектом');
});
