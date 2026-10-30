<?php

use App\Enums\BotSessionState;

it('разрешает переходы между разделами сценария бота', function (): void {
    expect(BotSessionState::Discovery->canTransitionTo(BotSessionState::CatalogSearch))->toBeTrue()
        ->and(BotSessionState::CatalogSearch->canTransitionTo(BotSessionState::NoMatch))->toBeTrue()
        ->and(BotSessionState::ContactCollection->canTransitionTo(BotSessionState::HandedOff))->toBeTrue();
});

it('запрещает возврат из завершенного или переданного состояния', function (): void {
    expect(BotSessionState::Completed->canTransitionTo(BotSessionState::Discovery))->toBeFalse()
        ->and(BotSessionState::HandedOff->canTransitionTo(BotSessionState::ContactCollection))->toBeFalse();
});

it('разрешает эскалацию из любого активного состояния', function (): void {
    expect(BotSessionState::Discovery->canTransitionTo(BotSessionState::Escalated))->toBeTrue()
        ->and(BotSessionState::Warranty->canTransitionTo(BotSessionState::Escalated))->toBeTrue();
});
