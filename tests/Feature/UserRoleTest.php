<?php

use App\Enums\UserRole;
use App\Models\User;

test('admin_can_change_user_role', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $member), ['role' => UserRole::Staff->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($member->refresh()->role)->toBe(UserRole::Staff);

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $member), ['role' => UserRole::Admin->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($member->refresh()->role)->toBe(UserRole::Admin);

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $staff), ['role' => UserRole::Member->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($staff->refresh()->role)->toBe(UserRole::Member);
});

test('admin_cannot_demote_last_admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => UserRole::Member->value])
        ->assertSessionHasErrors('role');

    expect($admin->refresh()->role)->toBe(UserRole::Admin);

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => UserRole::Staff->value])
        ->assertSessionHasErrors('role');

    expect($admin->refresh()->role)->toBe(UserRole::Admin);

    User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => UserRole::Member->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($admin->refresh()->role)->toBe(UserRole::Member);
});

test('staff_cannot_change_user_role', function () {
    $staff = User::factory()->staff()->create();
    $member = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($staff)
        ->patch(route('admin.users.role', $target), ['role' => UserRole::Admin->value])
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('admin.users.role', $target), ['role' => UserRole::Admin->value])
        ->assertForbidden();

    $this->app['auth']->forgetGuards();

    $this->patch(route('admin.users.role', $target), ['role' => UserRole::Admin->value])
        ->assertRedirect(route('login.show'));

    expect($target->refresh()->role)->toBe(UserRole::Member);
});

test('role_change_takes_effect_next_request', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $staff), ['role' => UserRole::Member->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    // The session guard rehydrates the user from the database on each real
    // request; fresh() reproduces that behaviour within a single test.
    $nextRequestUser = $staff->fresh();

    expect($nextRequestUser->role)->toBe(UserRole::Member);

    $this->actingAs($nextRequestUser)
        ->get(route('staff.dashboard'))
        ->assertForbidden();

    $this->actingAs($nextRequestUser)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $staff), ['role' => UserRole::Staff->value])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->actingAs($staff->fresh())
        ->get(route('staff.dashboard'))
        ->assertOk();
});

test('invalid_role_is_rejected', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $target), [])
        ->assertSessionHasErrors('role');

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $target), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');

    expect($target->refresh()->role)->toBe(UserRole::Member);
});
