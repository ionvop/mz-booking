<?php

use App\Enums\UserRole;
use App\Models\User;

test('guest is redirected from home to login', function () {
    $this->get(route('home'))
        ->assertRedirect(route('login.show'));
});

test('authenticated users of every role are redirected from home to bookings', function (UserRole $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('home'))
        ->assertRedirect(route('bookings.create'));
})->with([
    'member' => UserRole::Member,
    'staff' => UserRole::Staff,
    'admin' => UserRole::Admin,
]);
