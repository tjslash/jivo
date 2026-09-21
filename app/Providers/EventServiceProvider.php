<?php

namespace App\Providers;

use App\Events\JivoWebhookReceived;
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
        JivoWebhookReceived::class => [
            ProcessJivoWebhook::class,
        ],
    ];
}
