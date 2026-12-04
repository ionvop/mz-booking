<?php

use App\Models\Booking;
use App\Models\BookingSlot;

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
