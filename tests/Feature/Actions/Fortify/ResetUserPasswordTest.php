<?php

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;

it('updates the password and remember token', function (): void {
    $user = User::factory()->create([
        'password' => 'old-password',
        'remember_token' => 'old-token',
    ]);

    (new ResetUserPassword)->reset($user, [
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $user->refresh();

    expect(Hash::check('new-password', $user->password))->toBeTrue()
        ->and($user->remember_token)->not->toBe('old-token');
});
