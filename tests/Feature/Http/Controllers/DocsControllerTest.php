<?php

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
        ->assertSee('Push-уведомления пока не поддерживаются');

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

it('returns not found for an unknown documentation page', function (): void {
    $this->get(route('docs.show', ['slug' => 'unknown']))
        ->assertNotFound();
});
