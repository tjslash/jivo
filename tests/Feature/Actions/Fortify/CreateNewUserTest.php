<?php

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Validation\ValidationException;

it('creates a user with a validated and hashed password', function (): void {
    $user = (new CreateNewUser)->create([
        'name' => 'Иван Иванов',
        'email' => 'ivan@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ]);

    expect($user->exists)->toBeTrue()
        ->and($user->name)->toBe('Иван Иванов')
        ->and($user->email)->toBe('ivan@example.com')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'email' => 'ivan@example.com',
    ]);
});

it('does not create a user when password confirmation is invalid', function (): void {
    expect(fn () => (new CreateNewUser)->create([
        'name' => 'Иван Иванов',
        'email' => 'ivan@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'different-password',
    ]))->toThrow(ValidationException::class);

    $this->assertDatabaseMissing('users', [
        'email' => 'ivan@example.com',
    ]);
});
