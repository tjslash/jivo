<?php

use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Models\JivoChat;
use App\Models\JivoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('returns ok and dispatches an event for a valid Jivo chat message', function () {
    Event::fake();

    $payload = [
        'sender' => [
            'id' => 'client-42',
        ],
        'message' => [
            'id' => 'message-123',
            'text' => 'Здравствуйте',
            'date' => now()->timestamp,
        ],
    ];

    $response = $this->postJson('/api/v1/jivo/chat/public-channel', $payload);

    $response->assertOk()
        ->assertJson([
            'result' => 'ok',
        ]);

    Event::assertDispatched(
        JivoChatMessageReceived::class,
        fn (JivoChatMessageReceived $event): bool => $event->payload === $payload
            && $event->publicId === 'public-channel',
    );
});

it('rejects a Jivo chat message without a sender identifier', function () {
    Event::fake();

    $response = $this->postJson('/api/v1/jivo/chat/public-channel', [
        'message' => [
            'text' => 'Здравствуйте',
        ],
    ]);

    $response->assertStatus(400)
        ->assertJson([
            'result' => 'fail',
            'error' => 'sender.id required',
        ]);

    Event::assertNotDispatched(JivoChatMessageReceived::class);
});

it('returns ok and dispatches an event for an outgoing Jivo message', function () {
    Event::fake();

    $client = JivoClient::create([
        'jivo_client_id' => 'client-42',
    ]);

    $chat = JivoChat::create([
        'jivo_chat_id' => 42,
        'jivo_client_id' => $client->id,
        'status' => 'active',
        'meta' => [
            'public_id' => 'public-channel',
        ],
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Здравствуйте',
        'agent' => [
            'id' => 'agent-1',
            'name' => 'Оператор',
        ],
    ]);

    $response->assertOk()
        ->assertJson([
            'result' => 'ok',
        ]);

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->chat->is($chat)
            && $event->text === 'Здравствуйте'
            && $event->agent === [
                'id' => 'agent-1',
                'name' => 'Оператор',
            ],
    );
});
