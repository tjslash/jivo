<?php

use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Models\NotificationTemplate;
use App\Services\NotificationTemplateRenderer;

it('renders all supported notification template placeholders', function (): void {
    $template = NotificationTemplate::factory()->make([
        'channel' => NotificationChannel::Telegram,
        'subject' => 'Новый чат',
        'body' => 'Диалог от {client_name} в канале {channel}, ждёт {minutes} мин. Менеджер: {user_name}.',
    ]);

    $rendered = app(NotificationTemplateRenderer::class)->render($template, [
        'client_name' => 'Анна',
        'channel' => 'Telegram',
        'minutes' => 12,
        'user_name' => 'Иван',
    ]);

    expect($rendered)->toBe('Диалог от Анна в канале Telegram, ждёт 12 мин. Менеджер: Иван.');
});

it('leaves unknown or missing placeholders unchanged', function (): void {
    $template = NotificationTemplate::factory()->make([
        'channel' => NotificationChannel::Email,
        'subject' => NotificationTemplateSubject::NewManagerAssigned,
        'body' => '{client_name} {minutes} {unknown}',
    ]);

    $rendered = app(NotificationTemplateRenderer::class)->render($template, [
        'client_name' => 'Анна',
        'unknown' => 'не подставлять',
    ]);

    expect($rendered)->toBe('Анна {minutes} {unknown}');
});
