<?php

use App\Models\JivoChat;
use App\Services\Bot\BotTypingIndicator;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Support\Facades\Http;

it('отправляет BOT_TYPING с уникальным id, chat_id и client_id', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.jivo.provider_id' => 'p', 'services.jivo.bot_token' => 't']);
    Http::fake();
    $chat = JivoChat::factory()->create();
    $client = $chat->client;

    app(JivoChatProcessor::class)->sendBotTyping($chat);
    app(JivoChatProcessor::class)->sendBotTyping($chat);

    $ids = [];
    Http::assertSentCount(2);
    Http::assertSent(function ($request) use ($chat, $client, &$ids): bool {
        $ids[] = $request['id'];

        return $request['event'] === 'BOT_TYPING'
            && $request['chat_id'] === (string) $chat->jivo_chat_id
            && $request['client_id'] === (string) $client->jivo_client_id;
    });
    expect(array_unique($ids))->toHaveCount(2);
});

it('индикатор активен до вызова stop', function (): void {
    $indicator = app(BotTypingIndicator::class);
    $token = $indicator->start(JivoChat::factory()->create());

    expect($indicator->isActive($token))->toBeTrue();

    $indicator->stop($token);

    expect($indicator->isActive($token))->toBeFalse();
});
