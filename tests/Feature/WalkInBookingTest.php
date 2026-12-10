<?php

use App\Enums\BookingSlotTime;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/**
 * @return array<string, mixed>
 */
function walkInPayload(string $date, string $court = 'Court 01', string $time = '10:00'): array
{
    return [
        'customer_name' => 'Juan Dela Cruz',
        'sport' => Sport::Badminton->value,
        'date' => $date,
        'court' => $court,
        'time' => $time,
    ];
}

test('walk_in_booking_created_as_confirmed', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload($date))
        ->assertRedirect();

    $booking = Booking::query()->firstOrFail();

    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->user_id)->toBeNull()
        ->and($booking->customer_name)->toBe('Juan Dela Cruz')
        ->and($booking->receipt_path)->toBeNull()
        ->and($booking->receipt_name)->toBeNull()
        ->and($booking->slots)->toHaveCount(1)
        ->and($booking->slots->first()->court)->toBe('Court 01')
        ->and($booking->slots->first()->time)->toBe('10:00');
});

test('walk_in_booking_uses_current_rate', function () {
    $staff = User::factory()->staff()->create();
    Setting::set(Sport::Badminton->rateSettingKey(), 250);

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload(now()->addDay()->toDateString()))
        ->assertRedirect();

    $booking = Booking::query()->firstOrFail();

    expect((float) $booking->amount)->toBe(250.0)
        ->and($booking->slots()->count())->toBe(1);
});

test('walk_in_booking_allows_slot_held_by_pending_booking', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
        'status' => BookingStatus::Pending,
    ])->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload($date))
        ->assertRedirect();

    expect(Booking::query()->where('status', BookingStatus::Confirmed)->count())->toBe(1);
});

test('walk_in_booking_rejects_conflict', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $existing = Booking::factory()
        ->withoutAfterCreating()
        ->confirmed()
        ->create(['sport' => Sport::Badminton, 'booking_date' => $date]);
    $existing->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload($date))
        ->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe(1);
});

test('walk_in_booking_rejects_cross_sport_confirmed_conflict', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $existing = Booking::factory()
        ->withoutAfterCreating()
        ->confirmed()
        ->create(['sport' => Sport::Pickleball, 'booking_date' => $date]);
    $existing->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload($date))
        ->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe(1);
});

test('walk_in_booking_rejects_closed_court', function () {
    $staff = User::factory()->staff()->create();
    Setting::set(Sport::Badminton->closedCourtsSettingKey(), ['Court 01']);

    $this->actingAs($staff)
        ->post(route('admin.bookings.walk-in'), walkInPayload(now()->addDay()->toDateString()))
        ->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe(0);
});

test('walk_in_form_offers_all_sixteen_slots', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('slot_times', BookingSlotTime::times())
            ->etc()
        );

    expect(BookingSlotTime::times())->toHaveCount(16)
        ->and(BookingSlotTime::times()[0])->toBe('08:00')
        ->and(BookingSlotTime::times()[15])->toBe('23:00');
});

test('member_cannot_record_walk_in_booking', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->post(route('admin.bookings.walk-in'), walkInPayload(now()->addDay()->toDateString()))
        ->assertForbidden();

    expect(Booking::query()->count())->toBe(0);
});
