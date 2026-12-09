High-confidence findings from the review so far:

- `resources/js/components/profile/RecentBookings.tsx`: `href={bookingsIndex()}` passes a route definition object instead of a URL; it should be `bookingsIndex.url()`.
- `resources/js/components/pos/Cart.tsx`: `onSubmitComplete` clears the cart and shows success even when validation fails; `onSuccess` would be safer.
- `app/Services/BookingService.php`: `updateStatus()` does not re-check the allowed transition inside its lock; the controller checks a stale status first. It also only re-checks availability for `Confirmed`, while the roadmap says `Pending`/`Confirmed`.
- Audit semantics are inconsistent: `AuditAction::BookingCancelled` exists, but staff cancellation through `ReservationController::update()` records `BookingStatusChanged`; `tests/Feature/AuditLogTest.php` codifies that.
- `resources/js/pages/admin/Dashboard.tsx`: staff dashboard hides confirmed revenue and POS sales, although FR-12 says those figures are visible to staff/admin.
- **Resolved:** `resources/js/pages/bookings/Create.tsx` now receives configured rates in the Inertia response and no longer initializes from hard-coded `170`/`180` values. `PaymentStep.tsx` retains the confirmed GCash payee details (Sheryl Zaldivar, `09682006775`) and now describes InstaPay accurately as GCash's fund transfer service, with no launch-confirmation caveat.
- `app/Http/Controllers/Auth/GoogleAuthController.php`: `linkExistingUser()` can overwrite a manually uploaded avatar on every Google login and leaves the old avatar file orphaned.
- `app/Http/Requests/Auth/LoginRequest.php` plus `throttle:login` in `routes/web.php` double-count failed login attempts.
- `composer.json`: `types:check` runs `phpstan analyse` without `--memory-limit=1G`, which is known to be needed in this workspace.
- `app/Http/Controllers/PosController.php`: sale audit is recorded outside the sale transaction, despite `AuditService` documenting that audit writes should share the business transaction.