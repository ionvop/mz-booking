<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingSlotTime;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Enums\UserRole;
use App\Exceptions\BookingConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RescheduleBookingRequest;
use App\Http\Requests\Admin\StoreWalkInBookingRequest;
use App\Http\Requests\Admin\UpdateBookingStatusRequest;
use App\Models\Booking;
use App\Models\PosSale;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    /**
     * Statuses each current status may transition to (BR-11).
     *
     * @var array<string, list<BookingStatus>>
     */
    private const ALLOWED_TRANSITIONS = [
        'Pending' => [BookingStatus::Confirmed, BookingStatus::Blocked, BookingStatus::Cancelled],
        'Confirmed' => [BookingStatus::Pending, BookingStatus::Cancelled],
        'Blocked' => [BookingStatus::Pending],
        'Cancelled' => [BookingStatus::Pending],
    ];

    private const PER_PAGE = 10;

    public function __construct(public BookingService $bookings) {}

    /**
     * List all bookings, optionally filtered by status in SQL.
     */
    public function index(Request $request): Response
    {
        $requestedStatus = $request->query('status');
        $status = is_string($requestedStatus) && $requestedStatus !== 'All'
            ? BookingStatus::tryFrom($requestedStatus)
            : null;

        $query = Booking::query()->with(['user', 'slots']);

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        $conflictBookingIds = $this->bookings->potentialConflictBookingIds();

        $bookings = $query
            ->orderByDesc('booking_date')
            ->orderByDesc('created_at')
            ->paginate(self::PER_PAGE, ['*'], 'bookings_page')
            ->withQueryString()
            ->through(fn (Booking $booking): array => [
                'id' => $booking->id,
                'customer' => $booking->user->full_name
                    ?? $booking->customer_name
                    ?? $booking->customer_email
                    ?? 'Walk-in',
                'customer_phone' => $booking->user?->phone,
                'sport' => $booking->sport->value,
                'booking_date' => $booking->booking_date->toDateString(),
                'slots' => $booking->slots->map(fn ($slot): array => [
                    'court' => $slot->court,
                    'time' => $slot->time,
                ])->all(),
                'amount' => (float) $booking->amount,
                'status' => $booking->status->value,
                'potential_conflict' => isset($conflictBookingIds[$booking->id]),
                'block_reason' => $booking->block_reason,
                'receipt_name' => $booking->receipt_name,
                'receipt_url' => $booking->receipt_path
                    ? route('bookings.receipt', $booking)
                    : null,
                'update_url' => route('admin.bookings.update', $booking),
            ]);

        /**
         * Reversal is implemented as a hard delete (Step 6.3), so every
         * remaining sale row is a non-reversed sale. These figures are
         * computed with SQL aggregates rather than loading the tables.
         */
        $statistics = [
            'total_bookings' => Booking::query()->count(),
            'awaiting_confirmation' => Booking::query()
                ->where('status', BookingStatus::Pending->value)
                ->count(),
            'confirmed_revenue' => (float) Booking::query()
                ->where('status', BookingStatus::Confirmed->value)
                ->sum('amount'),
            'potential_conflicts' => count($conflictBookingIds),
            'total_pos_sales' => (float) PosSale::query()->sum('total'),
        ];

        $sports = array_map(fn (Sport $sport): array => [
            'value' => $sport->value,
            'label' => $sport->label(),
            'courts' => $sport->courts(),
        ], Sport::cases());

        /** @var array<string, float> $rates */
        $rates = [];
        /** @var array<string, list<string>> $closedCourts */
        $closedCourts = [];

        foreach (Sport::cases() as $sport) {
            $rates[$sport->value] = (float) Setting::get(
                $sport->rateSettingKey(),
                $sport->defaultRate(),
            );

            $storedCourts = Setting::get($sport->closedCourtsSettingKey(), []);
            $closedCourts[$sport->value] = is_array($storedCourts)
                ? array_values(array_filter($storedCourts, 'is_string'))
                : [];
        }

        /** @var User|null $actor */
        $actor = $request->user();
        $users = $actor?->role === UserRole::Admin
            ? User::query()
                ->select(['id', 'username', 'full_name', 'email', 'role'])
                ->orderBy('username')
                ->paginate(self::PER_PAGE, ['*'], 'users_page')
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                ])
            : new LengthAwarePaginator([], 0, self::PER_PAGE, 1, ['pageName' => 'users_page']);

        $component = $actor?->role === UserRole::Staff
            ? 'staff/Dashboard'
            : 'admin/Dashboard';

        return Inertia::render($component, [
            'bookings' => $bookings,
            'users' => $users,
            'status' => $status === null ? 'All' : $status->value,
            'statistics' => $statistics,
            'slot_times' => BookingSlotTime::times(),
            'sports' => $sports,
            'rates' => $rates,
            'closed_courts' => $closedCourts,
        ]);
    }

    /**
     * Record an in-person booking directly as confirmed (FR-14, BR-10).
     */
    public function walkIn(StoreWalkInBookingRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('createWalkIn', Booking::class);

        try {
            $this->bookings->createWalkIn(
                $request->string('customer_name')->toString(),
                Sport::from($request->string('sport')->toString()),
                $request->string('date')->toString(),
                $request->string('court')->toString(),
                $request->string('time')->toString(),
                $user,
            );
        } catch (BookingConflictException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return back()->with('booking.walk_in_created', 'The walk-in booking has been confirmed.');
    }

    /**
     * Apply an allowed status change to a booking.
     */
    public function update(UpdateBookingStatusRequest $request, Booking $booking): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $target = BookingStatus::from($request->string('status')->toString());
        $allowed = self::ALLOWED_TRANSITIONS[$booking->status->value];

        if (! in_array($target, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'This status change is not allowed.',
            ]);
        }

        try {
            $this->bookings->updateStatus(
                $booking,
                $target,
                $request->string('reason')->toString() ?: null,
                $user
            );
        } catch (BookingConflictException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return back()->with('booking.status_updated', 'The booking status has been updated.');
    }

    /**
     * Move a booking to a new date and slot set.
     */
    public function reschedule(RescheduleBookingRequest $request, Booking $booking): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $this->bookings->reschedule(
                $booking,
                $request->string('booking_date')->toString(),
                $request->input('slots'),
                $user
            );
        } catch (BookingConflictException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return back()->with('booking.rescheduled', 'The booking has been rescheduled.');
    }
}
