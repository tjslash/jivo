<?php

use App\Enums\JivoMessageDirection;
use App\Enums\JivoMessageStatus;
use App\Enums\JivoRating;
use App\Events\JivoChatListUpdated;
use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageCreated;
use App\Events\JivoMessageSendRequested;
use App\Jobs\PersistAuditLog;
use App\Listeners\ProcessJivoChatMessage;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Services\Jivo\JivoChatProcessor;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('returns ok and dispatches an event for a valid Jivo chat message', function (): void {
    Event::fake();
    Bus::fake([PersistAuditLog::class]);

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

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'jivo.chat_api_message_received'
            && $job->payload['jivo_client_id'] === 'client-42'
            && in_array('message', $job->payload['payload_keys'], true)
            && ! array_key_exists('message', $job->payload),
    );
});

it('rejects a Jivo chat message without a sender identifier', function (): void {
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

it('queues one processor for a received Jivo chat message', function (): void {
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

it('stores an incoming Chat API message with external IDs and local foreign keys', function (): void {
    Event::fake([JivoMessageCreated::class, JivoChatListUpdated::class]);

    app(JivoChatProcessor::class)->handle([
        'chat_id' => '90210',
        'sender' => [
            'id' => 'client-90210',
            'name' => 'Клиент',
            'url' => 'https://example.com/',
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Сообщение из Chat API',
            'timestamp' => 1665415879,
        ],
    ], 'public-channel');

    $client = JivoClient::query()->where('jivo_client_id', 'client-90210')->firstOrFail();
    $chat = JivoChat::query()->where('jivo_chat_id', 90210)->firstOrFail();
    $message = $chat->messages()->firstOrFail();

    expect($chat->client_id)->toBe($client->id)
        ->and($chat->jivo_client_id)->toBe('client-90210')
        ->and($message->chat_id)->toBe($chat->id)
        ->and((string) $message->jivo_chat_id)->toBe('90210');

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->broadcastOn()[0]->name === 'jivo-chat.'.$chat->id,
    );
    Event::assertDispatched(
        JivoChatListUpdated::class,
        fn (JivoChatListUpdated $event): bool => $event->chatId === $chat->id,
    );
});

it('sends the assigned manager profile to Jivo as agent information', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-agent-info',
    ]);
    $manager = User::factory()->create([
        'name' => 'Мария Иванова',
        'position' => 'Старший менеджер',
        'avatar' => 'https://example.com/manager-avatar.jpg',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 47,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
    ]);

    app(JivoChatProcessor::class)->sendAgentInfo($chat);

    Http::assertSent(fn (HttpRequest $request): bool => $request->data()['event'] === 'AGENT_INFO'
        && $request->data()['agent'] === [
            'display_name' => 'Мария Иванова',
            'title' => 'Старший менеджер',
            'avatar_url' => 'https://example.com/manager-avatar.jpg',
        ]);
});

it('does not send agent information when a chat has no assigned manager', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');
    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-without-agent',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 48,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
    ]);

    app(JivoChatProcessor::class)->sendAgentInfo($chat);

    Http::assertNothingSent();
});

it('returns ok and dispatches an event for an outgoing Jivo message', function (): void {
    Event::fake();

    $client = JivoClient::create([
        'jivo_client_id' => 'client-42',
    ]);

    $chat = JivoChat::create([
        'jivo_chat_id' => 42,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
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
            && $event->message->text === 'Здравствуйте'
            && $event->message->chat_id === $chat->id
            && $event->message->jivo_chat_id === $chat->jivo_chat_id,
    );
});

it('creates one outgoing message before dispatching the send event', function (): void {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 48,
        'jivo_client_id' => 'client-48',
        'status' => 'active',
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Одно сообщение',
    ]);

    $response->assertOk()
        ->assertJsonPath('message_id', fn (int $id): bool => $id > 0);

    expect(JivoMessage::where('chat_id', $chat->id)->count())->toBe(1)
        ->and((string) JivoMessage::query()->firstOrFail()->jivo_chat_id)->toBe('48');

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->message->text === 'Одно сообщение'
            && $event->message->chat_id === $chat->id
            && $event->message->jivo_chat_id === $chat->jivo_chat_id,
    );
});

