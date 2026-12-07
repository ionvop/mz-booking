<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password_change_rejects_wrong_current_password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertSessionHasErrors('current_password');

    $this->assertAuthenticatedAs($user);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('newpassword123', $user->fresh()->password))->toBeFalse();
});

test('password_change_requires_current_password_for_existing_password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('newpassword123', $user->fresh()->password))->toBeFalse();
});

test('password_change_allows_passwordless_user_to_set_password', function () {
    $user = User::factory()->create(['password' => null]);

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);

    expect(Hash::check('newpassword123', $user->fresh()->password))->toBeTrue();
});

test('password_change_requires_confirmation_and_min_length', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertSessionHasErrors('password');

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'different123',
        ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('newpassword123', $user->fresh()->password))->toBeFalse();
});

test('password_change_keeps_session_valid', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('password.updated', 'Password updated successfully.');

    $this->assertAuthenticatedAs($user);

    $this->get(route('bookings.create'))->assertOk();

    $this->assertAuthenticatedAs($user);

    expect(Hash::check('newpassword123', $user->fresh()->password))->toBeTrue()
        ->and(Hash::check('password', $user->fresh()->password))->toBeFalse();
});
