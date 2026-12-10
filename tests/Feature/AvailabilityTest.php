<?php

use App\Enums\BookingSlotTime;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

/**
 * @return list<array{court: string, time: string, state: string, rate: float}>
 */
function availabilityGrid(Sport $sport, string $date): array
{
    return app(AvailabilityService::class)->for($sport, CarbonImmutable::parse($date));
}

/**
 * Create a booking without the factory's random auto-generated slots.
 */
function bookingWithoutSlots(Sport $sport, string $date, string $status = 'Pending'): Booking
{
    return Booking::factory()->withoutAfterCreating()->create([
        'sport' => $sport,
        'booking_date' => $date,
        'status' => $status,
    ]);
}

test('availability_grid_has_all_courts_and_slots', function () {
    foreach (Sport::cases() as $sport) {
        $cells = availabilityGrid($sport, '2026-12-20');

        $expectedCount = count($sport->courts()) * count(BookingSlotTime::times());

        expect($cells)->toHaveCount($expectedCount)
            ->and($cells)->toBeArray();

        $pairs = [];

        foreach ($cells as $cell) {
            $pairs[$cell['court'].'|'.$cell['time']] = true;

            expect($cell['state'])->toBe('Available')
                ->and($cell['rate'])->toBe((float) $sport->defaultRate());
        }

        expect($pairs)->toHaveCount($expectedCount);

        foreach ($sport->courts() as $court) {
            $times = array_column(array_filter(
                $cells,
                fn (array $cell): bool => $cell['court'] === $court
            ), 'time');

            expect($times)->toBe(BookingSlotTime::times());
        }
    }
});

test('availability_marks_pending_and_confirmed_separately', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Badminton, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $confirmed = bookingWithoutSlots(Sport::Badminton, $date, 'Confirmed');
    $confirmed->slots()->create(['court' => 'Court 02', 'time' => '11:00']);

    $cells = availabilityGrid(Sport::Badminton, $date);

    $states = [];

    foreach ($cells as $cell) {
        $states[$cell['court'].'|'.$cell['time']] = $cell['state'];
    }

    expect($states['Court 01|10:00'])->toBe('Pending')
        ->and($states['Court 02|11:00'])->toBe('Booked')
        ->and($states['Court 01|11:00'])->toBe('Available')
        ->and($states['Court 02|10:00'])->toBe('Available')
        ->and(array_count_values($states))->toBe([
            'Available' => 62,
            'Pending' => 1,
            'Booked' => 1,
        ]);
});

test('availability_confirmed_booking_takes_precedence_over_pending_on_same_cell', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Badminton, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $confirmed = bookingWithoutSlots(Sport::Badminton, $date, 'Confirmed');
    $confirmed->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $cells = availabilityGrid(Sport::Badminton, $date);

    $state = array_values(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 01' && $cell['time'] === '10:00'
    ))[0]['state'];

    expect($state)->toBe('Booked');
});

test('availability_marks_confirmed_shared_court_as_booked_across_sports', function () {
    $date = '2026-12-20';

    $confirmed = bookingWithoutSlots(Sport::Pickleball, $date, 'Confirmed');
    $confirmed->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $cells = availabilityGrid(Sport::Badminton, $date);

    $state = array_values(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 01' && $cell['time'] === '10:00'
    ))[0]['state'];

    expect($state)->toBe('Booked');
});

test('availability_marks_pending_shared_court_as_pending_across_sports', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Pickleball, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $stateFor = function (Sport $sport) use ($date): string {
        return array_values(array_filter(
            availabilityGrid($sport, $date),
            fn (array $cell): bool => $cell['court'] === 'Court 01' && $cell['time'] === '10:00'
        ))[0]['state'];
    };

    expect($stateFor(Sport::Badminton))->toBe('Pending')
        ->and($stateFor(Sport::Pickleball))->toBe('Pending');
});

test('availability_marks_pending_badminton_court_as_pending_in_pickleball_grid', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Badminton, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $cells = availabilityGrid(Sport::Pickleball, $date);

    $state = array_values(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 01' && $cell['time'] === '10:00'
    ))[0]['state'];

    expect($state)->toBe('Pending');
});

