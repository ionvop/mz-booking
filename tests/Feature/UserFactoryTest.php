<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Str;

test('user_factory_creates_normalised_username', function () {
    $users = User::factory()->count(3)->create();

    foreach ($users as $user) {
        expect($user->username)
            ->toBe(Str::lower($user->username))
            ->toBe(trim($user->username));
    }

    expect($users->pluck('username')->unique())->toHaveCount(3);
});

test('user_factory_has_member_role_by_default', function () {
    $user = User::factory()->create();

    expect($user->role)
        ->toBe(UserRole::Member)
        ->and($user->notifications_enabled)->toBeFalse()
        ->and($user->full_name)->not->toBeNull()
        ->and($user->email)->not->toBeNull();
});
