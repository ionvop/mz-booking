<?php

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function reservationBooking(array $attributes = [], ?User $user = null): Booking
{
    return Booking::factory()
        ->withoutAfterCreating()
        ->for($user ?? User::factory())
        ->create(array_merge([
            'sport' => Sport::Badminton,
            'booking_date' => now()->addDay()->toDateString(),
        ], $attributes));
}

test('staff_can_confirm_pending_booking', function () {
    $staff = User::factory()->staff()->create();
    $booking = reservationBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $booking), ['status' => 'Confirmed'])
        ->assertRedirect();

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->block_reason)->toBeNull();
});

test('staff_can_block_pending_booking_with_reason', function () {
    $staff = User::factory()->staff()->create();
    $booking = reservationBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $booking), [
            'status' => 'Blocked',
            'reason' => 'Court maintenance',
        ])
        ->assertRedirect();

    expect($booking->refresh()->status)->toBe(BookingStatus::Blocked)
        ->and($booking->block_reason)->toBe('Court maintenance');

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('bookings.data.0.block_reason', 'Court maintenance')
            ->etc()
        );
});

test('reservations_expose_customer_phone', function () {
    $staff = User::factory()->staff()->create();
    $member = User::factory()->create(['phone' => '555-0199']);
    $booking = reservationBooking([], $member);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('bookings.data.0.customer_phone', '555-0199')
            ->etc()
        );
});

test('staff_can_reset_booking_to_pending', function () {
    $staff = User::factory()->staff()->create();
    $booking = reservationBooking([
        'status' => BookingStatus::Blocked,
        'block_reason' => 'Court maintenance',
    ]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $booking), ['status' => 'Pending'])
        ->assertRedirect();

    expect($booking->refresh()->status)->toBe(BookingStatus::Pending)
        ->and($booking->block_reason)->toBeNull();
});

test('status_change_to_confirmed_rejects_confirmed_conflict', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $first = reservationBooking(['booking_date' => $date, 'status' => BookingStatus::Confirmed]);
    $first->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $second = reservationBooking(['booking_date' => $date]);
    $second->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $second), ['status' => 'Confirmed'])
        ->assertSessionHasErrors('slots');

    expect($second->refresh()->status)->toBe(BookingStatus::Pending);
});

test('status_change_to_confirmed_allows_pending_overlap', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $first = reservationBooking(['booking_date' => $date]);
    $first->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $second = reservationBooking(['booking_date' => $date]);
    $second->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $first), ['status' => 'Confirmed'])
        ->assertRedirect();

    expect($first->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($second->refresh()->status)->toBe(BookingStatus::Pending);
});

test('status_change_to_confirmed_rejects_cross_sport_confirmed_conflict', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $confirmed = reservationBooking([
        'booking_date' => $date,
        'sport' => Sport::Pickleball,
        'status' => BookingStatus::Confirmed,
    ]);
    $confirmed->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $pending = reservationBooking(['booking_date' => $date, 'sport' => Sport::Badminton]);
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $pending), ['status' => 'Confirmed'])
        ->assertSessionHasErrors('slots');

    expect($pending->refresh()->status)->toBe(BookingStatus::Pending);
});

test('reservations_filter_by_status', function () {
    $staff = User::factory()->staff()->create();

    $pending = reservationBooking(['booking_date' => '2026-12-20']);
    $confirmed = reservationBooking([
        'status' => BookingStatus::Confirmed,
        'booking_date' => '2026-12-19',
    ]);
    $blocked = reservationBooking([
        'status' => BookingStatus::Blocked,
        'booking_date' => '2026-12-18',
    ]);
    $cancelled = reservationBooking([
        'status' => BookingStatus::Cancelled,
        'booking_date' => '2026-12-17',
    ]);

    $this->actingAs($staff)
        ->get(route('staff.dashboard', ['status' => 'Pending']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('status', 'Pending')
            ->has('bookings.data', 1)
            ->where('bookings.data.0.id', $pending->id)
            ->etc()
        );

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('status', 'All')
            ->has('bookings.data', 4)
            ->etc()
        );

    expect(Booking::query()->whereKey($confirmed->id)->exists())->toBeTrue()
        ->and(Booking::query()->whereKey($blocked->id)->exists())->toBeTrue()
        ->and(Booking::query()->whereKey($cancelled->id)->exists())->toBeTrue();
});

test('reservations_are_paginated_and_filtered', function () {
    $staff = User::factory()->staff()->create();

    for ($index = 0; $index < 12; $index++) {
        reservationBooking([
            'status' => $index < 6
                ? BookingStatus::Pending
                : BookingStatus::Confirmed,
        ]);
    }

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('bookings.current_page', 1)
            ->where('bookings.last_page', 2)
            ->where('bookings.total', 12)
            ->has('bookings.data', 10)
            ->etc()
        );

    $this->actingAs($staff)
        ->get(route('staff.dashboard', [
            'status' => 'Pending',
            'bookings_page' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('status', 'Pending')
            ->where('bookings.current_page', 2)
            ->where('bookings.total', 6)
            ->has('bookings.data', 0)
            ->etc()
        );
});

test('member_cannot_access_reservations', function () {
    $member = User::factory()->create();
    $booking = reservationBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($member)
        ->get(route('staff.dashboard'))
        ->assertForbidden();

    $this->actingAs($member)
        ->patch(route('admin.bookings.update', $booking), ['status' => 'Confirmed'])
        ->assertForbidden();

    expect($booking->refresh()->status)->toBe(BookingStatus::Pending);
});

test('invalid_status_transition_is_rejected', function () {
    $staff = User::factory()->staff()->create();
    $booking = reservationBooking(['status' => BookingStatus::Confirmed]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $booking), ['status' => 'Blocked'])
        ->assertSessionHasErrors('status');

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);
});
