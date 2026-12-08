<?php

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

test('database_seeder_creates_production_data_only', function () {
    $this->seed(DatabaseSeeder::class);

    $staff = User::where('role', UserRole::Staff->value)->get();
    $admin = User::where('role', UserRole::Admin->value)->get();

    expect($staff)->toHaveCount(1)
        ->and($admin)->toHaveCount(1)
        ->and($staff->first()->username)->toBe('staff')
        ->and($admin->first()->username)->toBe('admin')
        ->and($staff->first()->role)->toBe(UserRole::Staff)
        ->and($admin->first()->role)->toBe(UserRole::Admin)
        ->and($staff->first()->getAuthPassword())->not->toBe('password')
        ->and($admin->first()->getAuthPassword())->not->toBe('password')
        ->and(Product::count())->toBe(6)
        ->and(Booking::count())->toBe(0)
        ->and(PosSale::count())->toBe(0);
});

test('database_seeder_generates_unique_emails_when_configured_emails_are_blank', function () {
    config()->set('seeding.staff.email', '');
    config()->set('seeding.admin.email', '');

    $this->seed(DatabaseSeeder::class);

    $staff = User::where('role', UserRole::Staff->value)->firstOrFail();
    $admin = User::where('role', UserRole::Admin->value)->firstOrFail();

    expect($staff->email)->toBe('staff@example.test')
        ->and($admin->email)->toBe('admin@example.test')
        ->and($staff->email)->not->toBe($admin->email);
});
