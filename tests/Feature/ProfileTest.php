<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

test('profile_update_validates_name_email_and_avatar', function () {
    $user = User::factory()->create(['full_name' => 'Original Name']);
    $other = User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => str_repeat('a', 101),
            'email' => 'valid@example.com',
        ])
        ->assertSessionHasErrors('full_name');

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'email' => 'not-an-email',
        ])
        ->assertSessionHasErrors('email');

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'email' => $other->email,
        ])
        ->assertSessionHasErrors('email');

    expect($user->fresh()->full_name)->toBe('Original Name')
        ->and($user->fresh()->email)->not->toBe('taken@example.com');
});

test('profile_update_stores_phone', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'phone' => '+1 (555) 123-4567',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBe('+1 (555) 123-4567');
});

test('profile_update_stores_email', function () {
    $user = User::factory()->create(['email' => null]);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'email' => 'new@example.com',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->fresh()->email)->toBe('new@example.com');
});

test('profile_update_accepts_method_spoofed_avatar_upload', function () {
    Storage::fake('local');

    $user = User::factory()->create(['avatar_path' => null]);

    $this->actingAs($user)
        ->post(route('profile.update'), [
            '_method' => 'PUT',
            'full_name' => 'Valid Name',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $path = $user->fresh()->avatar_path;

    expect($path)->not->toBeNull()
        ->and(str_starts_with((string) $path, 'avatars/'))->toBeTrue()
        ->and(Storage::disk('local')->exists((string) $path))->toBeTrue();
});

test('profile_update_rejects_phone_longer_than_twenty_characters', function () {
    $user = User::factory()->create(['phone' => 'Original Phone']);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'phone' => str_repeat('1', 21),
        ])
        ->assertSessionHasErrors('phone');

    expect($user->fresh()->phone)->toBe('Original Phone');
});

test('profile_update_can_clear_phone', function () {
    $user = User::factory()->create(['phone' => '123-4567']);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'phone' => '',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->fresh()->phone)->toBeNull();
});

test('profile_show_exposes_phone', function () {
    $user = User::factory()->create(['phone' => '555-0100']);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('profile/Show')
            ->where('user.phone', '555-0100')
            ->etc()
        );
});

test('profile_update_rejects_oversized_avatar', function () {
    Storage::fake('local');

    $user = User::factory()->create(['avatar_path' => null]);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'avatar' => UploadedFile::fake()->create('avatar.jpg', 2049, 'image/jpeg'),
        ])
        ->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('profile_update_rejects_invalid_avatar_type', function () {
    Storage::fake('local');

    $user = User::factory()->create(['avatar_path' => null]);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Valid Name',
            'avatar' => UploadedFile::fake()->create('avatar.gif', 100, 'image/gif'),
        ])
        ->assertSessionHasErrors('avatar');

    expect($user->fresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('avatar_route_denies_other_users', function () {
    Storage::fake('local');

    $owner = User::factory()->create([
        'avatar_path' => Storage::disk('local')->putFile('avatars', UploadedFile::fake()->image('owner.jpg')),
    ]);
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($member)
        ->get(route('media.avatar', $owner))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('media.avatar', $owner))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');

    $this->actingAs($staff)
        ->get(route('media.avatar', $owner))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('media.avatar', $owner))
        ->assertOk();

    $this->app['auth']->forgetGuards();

    $this->get(route('media.avatar', $owner))
        ->assertRedirect(route('login.show'));

    $ownerWithoutAvatar = User::factory()->create(['avatar_path' => null]);

    $this->actingAs($ownerWithoutAvatar)
        ->get(route('media.avatar', $ownerWithoutAvatar))
        ->assertNotFound();
});

test('profile_shows_booking_statistics', function () {
    $user = User::factory()->create();

    Booking::factory()->confirmed()->create([
        'user_id' => $user->id,
        'booking_date' => '2026-12-01',
        'amount' => 340,
    ]);
    Booking::factory()->confirmed()->create([
        'user_id' => $user->id,
        'booking_date' => '2026-12-02',
        'amount' => 170,
    ]);
    Booking::factory()->create([
        'user_id' => $user->id,
        'booking_date' => '2026-12-03',
        'amount' => 180,
    ]);
    Booking::factory()->cancelled()->create([
        'user_id' => $user->id,
        'booking_date' => '2026-12-04',
        'amount' => 170,
    ]);
    Booking::factory()->confirmed()->create([
        'booking_date' => '2026-12-05',
        'amount' => 9999,
    ]);

    $expectedSpend = (int) Booking::query()
        ->where('user_id', $user->id)
        ->where('status', BookingStatus::Confirmed)
        ->sum('amount');

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('profile/Show')
            ->where('user.has_password', true)
            ->where('statistics.total_bookings', 4)
            ->where('statistics.confirmed_bookings', 2)
            ->where('statistics.total_spend', $expectedSpend)
            ->has('recent_bookings', 3)
            ->where('recent_bookings.0.booking_date', '2026-12-04')
            ->where('recent_bookings.0.status', BookingStatus::Cancelled->value)
            ->etc()
        );
});

test('profile_reports_password_state_without_exposing_password', function () {
    $user = User::factory()->create(['password' => null]);

    $this->actingAs($user)
        ->get(route('profile.show'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('profile/Show')
            ->where('user.has_password', false)
            ->missing('user.password')
            ->etc()
        );
});

test('profile_update_stores_avatar_outside_public_root_and_replaces_previous', function () {
    Storage::fake('local');

    $user = User::factory()->create(['avatar_path' => null]);

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Updated Name',
            'email' => 'updated@example.com',
            'avatar' => UploadedFile::fake()->image('first.jpg'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('profile.updated', 'Profile updated successfully.');

    $firstPath = $user->fresh()->avatar_path;

    expect($firstPath)->toStartWith('avatars/')
        ->and(Storage::disk('local')->exists($firstPath))->toBeTrue()
        ->and($user->fresh()->full_name)->toBe('Updated Name')
        ->and($user->fresh()->email)->toBe('updated@example.com');

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'full_name' => 'Updated Name',
            'email' => 'updated@example.com',
            'avatar' => UploadedFile::fake()->image('second.png'),
        ])
        ->assertSessionHasNoErrors();

    $secondPath = $user->fresh()->avatar_path;

    expect($secondPath)->toStartWith('avatars/')
        ->and($secondPath)->not->toBe($firstPath)
        ->and(Storage::disk('local')->exists($secondPath))->toBeTrue()
        ->and(Storage::disk('local')->exists($firstPath))->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toHaveCount(1);
});
