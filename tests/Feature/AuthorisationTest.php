<?php

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('guest_is_redirected_to_login', function () {
    $this->get(route('profile.show'))->assertRedirect(route('login.show'));
    $this->get(route('bookings.create'))->assertRedirect(route('login.show'));
    $this->get(route('staff.dashboard'))->assertRedirect(route('login.show'));
    $this->get(route('admin.dashboard'))->assertRedirect(route('login.show'));

    $this->get(route('login.show'))->assertOk();
    $this->get(route('register.show'))->assertOk();
});

test('member_cannot_access_staff_pages', function () {
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($member)
        ->get(route('staff.dashboard'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('staff.dashboard'))
        ->assertOk();
});

test('staff_cannot_access_admin_endpoints', function () {
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();
    $sale = PosSale::factory()->create();
    $booking = Booking::factory()->create();

    $this->actingAs($staff)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();

    expect(Gate::forUser($staff)->allows('manage', Product::class))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('reverse', $sale))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('changeRole', [$admin, UserRole::Member]))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('updateStatus', $booking))->toBeTrue()
        ->and(Gate::forUser($staff)->allows('create', PosSale::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('manage', Product::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('reverse', $sale))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('updateStatus', $booking))->toBeTrue();
});

test('admin_cannot_demote_last_admin', function () {
    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();

    expect(Gate::forUser($admin)->denies('changeRole', [$admin, UserRole::Member]))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('changeRole', [$admin, UserRole::Staff]))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('changeRole', [$member, UserRole::Staff]))->toBeTrue()
        ->and(Gate::forUser($member)->allows('changeRole', [$admin, UserRole::Member]))->toBeFalse();

    User::factory()->admin()->create();

    expect(Gate::forUser($admin)->allows('changeRole', [$admin, UserRole::Member]))->toBeTrue();
});

test('member_cannot_cancel_others_booking', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    $othersBooking = Booking::factory()->create(['user_id' => $other->id]);
    $ownBooking = Booking::factory()->create(['user_id' => $member->id]);
    $cancelledBooking = Booking::factory()->cancelled()->create(['user_id' => $member->id]);
    $pastBooking = Booking::factory()->create([
        'user_id' => $member->id,
        'booking_date' => now()->subDay()->toDateString(),
    ]);

    expect(Gate::forUser($member)->denies('cancel', $othersBooking))->toBeTrue()
        ->and(Gate::forUser($member)->allows('cancel', $ownBooking))->toBeTrue()
        ->and(Gate::forUser($member)->allows('cancel', $cancelledBooking))->toBeFalse()
        ->and(Gate::forUser($member)->allows('cancel', $pastBooking))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('cancel', $othersBooking))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('cancel', $cancelledBooking))->toBeTrue();

    $ownBooking->update(['status' => BookingStatus::Confirmed]);

    expect(Gate::forUser($member)->allows('cancel', $ownBooking))->toBeTrue();
});

test('avatar_access_is_authorised_by_policy', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->admin()->create();

    expect(Gate::forUser($owner)->allows('viewAvatar', $owner))->toBeTrue()
        ->and(Gate::forUser($member)->allows('viewAvatar', $owner))->toBeFalse()
        ->and(Gate::forUser($staff)->allows('viewAvatar', $owner))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('viewAvatar', $owner))->toBeTrue();
});
