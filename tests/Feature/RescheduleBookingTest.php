<?php

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;

function rescheduleBooking(array $attributes = [], ?User $user = null): Booking
{
    return Booking::factory()
        ->withoutAfterCreating()
        ->for($user ?? User::factory())
        ->create(array_merge([
            'sport' => Sport::Badminton,
            'booking_date' => now()->addDay()->toDateString(),
        ], $attributes));
}

/**
 * @param  list<array{court: string, time: string}>  $slots
 * @return array<string, mixed>
 */
function reschedulePayload(string $date, array $slots): array
{
    return [
        'booking_date' => $date,
        'slots' => $slots,
    ];
}

test('staff_can_reschedule_booking_date_and_slots', function () {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $newDate = now()->addDays(2)->toDateString();

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload($newDate, [
                ['court' => 'Court 02', 'time' => '14:00'],
                ['court' => 'Court 03', 'time' => '15:00'],
            ])
        )
        ->assertRedirect();

    $booking->refresh();

    expect($booking->booking_date->toDateString())->toBe($newDate)
        ->and($booking->amount)->toBe('340.00')
        ->and($booking->slots->pluck('court')->all())->toBe(['Court 02', 'Court 03'])
        ->and($booking->slots->pluck('time')->all())->toBe(['14:00', '15:00']);
});

test('reschedule_allows_slot_held_by_pending_booking', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $booking = Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
        'status' => BookingStatus::Pending,
    ]);
    $booking->slots()->create(['court' => 'Court 02', 'time' => '11:00']);

    Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
        'status' => BookingStatus::Pending,
    ])->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.reschedule', $booking), [
            'booking_date' => $date,
            'slots' => [['court' => 'Court 01', 'time' => '10:00']],
        ])
        ->assertRedirect();

    expect($booking->refresh()->slots()->first()->court)->toBe('Court 01');
});

test('reschedule_rejects_conflict_without_changing_booking', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $booking = rescheduleBooking(['booking_date' => $date]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $other = rescheduleBooking(['booking_date' => $date, 'status' => BookingStatus::Confirmed]);
    $other->slots()->create(['court' => 'Court 02', 'time' => '14:00']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload($date, [['court' => 'Court 02', 'time' => '14:00']])
        )
        ->assertSessionHasErrors('slots');

    $booking->refresh();

    expect($booking->booking_date->toDateString())->toBe($date)
        ->and($booking->slots->pluck('court')->all())->toBe(['Court 01'])
        ->and($booking->slots->pluck('time')->all())->toBe(['10:00']);
});

test('reschedule_allows_retaining_the_bookings_own_slots', function () {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $newDate = now()->addDays(2)->toDateString();

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload($newDate, [['court' => 'Court 01', 'time' => '10:00']])
        )
        ->assertRedirect();

    $booking->refresh();

    expect($booking->booking_date->toDateString())->toBe($newDate)
        ->and($booking->slots)->toHaveCount(1);
});

test('reschedule_rejects_cross_sport_confirmed_conflict', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $booking = rescheduleBooking(['booking_date' => $date, 'sport' => Sport::Badminton]);
    $booking->slots()->create(['court' => 'Court 02', 'time' => '11:00']);

    $other = rescheduleBooking([
        'booking_date' => $date,
        'sport' => Sport::Pickleball,
        'status' => BookingStatus::Confirmed,
    ]);
    $other->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload($date, [['court' => 'Court 01', 'time' => '10:00']])
        )
        ->assertSessionHasErrors('slots');

    expect($booking->refresh()->slots->pluck('court')->all())->toBe(['Court 02'])
        ->and($booking->slots->pluck('time')->all())->toBe(['11:00']);
});

test('reschedule_frees_the_previous_slots_for_rebooking', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $booking = rescheduleBooking(['booking_date' => $date]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $newDate = now()->addDays(2)->toDateString();

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload($newDate, [['court' => 'Court 02', 'time' => '14:00']])
        )
        ->assertRedirect();

    $rebooking = rescheduleBooking(['booking_date' => $date]);
    $rebooking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    expect(fn () => app(BookingService::class)->reschedule(
        $rebooking,
        $date,
        [['court' => 'Court 01', 'time' => '10:00']]
    ))->not->toThrow(BookingConflictException::class);
});

test('reschedule_rejects_closed_court', function () {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    Setting::set(Sport::Badminton->closedCourtsSettingKey(), ['Court 02']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload(now()->addDay()->toDateString(), [
                ['court' => 'Court 02', 'time' => '14:00'],
            ])
        )
        ->assertSessionHasErrors('slots');

    expect($booking->refresh()->slots->pluck('court')->all())->toBe(['Court 01']);
});

test('reschedule_rejects_past_date', function () {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload(now()->subDay()->toDateString(), [
                ['court' => 'Court 01', 'time' => '10:00'],
            ])
        )
        ->assertSessionHasErrors('booking_date');

    expect($booking->refresh()->booking_date->toDateString())
        ->toBe(now()->addDay()->toDateString());
});

test('reschedule_rejects_blocked_and_cancelled_bookings', function (BookingStatus $status) {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking(['status' => $status]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload(now()->addDays(2)->toDateString(), [
                ['court' => 'Court 02', 'time' => '14:00'],
            ])
        )
        ->assertSessionHasErrors('booking');

    expect($booking->refresh()->status)->toBe($status)
        ->and($booking->slots->pluck('court')->all())->toBe(['Court 01']);
})->with([
    'blocked' => BookingStatus::Blocked,
    'cancelled' => BookingStatus::Cancelled,
]);

test('member_cannot_reschedule_booking', function () {
    $member = User::factory()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($member)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload(now()->addDays(2)->toDateString(), [
                ['court' => 'Court 02', 'time' => '14:00'],
            ])
        )
        ->assertForbidden();

    expect($booking->refresh()->slots->pluck('court')->all())->toBe(['Court 01']);
});

test('reschedule_rejects_court_from_another_sport', function () {
    $staff = User::factory()->staff()->create();
    $booking = rescheduleBooking(['sport' => Sport::Pickleball]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(
            route('admin.bookings.reschedule', $booking),
            reschedulePayload(now()->addDay()->toDateString(), [
                ['court' => 'Court 04', 'time' => '14:00'],
            ])
        )
        ->assertSessionHasErrors('slots.0.court');

    expect($booking->refresh()->slots->pluck('court')->all())->toBe(['Court 01']);
});

test('availability_excludes_booking_for_staff', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $booking = rescheduleBooking(['booking_date' => $date, 'status' => BookingStatus::Confirmed]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->getJson(route('availability.show', [
            'sport' => Sport::Badminton->value,
            'date' => $date,
            'exclude_booking' => $booking->id,
        ]))
        ->assertOk()
        ->assertJsonPath('cells.2.state', 'Available');

    $this->actingAs($staff)
        ->getJson(route('availability.show', [
            'sport' => Sport::Badminton->value,
            'date' => $date,
        ]))
        ->assertOk()
        ->assertJsonPath('cells.2.state', 'Booked');
});

test('availability_exclusion_is_forbidden_for_members', function () {
    $member = User::factory()->create();
    $booking = rescheduleBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($member)
        ->getJson(route('availability.show', [
            'sport' => Sport::Badminton->value,
            'date' => $booking->booking_date->toDateString(),
            'exclude_booking' => $booking->id,
        ]))
        ->assertForbidden();
});
