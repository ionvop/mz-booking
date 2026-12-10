<?php

namespace App\Services;

use App\Enums\AvailabilityState;
use App\Enums\BookingSlotTime;
use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Builds a sport/date availability grid with a single booking query.
 */
class AvailabilityService
{
    /**
     * Build the full court × time availability grid for a sport and date.
     *
     * An optional booking id excludes that booking's own slots from the
     * occupied cells, allowing staff to see its current schedule as free.
     *
     * @return list<array{court: string, time: string, state: value-of<AvailabilityState>, rate: float}>
     */
    public function for(Sport $sport, CarbonImmutable $date, ?int $excludeBookingId = null): array
    {
        $rate = $this->currentRate($sport);
        $closedCourts = $this->closedCourts($sport);
        $occupiedCells = $this->occupiedCells($sport, $date, $excludeBookingId);

        $cells = [];

        foreach ($sport->courts() as $court) {
            foreach (BookingSlotTime::times() as $time) {
                $state = in_array($court, $closedCourts, true)
                    ? AvailabilityState::Closed
                    : ($occupiedCells[$court.'|'.$time] ?? AvailabilityState::Available);

                $cells[] = [
                    'court' => $court,
                    'time' => $time,
                    'state' => $state->value,
                    'rate' => $rate,
                ];
            }
        }

        return $cells;
    }

    /**
     * Fetch the occupied court/time pairs in one joined query (BR-04, NFR §7.2).
     *
     * Pending and confirmed bookings on shared courts are visible across
     * sports. A confirmed booking still takes precedence on the same cell,
     * so the grid never offers a slot that is already hard-booked.
     *
     * @return array<string, AvailabilityState>
     */
    private function occupiedCells(Sport $sport, CarbonImmutable $date, ?int $excludeBookingId = null): array
    {
        $query = DB::table('booking_slots')
            ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->whereDate('bookings.booking_date', $date->toDateString())
            ->whereIn('bookings.status', array_map(
                fn (BookingStatus $status): string => $status->value,
                BookingStatus::activeStatuses(),
            ))
            ->where(function ($query) use ($sport): void {
                $query->where('bookings.sport', $sport->value)
                    ->orWhere(function ($query): void {
                        // Shared physical courts are visible across sports for
                        // both pending and confirmed bookings. The outer status
                        // filter still limits rows to active bookings.
                        $query->whereIn('booking_slots.court', ['Court 01', 'Court 02', 'Court 03', 'Court 04']);
                    });
            });

        if ($excludeBookingId !== null) {
            $query->where('bookings.id', '!=', $excludeBookingId);
        }

        $rows = $query
            ->select(['booking_slots.court', 'booking_slots.time', 'bookings.status'])
            ->distinct()
            ->get();

        $occupiedCells = [];

        foreach ($rows as $row) {
            $key = (string) $row->court.'|'.(string) $row->time;
            $state = $row->status === BookingStatus::Confirmed->value
                ? AvailabilityState::Booked
                : AvailabilityState::Pending;

            if ($state === AvailabilityState::Booked || ! isset($occupiedCells[$key])) {
                $occupiedCells[$key] = $state;
            }
        }

        return $occupiedCells;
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
     * Read the closed courts for the sport from settings (BR-05).
     *
     * @return list<string>
     */
    private function closedCourts(Sport $sport): array
    {
        $closedCourts = Setting::get($sport->closedCourtsSettingKey(), []);

        if (! is_array($closedCourts)) {
            return [];
        }

        $courts = [];

        foreach ($closedCourts as $court) {
            if (is_string($court)) {
                $courts[] = $court;
            }
        }

        return $courts;
    }
}
