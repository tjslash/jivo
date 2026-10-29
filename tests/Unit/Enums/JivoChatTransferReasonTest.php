<?php

use App\Enums\JivoChatTransferReason;

it('provides the supported chat transfer reasons in the form option shape', function (): void {
    expect(JivoChatTransferReason::options())->toBe([
        ['value' => 'Не профильный вопрос', 'label' => 'Не профильный вопрос'],
        [
            'value' => 'Клиент просит другого специалиста',
            'label' => 'Клиент просит другого специалиста',
        ],
        ['value' => 'Менеджер перегружен', 'label' => 'Менеджер перегружен'],
        ['value' => 'Другое', 'label' => 'Другое'],
    ]);
});
