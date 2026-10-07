<?php

use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Listeners\ProcessJivoChatMessage;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mockery;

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

it('queues one processor for a received Jivo chat message', function () {
    Queue::fake([CallQueuedListener::class]);

    $response = $this->postJson('/api/v1/jivo/chat/public-channel', [
        'sender' => [
            'id' => 'client-42',
        ],
        'message' => [
            'text' => 'Входящее сообщение',
        ],
    ]);

    $response->assertOk();

    $queuedListeners = Queue::pushed(
        CallQueuedListener::class,
        fn (CallQueuedListener $job): bool => $job->class === ProcessJivoChatMessage::class,
    );

    expect($queuedListeners)->toHaveCount(1);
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

it('creates one outgoing message before dispatching the send event', function () {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 48,
        'status' => 'active',
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Одно сообщение',
    ]);

    $response->assertOk()
        ->assertJsonPath('message_id', fn (int $id): bool => $id > 0);

    expect(JivoMessage::where('jivo_chat_id', $chat->id)->count())->toBe(1);

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->message !== null
            && $event->message->text === 'Одно сообщение',
    );
});

it('sends one outgoing message to Jivo for one send request', function () {
    config(['queue.default' => 'sync']);

    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-49',
    ]);

    $chat = JivoChat::forceCreate([
        'jivo_chat_id' => 49,
        'jivo_client_id' => $client->id,
        'url' => 'https://example.com/',
        'status' => 'active',
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Одно исходящее сообщение',
    ]);

    $response->assertOk()
        ->assertJson(['result' => 'ok']);

    $this->assertDatabaseCount('jivo_messages', 1);
    Http::assertSentCount(1);
});

it('saves an outgoing message as undelivered when Jivo rejects it', function () {
    $chat = JivoChat::create([
        'jivo_chat_id' => 45,
        'status' => 'active',
        'meta' => ['public_id' => 'public-channel'],
    ]);

    Http::shouldReceive('post')
        ->once()
        ->withArgs(function (string $url, array $payload): bool {
            return $url === 'https://joint.jivosite.com//public-channel'
                && $payload['message']['text'] === 'Не доставлено';
        })
        ->andReturn(
            Mockery::mock(Response::class)
                ->shouldReceive('successful')
                ->once()
                ->andReturnFalse()
                ->getMock(),
        );

    app(JivoChatProcessor::class)->send($chat, 'Не доставлено');

    $message = JivoMessage::query()->firstOrFail();

    expect($message->text)->toBe('Не доставлено')
        ->and($message->delivered)->toBeFalse();
});

it('marks an outgoing message as delivered after successful Jivo response', function () {
    $chat = JivoChat::create([
        'jivo_chat_id' => 46,
        'status' => 'active',
        'meta' => ['public_id' => 'public-channel'],
    ]);

    Http::shouldReceive('post')
        ->once()
        ->withArgs(function (string $url, array $payload): bool {
            return $url === 'https://joint.jivosite.com//public-channel'
                && $payload['message']['text'] === 'Доставлено';
        })
        ->andReturn(
            Mockery::mock(Response::class)
                ->shouldReceive('successful')
                ->once()
                ->andReturnTrue()
                ->getMock(),
        );

    app(JivoChatProcessor::class)->send($chat, 'Доставлено');

    expect(JivoMessage::query()->firstOrFail()->delivered)->toBeTrue();
});

it('dispatches a retry for an undelivered outgoing message', function () {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 47,
        'status' => 'active',
    ]);
    $message = JivoMessage::create([
        'jivo_chat_id' => $chat->id,
        'jivo_message_id' => 'message-retry',
        'text' => 'Повторить',
        'direction' => 'outgoing',
        'delivered' => false,
        'timestamp' => now()->timestamp,
    ]);

    $this->postJson("/api/v1/jivo/message/{$message->id}/retry")
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->message?->is($message)
            && $event->text === 'Повторить',
    );
});

it('validates and dispatches an API message using the request payload', function () {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 43,
        'status' => 'active',
        'meta' => ['public_id' => 'public-channel'],
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Сообщение из чата',
    ]);

    $response->assertOk()
        ->assertJson(['result' => 'ok']);

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->chat->is($chat)
            && $event->text === 'Сообщение из чата'
            && $event->agent === [],
    );
});

it('rejects an empty API chat message', function () {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 44,
        'status' => 'active',
    ]);

    $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", ['text' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('text');

    Event::assertNotDispatched(JivoMessageSendRequested::class);
});

it('returns the chat list with client data', function () {
    $onlineClient = JivoClient::create([
        'jivo_client_id' => 'client-online',
        'name' => 'Иван Петров',
        'email' => 'ivan@example.com',
    ]);
    $offlineClient = JivoClient::create([
        'jivo_client_id' => 'client-offline',
        'name' => 'Анна Смирнова',
    ]);

    $offlineChat = JivoChat::create([
        'jivo_chat_id' => 100,
        'jivo_client_id' => $offlineClient->id,
        'status' => 'finished',
        'updated_at' => now()->subMinute(),
    ]);
    $onlineChat = JivoChat::create([
        'jivo_chat_id' => 101,
        'jivo_client_id' => $onlineClient->id,
        'status' => 'active',
        'updated_at' => now(),
    ]);

    $response = $this->getJson('/api/v1/chats');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment([
            'id' => $onlineChat->id,
            'status' => 'active',
            'client' => [
                'name' => 'Иван Петров',
                'email' => 'ivan@example.com',
            ],
        ])
        ->assertJsonFragment([
            'id' => $offlineChat->id,
            'status' => 'finished',
            'client' => [
                'name' => 'Анна Смирнова',
                'email' => null,
            ],
        ]);
});

it('returns messages for a selected chat in chronological order', function () {
    $chat = JivoChat::create([
        'jivo_chat_id' => 102,
        'status' => 'active',
    ]);

    $latestMessage = JivoMessage::create([
        'jivo_chat_id' => $chat->id,
        'jivo_message_id' => 'message-latest',
        'text' => 'Второе сообщение',
        'direction' => 'outgoing',
        'timestamp' => 200,
    ]);
    $firstMessage = JivoMessage::create([
        'jivo_chat_id' => $chat->id,
        'jivo_message_id' => 'message-first',
        'text' => 'Первое сообщение',
        'direction' => 'incoming',
        'timestamp' => 100,
    ]);

    $response = $this->getJson("/api/v1/chats/{$chat->id}/messages");

    $response->assertOk()
        ->assertJsonPath('data.0.id', $firstMessage->id)
        ->assertJsonPath('data.0.text', 'Первое сообщение')
        ->assertJsonPath('data.1.id', $latestMessage->id)
        ->assertJsonPath('data.1.text', 'Второе сообщение');
});
