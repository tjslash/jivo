<?php

use App\Models\JivoChat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('filters chats by status, channel, and period', function (): void {
    $this->travelTo('2026-10-28 15:00:00');

    $matchingChat = JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
        'created_at' => '2026-10-28 08:00:00',
    ]);

    JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'drom',
        'created_at' => '2026-10-28 08:00:00',
    ]);
    JivoChat::factory()->create([
        'status' => 'closed',
        'channel_type' => 'avito',
        'created_at' => '2026-10-28 08:00:00',
    ]);
    JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
        'created_at' => '2026-10-27 08:00:00',
    ]);

    $chatIds = JivoChat::query()
        ->filterForList([
            'status' => 'active',
            'channel' => 'avito',
            'period' => 'today',
        ])
        ->pluck('id')
        ->all();

    expect($chatIds)->toBe([$matchingChat->id]);
});

it('filters chats for every supported period', function (
    string $period,
    string $includedAt,
    ?string $excludedAt,
): void {
    $this->travelTo('2026-10-28 15:00:00');

    $includedChat = JivoChat::factory()->create(['created_at' => $includedAt]);
    $excludedChat = $excludedAt === null
        ? null
        : JivoChat::factory()->create(['created_at' => $excludedAt]);

    $filteredChatIds = JivoChat::query()
        ->filterForList(['period' => $period])
        ->pluck('id')
        ->all();

    expect($filteredChatIds)->toContain($includedChat->id);

    if ($excludedChat !== null) {
        expect($filteredChatIds)->not->toContain($excludedChat->id);
    }
})->with([
    'сегодня' => ['today', '2026-10-28 00:00:00', '2026-10-27 23:59:59'],
    'вчера' => ['yesterday', '2026-10-27 23:59:59', '2026-10-26 23:59:59'],
    'за три дня' => ['3_days', '2026-10-26 00:00:00', '2026-10-25 23:59:59'],
    'за неделю' => ['week', '2026-10-22 00:00:00', '2026-10-21 23:59:59'],
    'за месяц' => ['month', '2026-09-28 00:00:00', '2026-09-27 23:59:59'],
    'за три месяца' => ['3_months', '2026-07-28 00:00:00', '2026-07-27 23:59:59'],
    'за шесть месяцев' => ['6_months', '2026-04-28 00:00:00', '2026-04-27 23:59:59'],
    'за год' => ['year', '2025-10-28 00:00:00', '2025-10-27 23:59:59'],
    'за всё время' => ['all', '2024-01-01 12:00:00', null],
]);
