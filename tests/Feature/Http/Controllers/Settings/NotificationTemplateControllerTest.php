<?php

use App\Enums\NotificationTemplateSubject;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

it('creates, updates, and deletes notification templates', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $payload = [
        'channel' => 'telegram',
        'subject' => NotificationTemplateSubject::NewChat->value,
        'body' => 'Новый диалог от {client_name} в канале {channel}.',
        'id' => 999,
    ];

    $this->actingAs($administrator)
        ->get(route('settings.notification-templates.index'))
        ->assertOk()
        ->assertViewIs('settings.notification-templates')
        ->assertSee('notification-templates-app')
        ->assertSee(route('settings.notification-templates.index'))
        ->assertSee('Настройки оповещений');

    $this->getJson(route('settings.notification-templates.data'))
        ->assertOk()
        ->assertJson([
            'templates' => [],
            'subjects' => [
                ['value' => 'Новый чат', 'label' => 'Новый чат'],
                ['value' => 'Напоминание о неотвеченном чате', 'label' => 'Напоминание о неотвеченном чате'],
                ['value' => 'Системой назначен новый менеджер', 'label' => 'Системой назначен новый менеджер'],
            ],
        ]);

    $this->postJson(route('settings.notification-templates.store'), $payload)
        ->assertCreated()
        ->assertJsonPath('template.subject', 'Новый чат');

    $template = NotificationTemplate::query()->firstOrFail();
    expect($template->id)->not->toBe(999);

    $this->getJson(route('settings.notification-templates.data'))
        ->assertOk()
        ->assertJsonPath('templates.0.id', $template->id)
        ->assertJsonPath('templates.0.subject', 'Новый чат');

    $this->assertDatabaseHas('notification_templates', [
        'id' => $template->id,
        'channel' => 'telegram',
        'subject' => 'Новый чат',
        'body' => 'Новый диалог от {client_name} в канале {channel}.',
    ]);

    $this->patchJson(route('settings.notification-templates.update', $template), [
        'channel' => 'email',
        'subject' => NotificationTemplateSubject::UnansweredChatReminder->value,
        'body' => 'Напоминание через {minutes} мин. для {user_name}.',
    ])
        ->assertOk()
        ->assertJsonPath('template.channel', 'email')
        ->assertJsonPath('template.subject', NotificationTemplateSubject::UnansweredChatReminder->value);

    expect($template->fresh()->body)->toBe('Напоминание через {minutes} мин. для {user_name}.');

    $this->deleteJson(route('settings.notification-templates.destroy', $template))
        ->assertOk()
        ->assertJson(['message' => 'Шаблон оповещения удалён.']);

    $this->assertDatabaseMissing('notification_templates', ['id' => $template->id]);
});

it('rejects invalid notification template data without saving it', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->postJson(route('settings.notification-templates.store'), [
            'channel' => 'unknown',
            'subject' => '',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['channel', 'subject', 'body']);

    $this->assertDatabaseCount('notification_templates', 0);
});

it('rejects notification template subjects outside the enum values', function (): void {
    $this->seed(AccessControlSeeder::class);

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->postJson(route('settings.notification-templates.store'), [
            'channel' => 'telegram',
            'subject' => 'Пользовательская тема',
            'body' => 'Текст уведомления.',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('subject');

    $this->assertDatabaseCount('notification_templates', 0);
});

it('forbids department managers from managing service-wide notification templates', function (): void {
    $this->seed(AccessControlSeeder::class);

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::SALES_MANAGER);

    $this->actingAs($manager)
        ->get(route('settings.notification-templates.index'))
        ->assertForbidden();
});

it('redirects guests to login before showing notification template settings', function (): void {
    $this->get(route('settings.notification-templates.index'))
        ->assertRedirect(route('login'));
});
