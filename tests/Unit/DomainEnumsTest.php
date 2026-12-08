<?php

use App\Enums\AuditAction;
use App\Enums\AvailabilityState;
use App\Enums\BookingSlotTime;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Sport;

test('sport_enum_exposes_expected_courts_and_default_rate', function () {
    expect(Sport::Badminton->value)->toBe('Badminton')
        ->and(Sport::Badminton->label())->toBe('Badminton')
        ->and(Sport::Badminton->rateSettingKey())->toBe('rate.badminton')
        ->and(Sport::Badminton->closedCourtsSettingKey())->toBe('closed_courts.badminton')
        ->and(Sport::Badminton->courts())->toBe(['Court 01', 'Court 02', 'Court 03', 'Court 04'])
        ->and(Sport::Badminton->defaultRate())->toBe(170)
        ->and(Sport::Pickleball->value)->toBe('Pickleball')
        ->and(Sport::Pickleball->label())->toBe('Pickleball')
        ->and(Sport::Pickleball->closedCourtsSettingKey())->toBe('closed_courts.pickleball')
        ->and(Sport::Pickleball->rateSettingKey())->toBe('rate.pickleball')
        ->and(Sport::Pickleball->courts())->toBe(['Court 01', 'Court 02'])
        ->and(Sport::Pickleball->defaultRate())->toBe(180);

    expect(Sport::cases())->toBe([Sport::Badminton, Sport::Pickleball]);
});

test('booking_slot_time_enum_exposes_sixteen_hourly_slots', function () {
    expect(BookingSlotTime::times())->toBe([
        '08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00',
        '16:00', '17:00', '18:00', '19:00', '20:00', '21:00', '22:00', '23:00',
    ]);
});

test('booking_status_enum_matches_srs_values', function () {
    expect(BookingStatus::cases())->toBe([
        BookingStatus::Pending,
        BookingStatus::Confirmed,
        BookingStatus::Blocked,
        BookingStatus::Cancelled,
    ]);

    expect(BookingStatus::Pending->value)->toBe('Pending')
        ->and(BookingStatus::Pending->label())->toBe('Pending')
        ->and(BookingStatus::Confirmed->value)->toBe('Confirmed')
        ->and(BookingStatus::Confirmed->label())->toBe('Confirmed')
        ->and(BookingStatus::Blocked->value)->toBe('Blocked')
        ->and(BookingStatus::Blocked->label())->toBe('Blocked')
        ->and(BookingStatus::Cancelled->value)->toBe('Cancelled')
        ->and(BookingStatus::Cancelled->label())->toBe('Cancelled');

    expect(BookingStatus::tryFrom('Pending'))->toBe(BookingStatus::Pending)
        ->and(BookingStatus::tryFrom('Confirmed'))->toBe(BookingStatus::Confirmed)
        ->and(BookingStatus::tryFrom('Blocked'))->toBe(BookingStatus::Blocked)
        ->and(BookingStatus::tryFrom('Cancelled'))->toBe(BookingStatus::Cancelled);

    expect(BookingStatus::blockingStatuses())->toBe([BookingStatus::Confirmed])
        ->and(BookingStatus::activeStatuses())->toBe([BookingStatus::Pending, BookingStatus::Confirmed]);
});

test('availability_state_enum_exposes_pending_cell_state', function () {
    expect(AvailabilityState::cases())->toBe([
        AvailabilityState::Available,
        AvailabilityState::Pending,
        AvailabilityState::Booked,
        AvailabilityState::Closed,
    ]);

    expect(AvailabilityState::Pending->value)->toBe('Pending')
        ->and(AvailabilityState::Pending->label())->toBe('Pending');
});

test('payment_method_enum_matches_srs_values', function () {
    expect(PaymentMethod::cases())->toBe([
        PaymentMethod::Cash,
        PaymentMethod::GCash,
        PaymentMethod::Card,
    ]);

    expect(PaymentMethod::Cash->value)->toBe('Cash')
        ->and(PaymentMethod::Cash->label())->toBe('Cash')
        ->and(PaymentMethod::GCash->value)->toBe('GCash')
        ->and(PaymentMethod::GCash->label())->toBe('GCash')
        ->and(PaymentMethod::Card->value)->toBe('Card')
        ->and(PaymentMethod::Card->label())->toBe('Card');

    expect(PaymentMethod::tryFrom('GCash'))->toBe(PaymentMethod::GCash);
});

test('audit_action_enum_exposes_all_recorded_admin_actions', function () {
    expect(AuditAction::cases())->toBe([
        AuditAction::BookingRescheduled,
        AuditAction::BookingStatusChanged,
        AuditAction::BookingWalkInCreated,
        AuditAction::BookingCancelled,
        AuditAction::ProductCreated,
        AuditAction::ProductUpdated,
        AuditAction::ProductDeleted,
        AuditAction::ProductToggled,
        AuditAction::SettingsUpdated,
        AuditAction::UserRoleChanged,
        AuditAction::SaleRecorded,
        AuditAction::SaleReversed,
    ]);

    expect(AuditAction::BookingRescheduled->value)->toBe('BookingRescheduled')
        ->and(AuditAction::BookingRescheduled->label())->toBe('Booking rescheduled')
        ->and(AuditAction::ProductUpdated->label())->toBe('Product updated')
        ->and(AuditAction::SaleReversed->label())->toBe('Sale reversed');

    expect(AuditAction::tryFrom('SettingsUpdated'))->toBe(AuditAction::SettingsUpdated);
});
