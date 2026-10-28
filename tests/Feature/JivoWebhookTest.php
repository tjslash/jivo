<?php

use App\Enums\JivoMessageDirection;
use App\Enums\JivoRating;
use App\Enums\UserStatus;
use App\Events\JivoAgentInfo;
use App\Events\JivoChatListUpdated;
use App\Events\JivoMessageCreated;
use App\Events\JivoWebhookReceived;
use App\Jobs\EscalateUnacceptedJivoChat;
use App\Jobs\PersistAuditLog;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Services\Jivo\JivoWebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('returns ok for a Jivo webhook and dispatches the processing event', function (): void {
    Event::fake();
    Bus::fake([PersistAuditLog::class]);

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

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'jivo.webhook_received'
            && $job->payload['event'] === 'chat_accepted'
            && $job->payload['jivo_chat_id'] === 'chat-123'
            && in_array('visitor', $job->payload['payload_keys'], true)
            && ! array_key_exists('visitor', $job->payload)
            && ! array_key_exists('email', $job->payload),
    );
});

it('does not duplicate a chat when a Jivo message webhook is delivered repeatedly', function (): void {
    Bus::fake([PersistAuditLog::class]);

    $payload = [
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => 22115,
        'sender' => [
            'id' => 'client-22115',
            'name' => 'Иван Иванов',
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Сообщение',
            'timestamp' => now()->timestamp,
        ],
    ];

    $processor = app(JivoWebhookProcessor::class);

    $processor->handle($payload);
    $processor->handle($payload);

    expect(JivoClient::query()->count())->toBe(1)
        ->and(JivoChat::query()->where('jivo_chat_id', 22115)->count())->toBe(1);

    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'chat.created',
    );
    Bus::assertDispatched(
        PersistAuditLog::class,
        fn (PersistAuditLog $job): bool => $job->action === 'message.received',
    );
});

it('preserves an accepted chat assignment when another client message arrives', function (): void {
    $manager = User::factory()->create();
    $department = Department::factory()->create();
    $chat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'department_id' => $department->id,
        'status' => 'accepted',
        'meta' => ['assignment_token' => 'assignment-1'],
    ]);
    Event::fake([JivoAgentInfo::class, JivoChatListUpdated::class, JivoMessageCreated::class]);

    app(JivoWebhookProcessor::class)->handle([
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => $chat->jivo_chat_id,
        'sender' => [
            'id' => $chat->jivo_client_id,
            'name' => 'Клиент',
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Продолжение диалога',
        ],
    ]);

    expect($chat->fresh()->status)->toBe('accepted')
        ->and($chat->fresh()->assigned_user_id)->toBe($manager->id)
        ->and($chat->fresh()->meta['assignment_token'])->toBe('assignment-1');
});

it('stores one message when Jivo delivers one message webhook', function (): void {
    config(['queue.default' => 'sync']);
    Event::fake([JivoMessageCreated::class, JivoChatListUpdated::class]);

    $response = $this->postJson('/api/v1/jivo/webhook', [
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => '2037',
        'sender' => [
            'id' => 1233,
            'name' => 'John Smith',
            'url' => 'https://example.com/',
            'has_contacts' => true,
        ],
        'channel' => [
            'id' => '12345678',
            'type' => 'widget',
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Вы можете мне помочь?',
            'timestamp' => 1665415879,
        ],
    ]);

    $response->assertOk()
        ->assertJson(['result' => 'ok']);

    $this->assertDatabaseCount('jivo_messages', 1);

    $chat = JivoChat::query()->where('jivo_chat_id', 2037)->firstOrFail();
    $client = JivoClient::query()->where('jivo_client_id', '1233')->firstOrFail();
    $message = $chat->messages()->firstOrFail();

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->text === 'Вы можете мне помочь?'
            && (string) $event->message->jivo_chat_id === '2037'
            && $event->message->chat_id === $chat->id
            && $event->broadcastOn()[0]->name === 'jivo-chat.'.$chat->id,
    );
    Event::assertDispatched(
        JivoChatListUpdated::class,
        fn (JivoChatListUpdated $event): bool => $event->chatId === $chat->id
            && $event->broadcastOn()[0]->name === 'jivo-chats'
            && $event->broadcastWith() === ['chat_id' => $chat->id],
    );

    expect((string) $chat->jivo_client_id)->toBe('1233')
        ->and($chat->client_id)->toBe($client->id)
        ->and($message->jivo_chat_id)->toBe($chat->jivo_chat_id)
        ->and($message->chat_id)->toBe($chat->id)
        ->and($chat->client->is($client))->toBeTrue();
});

