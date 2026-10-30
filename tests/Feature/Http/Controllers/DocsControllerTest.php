<?php

use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

it('renders profile documentation to visitors', function (): void {
    $this->get(route('docs.show', ['slug' => 'profile']))
        ->assertOk()
        ->assertViewIs('docs')
        ->assertSee('Профиль и настройки профиля')
        ->assertSee('Статус доступности')
        ->assertSee('Каналы оповещений')
        ->assertSee('GET /profile/data', false);
});

it('links the profile documentation from the documentation overview', function (): void {
    $this->get(route('docs.index'))
        ->assertOk()
        ->assertSee('Профиль и настройки профиля')
        ->assertSee(route('docs.show', ['slug' => 'profile']));
});

it('renders documentation about event notifications and the action journal', function (): void {
    $this->get(route('docs.show', ['slug' => 'notifications']))
        ->assertOk()
        ->assertSee('Напоминание о неотвеченном чате')
        ->assertSee('{client_name}')
        ->assertSee('Push в браузер');

    $this->get(route('docs.show', ['slug' => 'audit-log']))
        ->assertOk()
        ->assertSee('Как фильтровать')
        ->assertSee('chat.accepted')
        ->assertSee('audit-logs.view.department');
});

it('links notifications and action journal documentation from the overview', function (): void {
    $this->get(route('docs.index'))
        ->assertOk()
        ->assertSee('Уведомления о событиях')
        ->assertSee(route('docs.show', ['slug' => 'notifications']))
        ->assertSee('Журнал действий')
        ->assertSee(route('docs.show', ['slug' => 'audit-log']));
});

it('renders and links the manual test suites with interactive checkboxes', function (): void {
    $this->get(route('docs.show', ['slug' => 'testsuites']))
        ->assertOk()
        ->assertViewIs('docs')
        ->assertSee('id="tc-bb-guest-01"', false)
        ->assertSee('id="tc-bb-admin-01"', false)
        ->assertSee('id="tc-bb-rop-01"', false)
        ->assertSee('id="tc-bb-manager-01"', false)
        ->assertSee('type="checkbox"', false)
        ->assertDontSee('disabled', false)
        ->assertSee('Быстрая навигация')
        ->assertSee('Сбросить отметки')
        ->assertSee('testsuites-progress-bar', false)
        ->assertSee('data-page-slug="testsuites"', false)
        ->assertSee('localStorage', false);

    $this->get(route('docs.index'))
        ->assertOk()
        ->assertSee('Ручное тестирование')
        ->assertSee(route('docs.show', ['slug' => 'testsuites']));
});

it('returns not found for an unknown documentation page', function (): void {
    $this->get(route('docs.show', ['slug' => 'unknown']))
        ->assertNotFound();
});

it('hides administrator bot documentation from visitors', function (): void {
    $this->get(route('docs.show', ['slug' => 'bot-system-prompt']))
        ->assertForbidden();

    $this->get(route('docs.show', ['slug' => 'bot-tools-source']))
        ->assertForbidden();
});

it('shows administrator bot documentation and sidebar entries to administrators', function (): void {
    $this->seed(AccessControlSeeder::class);
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $this->actingAs($administrator);

    $this->get(route('docs.show', ['slug' => 'bot-admin-instructions']))
        ->assertOk()
        ->assertSee('Инструкция администратора по AI-боту')
        ->assertSee('Для администраторов')
        ->assertSee(route('docs.show', ['slug' => 'bot-knowledge-base']));
});
