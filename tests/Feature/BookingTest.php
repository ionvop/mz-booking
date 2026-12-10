<?php

use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Events\BookingCreated;
use App\Exceptions\BookingConflictException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

test('booking_create_page_receives_configured_rates', function () {
    $user = User::factory()->create();

    Setting::set(Sport::Badminton->rateSettingKey(), 250);
    Setting::set(Sport::Pickleball->rateSettingKey(), 300);

    $this->actingAs($user)
        ->get(route('bookings.create'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Create')
            ->where('rates.Badminton', 250)
            ->where('rates.Pickleball', 300)
            ->etc()
        );
});

test('booking_factory_creates_slots', function () {
    $booking = Booking::factory()->create();

    $slots = $booking->slots;

    expect($slots)->not->toBeEmpty()
        ->and($slots->count())->toBeLessThanOrEqual(3)
        ->and($slots->every(fn (BookingSlot $slot): bool => $slot->booking_id === $booking->id))->toBeTrue()
        ->and(BookingSlot::where('booking_id', $booking->id)->count())->toBe($slots->count())
        ->and((float) $booking->amount)->toBe($booking->sport->defaultRate() * $slots->count() * 1.0);
});

test('booking_deletion_cascades_slots', function () {
    $booking = Booking::factory()->create();

    $slotIds = $booking->slots->modelKeys();

    expect($slotIds)->not->toBeEmpty();

    $booking->delete();

    expect(BookingSlot::whereIn('id', $slotIds)->exists())->toBeFalse();
});

test('booking_scope_returns_only_pending_and_confirmed', function () {
    $pending = Booking::factory()->create();
    $confirmed = Booking::factory()->confirmed()->create();
    $blocked = Booking::factory()->blocked()->create();
    $cancelled = Booking::factory()->cancelled()->create();

    $ids = Booking::pendingOrConfirmed()->pluck('id');

    expect($ids)->toContain($pending->id)
        ->and($ids)->toContain($confirmed->id)
        ->and($ids)->not->toContain($blocked->id)
        ->and($ids)->not->toContain($cancelled->id);
});

test('booking_for_date_range_scope_includes_boundaries', function () {
    $before = Booking::factory()->create(['booking_date' => '2026-12-10']);
    $start = Booking::factory()->create(['booking_date' => '2026-12-11']);
    $inside = Booking::factory()->create(['booking_date' => '2026-12-15']);
    $end = Booking::factory()->create(['booking_date' => '2026-12-20']);
    $after = Booking::factory()->create(['booking_date' => '2026-12-21']);

    $ids = Booking::forDateRange('2026-12-11', '2026-12-20')->pluck('id');

    expect($ids)->toContain($start->id)
        ->and($ids)->toContain($inside->id)
        ->and($ids)->toContain($end->id)
        ->and($ids)->not->toContain($before->id)
        ->and($ids)->not->toContain($after->id);
});

/**
 * @return array<string, mixed>
 */
function bookingPayload(string $date, array $slots, ?UploadedFile $receipt = null): array
{
    return [
        'sport' => Sport::Badminton->value,
        'booking_date' => $date,
        'slots' => $slots,
        'receipt' => $receipt ?? UploadedFile::fake()->image('receipt.png'),
    ];
}

test('booking_creation_rejects_past_date', function () {
    Storage::fake('local');

    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('bookings.store'), bookingPayload(
        now()->subDay()->toDateString(),
        [['court' => 'Court 01', 'time' => '10:00']]
    ));

    $response->assertSessionHasErrors('booking_date');

    expect(Booking::query()->count())->toBe(0)
        ->and(BookingSlot::query()->count())->toBe(0);
});

test('booking_creation_rejects_closed_court', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    Setting::set(Sport::Badminton->closedCourtsSettingKey(), ['Court 01']);

    $response = $this->actingAs($user)->post(route('bookings.store'), bookingPayload(
        now()->addDay()->toDateString(),
        [['court' => 'Court 01', 'time' => '10:00']]
    ));

    $response->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe(0)
        ->and(BookingSlot::query()->count())->toBe(0);
});

