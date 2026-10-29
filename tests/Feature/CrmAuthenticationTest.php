<?php

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    config([
        'services.crm.authorization_url' => 'https://crm.example/oauth/authorize',
        'services.crm.token_validation_url' => 'https://crm.example/oauth/introspect',
        'services.crm.client_id' => 'jivo-client',
        'services.crm.client_secret' => 'jivo-secret',
    ]);
});

it('renders a CRM authentication link on the home page', function (): void {
    $this->get('/')
        ->assertSee('Войти через CRM')
        ->assertSee(route('auth.crm.start'));
});

it('redirects to CRM with a callback URL and a session-bound state', function (): void {
    $response = $this->get(route('auth.crm.start'));
    $query = [];
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    $response->assertRedirect();

    $sessionCookie = collect($response->headers->getCookies())
        ->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    expect($query)
        ->toMatchArray([
            'client_id' => 'jivo-client',
            'redirect_uri' => base64_encode(route('auth.crm.callback')),
            'response_mode' => 'form_post',
        ])
        ->and($query['state'])->toBeString()->toHaveLength(64)
        ->and($sessionCookie)->not->toBeNull()
        ->and($sessionCookie->getSameSite())->toBe('none');

    $response->assertSessionHas('crm_sso_state', $query['state']);
});

it('creates a user from CRM identity and establishes a session', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => [
                'id' => 501,
                'name' => 'Иван Иванов',
                'email' => 'ivan@example.com',
                'order_group' => 12,
                'phone' => '+79990000000',
                'position' => 'Менеджер',
                'avatar' => null,
            ],
        ]),
    ]);

    $startResponse = $this->get(route('auth.crm.start'));
    $query = [];
    parse_str((string) parse_url($startResponse->headers->get('Location'), PHP_URL_QUERY), $query);
    $startResponse->assertRedirect();

    $response = $this
        ->post(route('auth.crm.callback'), [
            'token' => 'crm-one-time-token',
            'state' => $query['state'],
        ]);
    $response->assertRedirect(route('dashboard'))
        ->assertSessionMissing('crm_sso_state');

    $user = User::query()->where('joomla_user_id', 501)->firstOrFail();

    $this->assertAuthenticatedAs($user, 'web');
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'name' => 'Иван Иванов',
        'email' => 'ivan@example.com',
        'joomla_group_id' => 12,
        'phone' => '+79990000000',
        'position' => 'Менеджер',
    ]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://crm.example/oauth/introspect'
        && $request->method() === 'POST'
        && $request['token'] === 'crm-one-time-token'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('jivo-client:jivo-secret')));

    expect(Hash::check('crm-one-time-token', $user->password))->toBeFalse();
});

it('updates the matching CRM user without replacing local availability status', function (): void {
    $user = User::factory()->create([
        'joomla_user_id' => 502,
        'name' => 'Старое имя',
        'email' => 'old@example.com',
        'status' => UserStatus::Pause,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => [
                'id' => 502,
                'name' => 'Новое имя',
                'email' => 'new@example.com',
                'order_group' => 34,
                'phone' => null,
                'position' => 'РОП',
                'avatar' => null,
            ],
        ]),
    ]);

    $this->withSession(['crm_sso_state' => 'update-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'valid-token',
            'state' => 'update-state',
        ])
        ->assertRedirect(route('dashboard'));

    $this->assertDatabaseCount('users', 1);
    $this->assertAuthenticatedAs($user->refresh(), 'web');
    expect($user->refresh()->name)->toBe('Новое имя')
        ->and($user->email)->toBe('new@example.com')
        ->and($user->joomla_group_id)->toBe(34)
        ->and($user->status)->toBe(UserStatus::Pause);
});

it('does not duplicate the user on repeated CRM login', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => [
                'id' => 503,
                'name' => 'Анна Петрова',
                'email' => 'anna@example.com',
                'order_group' => 56,
            ],
        ]),
    ]);

    foreach (['first-state', 'second-state'] as $state) {
        $this->withSession(['crm_sso_state' => $state])
            ->post(route('auth.crm.callback'), [
                'token' => 'valid-token',
                'state' => $state,
            ])
            ->assertRedirect(route('dashboard'));
    }

    $this->assertDatabaseCount('users', 1);
    $this->assertAuthenticatedAs(User::query()->where('joomla_user_id', 503)->firstOrFail(), 'web');
});

it('rejects an invalid CRM token without creating a user', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => false,
        ]),
    ]);

    $this->withSession(['crm_sso_state' => 'invalid-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'invalid-token',
            'state' => 'invalid-state',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('crm');

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest('web');
});

it('rejects a callback without a token before contacting CRM', function (): void {
    Http::preventStrayRequests();
    Http::fake();

    $this->withSession(['crm_sso_state' => 'missing-token-state'])
        ->post(route('auth.crm.callback'), [
            'state' => 'missing-token-state',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('crm');

    $this->assertDatabaseCount('users', 0);
    Http::assertNothingSent();
});

it('rejects an expired CRM token without creating a user', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->subSecond()->timestamp,
            'user' => [
                'id' => 504,
                'name' => 'Ирина Сидорова',
                'email' => 'irina@example.com',
            ],
        ]),
    ]);

    $this->withSession(['crm_sso_state' => 'expired-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'expired-token',
            'state' => 'expired-state',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('crm');

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest('web');
});

it('rejects a callback with an invalid state before contacting CRM', function (): void {
    Http::preventStrayRequests();
    Http::fake();

    $this->withSession(['crm_sso_state' => 'expected-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'valid-token',
            'state' => 'unexpected-state',
        ])
        ->assertStatus(419);

    $this->assertDatabaseCount('users', 0);
    Http::assertNothingSent();
});

it('shows an error when CRM cannot validate a token', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([], 503),
    ]);

    $this->withSession(['crm_sso_state' => 'upstream-state'])
        ->post(route('auth.crm.callback'), [
            'token' => 'valid-token',
            'state' => 'upstream-state',
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('crm');

    $this->assertDatabaseCount('users', 0);
    $this->assertGuest('web');
});

it('ends the authenticated session on logout', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user, 'web')
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest('web');
});
