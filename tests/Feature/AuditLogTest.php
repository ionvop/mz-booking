<?php

use App\Enums\AuditAction;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function auditBooking(array $attributes = []): Booking
{
    return Booking::factory()
        ->withoutAfterCreating()
        ->create(array_merge([
            'sport' => Sport::Badminton,
            'booking_date' => now()->addDay()->toDateString(),
            'status' => BookingStatus::Pending,
        ], $attributes));
}

function auditLog(array $attributes = []): AuditLog
{
    return AuditLog::factory()->create($attributes);
}

test('admin_can_view_audit_log_with_pagination', function () {
    $admin = User::factory()->admin()->create();

    for ($index = 0; $index < 12; $index++) {
        auditLog(['actor_id' => $admin->id]);
    }

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/AuditLog/Index')
            ->where('logs.current_page', 1)
            ->where('logs.last_page', 2)
            ->where('logs.total', 12)
            ->has('logs.data', 10)
            ->has('actions', 12)
            ->etc()
        );
});

test('audit_log_filters_by_action', function () {
    $admin = User::factory()->admin()->create();
    $matching = auditLog([
        'actor_id' => $admin->id,
        'action' => AuditAction::ProductUpdated,
    ]);
    auditLog([
        'actor_id' => $admin->id,
        'action' => AuditAction::ProductDeleted,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => 'ProductUpdated']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/AuditLog/Index')
            ->where('filters.action', 'ProductUpdated')
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $matching->id)
            ->etc()
        );
});

test('audit_log_filters_by_actor', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->staff()->create();
    $matching = auditLog(['actor_id' => $other->id]);
    auditLog(['actor_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['actor' => $other->id]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/AuditLog/Index')
            ->where('filters.actor', (string) $other->id)
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $matching->id)
            ->etc()
        );
});

test('audit_log_filters_by_date_range', function () {
    $admin = User::factory()->admin()->create();
    $matching = auditLog([
        'actor_id' => $admin->id,
        'created_at' => '2026-12-05 10:30:00',
    ]);
    auditLog([
        'actor_id' => $admin->id,
        'created_at' => '2026-12-07 10:30:00',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', [
            'from' => '2026-12-05',
            'to' => '2026-12-05',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/AuditLog/Index')
            ->where('filters.from', '2026-12-05')
            ->where('filters.to', '2026-12-05')
            ->has('logs.data', 1)
            ->where('logs.data.0.id', $matching->id)
            ->etc()
        );
});

test('audit_log_rejects_invalid_filters', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', ['action' => 'NotAnAction']))
        ->assertRedirect()
        ->assertSessionHasErrors('action');

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index', [
            'from' => '2026-12-07',
            'to' => '2026-12-05',
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors('to');
});

test('audit_log_is_hidden_from_members_and_staff', function () {
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();

    $this->actingAs($member)
        ->get(route('admin.audit-logs.index'))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('admin.audit-logs.index'))
        ->assertForbidden();
});

test('audit_log_requires_authentication', function () {
    $this->get(route('admin.audit-logs.index'))
        ->assertRedirect(route('login.show'));
});

test('rescheduling_a_booking_records_an_audit_entry', function () {
    $staff = User::factory()->staff()->create(['full_name' => 'Ana Reyes']);
    $booking = auditBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);
    $newDate = now()->addDays(2)->toDateString();

    $this->actingAs($staff)
        ->patch(route('admin.bookings.reschedule', $booking), [
            'booking_date' => $newDate,
            'slots' => [['court' => 'Court 02', 'time' => '14:00']],
        ])
        ->assertRedirect();

    $log = AuditLog::query()->where('action', AuditAction::BookingRescheduled->value)->firstOrFail();

    expect($log->actor_id)->toBe($staff->id)
        ->and($log->actor_name)->toBe('Ana Reyes')
        ->and($log->subject_type)->toBe($booking->getMorphClass())
        ->and($log->subject_id)->toBe($booking->id)
        ->and($log->before['booking_date'])->toBe($booking->booking_date->toDateString())
        ->and($log->after['booking_date'])->toBe($newDate)
        ->and($log->after['slots'])->toBe([['court' => 'Court 02', 'time' => '14:00']])
        ->and($log->ip_address)->toBe('127.0.0.1')
        ->and($log->user_agent)->not->toBeNull();
});