test('booking_creation_computes_total_server_side', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    Setting::set(Sport::Badminton->rateSettingKey(), 250);

    $payload = bookingPayload(now()->addDay()->toDateString(), [
        ['court' => 'Court 01', 'time' => '10:00'],
        ['court' => 'Court 02', 'time' => '11:00'],
    ]);
    $payload['amount'] = 1;

    $this->actingAs($user)->post(route('bookings.store'), $payload)
        ->assertRedirect(route('bookings.index'));

    $booking = Booking::query()->firstOrFail();

    expect((float) $booking->amount)->toBe(500.0)
        ->and($booking->slots()->count())->toBe(2);
});

test('booking_creation_rejects_conflict_without_duplicate', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $date = now()->addDay()->toDateString();

    Booking::factory()->confirmed()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ])->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $bookingCount = Booking::query()->count();
    $slotCount = BookingSlot::query()->count();

    $response = $this->actingAs($user)->post(route('bookings.store'), bookingPayload($date, [
        ['court' => 'Court 01', 'time' => '10:00'],
    ]));

    $response->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe($bookingCount)
        ->and(BookingSlot::query()->count())->toBe($slotCount);
});

test('booking_creation_allows_slot_held_by_pending_booking', function () {
    Storage::fake('local');

    $date = now()->addDay()->toDateString();
    $slots = [['court' => 'Court 01', 'time' => '10:00']];

    $this->actingAs(User::factory()->create())
        ->post(route('bookings.store'), bookingPayload($date, $slots))
        ->assertRedirect(route('bookings.index'));

    $this->actingAs(User::factory()->create())
        ->post(route('bookings.store'), bookingPayload($date, $slots))
        ->assertRedirect(route('bookings.index'));

    expect(Booking::query()->where('status', BookingStatus::Pending)->count())->toBe(2)
        ->and(BookingSlot::query()->where('court', 'Court 01')->where('time', '10:00')->count())->toBe(2);
});

test('booking_creation_rejects_cross_sport_confirmed_conflict_on_shared_court', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $date = now()->addDay()->toDateString();

    Booking::factory()->confirmed()->create([
        'sport' => Sport::Pickleball,
        'booking_date' => $date,
    ])->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $bookingCount = Booking::query()->count();
    $slotCount = BookingSlot::query()->count();

    $payload = bookingPayload($date, [['court' => 'Court 01', 'time' => '10:00']]);
    $payload['sport'] = Sport::Badminton->value;

    $this->actingAs($user)->post(route('bookings.store'), $payload)
        ->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe($bookingCount)
        ->and(BookingSlot::query()->count())->toBe($slotCount);
});

test('booking_creation_requires_valid_receipt', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $date = now()->addDay()->toDateString();
    $slots = [['court' => 'Court 01', 'time' => '10:00']];

    $payload = bookingPayload($date, $slots);
    unset($payload['receipt']);

    $this->actingAs($user)->post(route('bookings.store'), $payload)
        ->assertSessionHasErrors('receipt');

    $payload = bookingPayload($date, $slots, UploadedFile::fake()->create('receipt.txt', 10, 'text/plain'));

    $this->actingAs($user)->post(route('bookings.store'), $payload)
        ->assertSessionHasErrors('receipt');

    expect(Booking::query()->count())->toBe(0);
});

test('booking_creation_starts_pending', function () {
    Storage::fake('local');
    Event::fake([BookingCreated::class]);

    $user = User::factory()->create();
    $receipt = UploadedFile::fake()->image('receipt.png');

    $this->actingAs($user)->post(route('bookings.store'), bookingPayload(
        now()->addDay()->toDateString(),
        [['court' => 'Court 01', 'time' => '10:00']],
        $receipt
    ))->assertRedirect(route('bookings.index'));

    $booking = Booking::query()->firstOrFail();

    expect($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->receipt_path)->toStartWith('receipts/')
        ->and(Storage::disk('local')->exists($booking->receipt_path))->toBeTrue();

    Event::assertDispatched(BookingCreated::class);
});

