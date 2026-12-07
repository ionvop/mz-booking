<?php

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Mail\NewBookingNotification;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

test('staff_can_toggle_notification_preference', function () {
    $staff = User::factory()->staff()->create(['notifications_enabled' => false]);
    $otherStaff = User::factory()->staff()->create(['notifications_enabled' => false]);

    $this->actingAs($staff)
        ->put(route('profile.notifications.update'), ['notifications_enabled' => true])
        ->assertRedirect()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('profile.notifications.updated', 'Notification preference updated successfully.');

    expect($staff->fresh()->notifications_enabled)->toBeTrue()
        ->and($otherStaff->fresh()->notifications_enabled)->toBeFalse();

    $this->actingAs($staff)
        ->put(route('profile.notifications.update'), ['notifications_enabled' => false])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($staff->fresh()->notifications_enabled)->toBeFalse();
});

test('notification_requires_valid_email', function () {
    $staff = User::factory()->staff()->create([
        'email' => null,
        'notifications_enabled' => false,
    ]);

    $this->actingAs($staff)
        ->put(route('profile.notifications.update'), ['notifications_enabled' => true])
        ->assertSessionHasErrors('notifications_enabled');

    expect($staff->fresh()->notifications_enabled)->toBeFalse();

    $staff->update(['email' => 'not-an-email']);

    $this->actingAs($staff)
        ->put(route('profile.notifications.update'), ['notifications_enabled' => true])
        ->assertSessionHasErrors('notifications_enabled');

    expect($staff->fresh()->notifications_enabled)->toBeFalse();

    $this->actingAs($staff)
        ->put(route('profile.notifications.update'), ['notifications_enabled' => false])
        ->assertSessionHasNoErrors();

    expect($staff->fresh()->notifications_enabled)->toBeFalse();
});

test('notification_email_contains_booking_details', function () {
    Mail::fake();

    $staff = User::factory()->staff()->create([
        'email' => 'staff@example.com',
        'notifications_enabled' => true,
    ]);
    $admin = User::factory()->admin()->create([
        'email' => 'admin@example.com',
        'notifications_enabled' => true,
    ]);
    User::factory()->staff()->create([
        'email' => 'opted-out@example.com',
        'notifications_enabled' => false,
    ]);
    User::factory()->staff()->create([
        'email' => 'invalid-email',
        'notifications_enabled' => true,
    ]);
    User::factory()->create([
        'email' => 'member@example.com',
        'notifications_enabled' => true,
    ]);

    $member = User::factory()->create([
        'full_name' => 'Juan Dela Cruz',
        'email' => 'juan@example.com',
    ]);

    $service = app(BookingService::class);

    $booking = $service->create($member, [
        'sport' => Sport::Badminton->value,
        'booking_date' => '2026-12-20',
        'slots' => [['court' => 'Court 01', 'time' => '10:00']],
    ], UploadedFile::fake()->image('receipt.png'));

    Mail::assertSent(NewBookingNotification::class, 2);
    Mail::assertSent(NewBookingNotification::class, $staff->email);
    Mail::assertSent(NewBookingNotification::class, $admin->email);

    Mail::assertSent(NewBookingNotification::class, function (NewBookingNotification $mail) use ($booking): bool {
        $mail->assertSeeInHtml('Juan Dela Cruz')
            ->assertSeeInHtml('Badminton')
            ->assertSeeInHtml('2026-12-20')
            ->assertSeeInHtml('10:00 (Court 01)')
            ->assertSeeInHtml('₱'.number_format((float) $booking->amount, 2));

        return $mail->member === 'Juan Dela Cruz'
            && $mail->sport === 'Badminton'
            && $mail->date === '2026-12-20'
            && $mail->times === ['10:00 (Court 01)']
            && $mail->amount === '₱'.number_format((float) $booking->amount, 2);
    });
});

test('mail_failure_does_not_fail_booking_and_is_logged', function () {
    Storage::fake('local');

    User::factory()->staff()->create([
        'email' => 'staff@example.com',
        'notifications_enabled' => true,
    ]);

    Mail::shouldReceive('to')
        ->andThrow(new RuntimeException('SMTP unavailable'));

    Log::shouldReceive('warning')
        ->once()
        ->with('Failed to send new booking notification.', Mockery::on(function (array $context): bool {
            return ($context['email'] ?? null) === 'staff@example.com'
                && ($context['message'] ?? null) === 'SMTP unavailable'
                && isset($context['booking_id']);
        }));

    $member = User::factory()->create([
        'full_name' => 'Juan Dela Cruz',
        'email' => 'juan@example.com',
    ]);

    $this->actingAs($member)
        ->post(route('bookings.store'), [
            'sport' => Sport::Badminton->value,
            'booking_date' => now()->addDay()->toDateString(),
            'slots' => [['court' => 'Court 01', 'time' => '10:00']],
            'receipt' => UploadedFile::fake()->image('receipt.png'),
        ])
        ->assertRedirect(route('bookings.index'));

    $booking = Booking::query()->firstOrFail();

    expect($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->user_id)->toBe($member->id);
});
