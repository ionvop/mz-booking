<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

test('registration_requires_username_and_confirmed_password', function () {
    $this->post(route('register.store'), [])
        ->assertSessionHasErrors(['username', 'password']);

    $this->post(route('register.store'), [
        'username' => 'newmember',
        'password' => 'password123',
        'password_confirmation' => 'different123',
    ])->assertSessionHasErrors('password');
});

test('registration_normalises_and_rejects_duplicate_username', function () {
    User::factory()->create(['username' => 'alice']);

    $this->post(route('register.store'), [
        'username' => '  ALICE  ',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('username');

    $this->post(route('register.store'), [
        'username' => '  Bob  ',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('username', 'bob')->exists())->toBeTrue()
        ->and(User::query()->where('username', '  Bob  ')->exists())->toBeFalse();
});

test('registration_hashes_password_and_logs_in', function () {
    $this->post(route('register.store'), [
        'username' => 'newmember',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('bookings.create'));

    $this->assertAuthenticated();

    $user = User::query()->where('username', 'newmember')->firstOrFail();

    expect($user->password)->not->toBe('password123')
        ->and(Hash::check('password123', $user->password))->toBeTrue();
});

test('login_returns_generic_error_for_invalid_credentials', function () {
    User::factory()->create(['username' => 'alice']);

    $unknownUserResponse = $this->post(route('login.store'), [
        'username' => 'nobody',
        'password' => 'wrongpassword',
    ]);

    $wrongPasswordResponse = $this->post(route('login.store'), [
        'username' => 'alice',
        'password' => 'wrongpassword',
    ]);

    $unknownUserResponse->assertSessionHasErrors('username');
    $wrongPasswordResponse->assertSessionHasErrors('username');

    expect(session('errors')->first('username'))
        ->toBe(__('auth.failed'))
        ->and($wrongPasswordResponse->headers->get('Location'))->not->toBeNull();

    $this->assertGuest();
});

test('login_locks_out_after_five_failed_attempts_and_clears_on_success', function () {
    $user = User::factory()->create(['username' => 'alice']);
    $throttleKey = 'alice|127.0.0.1';

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'username' => 'alice',
            'password' => 'wrongpassword',
        ])->assertSessionHasErrors('username');
    }

    expect(RateLimiter::attempts($throttleKey))->toBe(5);

    $this->post(route('login.store'), [
        'username' => 'alice',
        'password' => 'wrongpassword',
    ])->assertSessionHasErrors('username');

    expect(session('errors')->first('username'))
        ->toStartWith('Too many login attempts. Please try again in ');

    RateLimiter::clear($throttleKey);

    $this->post(route('login.store'), [
        'username' => 'alice',
        'password' => 'password',
    ])->assertRedirect(route('bookings.create'));

    $this->assertAuthenticatedAs($user);

    expect(RateLimiter::attempts($throttleKey))->toBe(0);
});

test('login_restores_session', function () {
    $user = User::factory()->create(['username' => 'alice']);

    $this->post(route('login.store'), [
        'username' => '  ALICE  ',
        'password' => 'password',
    ])->assertRedirect(route('bookings.create'));

    $this->assertAuthenticatedAs($user);

    $this->get(route('bookings.create'))->assertOk();

    $this->assertAuthenticatedAs($user);
});

test('logout_ends_session', function () {
    $user = User::factory()->create(['username' => 'alice']);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login.show'));

    $this->assertGuest();
});
