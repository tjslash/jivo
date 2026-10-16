<?php

use App\Events\JivoMessageUnfinished;
use App\Models\JivoChat;

it('broadcasts the unfinished message on its chat channel', function (): void {
    $chat = new JivoChat;
    $chat->id = 42;
    $event = new JivoMessageUnfinished($chat, []);

    expect($event->broadcastOn()[0]->name)->toBe('jivo-chat.42');
});

it('uses the unfinished message event name', function (): void {
    $event = new JivoMessageUnfinished(new JivoChat, []);

    expect($event->broadcastAs())->toBe('message.unfinished');
});

it('broadcasts only the public message fields', function (): void {
    $event = new JivoMessageUnfinished(new JivoChat, [
        'sender' => ['name' => 'Клиент'],
        'message' => [
            'text' => 'Здравствуйте',
            'timestamp' => 1_760_000_000,
            'private_field' => 'не передавать',
        ],
        'private_field' => 'не передавать',
    ]);

    expect($event->broadcastWith())->toBe([
        'sender_name' => 'Клиент',
        'text' => 'Здравствуйте',
        'timestamp' => 1_760_000_000,
    ]);
});
