<?php

use App\Enums\JivoMessageStatus;
use App\Events\JivoMessageSendRequested;
use App\Listeners\ProcessJivoMessageSend;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function makeOutgoingJivoMessage(): JivoMessage
{
    $client = JivoClient::create(['jivo_client_id' => 'client-1']);
    $chat = JivoChat::create([
        'jivo_chat_id' => 1,
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => 'active',
        'meta' => ['public_id' => 'public'],
    ]);

    return JivoMessage::create([
        'chat_id' => $chat->id,
        'jivo_chat_id' => $chat->jivo_chat_id,
        'type' => 'TEXT',
        'text' => 'Привет',
        'direction' => 'outgoing',
        'timestamp' => now()->timestamp,
        'meta' => [],
    ]);
}

function sendRequest(JivoMessage $message): JivoMessageSendRequested
{
    return new JivoMessageSendRequested($message->chat, $message);
}

beforeEach(function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    config(['services.jivo.provider_id' => 'p', 'services.jivo.bot_token' => 't']);
});

it('rethrows a connection failure so the queue retries the message', function (): void {
    Http::fake(fn () => throw new ConnectionException('down'));
    $message = makeOutgoingJivoMessage();

    expect(fn () => app(ProcessJivoMessageSend::class)->handle(sendRequest($message)))
        ->toThrow(Exception::class);

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Sended);
});

it('retries on server errors and delivers once Jivo recovers', function (): void {
    Http::fakeSequence()->pushStatus(503)->pushStatus(200);
    $message = makeOutgoingJivoMessage();
    $listener = app(ProcessJivoMessageSend::class);

    expect(fn () => $listener->handle(sendRequest($message)))->toThrow(Exception::class);
    expect($message->fresh()->status)->toBe(JivoMessageStatus::Sended);

    $listener->handle(sendRequest($message));
    expect($message->fresh()->status)->toBe(JivoMessageStatus::Delivered);
});

it('does not retry a permanent client error', function (): void {
    Http::fake(['*' => Http::response([], 400)]);
    $message = makeOutgoingJivoMessage();

    app(ProcessJivoMessageSend::class)->handle(sendRequest($message));

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Sended);
    Http::assertSentCount(1);
});

it('defines a retry policy with growing backoff', function (): void {
    $listener = app(ProcessJivoMessageSend::class);

    expect($listener->tries)->toBeGreaterThan(1)
        ->and($listener->backoff())->toBe(collect($listener->backoff())->sort()->values()->all());
});

it('marks the message as failed when retries are exhausted', function (): void {
    $message = makeOutgoingJivoMessage();

    app(ProcessJivoMessageSend::class)->failed(sendRequest($message), new Exception('down'));

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Failed);
});

it('does not downgrade an already delivered message on failure', function (): void {
    $message = makeOutgoingJivoMessage();
    $message->update(['status' => JivoMessageStatus::Delivered]);

    app(ProcessJivoMessageSend::class)->failed(sendRequest($message), new Exception('down'));

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Delivered);
});

it('allows manually retrying a failed message from the dead letter state', function (): void {
    app()->detectEnvironment(fn (): string => 'testing');
    $this->seed(AccessControlSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($user);
    Event::fake([JivoMessageSendRequested::class]);

    $message = makeOutgoingJivoMessage();
    $message->update(['status' => JivoMessageStatus::Failed]);

    $this->postJson("/api/v1/jivo/message/{$message->id}/retry")->assertOk();

    expect($message->fresh()->status)->toBe(JivoMessageStatus::Sended);
    Event::assertDispatched(JivoMessageSendRequested::class);
});