it('sends one outgoing message to Jivo for one send request', function (): void {
    config(['queue.default' => 'sync']);
    app()->detectEnvironment(static fn (): string => 'production');

    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-49',
    ]);

    $chat = JivoChat::forceCreate([
        'jivo_chat_id' => 49,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'url' => 'https://example.com/',
        'status' => 'active',
    ]);

    $response = $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", [
        'text' => 'Одно исходящее сообщение',
    ]);

    $response->assertOk()
        ->assertJson(['result' => 'ok']);

    $this->assertDatabaseCount('jivo_messages', 1);
    $message = JivoMessage::query()->firstOrFail();

    expect($message->chat_id)->toBe($chat->id)
        ->and($message->jivo_chat_id)->toBe($chat->jivo_chat_id);

    Http::assertSent(
        fn (HttpRequest $request): bool => $request->data()['client_id'] === 'client-49'
            && $request->data()['chat_id'] === '49',
    );
    Http::assertSentCount(1);
});

it('saves an outgoing message as undelivered when Jivo rejects it', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    $client = JivoClient::create([
        'jivo_client_id' => 'client-45',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 45,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
        'meta' => ['public_id' => 'public-channel'],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 422),
    ]);

    $message = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'text' => 'Не доставлено',
        'direction' => 'outgoing',
        'timestamp' => now()->timestamp,
    ]);

    app(JivoChatProcessor::class)->send($chat, $message);

    $message->refresh();

    expect($message->text)->toBe('Не доставлено')
        ->and($message->status)->toBe(JivoMessageStatus::Sended);

    Http::assertSentCount(1);
});

it('marks an outgoing message as delivered after successful Jivo response', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    $client = JivoClient::create([
        'jivo_client_id' => 'client-46',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 46,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
        'meta' => ['public_id' => 'public-channel'],
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    $message = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'text' => 'Доставлено',
        'direction' => 'outgoing',
        'timestamp' => now()->timestamp,
    ]);

    app(JivoChatProcessor::class)->send($chat, $message);

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Delivered);

    Http::assertSentCount(1);
});

it('closes a chat through Jivo and allows retrying after a rejected request', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-close-1',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 601,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
    ]);

    app()->detectEnvironment(static fn (): string => 'production');
    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::sequence()
            ->push([], 422)
            ->push([], 200)
            ->push([], 200),
    ]);
    Event::fake([JivoChatListUpdated::class, JivoMessageCreated::class]);

    $this->postJson("/api/v1/chats/{$chat->id}/close")
        ->assertStatus(502)
        ->assertJsonPath('message', 'Jivo не подтвердил закрытие чата. Повторите попытку.');

    expect($chat->fresh()->status)->toBe('active')
        ->and($chat->fresh()->finished_at)->toBeNull()
        ->and($chat->messages()->count())->toBe(0);

    $this->postJson("/api/v1/chats/{$chat->id}/close")
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->status)->toBe('closed')
        ->and($chat->fresh()->finished_at)->not->toBeNull()
        ->and($chat->fresh()->meta['close_event_sent'])->toBeTrue()
        ->and($chat->fresh()->meta['init_rate_sent'])->toBeTrue();

    $systemMessage = $chat->messages()->firstOrFail();

    expect($systemMessage->direction)->toBe(JivoMessageDirection::System)
        ->and($systemMessage->text)->toBe('Сотрудник '.$administrator->name.' закрыл чат');

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($systemMessage),
    );

    Http::assertSentCount(3);
    Http::assertSent(fn (HttpRequest $request): bool => $request->data()['event'] === 'CLOSE_CHAT'
        && $request->data()['client_id'] === 'client-close-1'
        && $request->data()['chat_id'] === '601');
    Http::assertSent(fn (HttpRequest $request): bool => $request->data()['event'] === 'INIT_RATE'
        && $request->data()['client_id'] === 'client-close-1'
        && $request->data()['chat_id'] === '601');
    Event::assertDispatched(JivoChatListUpdated::class, fn (JivoChatListUpdated $event): bool => $event->chatId === $chat->id);
});

