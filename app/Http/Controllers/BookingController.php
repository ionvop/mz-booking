<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Exceptions\BookingConflictException;
use App\Http\Requests\Booking\CancelBookingRequest;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(public BookingService $bookings) {}

    /**
     * Show the booking wizard.
     */
    public function create(): Response
    {
        /** @var array<string, float> $rates */
        $rates = [];

        foreach (Sport::cases() as $sport) {
            $storedRate = Setting::get($sport->rateSettingKey(), $sport->defaultRate());
            $rates[$sport->value] = is_numeric($storedRate)
                ? (float) $storedRate
                : (float) $sport->defaultRate();
        }

        return Inertia::render('bookings/Create', ['rates' => $rates]);
    }

    /**
     * Store a newly submitted member booking.
     */
    public function store(StoreBookingRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validated();
        $receipt = $request->file('receipt');

        abort_if($receipt === null, 422, 'A receipt is required.');

        try {
            $this->bookings->create($user, $validated, $receipt);
        } catch (BookingConflictException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return redirect()->route('bookings.index')
            ->with('booking.created', 'Your booking request has been submitted.');
    }

    /**
     * List the authenticated member's bookings.
     */
    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        $bookings = Booking::query()
            ->where('user_id', $user->id)
            ->with('slots')
            ->orderByDesc('booking_date')
            ->orderByDesc('created_at')
            ->paginate(self::PER_PAGE, ['*'], 'bookings_page')
            ->through(fn (Booking $booking): array => [
                'id' => $booking->id,
                'sport' => $booking->sport->value,
                'booking_date' => $booking->booking_date->toDateString(),
                'status' => $booking->status->value,
                'amount' => (float) $booking->amount,
                'receipt_name' => $booking->receipt_name,
                'receipt_url' => $booking->receipt_path
                    ? route('bookings.receipt', $booking)
                    : null,
                'can_cancel' => $this->canCancel($booking),
                'cancel_url' => route('bookings.cancel', $booking),
                'slots' => $booking->slots->map(fn ($slot): array => [
                    'court' => $slot->court,
                    'time' => $slot->time,
                ])->all(),
            ]);

        return Inertia::render('bookings/Index', ['bookings' => $bookings]);
    }

    /**
     * Determine whether the booking may still be cancelled by its owner.
     */
    private function canCancel(Booking $booking): bool
    {
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)) {
            return false;
        }

        $earliestSlotTime = $booking->slots->min('time');

        if (! is_string($earliestSlotTime)) {
            return true;
        }

        return $booking->booking_date->copy()
            ->setTimeFromTimeString($earliestSlotTime)
            ->isFuture();
    }

    /**
     * Cancel the member's own booking.
     */
    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        try {
            $this->bookings->cancel($user, $booking);
        } catch (BookingConflictException $exception) {
            throw ValidationException::withMessages([
                $exception->field => $exception->getMessage(),
            ]);
        }

        return back()->with('booking.cancelled', 'The booking has been cancelled.');
    }

    /**
     * Stream a booking receipt to its owner or a staff member.
     */
    public function receipt(Request $request, Booking $booking): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(
            $booking->user_id === $user->id || $user->can('view', $booking),
            403
        );

        $path = $booking->receipt_path;

        abort_unless(
            $path !== null && $this->isStoredReceiptPath($path) && Storage::disk('local')->exists($path),
            404
        );

        return Storage::disk('local')->response($path);
    }

    /**
     * Determine whether a path is one of our own stored receipt paths.
     */
    private function isStoredReceiptPath(string $path): bool
    {
        return str_starts_with($path, 'receipts/')
            && ! str_contains($path, '..')
            && ! str_contains($path, "\0");
    }
}