it('applies distribution rules to a new webhook chat using its chat and geography data', function (): void {
    config(['queue.default' => 'sync']);
    Queue::fake([EscalateUnacceptedJivoChat::class]);

    $department = Department::factory()->create();
    $employee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $department->users()->attach($employee);

    $rule = DistributionRule::factory()->create([
        'conditions' => [
            'match' => 'all',
            'items' => [
                ['field' => 'channel', 'operator' => 'equals', 'value' => 'widget'],
                ['field' => 'topic', 'operator' => 'contains', 'value' => 'доставк'],
                ['field' => 'city', 'operator' => 'equals', 'value' => 'Москва'],
                ['field' => 'region', 'operator' => 'equals', 'value' => 'Московская область'],
            ],
        ],
        'actions' => [
            'department_id' => $department->id,
            'user_id' => $employee->id,
        ],
        'priority' => 1,
        'is_active' => true,
    ]);

    Event::fake([JivoAgentInfo::class, JivoChatListUpdated::class, JivoMessageCreated::class]);

    $payload = [
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => 990101,
        'sender' => [
            'id' => 'client-990101',
            'name' => 'Клиент',
        ],
        'channel' => [
            'id' => 'widget-1',
            'type' => 'widget',
        ],
        'session' => [
            'geoip' => [
                'city' => 'Москва',
                'region' => 'Московская область',
            ],
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Вопрос по доставке',
            'timestamp' => now()->timestamp,
        ],
    ];

    $this->postJson('/api/v1/jivo/webhook', $payload)->assertOk();

    $chat = JivoChat::query()->where('jivo_chat_id', 990101)->firstOrFail();

    expect($chat->department_id)->toBe($department->id)
        ->and($chat->assigned_user_id)->toBe($employee->id)
        ->and($chat->client->city)->toBe('Москва')
        ->and($chat->client->meta['region'])->toBe('Московская область');

    $systemMessage = $chat->messages()
        ->where('direction', JivoMessageDirection::System->value)
        ->firstOrFail();

    expect($systemMessage->text)->toBe('Системой назначен сотрудник '.$employee->name);

    Event::assertDispatched(
        JivoAgentInfo::class,
        fn (JivoAgentInfo $event): bool => $event->chat->assigned_user_id === $employee->id,
    );

    $otherDepartment = Department::factory()->create();
    $otherEmployee = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $otherDepartment->users()->attach($otherEmployee);
    $rule->update([
        'actions' => [
            'department_id' => $otherDepartment->id,
            'user_id' => $otherEmployee->id,
        ],
    ]);

    $payload['message']['text'] = 'Дополнение к вопросу по доставке';
    $this->postJson('/api/v1/jivo/webhook', $payload)->assertOk();

    $chat->refresh();

    expect($chat->department_id)->toBe($department->id)
        ->and($chat->assigned_user_id)->toBe($employee->id)
        ->and($chat->messages()->count())->toBe(3);
});

it('allows one Jivo client to have multiple chats', function (): void {
    $processor = app(JivoWebhookProcessor::class);

    foreach ([22127, 22126] as $jivoChatId) {
        $processor->handle([
            'event' => 'CLIENT_MESSAGE',
            'chat_id' => $jivoChatId,
            'sender' => [
                'id' => 'shared-client',
                'name' => 'Клиент',
            ],
            'message' => [
                'type' => 'TEXT',
                'text' => 'Сообщение',
                'timestamp' => now()->timestamp,
            ],
        ]);
    }

    $client = JivoClient::query()->where('jivo_client_id', 'shared-client')->firstOrFail();

    expect($client->chats()->count())->toBe(2)
        ->and($client->chats()->pluck('jivo_client_id')->unique()->all())->toBe(['shared-client']);
});

it('saves a chat when the message webhook contains a long page URL', function (): void {
    $pageUrl = 'https://example.com/catalog/product?'.http_build_query([
        'utm_term' => Str::random(280),
        'yclid' => Str::random(180),
    ]);
    $payload = [
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => 22128,
        'sender' => [
            'id' => 'client-22128',
            'url' => $pageUrl,
        ],
        'message' => [
            'type' => 'TEXT',
            'text' => 'Сообщение',
            'timestamp' => now()->timestamp,
        ],
    ];

    app(JivoWebhookProcessor::class)->handle($payload);

    expect(JivoChat::query()->where('jivo_chat_id', 22128)->value('url'))
        ->toBe($pageUrl);
});