test('availability_confirmed_cross_sport_booking_takes_precedence_over_pending', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Pickleball, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $confirmed = bookingWithoutSlots(Sport::Badminton, $date, 'Confirmed');
    $confirmed->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $stateFor = function (Sport $sport) use ($date): string {
        return array_values(array_filter(
            availabilityGrid($sport, $date),
            fn (array $cell): bool => $cell['court'] === 'Court 01' && $cell['time'] === '10:00'
        ))[0]['state'];
    };

    expect($stateFor(Sport::Badminton))->toBe('Booked')
        ->and($stateFor(Sport::Pickleball))->toBe('Booked');
});

test('availability_does_not_add_unsupported_courts_to_pickleball_grid', function () {
    $date = '2026-12-20';

    $pending = bookingWithoutSlots(Sport::Badminton, $date, 'Pending');
    $pending->slots()->create(['court' => 'Court 03', 'time' => '10:00']);

    $cells = availabilityGrid(Sport::Pickleball, $date);

    expect($cells)->toHaveCount(32)
        ->and(array_values(array_unique(array_column($cells, 'court'))))->toBe(['Court 01', 'Court 02']);
});

test('availability_ignores_blocked_and_cancelled', function () {
    $date = '2026-12-20';

    $blocked = bookingWithoutSlots(Sport::Badminton, $date, 'Blocked');
    $blocked->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $cancelled = bookingWithoutSlots(Sport::Badminton, $date, 'Cancelled');
    $cancelled->slots()->create(['court' => 'Court 02', 'time' => '11:00']);

    $cells = availabilityGrid(Sport::Badminton, $date);

    expect(array_unique(array_column($cells, 'state')))->toBe(['Available'])
        ->and($cells)->toHaveCount(64);
});

test('availability_marks_closed_courts', function () {
    $date = '2026-12-20';

    Setting::set(Sport::Badminton->closedCourtsSettingKey(), ['Court 02']);

    $booking = bookingWithoutSlots(Sport::Badminton, $date, 'Confirmed');
    $booking->slots()->create(['court' => 'Court 02', 'time' => '10:00']);

    $cells = availabilityGrid(Sport::Badminton, $date);

    $courtTwoStates = array_column(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 02'
    ), 'state');

    $courtOneStates = array_column(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 01'
    ), 'state');

    expect($courtTwoStates)->toBe(array_fill(0, 16, 'Closed'))
        ->and($courtOneStates)->toBe(array_fill(0, 16, 'Available'));
});

test('availability_uses_single_query', function () {
    $date = '2026-12-20';

    $booking = bookingWithoutSlots(Sport::Badminton, $date, 'Confirmed');
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $bookingQueryCount = 0;

    DB::listen(function (QueryExecuted $query) use (&$bookingQueryCount): void {
        if (str_contains($query->sql, 'booking_slots')) {
            $bookingQueryCount++;
        }
    });

    $cells = availabilityGrid(Sport::Badminton, $date);

    expect($bookingQueryCount)->toBe(1)
        ->and($cells)->toHaveCount(64);
});

test('availability_route_returns_json_grid', function () {
    $date = '2026-12-20';

    $booking = bookingWithoutSlots(Sport::Badminton, $date, 'Pending');
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->getJson(route('availability.show', [
        'sport' => Sport::Badminton->value,
        'date' => $date,
    ]))->assertUnauthorized();

    $this->actingAs(User::factory()->create())
        ->getJson(route('availability.show', [
            'sport' => Sport::Badminton->value,
            'date' => $date,
        ]))
        ->assertOk()
        ->assertJsonCount(64, 'cells')
        ->assertJsonPath('cells.0.court', 'Court 01')
        ->assertJsonPath('cells.0.time', '08:00')
        ->assertJsonPath('cells.0.state', 'Available')
        ->assertJsonPath('cells.2.state', 'Pending');
});
