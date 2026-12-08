<?php

namespace App\Http\Controllers;

use App\Enums\Sport;
use App\Models\Booking;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AvailabilityController extends Controller
{
    public function __construct(public AvailabilityService $availability) {}

    /**
     * Return the availability grid for a sport and date as JSON.
     */
    public function show(Sport $sport, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'exclude_booking' => ['nullable', 'integer', Rule::exists('bookings', 'id')],
        ]);

        $excludeBookingId = isset($validated['exclude_booking'])
            ? (int) $validated['exclude_booking']
            : null;

        if ($excludeBookingId !== null) {
            /** @var Booking $booking */
            $booking = Booking::query()->findOrFail($excludeBookingId);
            Gate::authorize('view', $booking);
        }

        $date = CarbonImmutable::parse((string) $validated['date'])->startOfDay();

        return response()->json([
            'cells' => $this->availability->for($sport, $date, $excludeBookingId),
        ]);
    }
}