test('member_can_cancel_own_pending_booking', function () {
    $user = User::factory()->create();
    $booking = Booking::factory()->for($user)->create([
        'booking_date' => now()->addDay()->toDateString(),
        'receipt_path' => 'receipts/receipt.png',
        'receipt_name' => 'receipt.png',
    ]);

    $this->actingAs($user)->put(route('bookings.cancel', $booking))
        ->assertRedirect();

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->receipt_path)->toBe('receipts/receipt.png')
        ->and($booking->receipt_name)->toBe('receipt.png');
});

test('cancellation_frees_slots', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $date = now()->addDay()->toDateString();

    $booking = Booking::factory()->for($user)->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($user)->put(route('bookings.cancel', $booking))->assertRedirect();

    expect(Booking::pendingOrConfirmed()->whereKey($booking->id)->exists())->toBeFalse();

    $this->actingAs($user)->post(route('bookings.store'), bookingPayload($date, [
        ['court' => 'Court 01', 'time' => '10:00'],
    ]))->assertRedirect(route('bookings.index'));

    expect(Booking::query()->where('status', BookingStatus::Pending)->count())->toBe(1);
});

test('cancellation_rejects_started_slot', function () {
    $this->travelTo(today()->setTime(9, 0));

    $user = User::factory()->create();
    $booking = Booking::factory()->for($user)->create([
        'booking_date' => today()->toDateString(),
    ]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '08:00']);

    $this->actingAs($user)->put(route('bookings.cancel', $booking))->assertForbidden();

    expect($booking->refresh()->status)->toBe(BookingStatus::Pending);
});

test('cancellation_rejects_others_booking', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $booking = Booking::factory()->for($owner)->create([
        'booking_date' => now()->addDay()->toDateString(),
    ]);

    $this->actingAs($other)->put(route('bookings.cancel', $booking))->assertForbidden();

    expect($booking->refresh()->status)->toBe(BookingStatus::Pending);
});

test('my_bookings_lists_only_own_bookings', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $older = Booking::factory()->for($user)->create([
        'booking_date' => '2026-12-10',
        'receipt_path' => 'receipts/older.png',
        'receipt_name' => 'older.png',
    ]);
    $newer = Booking::factory()->for($user)->create([
        'booking_date' => '2026-12-20',
    ]);
    $foreign = Booking::factory()->for($other)->create([
        'booking_date' => '2026-12-15',
    ]);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Index')
            ->has('bookings.data', 2)
            ->where('bookings.data.0.id', $newer->id)
            ->where('bookings.data.0.sport', $newer->sport->value)
            ->where('bookings.data.0.booking_date', '2026-12-20')
            ->where('bookings.data.0.status', $newer->status->value)
            ->where('bookings.data.0.amount', (int) $newer->amount)
            ->where('bookings.data.0.receipt_name', null)
            ->where('bookings.data.0.receipt_url', null)
            ->where('bookings.data.0.can_cancel', true)
            ->where('bookings.data.0.cancel_url', route('bookings.cancel', $newer))
            ->has('bookings.data.0.slots', $newer->slots->count())
            ->where('bookings.data.0.slots.0.court', $newer->slots->first()->court)
            ->where('bookings.data.0.slots.0.time', $newer->slots->first()->time)
            ->where('bookings.data.1.id', $older->id)
            ->where('bookings.data.1.receipt_name', 'older.png')
            ->where('bookings.data.1.receipt_url', route('bookings.receipt', $older))
            ->etc()
        );

    expect(Booking::query()->whereKey($foreign->id)->exists())->toBeTrue();
});

test('my_bookings_are_paginated', function () {
    $user = User::factory()->create();

    $bookings = Booking::factory()
        ->withoutAfterCreating()
        ->for($user)
        ->count(12)
        ->create(['booking_date' => now()->addDay()->toDateString()]);

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Index')
            ->where('bookings.current_page', 1)
            ->where('bookings.last_page', 2)
            ->where('bookings.per_page', 10)
            ->where('bookings.total', 12)
            ->has('bookings.data', 10)
            ->etc()
        );

    $this->actingAs($user)
        ->get(route('bookings.index', ['bookings_page' => 2]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Index')
            ->where('bookings.current_page', 2)
            ->has('bookings.data', 2)
            ->where('bookings.data.0.id', $bookings[10]->id)
            ->where('bookings.data.1.id', $bookings[11]->id)
            ->etc()
        );
});

