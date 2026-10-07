<?php

use App\Events\JivoMessageCreated;
use App\Events\JivoWebhookReceived;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Services\Jivo\JivoWebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('returns ok for a Jivo webhook and dispatches the processing event', function () {
    Event::fake();

    $payload = [
        'event_name' => 'chat_accepted',
        'chat_id' => 'chat-123',
        'event_timestamp' => now()->timestamp,
        'visitor' => [
            'number' => 'client-42',
            'name' => 'Иван Иванов',
            'email' => 'ivan@example.com',
        ],
        'session' => [
            'geoip' => [
                'country' => 'RU',
                'city' => 'Москва',
            ],
            'utm_json' => [
                'source' => 'google',
                'campaign' => 'summer',
                'medium' => 'cpc',
            ],
            'ip_addr' => '127.0.0.1',
        ],
        'page' => [
            'url' => 'https://example.com/checkout',
            'title' => 'Checkout',
        ],
        'agent' => [
            'id' => 15,
            'name' => 'Оператор',
            'email' => 'agent@example.com',
        ],
        'assigned_agent' => [
            'id' => 15,
            'name' => 'Оператор',
            'email' => 'agent@example.com',
        ],
    ];

    $response = $this->postJson('/api/v1/jivo/webhook', $payload);

    $response->assertOk()
        ->assertJson([
            'result' => 'ok',
        ]);

    Event::assertDispatched(
        JivoWebhookReceived::class,
        fn (JivoWebhookReceived $event) => $event->payload['chat_id'] === 'chat-123'
    );
});

it('does not duplicate a chat when the accepted webhook is delivered repeatedly', function () {
    $payload = [
        'event_name' => 'chat_accepted',
        'chat_id' => 22115,
        'event_timestamp' => now()->timestamp,
        'visitor' => [
            'number' => 'client-22115',
            'name' => 'Иван Иванов',
        ],
        'session' => [],
        'page' => [],
        'agent' => [],
        'assigned_agent' => [],
    ];

    $processor = app(JivoWebhookProcessor::class);

    $processor->handle($payload);
    $processor->handle($payload);

    expect(JivoClient::query()->count())->toBe(1)
        ->and(JivoChat::query()->where('jivo_chat_id', 22115)->count())->toBe(1);
});

it('stores one message when Jivo delivers one message webhook', function () {
    config(['queue.default' => 'sync']);
    Event::fake([JivoMessageCreated::class]);

    $response = $this->postJson('/api/v1/jivo/webhook', [
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => 22129,
        'sender' => [
            'id' => 'client-22129',
            'name' => 'Иван Иванов',
            'url' => 'https://example.com/',
        ],
        'channel' => [],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Одно входящее сообщение',
            'timestamp' => now()->timestamp,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['result' => 'ok']);

    $this->assertDatabaseCount('jivo_messages', 1);

    $chat = JivoChat::query()->where('jivo_chat_id', 22129)->firstOrFail();

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->text === 'Одно входящее сообщение'
            && $event->message->jivo_chat_id === $chat->id
            && $event->broadcastOn()[0]->name === 'jivo-chat.'.$chat->id,
    );
});

it('saves a chat when the accepted webhook contains a long page URL', function () {
    $pageUrl = 'https://example.com/catalog/product?'.http_build_query([
        'utm_term' => Str::random(280),
        'yclid' => Str::random(180),
    ]);
    $payload = [
        'event_name' => 'chat_accepted',
        'chat_id' => 22128,
        'event_timestamp' => now()->timestamp,
        'visitor' => ['number' => 'client-22128'],
        'session' => [],
        'page' => [
            'url' => $pageUrl,
            'title' => 'Страница товара',
        ],
        'agent' => [],
        'assigned_agent' => [],
    ];

    app(JivoWebhookProcessor::class)->handle($payload);

    expect(JivoChat::query()->where('jivo_chat_id', 22128)->value('page_url'))
        ->toBe($pageUrl);
});