it('retries a failed rating request without sending close again', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $client = JivoClient::create([
        'jivo_client_id' => 'client-close-2',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 602,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
    ]);

    app()->detectEnvironment(static fn (): string => 'production');
    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::sequence()
            ->push([], 200)
            ->push([], 422)
            ->push([], 200),
    ]);

    $this->postJson("/api/v1/chats/{$chat->id}/close")
        ->assertStatus(502)
        ->assertJsonPath('message', 'Jivo не подтвердил запрос оценки. Повторите попытку.');

    expect($chat->fresh()->status)->toBe('closed')
        ->and($chat->fresh()->meta['init_rate_sent'])->toBeFalse()
        ->and($chat->messages()->count())->toBe(1);

    $this->postJson("/api/v1/chats/{$chat->id}/close")
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    expect($chat->fresh()->meta['init_rate_sent'])->toBeTrue();
    expect($chat->messages()->count())->toBe(1);

    Http::assertSentCount(3);
    $events = Http::recorded()->map(fn (array $record): string => $record[0]->data()['event'])->all();
    expect($events)->toBe(['CLOSE_CHAT', 'INIT_RATE', 'INIT_RATE']);
});

it('sends INIT_RATE to Jivo when a rating is requested manually', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $client = JivoClient::create(['jivo_client_id' => 'client-rate-1']);
    $chat = JivoChat::create([
        'jivo_chat_id' => 603,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
    ]);

    app()->detectEnvironment(static fn (): string => 'production');
    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::sequence()->push([], 422)->push([], 200),
    ]);
    Event::fake([JivoMessageCreated::class]);

    $this->postJson("/api/v1/chats/{$chat->id}/rating-request")
        ->assertStatus(502)
        ->assertJsonPath('message', 'Jivo не подтвердил запрос оценки. Повторите попытку.');

    expect($chat->messages()->count())->toBe(0);

    $this->postJson("/api/v1/chats/{$chat->id}/rating-request")
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    $systemMessage = $chat->messages()->firstOrFail();

    expect($systemMessage->direction)->toBe(JivoMessageDirection::System)
        ->and($systemMessage->text)->toBe('Сотрудник '.$administrator->name.' запросил оценку');

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->is($systemMessage),
    );

    Http::assertSentCount(2);
    Http::assertSent(fn (HttpRequest $request): bool => $request->data()['event'] === 'INIT_RATE'
        && $request->data()['client_id'] === 'client-rate-1'
        && $request->data()['chat_id'] === '603');
    expect($chat->fresh()->status)->toBe('active')
        ->and($chat->fresh()->meta['init_rate_sent'])->toBeTrue();
});

it('dispatches a retry for an undelivered outgoing message', function (): void {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 47,
        'jivo_client_id' => 'client-47',
        'status' => 'active',
    ]);
    $message = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'jivo_message_id' => 'message-retry',
        'text' => 'Повторить',
        'direction' => 'outgoing',
        'status' => JivoMessageStatus::Sended,
        'timestamp' => now()->timestamp,
    ]);

    $this->postJson("/api/v1/jivo/message/{$message->id}/retry")
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    Event::assertDispatched(
        JivoMessageSendRequested::class,
        fn (JivoMessageSendRequested $event): bool => $event->message?->is($message)
            && $event->message->chat_id === $chat->id
            && $event->message->jivo_chat_id === $chat->jivo_chat_id,
    );
});

it('validates and dispatches an API message using the request payload', function (): void {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 43,
        'jivo_client_id' => 'client-43',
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
            && $event->message->text === 'Сообщение из чата'
            && $event->message->chat_id === $chat->id
            && $event->message->jivo_chat_id === $chat->jivo_chat_id,
    );
});

it('rejects an empty API chat message', function (): void {
    Event::fake();

    $chat = JivoChat::create([
        'jivo_chat_id' => 44,
        'jivo_client_id' => 'client-44',
        'status' => 'active',
    ]);

    $this->postJson("/api/v1/jivo/chat/{$chat->id}/send", ['text' => ''])
        ->assertStatus(422)
        ->assertJsonValidationErrors('text');

    Event::assertNotDispatched(JivoMessageSendRequested::class);
});

it('stores an outgoing media message using the requested Jivo type', function (): void {
    Event::fake();
    Storage::fake('public');
    $this->freezeTime();

    $chat = JivoChat::create([
        'jivo_chat_id' => 50,
        'jivo_client_id' => 'client-50',
        'status' => 'active',
    ]);

    $response = $this->post("/api/v1/jivo/chat/{$chat->id}/send", [
        'type' => 'DOCUMENT',
        'file' => UploadedFile::fake()->create('offer.pdf', 10, 'application/pdf'),
        'text' => 'Коммерческое предложение',
    ], [
        'Accept' => 'application/json',
    ]);

    $response->assertOk()->assertJson(['result' => 'ok']);

    $message = $chat->messages()->firstOrFail();
    $files = Storage::disk('public')->allFiles('jivo/'.now()->format('Y-m-d'));

    expect($message->type)->toBe('DOCUMENT')
        ->and($message->text)->toBe('Коммерческое предложение')
        ->and($message->file)->toContain('/storage/jivo/'.now()->format('Y-m-d').'/DOCUMENT_')
        ->and($message->fileName)->toBe('offer.pdf')
        ->and($files)->toHaveCount(1)
        ->and($files[0])->toMatch('/DOCUMENT_[a-f0-9]{32}_offer\.pdf$/');
});

