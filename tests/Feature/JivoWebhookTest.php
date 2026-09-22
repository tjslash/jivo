<?php

use App\Events\JivoWebhookReceived;
use Illuminate\Support\Facades\Event;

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
