<?php

namespace App\Http\Controllers;

use App\Enums\Sport;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        ]);

        $date = CarbonImmutable::parse((string) $validated['date'])->startOfDay();

        return response()->json([
            'cells' => $this->availability->for($sport, $date),
        ]);
    }
}
