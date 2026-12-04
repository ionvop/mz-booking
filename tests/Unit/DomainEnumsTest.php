<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\Sport;

test('sport_enum_exposes_expected_courts_and_default_rate', function () {
    expect(Sport::Badminton->value)->toBe('Badminton')
        ->and(Sport::Badminton->label())->toBe('Badminton')
        ->and(Sport::Badminton->rateSettingKey())->toBe('rate.badminton')
        ->and(Sport::Badminton->courts())->toBe(['Court 01', 'Court 02', 'Court 03', 'Court 04'])
        ->and(Sport::Badminton->defaultRate())->toBe(170)
        ->and(Sport::Pickleball->value)->toBe('Pickleball')
        ->and(Sport::Pickleball->label())->toBe('Pickleball')
        ->and(Sport::Pickleball->rateSettingKey())->toBe('rate.pickleball')
        ->and(Sport::Pickleball->courts())->toBe(['Court 01', 'Court 02'])
        ->and(Sport::Pickleball->defaultRate())->toBe(180);

    expect(Sport::cases())->toBe([Sport::Badminton, Sport::Pickleball]);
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
