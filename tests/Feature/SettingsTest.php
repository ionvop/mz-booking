<?php

use App\Enums\AvailabilityState;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * @return array<string, mixed>
 */
function settingsPayload(array $rates = [], array $closedCourts = []): array
{
    return [
        'rates' => array_merge([
            'badminton' => 170,
            'pickleball' => 180,
        ], $rates),
        'closed_courts' => array_merge([
            'badminton' => [],
            'pickleball' => [],
        ], $closedCourts),
    ];
}

test('admin_can_update_settings_with_capitalized_sport_keys', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), [
            'rates' => [
                'Badminton' => 250,
                'Pickleball' => 300,
            ],
            'closed_courts' => [
                'Badminton' => ['Court 02'],
                'Pickleball' => [],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Setting::get(Sport::Badminton->rateSettingKey()))->toBe(250)
        ->and(Setting::get(Sport::Pickleball->rateSettingKey()))->toBe(300)
        ->and(Setting::get(Sport::Badminton->closedCourtsSettingKey(), []))->toBe(['Court 02']);
});

test('admin_can_update_rates', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload(rates: [
            'badminton' => 250,
            'pickleball' => 300,
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('settings.updated', 'Rates and court availability have been updated.');

    expect(Setting::get(Sport::Badminton->rateSettingKey()))->toBe(250)
        ->and(Setting::get(Sport::Pickleball->rateSettingKey()))->toBe(300);

    Storage::fake('local');
    $member = User::factory()->create();

    $this->actingAs($member)
        ->post(route('bookings.store'), [
            'sport' => Sport::Badminton->value,
            'booking_date' => now()->addDay()->toDateString(),
            'slots' => [['court' => 'Court 01', 'time' => '10:00']],
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertRedirect(route('bookings.index'));

    expect((float) Booking::query()->firstOrFail()->amount)->toBe(250.0);
});

test('admin_can_close_and_reopen_court', function () {
    $admin = User::factory()->admin()->create();
    $date = CarbonImmutable::parse('2026-12-20');

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload(closedCourts: [
            'badminton' => ['Court 02'],
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Setting::get(Sport::Badminton->closedCourtsSettingKey()))->toBe(['Court 02']);

    $cells = app(AvailabilityService::class)->for(Sport::Badminton, $date);
    $courtTwo = array_values(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 02',
    ));

    expect($courtTwo)->not->toBeEmpty()
        ->and(array_unique(array_column($courtTwo, 'state')))
        ->toBe([AvailabilityState::Closed->value]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Setting::get(Sport::Badminton->closedCourtsSettingKey()))->toBe([]);

    $cells = app(AvailabilityService::class)->for(Sport::Badminton, $date);
    $courtTwo = array_values(array_filter(
        $cells,
        fn (array $cell): bool => $cell['court'] === 'Court 02',
    ));

    expect(array_unique(array_column($courtTwo, 'state')))
        ->toBe([AvailabilityState::Available->value]);
});

test('closed_court_does_not_affect_existing_bookings', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $member = User::factory()->create();
    $date = now()->addDay()->toDateString();

    $this->actingAs($member)
        ->post(route('bookings.store'), [
            'sport' => Sport::Badminton->value,
            'booking_date' => $date,
            'slots' => [['court' => 'Court 01', 'time' => '10:00']],
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertRedirect(route('bookings.index'));

    $booking = Booking::query()->firstOrFail();

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload(closedCourts: [
            'badminton' => ['Court 01'],
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($booking->refresh()->slots()->count())->toBe(1)
        ->and($booking->slots()->first()->court)->toBe('Court 01')
        ->and($booking->status->value)->toBe('Pending');

    $this->actingAs($member)
        ->post(route('bookings.store'), [
            'sport' => Sport::Badminton->value,
            'booking_date' => $date,
            'slots' => [['court' => 'Court 01', 'time' => '11:00']],
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertSessionHasErrors('slots');

    expect(Booking::query()->count())->toBe(1);
});

test('staff_cannot_update_settings', function () {
    $staff = User::factory()->staff()->create();

    Setting::set(Sport::Badminton->rateSettingKey(), 170);

    $this->actingAs($staff)
        ->patch(route('admin.settings.update'), settingsPayload(rates: [
            'badminton' => 999,
        ]))
        ->assertForbidden();

    expect(Setting::get(Sport::Badminton->rateSettingKey()))->toBe(170);
});

test('negative_rate_is_rejected', function () {
    $admin = User::factory()->admin()->create();

    Setting::set(Sport::Badminton->rateSettingKey(), 170);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload(rates: [
            'badminton' => -1,
        ]))
        ->assertSessionHasErrors('rates.badminton');

    expect(Setting::get(Sport::Badminton->rateSettingKey()))->toBe(170);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload(closedCourts: [
            'badminton' => ['Court 99'],
        ]))
        ->assertSessionHasErrors('closed_courts.badminton.0');

    expect(Setting::get(Sport::Badminton->closedCourtsSettingKey(), []))->toBe([]);
});