it('sends media fields to Jivo using its file_name contract', function (): void {
    app()->detectEnvironment(static fn (): string => 'production');

    $client = JivoClient::create([
        'jivo_client_id' => 'client-51',
    ]);
    $chat = JivoChat::create([
        'jivo_chat_id' => 51,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
    ]);
    $message = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'type' => 'LOCATION',
        'latitude' => '55.75',
        'longitude' => '37.61',
        'direction' => 'outgoing',
        'timestamp' => now()->timestamp,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'bot.jivosite.com/*' => Http::response([], 200),
    ]);

    app(JivoChatProcessor::class)->send($chat, $message);

    Http::assertSent(function (HttpRequest $request): bool {
        $messagePayload = $request->data()['message'];

        return $messagePayload['type'] === 'LOCATION'
            && $messagePayload['latitude'] === 55.75
            && $messagePayload['longitude'] === 37.61;
    });
});

it('returns the chat list with client data', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $onlineClient = JivoClient::create([
        'jivo_client_id' => 'client-online',
        'name' => 'Иван Петров',
        'description' => 'Онлайн-клиент',
    ]);
    $offlineClient = JivoClient::create([
        'jivo_client_id' => 'client-offline',
        'name' => 'Анна Смирнова',
    ]);

    $offlineChat = JivoChat::create([
        'jivo_chat_id' => 100,
        'jivo_client_id' => $offlineClient->jivo_client_id,
        'client_id' => $offlineClient->id,
        'status' => 'finished',
        'updated_at' => now()->subMinute(),
    ]);
    $onlineChat = JivoChat::create([
        'jivo_chat_id' => 101,
        'jivo_client_id' => $onlineClient->jivo_client_id,
        'client_id' => $onlineClient->id,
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
                'phone' => null,
                'email' => null,
                'city' => null,
                'description' => 'Онлайн-клиент',
                'has_contacts' => false,
            ],
        ])
        ->assertJsonFragment([
            'id' => $offlineChat->id,
            'status' => 'finished',
            'client' => [
                'name' => 'Анна Смирнова',
                'phone' => null,
                'email' => null,
                'city' => null,
                'description' => null,
                'has_contacts' => false,
            ],
        ]);
});

it('returns ratings only for completed chats in the chat list', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $closedChat = JivoChat::create([
        'jivo_chat_id' => 103,
        'jivo_client_id' => 'client-103',
        'status' => 'closed',
    ]);
    $closedChat->ratings()->create([
        'jivo_rating_id' => 'rating-103',
        'rating' => JivoRating::Good,
        'comment' => 'Оператор помог быстро',
    ]);
    $activeChat = JivoChat::create([
        'jivo_chat_id' => 104,
        'jivo_client_id' => 'client-104',
        'status' => 'active',
    ]);
    $activeChat->ratings()->create([
        'jivo_rating_id' => 'rating-104',
        'rating' => JivoRating::Bad,
        'comment' => 'Не должно отображаться до завершения',
    ]);

    $response = $this->getJson('/api/v1/chats');

    $response->assertOk()
        ->assertJsonFragment([
            'id' => $closedChat->id,
            'rating' => [
                'value' => 'good',
                'comment' => 'Оператор помог быстро',
            ],
        ])
        ->assertJsonFragment([
            'id' => $activeChat->id,
            'rating' => null,
        ]);
});

it('returns messages for a selected chat in chronological order', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $chat = JivoChat::create([
        'jivo_chat_id' => 102,
        'jivo_client_id' => 'client-102',
        'status' => 'active',
    ]);

    $latestMessage = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
        'jivo_message_id' => 'message-latest',
        'text' => 'Второе сообщение',
        'direction' => 'outgoing',
        'timestamp' => 200,
    ]);
    $firstMessage = $chat->messages()->create([
        'jivo_chat_id' => $chat->jivo_chat_id,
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
