<?php

namespace App\Providers;

use App\Events\JivoChatMessageReceived;
use App\Events\JivoMessageSendRequested;
use App\Events\JivoWebhookReceived;
use App\Listeners\ProcessJivoChatMessage;
use App\Listeners\ProcessJivoMessageSend;
use App\Listeners\ProcessJivoWebhook;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Карта событий и обработчиков.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        JivoChatMessageReceived::class => [
            ProcessJivoChatMessage::class,
        ],
        JivoMessageSendRequested::class => [
            ProcessJivoMessageSend::class,
        ],
        JivoWebhookReceived::class => [
            ProcessJivoWebhook::class,
        ],
    ];
}
