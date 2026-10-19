<?php

use App\Models\DistributionRule;
use App\Models\JivoMessage;
use App\Models\User;

it('seeds related sample data through the database seeder', function (): void {
    $this->seed();

    $userId = User::query()->where('email', 'test@example.com')->value('id');

    $this->assertDatabaseCount('jivo_clients', 20);
    $this->assertDatabaseCount('jivo_chats', 10);
    $this->assertDatabaseCount('jivo_messages', 30);
    $this->assertDatabaseCount('jivo_attachments', 10);
    $this->assertDatabaseCount('departments', 5);
    $this->assertDatabaseCount('distribution_rules', 10);
    $this->assertDatabaseCount('notification_templates', 5);
    $this->assertDatabaseCount('notification_settings', 5);
    $this->assertDatabaseHas('notification_settings', [
        'user_id' => $userId,
    ]);

    $sampleRule = DistributionRule::query()->firstOrFail();

    expect($sampleRule->conditions['items'][0]['value'])->toBe('__unconfigured__')
        ->and($sampleRule->actions['department_id'])->toBe($sampleRule->department_id)
        ->and($sampleRule->is_active)->toBeFalse();

    expect(JivoMessage::query()
        ->whereColumn('jivo_messages.jivo_chat_id', '!=', 'jivo_chats.jivo_chat_id')
        ->join('jivo_chats', 'jivo_messages.chat_id', '=', 'jivo_chats.id')
        ->count())->toBe(0);
});