test('changing_booking_status_records_reason_and_actor', function () {
    $staff = User::factory()->staff()->create();
    $booking = auditBooking();
    $booking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $booking), [
            'status' => 'Blocked',
            'reason' => 'Court maintenance',
        ])
        ->assertRedirect();

    $log = AuditLog::query()->where('action', AuditAction::BookingStatusChanged->value)->firstOrFail();

    expect($log->actor_id)->toBe($staff->id)
        ->and($log->reason)->toBe('Court maintenance')
        ->and($log->before['status'])->toBe(BookingStatus::Pending->value)
        ->and($log->after['status'])->toBe(BookingStatus::Blocked->value);
});

test('product_management_records_audit_entries', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Iced tea',
            'category' => 'Drinks',
            'price' => 45.50,
            'active' => true,
        ])
        ->assertRedirect();

    $product = Product::query()->where('name', 'Iced tea')->firstOrFail();

    expect(AuditLog::query()->where('action', AuditAction::ProductCreated->value)->count())->toBe(1);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), [
            'name' => 'Iced tea',
            'category' => 'Drinks',
            'price' => 55,
            'active' => true,
        ])
        ->assertRedirect();

    $updated = AuditLog::query()->where('action', AuditAction::ProductUpdated->value)->firstOrFail();

    expect($updated->before['price'])->toBe(45.5)
        ->and($updated->after['price'])->toBe(55);

    $this->actingAs($admin)
        ->patch(route('admin.products.toggle-active', $product))
        ->assertRedirect();

    expect(AuditLog::query()->where('action', AuditAction::ProductToggled->value)->count())->toBe(1);

    $this->actingAs($admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect();

    $deleted = AuditLog::query()->where('action', AuditAction::ProductDeleted->value)->firstOrFail();

    expect($deleted->before['name'])->toBe('Iced tea')
        ->and($deleted->subject_id)->toBe($product->id);
});

test('member_cancellation_is_not_audited_but_staff_cancellation_is', function () {
    $member = User::factory()->create();
    $staff = User::factory()->staff()->create();
    $memberBooking = auditBooking(['user_id' => $member->id]);
    $memberBooking->slots()->create(['court' => 'Court 01', 'time' => '10:00']);
    $staffBooking = auditBooking();
    $staffBooking->slots()->create(['court' => 'Court 02', 'time' => '11:00']);

    $this->actingAs($member)
        ->put(route('bookings.cancel', $memberBooking))
        ->assertRedirect();

    expect(AuditLog::query()->where('action', AuditAction::BookingCancelled->value)->count())->toBe(0);

    $this->actingAs($staff)
        ->patch(route('admin.bookings.update', $staffBooking), ['status' => 'Cancelled'])
        ->assertRedirect();

    expect(AuditLog::query()->where('action', AuditAction::BookingCancelled->value)->count())->toBe(1)
        ->and(AuditLog::query()->where('action', AuditAction::BookingStatusChanged->value)->count())->toBe(0);
});

test('audit_log_serializes_detail_props_for_the_modal', function () {
    $admin = User::factory()->admin()->create();
    $log = auditLog([
        'actor_id' => $admin->id,
        'action' => AuditAction::SettingsUpdated,
        'before' => ['badminton' => ['rate' => 170]],
        'after' => ['badminton' => ['rate' => 200]],
        'reason' => 'Price adjustment',
        'ip_address' => '192.168.1.10',
        'user_agent' => 'Mozilla/5.0',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/AuditLog/Index')
            ->where('logs.data.0.id', $log->id)
            ->where('logs.data.0.action', 'SettingsUpdated')
            ->where('logs.data.0.action_label', 'Settings updated')
            ->where('logs.data.0.before.badminton.rate', 170)
            ->where('logs.data.0.after.badminton.rate', 200)
            ->where('logs.data.0.reason', 'Price adjustment')
            ->where('logs.data.0.ip_address', '192.168.1.10')
            ->where('logs.data.0.user_agent', 'Mozilla/5.0')
            ->where('logs.data.0.created_at', $log->created_at?->toISOString())
            ->etc()
        );
});
