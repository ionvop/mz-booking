<?php

use App\Models\Setting;

test('setting_get_returns_default_for_missing_key', function () {
    expect(Setting::get('rate.missing', 42))->toBe(42)
        ->and(Setting::whereKey('rate.missing')->exists())->toBeFalse();
});

test('setting_set_persists_value_for_readback', function () {
    Setting::set('rate.badminton', 170);
    Setting::set('closed_courts.badminton', ['Court 01', 'Court 03']);

    expect(Setting::get('rate.badminton'))->toBe(170)
        ->and(Setting::get('closed_courts.badminton'))->toBe(['Court 01', 'Court 03'])
        ->and(json_decode(Setting::whereKey('rate.badminton')->value('value'), true, 512, JSON_THROW_ON_ERROR))->toBe(170)
        ->and(json_decode(Setting::whereKey('closed_courts.badminton')->value('value'), true, 512, JSON_THROW_ON_ERROR))->toBe(['Court 01', 'Court 03']);
});
