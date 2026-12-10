<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\BookingSlotTime;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Enums\UserRole;
use App\Events\BookingCreated;
use App\Exceptions\BookingConflictException;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingService
{
    public function __construct(public AuditService $audit) {}

    /**
     * Create a pending booking from validated member input.
     *
     * @param  array<string, mixed>  $validated
     */
    public function create(User $user, array $validated, UploadedFile $receipt): Booking
    {
        $sport = Sport::from((string) $validated['sport']);
        $bookingDate = Carbon::parse((string) $validated['booking_date'])->toDateString();
        $slots = $this->normaliseSlots($sport, $validated['slots']);

        $this->assertDateNotPast($bookingDate);
        $this->assertCourtsOpen($sport, $slots);

        $receiptPath = Storage::disk('local')->putFile('receipts', $receipt);

        abort_if($receiptPath === false, 500, 'The receipt could not be stored.');

        try {
            $booking = DB::transaction(function () use ($user, $sport, $bookingDate, $slots, $receiptPath, $receipt): Booking {
                $this->assertSlotsAvailable($sport, $bookingDate, $slots);

                $rate = $this->currentRate($sport);
                $amount = $rate * count($slots);

                $booking = Booking::query()->create([
                    'user_id' => $user->id,
                    'customer_name' => $user->full_name,
                    'customer_email' => $user->email,
                    'sport' => $sport,
                    'booking_date' => $bookingDate,
                    'amount' => $amount,
                    'status' => BookingStatus::Pending,
                    'receipt_path' => $receiptPath,
                    'receipt_name' => $receipt->getClientOriginalName(),
                ]);

                $booking->slots()->createMany($slots);

                return $booking;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($receiptPath);

            throw $exception;
        }

        $this->dispatchCreatedEvent($booking);

        return $booking;
    }

    /**
     * Record a staff-created walk-in booking as confirmed, without a receipt.
     *
     * Shares the member booking rules for dates, closed courts, slot
     * availability, and server-computed rates (BR-05, BR-06, BR-10).
     */
    public function createWalkIn(
        string $customerName,
        Sport $sport,
        string $bookingDate,
        string $court,
        string $time,
        ?User $actor = null,
    ): Booking {
        $date = Carbon::parse($bookingDate)->toDateString();
        $slots = $this->normaliseSlots($sport, [['court' => $court, 'time' => $time]]);

        $this->assertDateNotPast($date);
        $this->assertCourtsOpen($sport, $slots);

        $booking = DB::transaction(function () use ($customerName, $sport, $date, $slots, $actor): Booking {
            $this->assertSlotsAvailable($sport, $date, $slots);

            $booking = Booking::query()->create([
                'user_id' => null,
                'customer_name' => $customerName,
                'customer_email' => null,
                'sport' => $sport,
                'booking_date' => $date,
                'amount' => $this->currentRate($sport) * count($slots),
                'status' => BookingStatus::Confirmed,
                'receipt_path' => null,
                'receipt_name' => null,
            ]);

            $booking->slots()->createMany($slots);

            $this->audit->record(
                AuditAction::BookingWalkInCreated,
                $actor,
                $booking,
                after: $this->bookingSnapshot($booking),
            );

            return $booking;
        });

        $this->dispatchCreatedEvent($booking);

        return $booking;
    }

    /**
     * Cancel a booking, freeing its slots while retaining it for audit.
     */
    public function cancel(User $user, Booking $booking): void
    {
        Gate::forUser($user)->authorize('cancel', $booking);

        DB::transaction(function () use ($booking, $user): void {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Only pending or confirmed bookings can be cancelled.',
                ]);
            }

            $earliestSlotTime = $locked->slots()->min('time');

            if (is_string($earliestSlotTime) && ! $locked->booking_date->copy()
                ->setTimeFromTimeString($earliestSlotTime)->isFuture()) {
                throw new AuthorizationException('A booking cannot be cancelled once its first slot has started.');
            }

            $before = $this->bookingSnapshot($locked);

            $locked->update(['status' => BookingStatus::Cancelled]);
            $booking->status = BookingStatus::Cancelled;

            if (in_array($user->role, [UserRole::Staff, UserRole::Admin], true)) {
                $this->audit->record(
                    AuditAction::BookingCancelled,
                    $user,
                    $locked,
                    before: $before,
                    after: $this->bookingSnapshot($locked),
                );
            }
        });
    }

    /**
     * Change a booking's status, re-checking availability for blocking statuses.
     */
    public function updateStatus(Booking $booking, BookingStatus $status, ?string $reason, ?User $user = null): Booking
    {
        if ($user !== null) {
            Gate::forUser($user)->authorize('updateStatus', $booking);
        }

        return DB::transaction(function () use ($booking, $status, $reason, $user): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            $this->assertTransitionAllowed($locked->status, $status);

            if ($status === BookingStatus::Confirmed) {
                $slots = $locked->slots()
                    ->get()
                    ->map(fn ($slot): array => [
                        'court' => (string) $slot->court,
                        'time' => (string) $slot->time,
                    ])
                    ->values()
                    ->all();

                $this->assertSlotsAvailable($locked->sport, $locked->booking_date->toDateString(), $slots, $locked->id);
            }

            $before = $this->bookingSnapshot($locked);

            $locked->update([
                'status' => $status,
                'block_reason' => $status === BookingStatus::Blocked ? $reason : null,
            ]);

            $this->audit->record(
                $status === BookingStatus::Cancelled
                    ? AuditAction::BookingCancelled
                    : AuditAction::BookingStatusChanged,
                $user,
                $locked,
                before: $before,
                after: $this->bookingSnapshot($locked),
                reason: $reason,
            );

            $booking->status = $status;
            $booking->block_reason = $status === BookingStatus::Blocked ? $reason : null;

            return $booking;
        });
    }

    /**
     * Move a booking to a new date and slot set, recalculating its amount.
     *
     * The booking's own slots are excluded from the conflict check so they
     * can be retained or rearranged without blocking the change. Sport,
     * status, receipt and customer details are deliberately left untouched.
     */
    public function reschedule(Booking $booking, string $bookingDate, mixed $slots, ?User $user = null): Booking
    {
        if ($user !== null) {
            Gate::forUser($user)->authorize('reschedule', $booking);
        }

        $date = Carbon::parse($bookingDate)->toDateString();
        $normalisedSlots = $this->normaliseSlots($booking->sport, $slots);

        $this->assertDateNotPast($date);
        $this->assertCourtsOpen($booking->sport, $normalisedSlots);

        return DB::transaction(function () use ($booking, $date, $normalisedSlots, $user): Booking {
            /** @var Booking $locked */
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)) {
                throw ValidationException::withMessages([
                    'booking' => 'Only pending or confirmed bookings can be rescheduled.',
                ]);
            }

            $this->assertSlotsAvailable($locked->sport, $date, $normalisedSlots, $locked->id);

            $before = $this->bookingSnapshot($locked);

            $amount = $this->currentRate($locked->sport) * count($normalisedSlots);

            $locked->update([
                'booking_date' => $date,
                'amount' => $amount,
            ]);

            $locked->slots()->delete();
            $locked->slots()->createMany($normalisedSlots);

            $this->audit->record(
                AuditAction::BookingRescheduled,
                $user,
                $locked,
                before: $before,
                after: $this->bookingSnapshot($locked),
            );

            $booking->booking_date = $locked->booking_date;
            $booking->amount = $locked->amount;
            $booking->unsetRelation('slots');

            return $booking;
        });
    }

    /**
     * Reject status changes that are not allowed by BR-11.
     */
    private function assertTransitionAllowed(BookingStatus $from, BookingStatus $to): void
    {
        $allowed = match ($from) {
            BookingStatus::Pending => [
                BookingStatus::Confirmed,
                BookingStatus::Blocked,
                BookingStatus::Cancelled,
            ],
            BookingStatus::Confirmed => [BookingStatus::Pending, BookingStatus::Cancelled],
            BookingStatus::Blocked, BookingStatus::Cancelled => [BookingStatus::Pending],
        };

        if (! in_array($to, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'This status change is not allowed.',
            ]);
        }
    }

    /**
     * Normalise and de-duplicate the submitted slots.
     *
     * @return list<array{court: string, time: string}>
     */
    private function normaliseSlots(Sport $sport, mixed $slots): array
    {
        if (! is_array($slots)) {
            throw ValidationException::withMessages(['slots' => 'The slots field must be an array.']);
        }

        $courts = $sport->courts();
        $times = BookingSlotTime::times();
        $normalised = [];

        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                throw ValidationException::withMessages(['slots' => 'Each slot must be an array.']);
            }

            $court = (string) ($slot['court'] ?? '');
            $time = (string) ($slot['time'] ?? '');

            if (! in_array($court, $courts, true) || ! in_array($time, $times, true)) {
                throw ValidationException::withMessages([
                    'slots' => 'One or more slots are invalid for the selected sport.',
                ]);
            }

            $normalised[$court.'|'.$time] = ['court' => $court, 'time' => $time];
        }

        if ($normalised === []) {
            throw ValidationException::withMessages(['slots' => 'At least one slot is required.']);
        }

        return array_values($normalised);
    }

    /**
     * Reject dates before today (BR-02).
     */
    private function assertDateNotPast(string $bookingDate): void
    {
        if (Carbon::parse($bookingDate)->isBefore(Carbon::today())) {
            throw ValidationException::withMessages([
                'booking_date' => 'Bookings can only be made for today or a future date.',
            ]);
        }
    }

    /**
     * Reject courts closed for the sport (BR-05).
     *
     * @param  list<array{court: string, time: string}>  $slots
     */
    private function assertCourtsOpen(Sport $sport, array $slots): void
    {
        $closedCourts = Setting::get($sport->closedCourtsSettingKey(), []);

        if (! is_array($closedCourts)) {
            return;
        }

        foreach ($slots as $slot) {
            if (in_array($slot['court'], $closedCourts, true)) {
                throw ValidationException::withMessages([
                    'slots' => 'One or more selected courts are closed for this sport.',
                ]);
            }
        }
    }

    /**
     * Reject slots already held by confirmed bookings (BR-04, BR-06).
     *
     * Pending bookings do not block: they may be overlapped, with the
     * resulting conflict flagged for staff on the dashboard.
     *
     * @param  array<int, array{court: string, time: string}>  $slots
     */
    private function assertSlotsAvailable(Sport $sport, string $bookingDate, array $slots, ?int $excludeBookingId = null): void
    {
        $query = DB::table('booking_slots')
            ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->whereDate('bookings.booking_date', $bookingDate)
            ->whereIn('bookings.status', array_map(
                fn (BookingStatus $status): string => $status->value,
                BookingStatus::blockingStatuses(),
            ))
            ->lockForUpdate();

        if ($excludeBookingId !== null) {
            $query->where('bookings.id', '!=', $excludeBookingId);
        }

        $query->where(function ($query) use ($sport, $slots): void {
            foreach ($slots as $slot) {
                $query->orWhere(function ($query) use ($sport, $slot): void {
                    $query->where('booking_slots.court', $slot['court'])
                        ->where('booking_slots.time', $slot['time']);

                    if (! $this->isSharedPhysicalCourt($slot['court'])) {
                        $query->where('bookings.sport', $sport->value);
                    }
                });
            }
        });

        if ($query->exists()) {
            throw new BookingConflictException('One or more selected slots are no longer available. Please choose different slots.');
        }
    }

    /**
     * Identify the four physical courts shared across sports.
     *
     * This is a temporary band-aid until the full physical-court model is
     * approved. Courts 03 and 04 are Badminton-only today, but are included
     * here so the rule matches the stated four-court venue.
     */
    private function isSharedPhysicalCourt(string $court): bool
    {
        return in_array($court, ['Court 01', 'Court 02', 'Court 03', 'Court 04'], true);
    }

    /**
     * Find bookings that share a slot with another active booking.
     *
     * Uses one query and groups in PHP to stay portable across drivers.
     * Only today's and future bookings are relevant to staff scheduling.
     *
     * @return array<int, true> booking ids involved in a potential conflict
     */
    public function potentialConflictBookingIds(): array
    {
        $rows = DB::table('booking_slots')
            ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->whereIn('bookings.status', array_map(
                fn (BookingStatus $status): string => $status->value,
                BookingStatus::activeStatuses(),
            ))
            ->whereDate('bookings.booking_date', '>=', Carbon::today()->toDateString())
            ->select(['bookings.id', 'bookings.sport', 'bookings.booking_date', 'booking_slots.court', 'booking_slots.time'])
            ->distinct()
            ->get();

        /** @var array<string, array<int, true>> $groups */
        $groups = [];

        foreach ($rows as $row) {
            $key = (string) $row->sport.'|'.(string) $row->booking_date.'|'.(string) $row->court.'|'.(string) $row->time;
            $groups[$key][(int) $row->id] = true;
        }

        $conflicting = [];

        foreach ($groups as $bookings) {
            if (count($bookings) < 2) {
                continue;
            }

            foreach (array_keys($bookings) as $id) {
                $conflicting[$id] = true;
            }
        }

        return $conflicting;
    }

    /**
     * Read the current hourly rate from settings (BR-07).
     */
    private function currentRate(Sport $sport): float
    {
        $rate = Setting::get($sport->rateSettingKey(), $sport->defaultRate());

        return is_numeric($rate) ? (float) $rate : (float) $sport->defaultRate();
    }

    /**
     * Build a compact snapshot of a booking for the audit trail.
     *
     * @return array<string, mixed>
     */
    private function bookingSnapshot(Booking $booking): array
    {
        return [
            'booking_date' => $booking->booking_date->toDateString(),
            'slots' => $booking->slots()->get()->map(fn ($slot): array => [
                'court' => $slot->court,
                'time' => $slot->time,
            ])->all(),
            'amount' => (float) $booking->amount,
            'status' => $booking->status->value,
            'block_reason' => $booking->block_reason,
        ];
    }

    /**
     * Dispatch the notification event after commit, never failing the booking.
     */
    private function dispatchCreatedEvent(Booking $booking): void
    {
        try {
            BookingCreated::dispatch($booking);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
