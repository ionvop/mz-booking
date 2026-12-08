<?php

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\PosSale;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function dashboardBooking(array $attributes = []): Booking
{
    return Booking::factory()
        ->withoutAfterCreating()
        ->create(array_merge([
            'booking_date' => now()->addDay()->toDateString(),
        ], $attributes));
}

function dashboardSale(float $total): PosSale
{
    return PosSale::factory()
        ->withoutAfterCreating()
        ->create(['total' => $total]);
}

test('dashboard_statistics_use_aggregates', function () {
    $admin = User::factory()->admin()->create();

    dashboardBooking(['status' => BookingStatus::Pending, 'amount' => 170]);
    dashboardBooking(['status' => BookingStatus::Pending, 'amount' => 180]);
    dashboardBooking(['status' => BookingStatus::Confirmed, 'amount' => 500]);
    dashboardBooking(['status' => BookingStatus::Confirmed, 'amount' => 700]);
    dashboardBooking(['status' => BookingStatus::Blocked, 'amount' => 999]);
    dashboardBooking(['status' => BookingStatus::Cancelled, 'amount' => 888]);

    dashboardSale(300);
    dashboardSale(450);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/Dashboard')
            ->has('statistics', 5)
            ->where('statistics.total_bookings', 6)
            ->where('statistics.awaiting_confirmation', 2)
            ->where('statistics.confirmed_revenue', 1200)
            ->where('statistics.potential_conflicts', 0)
            ->where('statistics.total_pos_sales', 750)
            ->etc()
        );
});

test('dashboard_shows_correct_booking_and_sales_totals', function () {
    $staff = User::factory()->staff()->create();

    dashboardBooking(['status' => BookingStatus::Pending, 'amount' => 170]);
    dashboardBooking(['status' => BookingStatus::Confirmed, 'amount' => 340]);
    dashboardSale(500);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('statistics.total_bookings', 2)
            ->where('statistics.awaiting_confirmation', 1)
            ->where('statistics.confirmed_revenue', 340)
            ->where('statistics.total_pos_sales', 500)
            ->etc()
        );

    dashboardBooking(['status' => BookingStatus::Confirmed, 'amount' => 660]);
    dashboardSale(250);

    $this->actingAs($staff)
        ->get(route('staff.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('staff/Dashboard')
            ->where('statistics.total_bookings', 3)
            ->where('statistics.awaiting_confirmation', 1)
            ->where('statistics.confirmed_revenue', 1000)
            ->where('statistics.total_pos_sales', 750)
            ->etc()
        );
});

test('dashboard_flags_bookings_with_potential_conflicts', function () {
    $admin = User::factory()->admin()->create();
    $date = now()->addDay()->toDateString();

    $first = dashboardBooking([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $first->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $second = dashboardBooking([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $second->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $unrelated = dashboardBooking([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $unrelated->slots()->create(['court' => 'Court 02', 'time' => '10:00']);

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk();

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('admin/Dashboard')
        ->where('statistics.potential_conflicts', 2)
        ->has('bookings', 3)
        ->etc()
    );

    $flags = collect($response->viewData('page')['props']['bookings'])
        ->mapWithKeys(fn (array $booking): array => [$booking['id'] => $booking['potential_conflict']])
        ->all();

    expect($flags[$first->id])->toBeTrue()
        ->and($flags[$second->id])->toBeTrue()
        ->and($flags[$unrelated->id])->toBeFalse();
});

test('dashboard_hidden_from_members', function () {
    $member = User::factory()->create();

    $this->actingAs($member)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($member)
        ->get(route('staff.dashboard'))
        ->assertForbidden();
});