it('stores client media and location messages without downloading files', function (string $type, array $fields, array $expected): void {
    Event::fake([JivoMessageCreated::class, JivoChatListUpdated::class]);
    Http::preventStrayRequests();

    app(JivoWebhookProcessor::class)->handle([
        'event' => 'CLIENT_MESSAGE',
        'chat_id' => 5001,
        'sender' => ['id' => 'client-5001', 'name' => 'Клиент'],
        'message' => ['type' => $type, 'timestamp' => now()->timestamp, ...$fields],
    ]);

    $message = JivoMessage::query()->where('jivo_chat_id', 5001)->firstOrFail();

    expect($message->type)->toBe($type)
        ->and($message->only(array_keys($expected)))->toEqual($expected);
})->with([
    'photo' => ['PHOTO', ['file' => 'https://media.jivo.ru/a', 'file_name' => 'a.jpg', 'file_size' => 10, 'mime_type' => 'image/jpeg', 'thumb' => 'https://media.jivo.ru/t'], ['file' => 'https://media.jivo.ru/a', 'fileName' => 'a.jpg', 'file_size' => 10, 'thumb' => 'https://media.jivo.ru/t']],
    'document' => ['DOCUMENT', ['file' => 'https://media.jivo.ru/d', 'fileName' => 'd.pdf'], ['file' => 'https://media.jivo.ru/d', 'fileName' => 'd.pdf']],
    'sticker' => ['STICKER', ['file' => 'https://media.jivo.ru/s'], ['file' => 'https://media.jivo.ru/s']],
    'location' => ['LOCATION', ['latitude' => 55.75, 'longitude' => 37.61], ['latitude' => '55.75', 'longitude' => '37.61']],
]);

it('stores a client rating against its Jivo chat and handles repeated deliveries', function (): void {
    config(['queue.default' => 'sync']);

    $chat = JivoChat::factory()->create(['jivo_chat_id' => 5002]);
    $payload = [
        'event' => 'CLIENT_RATED',
        'id' => 'rating-5002',
        'client_id' => $chat->jivo_client_id,
        'chat_id' => $chat->jivo_chat_id,
        'rate' => [
            'rating' => 'goodnormal',
            'comment' => 'Быстро помогли',
            'timestamp' => now()->timestamp,
        ],
    ];

    $this->postJson('/api/v1/jivo/webhook', $payload)
        ->assertOk()
        ->assertJson(['result' => 'ok']);
    $this->postJson('/api/v1/jivo/webhook', $payload)
        ->assertOk()
        ->assertJson(['result' => 'ok']);

    $rating = JivoChatRating::query()->where('jivo_rating_id', 'rating-5002')->firstOrFail();

    expect(JivoChatRating::query()->count())->toBe(1)
        ->and($rating->jivo_chat_id)->toBe($chat->jivo_chat_id)
        ->and($rating->rating)->toBe(JivoRating::GoodNormal)
        ->and($rating->comment)->toBe('Быстро помогли');
});

it('does not store a client rating when the rating value is unsupported', function (): void {
    $chat = JivoChat::factory()->create(['jivo_chat_id' => 5003]);

    app(JivoWebhookProcessor::class)->handle([
        'event' => 'CLIENT_RATED',
        'id' => 'rating-5003',
        'client_id' => $chat->jivo_client_id,
        'chat_id' => $chat->jivo_chat_id,
        'rate' => ['rating' => 'excellent', 'comment' => null],
    ]);

    expect(JivoChatRating::query()->count())->toBe(0);
});

it('stores one local system message when Jivo closes a chat', function (): void {
    $employee = User::factory()->create(['name' => 'Мария Иванова']);
    $chat = JivoChat::factory()->create([
        'assigned_user_id' => $employee->id,
        'status' => 'active',
    ]);
    Event::fake([JivoMessageCreated::class]);

    $payload = [
        'event' => 'CHAT_CLOSED',
        'chat_id' => $chat->jivo_chat_id,
        'agent' => ['name' => $employee->name],
    ];

    $processor = app(JivoWebhookProcessor::class);
    $processor->handle($payload);
    $processor->handle($payload);

    $systemMessages = $chat->messages()
        ->where('direction', JivoMessageDirection::System->value)
        ->get();

    expect($systemMessages)->toHaveCount(1)
        ->and($systemMessages->first()->text)->toBe('Сотрудник '.$employee->name.' закрыл чат');

    Event::assertDispatched(
        JivoMessageCreated::class,
        fn (JivoMessageCreated $event): bool => $event->message->text === 'Сотрудник '.$employee->name.' закрыл чат',
    );
});

it('does not store a client rating for an unknown Jivo chat', function (): void {
    app(JivoWebhookProcessor::class)->handle([
        'event' => 'CLIENT_RATED',
        'id' => 'rating-5004',
        'client_id' => 'unknown-client',
        'chat_id' => 5004,
        'rate' => ['rating' => 'good', 'comment' => null],
    ]);

    expect(JivoChatRating::query()->count())->toBe(0);
});