test('my_bookings_shows_empty_state', function () {
    $user = User::factory()->create();
    Booking::factory()->create();

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Index')
            ->has('bookings.data', 0)
            ->etc()
        );
});

test('booking_count_badge_matches_user_bookings', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    Booking::factory()->for($user)->create();
    Booking::factory()->confirmed()->for($user)->create();
    Booking::factory()->cancelled()->for($user)->create();
    Booking::factory()->blocked()->for($user)->create();
    Booking::factory()->for($other)->create();
    Booking::factory()->for($other)->create();

    $this->actingAs($user)
        ->get(route('bookings.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('bookings/Index')
            ->where('bookingsCount', 4)
            ->etc()
        );
});

test('booking_status_update_rechecks_availability_and_records_reason', function () {
    $staff = User::factory()->staff()->create();
    $date = now()->addDay()->toDateString();

    $first = Booking::factory()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $first->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $second = Booking::factory()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $second->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $service = app(BookingService::class);

    // Pending overlaps are allowed; only confirmed bookings block.
    $service->updateStatus($second, BookingStatus::Confirmed, null, $staff);

    expect($second->refresh()->status)->toBe(BookingStatus::Confirmed);

    $first->update(['status' => BookingStatus::Pending]);

    expect(fn () => $service->updateStatus($first, BookingStatus::Confirmed, null, $staff))
        ->toThrow(BookingConflictException::class);

    $service->updateStatus($first, BookingStatus::Blocked, 'Court maintenance', $staff);

    expect($first->refresh()->status)->toBe(BookingStatus::Blocked)
        ->and($first->block_reason)->toBe('Court maintenance')
        ->and(AuditLog::query()->where('action', AuditAction::BookingStatusChanged->value)->count())->toBe(2);

    $service->updateStatus($second, BookingStatus::Cancelled, null, $staff);

    $service->updateStatus($first, BookingStatus::Pending, null, $staff);

    expect($first->refresh()->status)->toBe(BookingStatus::Pending)
        ->and($first->block_reason)->toBeNull();
});

test('booking_status_update_rejects_disallowed_transition', function () {
    $staff = User::factory()->staff()->create();
    $booking = Booking::factory()->withoutAfterCreating()->create([
        'status' => BookingStatus::Confirmed,
    ]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $service = app(BookingService::class);

    expect(fn () => $service->updateStatus($booking, BookingStatus::Blocked, 'Court maintenance', $staff))
        ->toThrow(ValidationException::class, 'This status change is not allowed.');

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->block_reason)->toBeNull();
});

test('booking_status_update_rechecks_transition_against_locked_booking', function () {
    $staff = User::factory()->staff()->create();
    $booking = Booking::factory()->withoutAfterCreating()->create([
        'status' => BookingStatus::Pending,
    ]);
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    Booking::query()->whereKey($booking->id)->update(['status' => BookingStatus::Confirmed]);

    $service = app(BookingService::class);

    expect(fn () => $service->updateStatus($booking, BookingStatus::Blocked, 'Court maintenance', $staff))
        ->toThrow(ValidationException::class, 'This status change is not allowed.');

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->block_reason)->toBeNull();
});

test('potential_conflict_booking_ids_includes_every_booking_in_an_overlap', function () {
    $date = now()->addDay()->toDateString();

    $first = Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $first->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $second = Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $second->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $unrelated = Booking::factory()->withoutAfterCreating()->create([
        'sport' => Sport::Badminton,
        'booking_date' => $date,
    ]);
    $unrelated->slots()->create(['court' => 'Court 02', 'time' => '10:00']);

    $ids = app(BookingService::class)->potentialConflictBookingIds();

    expect($ids)->toHaveKey($first->id)
        ->and($ids)->toHaveKey($second->id)
        ->and($ids)->not->toHaveKey($unrelated->id);
});
