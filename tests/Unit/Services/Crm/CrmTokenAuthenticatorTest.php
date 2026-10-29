<?php

use App\Services\Crm\CrmAuthenticationException;
use App\Services\Crm\CrmTokenAuthenticator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function (): void {
    config([
        'services.crm.token_validation_url' => 'https://crm.example/oauth/introspect',
        'services.crm.client_id' => 'jivo-client',
        'services.crm.client_secret' => 'jivo-secret',
    ]);
});

it('returns CRM identity only for an active unexpired token', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => [
                'id' => 601,
                'name' => 'Пётр',
                'email' => 'petr@example.com',
                'order_group' => 12,
            ],
        ]),
    ]);

    $identity = (new CrmTokenAuthenticator)->authenticate('one-time-token');

    expect($identity)->toMatchArray([
        'id' => 601,
        'name' => 'Пётр',
        'email' => 'petr@example.com',
        'order_group' => 12,
    ]);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request['token'] === 'one-time-token'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('jivo-client:jivo-secret')));
});

it('returns no identity for a CRM response marked inactive', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => false,
        ]),
    ]);

    expect((new CrmTokenAuthenticator)->authenticate('inactive-token'))->toBeNull();
});

it('returns no identity when the CRM token expiration has passed', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->subSecond()->timestamp,
            'user' => [
                'id' => 602,
                'name' => 'Истёкший',
                'email' => 'expired@example.com',
            ],
        ]),
    ]);

    expect((new CrmTokenAuthenticator)->authenticate('expired-token'))->toBeNull();
});

it('rejects a malformed successful CRM response', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([
            'active' => true,
            'exp' => now()->addHour()->timestamp,
            'user' => ['id' => 'not-a-number'],
        ]),
    ]);

    expect(fn () => (new CrmTokenAuthenticator)->authenticate('bad-response-token'))
        ->toThrow(CrmAuthenticationException::class);
});

it('rejects an unsuccessful CRM validation response', function (): void {
    Http::preventStrayRequests();
    Http::fake([
        'https://crm.example/oauth/introspect' => Http::response([], 503),
    ]);

    expect(fn () => (new CrmTokenAuthenticator)->authenticate('service-failure-token'))
        ->toThrow(CrmAuthenticationException::class);
});
