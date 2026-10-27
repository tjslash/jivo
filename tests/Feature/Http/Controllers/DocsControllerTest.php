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

it('returns not found for an unknown documentation page', function (): void {
    $this->get(route('docs.show', ['slug' => 'unknown']))
        ->assertNotFound();
});
