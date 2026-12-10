**Note:** Decision for this has not yet been confirmed. Do not act upon this for now.

The current code already shows 4 Badminton courts and 2 Pickleball courts via `Sport::courts()` in `app/Enums/Sport.php`. The problem is that it models those as **six independent sport-specific courts**. The new information means there are **four physical courts**, with Courts 01–02 supporting both sports and Courts 03–04 being Badminton-only.

## Temporary band-aid applied

Until the client decides on the full physical-court model, confirmed bookings on `Court 01`–`Court 04` block the same `date + court + time` across both sports. The availability grid shows those cross-sport cells as `Booked`, and booking creation, walk-ins, reschedules, and confirmation rechecks enforce the same rule. Pending bookings on `Court 01`–`Court 04` are now also shown cross-sport as `Pending` (still selectable with the existing warning), while admin-configured `closed_courts.*` settings remain sport-specific. Booking enforcement is unchanged: only confirmed bookings block. This is intentionally a narrow deviation from the current sport-specific model, not the final domain design.

## The correctness issue to fix first

Availability and conflict checks are currently sport-scoped:

- `app/Services/BookingService.php` → `assertSlotsAvailable()` filters by `bookings.sport`.
- `app/Services/AvailabilityService.php` → `occupiedCells()` filters by `bookings.sport`.
- `app/Services/BookingService.php` → `potentialConflictBookingIds()` groups by `sport|date|court|time`.

So today this is possible:

- Confirmed Pickleball booking: `Court 01`, `10:00`
- Confirmed Badminton booking: `Court 01`, `10:00`

…because the two bookings have different sports. Physically, that is a double-booking. The conflict check should be keyed by **date + physical court + time**, regardless of sport.

## Recommended approach

### 1. Make court identity/capability explicit

At minimum, add a `Court` enum or central config that describes the four physical courts and which sports each supports:

```php
enum Court: string
{
    case One = 'Court 01';   // Badminton + Pickleball
    case Two = 'Court 02';   // Badminton + Pickleball
    case Three = 'Court 03'; // Badminton only
    case Four = 'Court 04';  // Badminton only

    public function supports(Sport $sport): bool
    {
        return match ($this) {
            self::One, self::Two => true,
            self::Three, self::Four => $sport === Sport::Badminton,
        };
    }
}
```

Then `Sport::courts()` can be derived from that instead of maintaining two separate hard-coded lists. This keeps `Court 01` meaning the same physical surface in both sports — **do not rename Pickleball’s courts to Court 05/06**.

If you expect the client to change court capabilities later, consider a proper `courts` table with a `court_id` foreign key on `booking_slots`. Since the SRS says old data is disposable, now would be the cleanest time. Otherwise the enum/config approach is sufficient and much smaller.

### 2. Change conflict and availability checks to be physical-court-based

In `BookingService::assertSlotsAvailable()`, remove the sport filter:

```php
$query = DB::table('booking_slots')
    ->join('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
    ->whereDate('bookings.booking_date', $bookingDate)
    ->whereIn('bookings.status', BookingStatus::blockingStatuses()->map(
        fn (BookingStatus $status): string => $status->value,
    )->all())
    ->lockForUpdate();
```

Do the same in `AvailabilityService::occupiedCells()`. A Badminton booking on Court 01 should make Court 01 unavailable in the Pickleball grid too.

Also update `potentialConflictBookingIds()` so its grouping key drops the sport:

```php
$key = $row->booking_date.'|'.$row->court.'|'.$row->time;
```

That way staff are warned about cross-sport overlaps between pending bookings.

### 3. Decide what “closed court” means

This is the main clarification to get from the client.

Current settings are per sport:

- `closed_courts.badminton`
- `closed_courts.pickleball`

With shared physical courts, I’d recommend treating closures as **physical closures**:

- `closed_courts` → global list of court names/IDs.
- Closing Court 01 closes it for both Badminton and Pickleball.

Keep capability separate from closure:

- Capability: Court 03/04 cannot host Pickleball at all.
- Closure: Court 01 is temporarily unavailable today for maintenance.

If the client instead wants “closed for Pickleball but open for Badminton”, model that explicitly as a sport-court availability override rather than overloading the existing closure setting.

### 4. Centralise the metadata used by the frontend

`resources/js/lib/booking.ts` currently duplicates the court lists. The admin pages already receive `sports[].courts` from `ReservationController`, but the booking wizard only receives `rates`.

I’d pass the same sport/court metadata into `bookings/Create` and remove the duplicated arrays from `booking.ts`. Update the Pickleball description to say something like “two shared courts” so members don’t assume they are separate courts.

### 5. Update documentation

These need correcting:

- `docs/proposal.md` §1.3 definition of **Court**.
- `docs/roadmap.md` Step 1.5 reference data and Steps 4.1/4.2/5.4.
- `docs/issues.md` — worth adding this as a newly discovered domain issue.

Suggested wording:

> The venue has four physical courts. Courts 01 and 02 support both Badminton and Pickleball; Courts 03 and 04 are Badminton-only. A physical court can hold only one booking at a time, regardless of sport.

## Tests to add

The existing tests mostly cover same-sport conflicts. Add coverage for:

- Confirmed Pickleball on Court 01 blocks Badminton on Court 01 at the same time.
- Confirmed Badminton on Court 01 blocks Pickleball on Court 01 at the same time.
- Badminton on Court 03 does **not** block Pickleball on Court 01.
- Pickleball booking rejects Court 03 and Court 04.
- Availability grid for Pickleball shows Court 01/02 as booked when Badminton holds those courts.
- `potentialConflictBookingIds()` flags cross-sport pending overlaps.
- Closed-court behaviour matches whichever closure semantics you choose.

Relevant test files: `tests/Feature/BookingTest.php`, `tests/Feature/AvailabilityTest.php`, `tests/Feature/RescheduleBookingTest.php`, `tests/Feature/SettingsTest.php`, `tests/Unit/DomainEnumsTest.php`.

## Files most affected

| Area | Files |
| --- | --- |
| Domain metadata | `app/Enums/Sport.php`, possibly new `app/Enums/Court.php` |
| Conflict logic | `app/Services/BookingService.php` |
| Availability grid | `app/Services/AvailabilityService.php` |
| Validation | `StoreBookingRequest.php`, `StoreWalkInBookingRequest.php`, `RescheduleBookingRequest.php`, `UpdateSettingsRequest.php` |
| Frontend metadata | `resources/js/lib/booking.ts`, `resources/js/pages/bookings/Create.tsx`, `SportDateStep.tsx`, `AvailabilityGrid.tsx` |
| Admin UI | `ScheduleControls.tsx`, `WalkInBookingForm.tsx`, `ReservationController.php` |
| Docs/tests | `docs/proposal.md`, `docs/roadmap.md`, feature and unit tests |

Rates do **not** need to change: they are sport-based (`rate.badminton`, `rate.pickleball`) and can remain so even when the physical court is shared.