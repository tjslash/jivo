<?php

use App\Enums\JivoChatStatus;
use App\Jobs\ProcessBotConversation;
use App\Models\BotSession;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\User;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

function botChat(array $attributes = [], bool $withSession = true): JivoChat
{
    $client = JivoClient::factory()->create(['jivo_client_id' => 'client-77']);
    $chat = JivoChat::factory()->create([
        'jivo_chat_id' => '77',
        'jivo_client_id' => $client->jivo_client_id,
        'client_id' => $client->id,
        'status' => JivoChatStatus::Offline->value,
        'assigned_user_id' => null,
        ...$attributes,
    ]);

    if ($withSession) {
        BotSession::create(['chat_id' => $chat->id, 'state' => 'discovery', 'context' => []]);
    }

    return $chat;
}

function sendClientMessage(string $text): void
{
    app(JivoChatProcessor::class)->handle([
        'chat_id' => '77',
        'sender' => ['id' => 'client-77', 'name' => 'Клиент'],
        'message' => ['type' => 'TEXT', 'text' => $text, 'timestamp' => now()->timestamp],
    ], 'public-channel');
}

it('бот отвечает на каждое следующее сообщение клиента', function (): void {
    Queue::fake();
    $chat = botChat();

    sendClientMessage('Нужен экскаватор');
    sendClientMessage('А есть в лизинг?');

    Queue::assertPushed(ProcessBotConversation::class, 2);
    Queue::assertPushed(
        ProcessBotConversation::class,
        fn (ProcessBotConversation $job): bool => $job->chatId === $chat->id && $job->message === 'А есть в лизинг?',
    );
});

it('бот не отвечает, если чат назначен менеджеру', function (): void {
    Queue::fake();
    botChat(['assigned_user_id' => User::factory()->create()->id]);

    sendClientMessage('Добрый день');

    Queue::assertNotPushed(ProcessBotConversation::class);
});

it('бот не отвечает в закрытом чате', function (): void {
    Queue::fake();
    botChat(['status' => JivoChatStatus::Closed->value]);

    sendClientMessage('Добрый день');

    Queue::assertNotPushed(ProcessBotConversation::class);
});

it('бот не отвечает в чате, где его сессии нет', function (): void {
    Queue::fake();
    botChat(withSession: false);

    sendClientMessage('Добрый день');

    Queue::assertNotPushed(ProcessBotConversation::class);
});
