# Implementation Roadmap — MZ Racquet Zone Booking Portal Rebuild

| Field | Value |
| --- | --- |
| Document | Implementation Roadmap |
| Companion document | `docs/proposal.md` (Software Requirements Specification, v1.0) |
| Version | 1.0 |
| Date | 2026-12-03 |
| Status | Ready for implementation |
| Purpose | Translate the SRS into small, incremental, independently verifiable implementation steps |
| Audience | Development team, project owner, testers |

---

## 1. How to use this document

`docs/proposal.md` defines **what** the rebuilt portal must achieve. This roadmap defines **how to build it, in what order, and how to know each step is done**. Every step traces back to one or more Functional Requirements (FR), Business Rules (BR), or Non-Functional Requirements (NFR) from the SRS.

### 1.1 Step format

Each step follows a consistent structure:

| Field | Meaning |
| --- | --- |
| **Goal** | The single outcome the step delivers. |
| **Traces to** | SRS requirement identifiers satisfied by the step. |
| **Depends on** | Earlier steps that must be complete first. Steps marked *parallel-safe* may be developed alongside others once their dependencies are met. |
| **Files** | Concrete files to create or modify. New files use Artisan generators where applicable. |
| **Do** | The implementation work, broken into small, ordered actions. |
| **Acceptance criteria** | Observable conditions that must hold when the step is complete. |
| **Verify** | The exact command(s) to run. |
| **Tests to write** | Named Pest feature tests (or unit tests where noted). |

### 1.2 Ground rules for every step

These rules apply throughout and are not repeated in each step:

- Follow `AGENTS.md`: use `php artisan make:` with `--no-interaction` for new classes; Form Requests for validation; policies for authorisation; service classes for booking/POS business logic; factories and seeders for all domain models; Pest feature tests; Wayfinder for all frontend-to-backend navigation.
- Use explicit PHP return types and typed parameters, curly braces for all control structures, PHP 8 constructor property promotion, and PHPDoc array-shape types where applicable.
- Run `vendor/bin/pint --dirty --format agent` after any PHP file change, and `npm run types:check` after any TypeScript change.
- Run the narrowest relevant test set after each change (`php artisan test --compact --filter=...`), then the full suite at each phase boundary.
- Use Laravel Boost MCP tools for database inspection (`database-schema`, `database-query`) and version-specific documentation (`search-docs`) before relying on package APIs.
- Do not reuse any `.tsx`, `.ts`, `.css`, `.php`, or template `.svg` code from `ref/mz-booking/`. Only the four approved JPG assets listed in Step 0.2 may be copied.
- Do not change application dependencies without explicit approval. The one known exception is gated in Step 2.5.
- Do not create documentation files other than this roadmap unless explicitly requested.

### 1.3 Phase map

```mermaid
flowchart TD
    P0["Phase 0 — Foundation & design system"] --> P1["Phase 1 — Data model & migrations"]
    P1 --> P2["Phase 2 — Authentication & accounts"]
    P2 --> P3["Phase 3 — Shared UI shell"]
    P3 --> P4["Phase 4 — Member booking flow"]
    P3 --> P5["Phase 5 — Staff & admin portal"]
    P3 --> P6["Phase 6 — Point of Sale"]
    P4 --> P5
    P2 --> P7["Phase 7 — Optional enhancements"]
    P3 --> P7
    P4 --> P7
    P5 --> P7
    P5 --> P8["Phase 8 — Quality gates & launch checks"]
    P6 --> P8
    P7 --> P8
```

**Critical path:** Phase 0 → 1 → 2 → 3 → 4 → 5 → 8.

**Parallel-safe:** Phase 6 (POS) may run alongside Phase 5 once Phases 1–3 are complete. Phase 7 is optional and may run after Phases 2 and 4.

---

## 2. Phase 0 — Foundation & design system

*No dependencies. Establishes the visual and type foundation used by every later phase.*

### Step 0.1 — Switch fonts to DM Sans and Space Grotesk

**Status:** Complete (verified 2026-12-03 via `npm run build`; manifest contains both families and no Instrument Sans references remain).

**Goal:** Replace the starter's Instrument Sans with the proposal's specified typefaces.

**Traces to:** NFR §7.1, SRS §8.1 (design tokens).

**Depends on:** Nothing.

**Files:** `vite.config.ts`, `resources/css/app.css`, `public/build/fonts-manifest.json` (regenerated).

**Do:**
1. In `vite.config.ts`, replace the `bunny('Instrument Sans', { weights: [400, 500, 600] })` entry with `bunny('DM Sans', { weights: [400, 500, 600, 700] })` and add `bunny('Space Grotesk', { weights: [500, 600, 700] })`.
2. In `resources/css/app.css`, change the `@theme` block so `--font-sans` references `'DM Sans'` and add a `--font-display` token referencing `'Space Grotesk'`. Keep the existing fallback stack.
3. Run the build so the Bunny font plugin regenerates `public/build/fonts-manifest.json` and the self-hosted font files.

**Acceptance criteria:**
- The built CSS exposes both font families; `@fonts` in `resources/views/app.blade.php` emits preload links for both.
- No Instrument Sans references remain in `vite.config.ts` or `resources/css/app.css`.

**Verify:** `npm run build`, then inspect `public/build/fonts-manifest.json` for both families.

**Tests to write:** None (build-time verification only).

---

### Step 0.2 — Copy approved media assets

**Status:** Complete (verified 2026-12-03 via `Get-ChildItem public/images` and SHA-256 hash comparison; all four JPGs present and byte-identical to sources). Renamed 2026-12-03 to URL-friendly kebab-case filenames; see the naming decision below.

**Goal:** Make the four permitted reference images available to the Laravel app.

**Traces to:** SRS §8.4 (media assets to reuse).

**Depends on:** Nothing.

**Files:** Create `public/images/` and copy into it:
- `mz-logo.jpg`
- `badminton-court.jpg`
- `pickleball-court.jpg`
- `gcash-qr-code.jpg`

All four source from `ref/mz-booking/src/assets/`, where the original names and casing are retained. On copy into `public/images/` they are renamed to lowercase kebab-case so the URLs need no percent-encoding.

**Naming decision (2026-12-03):** Static assets served directly from `public/` use lowercase kebab-case filenames. The four JPGs are therefore stored as `mz-logo.jpg`, `badminton-court.jpg`, `pickleball-court.jpg`, and `gcash-qr-code.jpg`, and served at `/images/<name>` without `%20` encoding. The reference app's source files are unchanged; only the copies in `public/images/` are renamed.

**Do:**
1. Create `public/images/`.
2. Copy only the four JPGs listed above, renaming each to its URL-friendly kebab-case name.
3. Confirm no other reference files are copied — especially `.tsx`, `.ts`, `.css`, `.php`, `favicon.svg`, or `icons.svg`.

**Acceptance criteria:**
- All four files exist in `public/images/` under their kebab-case names and render correctly in a browser.
- `ref/mz-booking/` contributes no code to the new application.

**Verify:** `Get-ChildItem public/images` in a terminal; open each image in a browser at `/images/mz-logo.jpg`, `/images/badminton-court.jpg`, `/images/pickleball-court.jpg`, and `/images/gcash-qr-code.jpg`.

**Tests to write:** None.

---

### Step 0.3 — Define Tailwind design tokens

**Status:** Complete (verified 2026-12-03 via `npm run build` and `npm run check`; all palette, radius, and layout tokens are defined in `@theme` with no JavaScript config file).

**Goal:** Encode the SRS design tokens as CSS-first Tailwind 4 theme variables.

**Traces to:** NFR §7.1, SRS §8.1, §8.2.

**Depends on:** Step 0.1.

**Files:** `resources/css/app.css`.

**Do:**
1. Extend the `@theme` block with custom properties for the palette: primary `#16a34a`, dark `#15803d`, ink `#111111`, muted `#5f6b61`, border `#dfe7df`, page background `#f5f7f5`, card `#ffffff`, success text `#166534`, error `#dc2626` on `#fdf0f0`, and the green tints `#f0fdf4`, `#e8f5e9`, `#dcfce7`.
2. Add tokens for card radius (`12px`), content max width (`1250px`), sidebar width (`254px`), and topbar height (`76px`).
3. Keep Tailwind's utility generation intact — do not introduce a `tailwind.config.js`.

**Acceptance criteria:**
- Utilities such as `bg-primary`, `text-ink`, `text-muted`, `border-line`, `rounded-card`, and `max-w-content` are available to components.
- The theme remains CSS-first with no JavaScript config file.

**Verify:** `npm run build`; `npm run check`.

**Tests to write:** None.

---

### Step 0.4 — Add shared domain types

**Status:** Complete (verified 2026-12-04 via `npm run types:check`; domain types re-exported via `@/types`, strict `User` shape with no index signature, `Auth.user` nullable to match `HandleInertiaRequests::share()`).

**Goal:** Define TypeScript types for the domain vocabulary used across all screens.

**Traces to:** SRS §5, §7.4, NFR §7.4.

**Depends on:** Step 0.1.

**Files:** Create `resources/js/types/domain.ts`; modify `resources/js/types/index.ts`, `resources/js/types/auth.ts`.

**Do:**
1. In `resources/js/types/domain.ts`, export union types for `Sport` (`'Badminton' | 'Pickleball'`), `Role` (`'member' | 'staff' | 'admin'`), `BookingStatus` (`'Pending' | 'Confirmed' | 'Blocked' | 'Cancelled'`), `PaymentMethod` (`'Cash' | 'GCash' | 'Card'`), and shapes for `Slot` (`court`, `time`), `Booking`, `Product`, `PosSale`, and `PosSaleItem` matching SRS §5.
2. Re-export the new types from `resources/js/types/index.ts`.
3. Extend `resources/js/types/auth.ts` so `User` includes `username`, `full_name`, `email`, `avatar_path`, `role`, `notifications_enabled`, and `created_at`. Remove the loose index signature so type errors surface.
4. Keep the `Auth` wrapper shape compatible with `HandleInertiaRequests::share()`.

**Acceptance criteria:**
- All domain types are importable via `@/types`.
- The `User` type matches the schema delivered in Step 1.1 exactly; no `any` or index-signature escape hatches remain.

**Verify:** `npm run types:check`.

**Tests to write:** None (type checking is the gate).

---

## 3. Phase 1 — Data model & migrations

*Depends on Phase 0 types only. Establishes the schema, models, factories, and seeders that every feature relies on.*

### Step 1.1 — Extend the users table and User model

**Status:** Complete (verified 2026-12-04 via `php artisan migrate:fresh --seed`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`). `UserRole` was created early to satisfy the cast requirement; the legacy `name` column was dropped in favour of `full_name` to match SRS §5.1 and the Step 0.4 TypeScript contract.

**Goal:** Add the account fields required by the SRS while preserving Laravel's auth defaults.

**Traces to:** FR-01, FR-03, FR-05, FR-06, FR-15, SRS §5.1, BR-12.

**Depends on:** Step 0.4.

**Files:** `database/migrations/0001_01_01_000000_create_users_table.php` (or a new follow-up migration), `app/Models/User.php`, `database/factories/UserFactory.php`, `database/seeders/DatabaseSeeder.php`.

**Do:**
1. Add columns to `users`: `username` (string, unique), `full_name` (string, nullable), `avatar_path` (string, nullable), `role` (string/enum, default `member`), `notifications_enabled` (boolean, default `false`). Make `email` nullable while keeping its unique constraint. Keep `password` and `remember_token` as-is.
2. Update `app/Models/User.php`: add the new fields to `$fillable`, add casts for `role` (to a `UserRole` enum — see Step 1.2) and `notifications_enabled` (`boolean`), keep `password => hashed` and `email_verified_at => datetime`, keep `password` and `remember_token` hidden, and update the PHPDoc property list.
3. Update `UserFactory.php` to generate a unique lowercase `username`, a `full_name`, and sensible defaults; add `staff()` and `admin()` states.
4. Update `DatabaseSeeder.php` to seed one staff and one admin account using credentials from environment variables (e.g. `SEED_STAFF_USERNAME`, `SEED_STAFF_PASSWORD`, `SEED_ADMIN_USERNAME`, `SEED_ADMIN_PASSWORD`) with secure development fallbacks that are never committed as real credentials.

**Acceptance criteria:**
- `php artisan migrate:fresh --seed` succeeds on a clean SQLite database.
- The seeded staff and admin accounts can be queried with the correct roles.
- No credential values are hard-coded in committed files.

**Verify:** `php artisan migrate:fresh --seed`; `php artisan test --compact`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `user_factory_creates_normalised_username`, `user_factory_has_member_role_by_default`, `database_seeder_creates_staff_and_admin_accounts`.

---

### Step 1.2 — Create domain enums

**Status:** Complete (verified 2026-12-04 via `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `php artisan test --compact`). `UserRole` was created early in Step 1.1 and already satisfies this step; `Sport`, `BookingStatus`, and `PaymentMethod` were added here. `Sport::rateSettingKey()` uses the singular `rate.*` convention from Step 1.5; Step 5.4's plural `rates.*` naming should be reconciled when that step is implemented.

**Goal:** Represent fixed value sets as PHP enums for type safety.

**Traces to:** SRS §5, BR-01, BR-04, BR-10, BR-11, BR-13.

**Depends on:** Step 1.1.

**Files:** Create `app/Enums/UserRole.php`, `app/Enums/Sport.php`, `app/Enums/BookingStatus.php`, `app/Enums/PaymentMethod.php`.

**Do:**
1. Create backed string enums with TitleCase cases: `UserRole` (`Member`, `Staff`, `Admin`), `Sport` (`Badminton`, `Pickleball`), `BookingStatus` (`Pending`, `Confirmed`, `Blocked`, `Cancelled`), `PaymentMethod` (`Cash`, `GCash`, `Card`).
2. Give each enum a `label()` method for UI display and, where useful, a `value` matching the stored string.
3. Add helper methods on `Sport` for `rateSettingKey()`, `courts()`, and `defaultRate()` so reference data has one source of truth.

**Acceptance criteria:**
- All status, role, sport, and payment values used in code come from enums, not raw strings.
- Enum values match the SRS exactly (including `GCash` casing).

**Verify:** `vendor/bin/phpstan analyse`; `php artisan test --compact`.

**Tests to write:** `sport_enum_exposes_expected_courts_and_default_rate`, `booking_status_enum_matches_srs_values`.

---

### Step 1.3 — Create bookings and booking_slots tables

**Status:** Complete (verified 2026-12-04 via `vendor/bin/pint --dirty --format agent`, `php artisan test --compact --filter=Booking`, `vendor/bin/phpstan analyse --memory-limit=1G`, `php artisan migrate:fresh --seed`, `php artisan test --compact`). Added a composite `bookings(sport, booking_date)` index for the single-query availability lookup and a `user()` relationship for later policy work; `user_id` uses `nullOnDelete` to preserve history. No-double-booking enforcement is now provided by the transactional service layer (Step 4.1).

**Goal:** Model reservations with one row per slot so conflict checks are efficient and atomic.

**Traces to:** FR-07…FR-11, FR-13, FR-14, SRS §5.2, BR-03, BR-04, BR-06, NFR §7.2.

**Depends on:** Step 1.2.

**Files:** Create migrations via `php artisan make:migration` for `create_bookings_table` and `create_booking_slots_table`; create `app/Models/Booking.php`, `app/Models/BookingSlot.php`, `database/factories/BookingFactory.php`, `database/seeders/BookingSeeder.php`.

**Do:**
1. `bookings` columns: `user_id` (nullable foreign key to users), `customer_name` (string, nullable — walk-ins), `customer_email` (string, nullable), `sport` (string), `booking_date` (date), `amount` (decimal 10,2), `status` (string, default `Pending`), `receipt_path` (string, nullable), `receipt_name` (string, nullable), `block_reason` (text, nullable — FR-13 enhancement), timestamps. Index `user_id`, `booking_date`, and `status`.
2. `booking_slots` columns: `booking_id` (foreign key, cascade delete), `court` (string), `time` (string, e.g. `08:00`), timestamps. Index (`court`, `time`) and (`booking_id`) for fast lookups. Because `booking_date` and `sport` live on the parent table, a cross-table unique constraint is not possible in a single index — enforce the no-double-booking rule in the transactional service layer (Step 4.1) instead.
3. Define `Booking::slots()` hasMany and `BookingSlot::booking()` belongsTo. Add scopes `pendingOrConfirmed()` and `forDateRange()`.
4. Create `BookingFactory` with states `confirmed()`, `blocked()`, `cancelled()`, and `walkIn()`; create `BookingSeeder` that generates a realistic mix of bookings across sports and dates.

**Acceptance criteria:**
- A booking with multiple slots persists as one `bookings` row plus N `booking_slots` rows.
- Deleting a booking cascades its slots.
- The schema supports a single-query availability lookup per sport/date (no per-slot queries).

**Verify:** `php artisan migrate:fresh --seed`; `php artisan test --compact --filter=Booking`; `vendor/bin/phpstan analyse`.

**Tests to write:** `booking_factory_creates_slots`, `booking_deletion_cascades_slots`, `booking_scope_returns_only_pending_and_confirmed`.

---

### Step 1.4 — Create product and POS tables

**Status:** Complete (verified 2026-12-04 via `vendor/bin/pint --dirty --format agent`, `php artisan migrate:fresh --seed`, `php artisan test --compact --filter=Pos`, `php artisan test --compact`, `vendor/bin/phpstan analyse --memory-limit=1G`). Added `products`, `pos_sales`, and `pos_sale_items` with snapshot line items; `product_id` uses `nullOnDelete` so historical sales survive product deletion, `sale_id` uses `cascadeOnDelete` for clean reversal, and `staff_user_id` uses `nullOnDelete` to preserve history. `ProductSeeder` owns the six reference products; Step 1.5's `ReferenceDataSeeder` must use `firstOrCreate`/`updateOrCreate` to avoid the unique-name conflict. Added a fourth test, `deleting_sale_removes_its_items`, to cover the reversal acceptance criterion.

**Goal:** Model the catalogue, sales, and historical line items.

**Traces to:** FR-18, FR-19, FR-20, SRS §5.3, §5.4, BR-08.

**Depends on:** Step 1.2.

**Files:** Create migrations for `products`, `pos_sales`, `pos_sale_items`; create `app/Models/Product.php`, `app/Models/PosSale.php`, `app/Models/PosSaleItem.php`, factories `ProductFactory.php`, `PosSaleFactory.php`, and seeders `ProductSeeder.php`, `PosSaleSeeder.php`.

**Do:**
1. `products`: `name` (string), `category` (string), `price` (decimal 10,2), `active` (boolean, default true), timestamps. Add a unique index on `name` to prevent duplicate catalogue entries.
2. `pos_sales`: `staff_user_id` (foreign key to users), `customer_name` (string, nullable), `payment_method` (string), `total` (decimal 10,2), timestamps. Index `created_at` and `staff_user_id`.
3. `pos_sale_items`: `sale_id` (foreign key, cascade delete), `product_id` (nullable foreign key — set null on delete so historical sales survive product deletion), `product_name` (string snapshot), `unit_price` (decimal snapshot), `quantity` (unsigned integer), timestamps.
4. Define relationships: `PosSale::items()` hasMany, `PosSale::staff()` belongsTo, `PosSaleItem::sale()` belongsTo, `PosSaleItem::product()` belongsTo.
5. Create factories with sensible defaults and seeders that produce the six reference products and a handful of historical sales.

**Acceptance criteria:**
- Deleting a product does not delete or corrupt historical sale items (snapshots remain intact).
- Reversing a sale (Step 6.3) removes the sale and its items cleanly.

**Verify:** `php artisan migrate:fresh --seed`; `php artisan test --compact --filter=Pos`; `vendor/bin/phpstan analyse`.

**Tests to write:** `product_factory_creates_active_product`, `pos_sale_factory_creates_items_with_snapshots`, `deleting_product_preserves_sale_item_snapshots`.

---

### Step 1.5 — Create settings table and seed reference data

**Status:** Complete (verified 2026-12-04 via `vendor/bin/pint --dirty --format agent`, `php artisan migrate:fresh --seed`, `php artisan test --compact`, `vendor/bin/phpstan analyse --memory-limit=1G`). Added `settings` with a string primary key and JSON-encoded `value`; `Setting::get()`/`Setting::set()` use native `json_encode`/`json_decode` so scalar rates and array court lists both round-trip. `ReferenceDataSeeder` seeds the four settings keys and the six reference products via `updateOrCreate`, and now replaces `ProductSeeder` in the default chain. `Sport::closedCourtsSettingKey()` mirrors `rateSettingKey()`; the singular `rate.*` convention is retained (reconcile Step 5.4's plural `rates.*` when that step is implemented). The 16 hourly slots live in the new `BookingSlotTime` enum; courts remain in `Sport::courts()` — both are code constants, not DB rows.

**Goal:** Store admin-configurable rates and court closures, plus fixed reference data.

**Traces to:** FR-16, SRS §5.5, BR-01, BR-03, BR-05, BR-07, §9.

**Depends on:** Step 1.2.

**Files:** Create migration `create_settings_table`; create `app/Models/Setting.php`; create `database/seeders/ReferenceDataSeeder.php`; modify `database/seeders/DatabaseSeeder.php`.

**Do:**
1. `settings` table: `key` (string, primary key), `value` (JSON/text), timestamps. Use keys such as `rate.badminton`, `rate.pickleball`, `closed_courts.badminton`, `closed_courts.pickleball`.
2. Create a `Setting` model with `get(string $key, mixed $default = null): mixed` and `set(string $key, mixed $value): void` helpers, casting `value` to array/JSON as appropriate.
3. In `ReferenceDataSeeder`, seed:
   - Default rates: Badminton ₱170, Pickleball ₱180.
   - Empty closed-court lists for both sports.
   - Reference data constants for courts (Badminton: `Court 01`–`Court 04`; Pickleball: `Court 01`–`Court 02`) and 16 hourly slots from `08:00` to `23:00`.
   - The six reference products from Step 1.4: Bottled water ₱35 (Drinks), Sports towel ₱180 (Accessories), Replacement grip ₱120 (Accessories), Pickleball paddle rent ₱150 (Rentals), Badminton racket rent ₱150 (Rentals), Shuttlecock tube ₱280 (Equipment).
4. Register all seeders in `DatabaseSeeder` in dependency order: reference data → users → bookings → sales.

**Acceptance criteria:**
- A fresh `migrate:fresh --seed` produces a database with correct rates, courts, slots, and six products.
- Rates and closed courts are readable and writable through the `Setting` model.

**Verify:** `php artisan migrate:fresh --seed`; `php artisan test --compact`; `vendor/bin/phpstan analyse`.

**Tests to write:** `setting_get_returns_default_for_missing_key`, `reference_seeder_creates_six_products`, `reference_seeder_sets_default_rates`.

---

## 4. Phase 2 — Authentication & accounts

*Depends on Phase 1. Delivers all account and access-control requirements before any feature UI is built.*

### Step 2.1 — Registration, login, and logout

**Status:** Complete (verified 2026-12-04 via `php artisan test --compact --filter=Auth`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run check`, `npm run types:check`, `npm run build`). Added session-based registration, login, and logout with normalised usernames, hashed passwords, generic authentication errors, and a per-username/IP login limiter. `lang/en/auth.php` supplies the `auth.failed` and `auth.throttle` messages. Minimal placeholder pages (`auth/Login`, `auth/Register`, `bookings/Create`) and a placeholder `bookings.create` route were added so redirects resolve; Step 3.2 and Step 4.3 replace them with the designed UI.

**Goal:** Provide session-based username/password authentication.

**Traces to:** FR-01, FR-02, BR-12, NFR §7.3.

**Depends on:** Step 1.1.

**Files:** Create `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Requests/Auth/RegisterRequest.php`, `app/Http/Requests/Auth/LoginRequest.php`; modify `routes/web.php`, `config/session.php`.

**Do:**
1. `RegisterRequest`: `username` required, string, max 255, unique on the users table after normalisation; `password` required, confirmed, min 8. Normalise `username` with `trim` + `mb_strtolower` in a `prepareForValidation()` hook before the unique rule runs.
2. `RegisteredUserController::store()`: create the user with a hashed password (`Hash::make`), log them in with `Auth::login()`, regenerate the session ID, and redirect to the member portal (`route('bookings.create')`).
3. `LoginRequest`: `username` and `password` required. In `authenticate()`, normalise the username and use `Auth::attempt()`; on failure, throw `ValidationException::withMessages(['username' => __('auth.failed')])` so the error is generic and non-enumerating. Include a throttling attempt limiter.
4. `AuthenticatedSessionController`: `store()` logs in and redirects; `destroy()` logs out, invalidates the session, regenerates the CSRF token, and redirects to the login page.
5. In `config/session.php`, set `'lifetime' => 1440` (24 hours) and `'expire_on_close' => false`.
6. Register named routes: `register.show`, `register.store`, `login.show`, `login.store`, `logout`. Use Wayfinder-generated helpers in the frontend later.

**Acceptance criteria:**
- Duplicate usernames (including case and whitespace variants) produce a clear validation error.
- Invalid credentials produce the same generic error for unknown username and wrong password.
- A successful login restores the session on page reload; logout ends it.
- Passwords are stored only as hashes.

**Verify:** `php artisan test --compact --filter=Auth`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `registration_requires_username_and_confirmed_password`, `registration_normalises_and_rejects_duplicate_username`, `registration_hashes_password_and_logs_in`, `login_returns_generic_error_for_invalid_credentials`, `login_restores_session`, `logout_ends_session`.

---

### Step 2.2 — Password change

**Status:** Complete (verified 2026-12-04 via `php artisan test --compact --filter=Password`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `php artisan route:list --name=profile.password.update -v`). Added a `ChangePasswordRequest` with `current_password` and confirmed `min:8` password validation, a `PasswordController::update()` that hashes and saves the new password, regenerates the CSRF token, and flashes `password.updated` without ending the session, and a named `profile.password.update` PUT route behind `auth`. The flash is backend-only for now; rendering the notification in React is deferred to Phase 3/6 as planned.

**Goal:** Let a logged-in user change their password without losing their session.

**Traces to:** FR-04.

**Depends on:** Step 2.1.

**Files:** Create `app/Http/Requests/Profile/ChangePasswordRequest.php`, `app/Http/Controllers/Profile/PasswordController.php`; modify `routes/web.php`.

**Do:**
1. `ChangePasswordRequest`: `current_password` required and validated with the `current_password` rule; `password` required, confirmed, min 8.
2. `PasswordController::update()`: hash and save the new password, call `$request->session()->regenerateToken()`, and redirect back with a `password.updated` flash message. Do not log the user out.
3. Add a named route `profile.password.update` behind `auth` middleware.

**Acceptance criteria:**
- A wrong current password is rejected.
- A successful change keeps the session valid and shows a notification.

**Verify:** `php artisan test --compact --filter=Password`; `vendor/bin/pint --dirty --format agent`.

**Tests to write:** `password_change_rejects_wrong_current_password`, `password_change_requires_confirmation_and_min_length`, `password_change_keeps_session_valid`.

---

### Step 2.3 — Profile view and update, including avatar upload

**Status:** Complete (verified 2026-12-04 via `php artisan test --compact --filter=Profile`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run check`, `npm run types:check`, `npm run build`, and route-list checks). Added `UpdateProfileRequest` with name/email/avatar validation, `ProfileController` with `show`, `update`, and an authorised `avatar` streaming action, and named `profile.show`, `profile.update`, and `media.avatar` routes behind `auth`. Avatars are stored on the `local` disk under `storage/app/private/avatars/`; `local.serve` is now `false` so the only access path is `media.avatar` (owner or staff/admin). `HandleInertiaRequests::share()` now exposes explicit `auth.user` fields including `avatar_url`. A minimal `profile/Show` placeholder page was added and the Vite manifest rebuilt so the Inertia statistics test renders; the designed UI remains Step 7.2. Also fixed the app's guest redirect target (`login.show`) in `bootstrap/app.php`, which previously caused a 500 on unauthenticated access to any `auth` route.

**Goal:** Let users view their profile facts and edit name, email, and avatar.

**Traces to:** FR-05, SRS §5.1, §5.6, NFR §7.3.

**Depends on:** Step 2.1.

**Files:** Create `app/Http/Controllers/Profile/ProfileController.php`, `app/Http/Requests/Profile/UpdateProfileRequest.php`; modify `routes/web.php`, `config/filesystems.php`, `app/Http/Middleware/HandleInertiaRequests.php`.

**Do:**
1. `UpdateProfileRequest`: `full_name` required, string, max 100; `email` nullable, email, max 255, unique on users ignoring the current user; `avatar` nullable, `file`, `mimes:jpg,jpeg,png`, `max:2048` (2 MB).
2. `ProfileController::update()`: save text fields; if an avatar is present, store it with `Storage::disk('local')->putFile('avatars', $file)` and save the returned path. Delete the previous avatar when replaced. Never store uploads under `public/`.
3. `ProfileController::show()`: return an Inertia page with the user, booking statistics (total, confirmed, total spend from confirmed bookings using aggregate queries), and the three most recent bookings.
4. Add an authorised route `media.avatar` that streams the avatar from the local disk only for the owning user or staff/admin, using `Storage::response()` with a validated path.
5. Extend `HandleInertiaRequests::share()` to expose `auth.user.role`, `auth.user.notifications_enabled`, and `auth.user.avatar_url` alongside the existing `auth.user`.

**Acceptance criteria:**
- Name longer than 100 characters, invalid email, duplicate email, non-JPG/PNG avatar, and avatar over 2 MB are each rejected with a clear message.
- Avatars are stored outside the public web root and served only through the authorised route.
- Profile statistics use aggregate queries, not full-table loads.

**Verify:** `php artisan test --compact --filter=Profile`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `profile_update_validates_name_email_and_avatar`, `profile_update_rejects_oversized_avatar`, `profile_update_rejects_invalid_avatar_type`, `avatar_route_denies_other_users`, `profile_shows_booking_statistics`.

---

### Step 2.4 — Role-based access control

**Status:** Complete (verified 2026-12-04 via `php artisan test --compact --filter=Authorisation`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run build`, `npm run check`, `npm run types:check`, `php artisan route:list -v`). Added `EnsureStaff`/`EnsureAdmin` middleware with `staff`/`admin` aliases, four policies registered in `AppServiceProvider`, and `UserPolicy::viewAvatar` replacing the inline avatar check. Routes are grouped by `auth`, `auth+staff`, and `auth+admin`; minimal `/staff` and `/admin` placeholder pages exercise the middleware over HTTP. Policy guard rails (cancellation, role changes, product/POS/admin abilities) are asserted directly via `Gate` in `tests/Feature/AuthorisationTest.php` until their endpoints arrive in Steps 4.x/5.x.

**Goal:** Enforce member/staff/admin boundaries on the server for every protected action.

**Traces to:** FR-06, FR-17, BR-15, SRS §3, NFR §7.3.

**Depends on:** Step 2.1.

**Files:** Create `app/Http/Middleware/EnsureStaff.php`, `app/Http/Middleware/EnsureAdmin.php`, `app/Policies/BookingPolicy.php`, `app/Policies/ProductPolicy.php`, `app/Policies/PosSalePolicy.php`, `app/Policies/UserPolicy.php`; modify `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`.

**Do:**
1. Create `EnsureStaff` and `EnsureAdmin` middleware that check `$request->user()?->role` against the enum and abort with 403 (or redirect with a flash message for Inertia visits). Register aliases in `bootstrap/app.php`.
2. Define policies:
   - `BookingPolicy`: `viewAny`, `view`, `updateStatus`, `createWalkIn` → staff or admin; `cancel` → owner with `Pending`/`Confirmed` status and slot not yet started, or staff/admin at any time.
   - `ProductPolicy`: `manage` → admin only.
   - `PosSalePolicy`: `create`, `viewAny` → staff or admin; `reverse` → admin only.
   - `UserPolicy`: `changeRole` → admin only, with a guard rail preventing an admin from removing their own last admin account.
3. Register policies in `AppServiceProvider` (or rely on Laravel's auto-discovery with conventional model names).
4. Apply `auth` middleware to all portal routes and `EnsureStaff`/`EnsureAdmin` to the relevant route groups.

**Acceptance criteria:**
- Unauthenticated users cannot access any portal page other than login/registration.
- Members receive a clear "Staff access required" state for staff pages.
- Staff cannot call admin-only endpoints directly (403), including product management, rate changes, court closures, sale reversal, and role assignment.
- An admin cannot demote the last remaining admin account.

**Verify:** `php artisan test --compact --filter=Authorisation`; `vendor/bin/phpstan analyse`.

**Tests to write:** `member_cannot_access_staff_pages`, `staff_cannot_access_admin_endpoints`, `guest_is_redirected_to_login`, `admin_cannot_demote_last_admin`, `member_cannot_cancel_others_booking`.

---

### Step 2.5 — Google sign-in (dependency approval gate)

**Status:** Complete (verified 2026-12-04 via `php artisan test --compact --filter=Google`, `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run check`, `npm run types:check`, `npm run build`). Added `laravel/socialite` v5.33 with `google` service config and `GOOGLE_*` env placeholders. `GoogleAuthController` verifies Google's email claim, links existing users by verified email, creates new users with a unique derived username and null password, and imports avatars under the same JPG/PNG + 2 MB rules as manual uploads; all failures are logged and redirected with a readable message. Added `google.redirect` / `google.callback` routes and inline Google buttons on both auth screens (extracted into the shared `GoogleButton` component in Step 3.2). A migration makes `users.password` nullable and `email_verified_at` fillable. Six Pest tests cover the flow.

**Goal:** Add "Continue with Google" to login and registration screens.

**Traces to:** FR-03, SRS §5.1, §5.6.

**Depends on:** Step 2.1. **Requires explicit approval to add `laravel/socialite` before starting** — the package is not currently installed and `AGENTS.md` forbids dependency changes without approval.

**Files:** `composer.json` (dependency change), `config/services.php`, `app/Http/Controllers/Auth/GoogleAuthController.php`, `routes/web.php`, `resources/js/types/auth.ts` (no shape change expected).

**Do:**
1. **Stop and obtain approval** to require `laravel/socialite` via Composer. Do not proceed without it.
2. Once approved, install Socialite and add a `google` entry to `config/services.php` reading `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` from the environment.
3. `GoogleAuthController::redirect()` returns Socialite's redirect; `callback()`:
   - If credentials are unconfigured, redirect to login with a clear, non-breaking message.
   - Look up a user by verified email; if found, link/update their avatar and log them in.
   - If not found, derive a unique username from `given_name` (trim, lowercase, append a numeric suffix on collision), create the user with a null password hash, import name/email/avatar subject to the same JPG/PNG and 2 MB constraints as Step 2.3, and log them in.
4. Add named routes `google.redirect` and `google.callback`.
5. Ensure failures (missing config, invalid state, revoked token) never produce a 500 — log and redirect with a message.

**Acceptance criteria:**
- The Google option is present on both auth screens and fails gracefully when unconfigured.
- First-time Google users get a unique derived username; returning users are linked by verified email.
- Imported avatars respect the same constraints as manual uploads.

**Verify:** `php artisan test --compact --filter=Google`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `google_callback_creates_user_with_unique_username`, `google_callback_links_existing_user_by_email`, `google_redirect_fails_gracefully_when_unconfigured`, `google_callback_rejects_unverified_email`.

---

## 5. Phase 3 — Shared UI shell & reusable components

*Depends on Phase 2. Builds the visual shell and component library used by every screen. Parallel-safe with later backend phases once auth is complete.*

### Step 3.1 — Application shell

**Status:** Complete (verified 2026-12-06 via `php artisan wayfinder:generate --with-form --no-interaction`, `vendor/bin/pint --dirty --format agent`, `npm run check`, `npm run types:check`, `npm run build`). Created `AppShell`, `Sidebar`, `Topbar`, and `MobileDrawer` in `resources/js/components/` and applied `AppShell` as a persistent layout to the four authenticated placeholder pages (`bookings/Create`, `profile/Show`, `staff/Dashboard`, `admin/Dashboard`). Added a temporary `bookingsCount` shared prop (default 0) in `HandleInertiaRequests` and typed it in `global.d.ts`; removed the stale `sidebarOpen` declaration. Staff/admin navigation is gated by `auth.user.role`; My Bookings and Point of Sale render as disabled placeholders until their routes arrive in Steps 4.4 and Phase 6. `welcome.tsx` is retained as the guest landing page for the `home` route. The styled restricted state remains Step 3.3's scope; server-side middleware already returns 403 for direct URL access.

**Goal:** Deliver the fixed sidebar, topbar, content area, footer, and mobile drawer.

**Traces to:** FR-06, SRS §8.2, NFR §7.1.

**Depends on:** Step 2.4.

**Files:** Create `resources/js/components/AppShell.tsx`, `resources/js/components/Sidebar.tsx`, `resources/js/components/Topbar.tsx`, `resources/js/components/MobileDrawer.tsx`; modify `resources/js/pages/welcome.tsx` (replace with the first real page or remove after Step 3.2), `resources/js/types/global.d.ts`.

**Do:**
1. `AppShell` wraps all authenticated pages: fixed 254px sidebar on desktop, 76px topbar, centered `max-w-content` main area, and a minimal `© 2026 MZ Racquet Zone` footer.
2. `Sidebar` shows the brand logo (`/images/mz-logo.jpg`), navigation items (Book a Court, My Bookings with a count badge, Admin Dashboard, Point of Sale, Profile, Log out), and an account section. Hide staff/admin items for members using `auth.user.role`.
3. `MobileDrawer`: at ≤650px, hide the sidebar, show a fixed mobile header with a hamburger toggle, an off-canvas drawer with overlay, Escape-to-close, and body scroll lock.
4. `Topbar` shows the breadcrumb/page title and user avatar (falling back to initials).
5. Use Wayfinder helpers from `@/routes/` and `@/actions/` for every link and form action. Regenerate helpers after adding controllers in Phase 2.

**Acceptance criteria:**
- Layout matches the reference at desktop, 900px, 650px, and 480px breakpoints.
- Members never see staff/admin navigation items; direct URL access shows the restricted state from Step 3.3.
- The mobile drawer opens, closes via overlay and Escape, and locks body scroll while open.
- No hard-coded URLs exist in components.

**Verify:** `npm run check`, `npm run types:check`, `npm run build`; manual review at 1250/900/650/480px.

**Tests to write:** None (frontend behaviour verified manually and via type/lint checks).

---

### Step 3.2 — Authentication screens

**Status:** Complete (verified 2026-12-06 via `npm run check`, `npm run types:check`, `npm run build`). Created `AuthCard` and `GoogleButton` in `resources/js/components/auth/` and refactored both auth pages to compose them. `AuthCard` supplies the centred ~430px card on the green-tinted background, logo, `MEMBER PORTAL` eyebrow, heading, description, general error box (auto-derived from non-field errors such as `errors.google`), Google button, "or" divider, and reduced padding at ≤480px; the pages retain `useForm` state, labelled inputs, inline field errors (now with `aria-invalid`/`aria-describedby`), submit buttons, and switch links. `GoogleButton` recreates the Google mark inline, links to the `google.redirect` Wayfinder route, and includes an optional `available` prop (default `true`) that renders a disabled button with a "coming soon" note when Google auth is unavailable. All copy uses "MZ Racquet Zone"; no "MatchPoint" wording remains in `resources/js`.

**Goal:** Build the login and sign-up cards.

**Traces to:** FR-01, FR-02, FR-03, SRS §8.3.

**Depends on:** Steps 2.1, 3.1. (Google button wiring depends on Step 2.5.)

**Files:** Create `resources/js/pages/auth/Login.tsx`, `resources/js/pages/auth/Register.tsx`, `resources/js/components/auth/AuthCard.tsx`, `resources/js/components/auth/GoogleButton.tsx`.

**Do:**
1. `AuthCard`: centered ~430px white card on a green-tinted background; logo, eyebrow label, heading, Google button, "or" divider, labelled inputs, primary button, error box, and a switch link. Reduce padding at ≤480px.
2. `Login` and `Register` use Inertia `useForm` with Wayfinder `.form()` helpers from `@/actions/Auth/...` and `@/routes/...`. Show field-level and general errors from server validation.
3. `GoogleButton` recreates the Google mark inline (no reference SVG copied) and links to the `google.redirect` Wayfinder route. If Step 2.5 is not complete, render the button disabled with a "coming soon" note rather than a broken link.
4. Standardise all copy on "MZ Racquet Zone" (SRS Q1) — remove any "MatchPoint" wording.

**Acceptance criteria:**
- Both screens are usable at all breakpoints with visible labels and clear validation messages.
- Successful auth redirects into the portal; errors are displayed without page reload.
- No "MatchPoint" copy remains.

**Verify:** `npm run check`, `npm run types:check`, `npm run build`; manual auth walkthrough.

**Tests to write:** None (backend auth is covered in Phase 2).

---

### Step 3.3 — Shared UI primitives and restricted state

**Status:** Complete (verified 2026-12-06 via `npm run check`, `npm run types:check`, `npm run build`). Created all ten primitives in `resources/js/components/ui/` plus a shared inline-SVG `icons.tsx` helper: `StatusBadge` (text + colour for all four statuses), `StatCard` (eyebrow, Space Grotesk value, optional context), `EmptyState` and `RestrictedState` (centred cards; the latter defaults to "Staff access required"), `Modal` (portal, Escape, overlay click, focus trap with focus restore, `useId`-linked title), `ToggleSwitch`, `CopyButton` (transient "Copied" with clipboard fallback and `aria-live`), `QuantityStepper`, `ProgressDots`, and `ReceiptViewer` (inline images, PDF iframe, link fallback). Added a global `:focus-visible` outline in `app.css`, refactored `profile/Show.tsx` to consume `StatCard`, `EmptyState`, and `StatusBadge` instead of duplicating their markup, and removed the `ui/*` lint/fmt ignores from `vite.config.ts` so the new files are covered by `npm run check`. `RestrictedState` is component-only; server middleware already returns 403 for direct staff/admin access. No new dependencies or tests (per step scope).

**Goal:** Build reusable components that prevent duplicated markup across screens.

**Traces to:** SRS §8.1, §8.3, NFR §7.1, §7.4.

**Depends on:** Step 3.1.

**Files:** Create `resources/js/components/ui/` files: `StatusBadge.tsx`, `StatCard.tsx`, `EmptyState.tsx`, `Modal.tsx`, `ToggleSwitch.tsx`, `CopyButton.tsx`, `QuantityStepper.tsx`, `ProgressDots.tsx`, `RestrictedState.tsx`, `ReceiptViewer.tsx`.

**Do:**
1. `StatusBadge` maps `BookingStatus` to text and colour, always including a text label (not colour alone).
2. `StatCard` shows an eyebrow label, large Space Grotesk number, and optional trend/context.
3. `EmptyState` and `RestrictedState` render a centered card with explanatory copy and an optional call to action; `RestrictedState` shows "Staff access required" for members.
4. `Modal` supports Escape-to-close, overlay click, focus trap, and an accessible title.
5. `ToggleSwitch`, `CopyButton` (with transient "Copied" feedback), `QuantityStepper`, and `ProgressDots` implement the interactions described in SRS §8.3.
6. `ReceiptViewer` displays images inline and PDFs in an iframe, used by My Bookings and the admin dashboard.

**Acceptance criteria:**
- All primitives are keyboard accessible with visible focus states.
- Status information is conveyed by text and colour.
- No screen duplicates a primitive's markup.

**Verify:** `npm run check`, `npm run types:check`; manual keyboard-navigation review.

**Tests to write:** None.

---

## 6. Phase 4 — Member booking flow

*Depends on Phases 1–3. Delivers the core member experience and the most business-critical rules.*

### Step 4.1 — Booking service and server-side rules

**Status:** Complete (verified 2026-12-06 via `php artisan test --compact --filter=Booking` — 19 tests, 103 assertions; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `php artisan route:list --name=bookings`). Implemented `BookingService` with transactional create/cancel/updateStatus, `StoreBookingRequest`/`CancelBookingRequest`, `BookingController` with all five actions, and five named routes. Decisions: receipts capped at 5 MB (`max:5120`) because the SRS does not specify a size limit; `today_or_future` implemented as `after_or_equal:today`; `BookingCreated` event + no-op `HandleBookingCreated` listener registered as the Step 7.1 notification seam, dispatched after commit with best-effort error reporting. `bookings.index` renders a placeholder page until Step 4.4.

**Goal:** Centralise all booking business logic in a tested service class.

**Traces to:** FR-07…FR-11, FR-13, BR-02…BR-07, BR-10, BR-11, NFR §7.2, §7.4.

**Depends on:** Steps 1.3, 1.5, 2.4.

**Files:** Create `app/Services/BookingService.php`, `app/Http/Requests/Booking/StoreBookingRequest.php`, `app/Http/Requests/Booking/CancelBookingRequest.php`, `app/Http/Controllers/BookingController.php`; modify `routes/web.php`.

**Do:**
1. `StoreBookingRequest`: `sport` required and in `Sport` values; `booking_date` required, `date`, `today_or_future`; `slots` required, array, min 1, each item with `court` (in the sport's court list) and `time` (in the 16-slot list); `receipt` required, `file`, `mimes:jpg,jpeg,png,pdf`, `max:2048` (adjust max if the SRS does not cap receipt size — use a sensible 5 MB default and document it).
2. `BookingService::create()`:
   - Wrap everything in `DB::transaction()`.
   - Re-normalise and de-duplicate slots; reject past dates (BR-02) and closed courts (BR-05).
   - Query existing `Pending`/`Confirmed` slots for the same sport/date/court/time with a lock (`lockForUpdate()`); reject with a conflict message if any overlap (BR-04, BR-06).
   - Compute `amount = current rate × slot count` from the `settings` table; ignore any client-supplied amount (BR-07).
   - Store the receipt on the `local` disk under `receipts/`, create the booking with status `Pending`, create the slot rows, and commit.
   - Dispatch the best-effort notification event (Step 7.1) after commit, never inside the transaction.
3. `BookingService::cancel(Booking $booking)`: authorise via `BookingPolicy`, allow only `Pending`/`Confirmed` bookings whose slot start is in the future, set status `Cancelled`, and keep the receipt for audit. Deleting or freeing slots happens naturally because `Cancelled` bookings do not block availability (BR-04, BR-11).
4. `BookingService::updateStatus(Booking $booking, BookingStatus $status, ?string $reason)`: used by Step 5.1; re-check availability when moving to `Pending` or `Confirmed` (BR-06), record `block_reason` when blocking, and reject conflicts atomically.
5. Add named routes: `bookings.create`, `bookings.store`, `bookings.index`, `bookings.cancel`, `bookings.receipt`.

**Acceptance criteria:**
- A conflicting submission is rejected with a clear message and creates no booking or slot rows.
- The amount always equals the current rate × slot count, regardless of client input.
- Cancelling frees slots immediately and retains the booking and receipt in history.
- Cancellation of another member's booking or a booking whose slot has started is rejected.
- Receipts are stored outside the public web root and served only via the authorised route.

**Verify:** `php artisan test --compact --filter=Booking`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `booking_creation_rejects_past_date`, `booking_creation_rejects_closed_court`, `booking_creation_computes_total_server_side`, `booking_creation_rejects_conflict_without_duplicate`, `booking_creation_requires_valid_receipt`, `booking_creation_starts_pending`, `member_can_cancel_own_pending_booking`, `cancellation_frees_slots`, `cancellation_rejects_started_slot`, `cancellation_rejects_others_booking`.

---

### Step 4.2 — Availability query

**Status:** Complete (verified 2026-12-06 via `php artisan test --compact --filter=Availability` — 7 tests, 227 assertions; `php artisan test --compact` — 65 tests, 582 assertions; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `php artisan route:list --name=availability`). Implemented `AvailabilityService::for()` with one joined `booking_slots`/`bookings` query for occupied cells, plus two settings reads for rate and closed courts. `AvailabilityController::show()` returns `{"cells": [...]}` as JSON from the auth-protected `availability.show` route; `{sport}` uses implicit enum binding and `date` is a validated query parameter. Decisions: `Closed` takes precedence over `Booked` for a closed court (BR-05); `Selected` is a client-only wizard state and is excluded from the server enum; `whereDate()` is used because the `date` column stores a midnight time component. Added `AvailabilityState` enum and `AvailabilityCell`/`AvailabilityState` TypeScript types for Step 4.3. The single-query test counts only SQL touching `booking_slots`, treating settings reads as config lookups rather than per-cell queries. Wizard UI remains out of scope (Step 4.3).

**Goal:** Return a sport/date availability grid in a single efficient query.

**Traces to:** FR-08, BR-04, NFR §7.2.

**Depends on:** Step 1.3.

**Files:** Create `app/Services/AvailabilityService.php`, `app/Http/Controllers/AvailabilityController.php`; modify `routes/web.php`.

**Do:**
1. `AvailabilityService::for(Sport $sport, CarbonImmutable $date)`: build the full grid of courts × 16 time slots, then run **one** query joining `bookings` and `booking_slots` filtered by sport, date, and status in (`Pending`, `Confirmed`). Map occupied cells to `Booked` and closed courts (from settings) to `Closed`.
2. Return a plain array shape (`court`, `time`, `state`, `rate`) suitable for Inertia props, with PHPDoc array-shape annotations.
3. Add a named route `availability.show` returning the grid as JSON or an Inertia prop for the wizard.

**Acceptance criteria:**
- The grid contains exactly courts × 16 cells for each sport.
- No N+1 queries: a single availability query regardless of cell count.
- Closed courts are marked `Closed` even with no bookings.

**Verify:** `php artisan test --compact --filter=Availability`; `vendor/bin/phpstan analyse`.

**Tests to write:** `availability_grid_has_all_courts_and_slots`, `availability_marks_pending_and_confirmed_as_booked`, `availability_ignores_blocked_and_cancelled`, `availability_marks_closed_courts`, `availability_uses_single_query`.

---

### Step 4.3 — Booking wizard UI

**Status:** Complete (verified 2026-12-06 via `npm run check`, `npm run types:check`, `npm run build`). Replaced the placeholder `bookings/Create` page with a three-step wizard: `Create.tsx` owns step/sport/date/slot state, renders `ProgressDots`, clears selected slots when sport or date changes, and fetches availability as JSON via Inertia v3 `useHttp` against the Wayfinder `availability.show` URL. Added `SportDateStep` (sport cards with photos/descriptions/live rates, native date input with `min`, live summary), `AvailabilityGrid` (sticky time × court table, four labelled cell states, legend, horizontal scrolling, running total), `PaymentStep` (QR, copyable payee details and amount, verification note, JPG/PNG/PDF dropzone, `useForm` + Wayfinder `store.form()` submission with only `sport`, `booking_date`, `slots`, `receipt`), and `BookingSummary` (sticky desktop card, fixed bottom sheet at ≤650px). Added `lib/booking.ts` for shared sport/time/currency metadata. Payee details use the reference values with a verify-before-launch note (SRS Q2). On a `slots` validation error the wizard returns to step 2, shows the conflict message, clears selections, and refreshes availability. No backend changes, new dependencies, or tests (per step scope).

**Goal:** Deliver the three-step reservation wizard.

**Traces to:** FR-07, FR-08, FR-09, SRS §8.3, NFR §7.1.

**Depends on:** Steps 3.3, 4.1, 4.2.

**Files:** Create `resources/js/pages/bookings/Create.tsx`, `resources/js/components/booking/SportDateStep.tsx`, `resources/js/components/booking/AvailabilityGrid.tsx`, `resources/js/components/booking/PaymentStep.tsx`, `resources/js/components/booking/BookingSummary.tsx`.

**Do:**
1. `Create.tsx` manages wizard state (step 1–3, selected sport/date/slots) and renders `ProgressDots`. Changing sport or date clears selected slots (FR-07).
2. `SportDateStep`: two sport cards with photo (`/images/badminton-court.jpg`, `/images/pickleball-court.jpg`), description, and current rate; a native date input with `min` set to today; a live summary card showing sport, date, rate, and available slot count.
3. `AvailabilityGrid`: time rows × court columns with sticky headers, colour-coded cells (`Available`, `Selected`, `Booked`, `Closed`), a legend, and horizontal scrolling on small screens. Booked/closed cells are disabled. The running total updates as `rate × selected slots`.
4. `PaymentStep`: QR image (`/images/gcash-qr-code.jpg`), copyable payee name/number/amount using `CopyButton`, the verification note, a dashed receipt dropzone (JPG/PNG/PDF), and the total summary. Submit via the Wayfinder `.form()` helper for `bookings.store`.
5. `BookingSummary`: sticky on desktop; becomes a fixed bottom sheet at ≤650px.
6. On conflict error from the server, return to Step 2 with a clear message and refresh availability.

**Acceptance criteria:**
- All three steps are usable at desktop, tablet, and mobile widths.
- Booked and closed cells cannot be selected; multiple slots update the total correctly.
- The client never sends an amount — only sport, date, slots, and receipt.
- A conflict response is shown clearly and does not create a duplicate booking.

**Verify:** `npm run check`, `npm run types:check`, `npm run build`; manual wizard walkthrough including a deliberate conflict.

**Tests to write:** None (backend rules covered in Step 4.1).

---

### Step 4.4 — My Bookings screen

**Status:** Complete (verified 2026-12-06 via `php artisan test --compact --filter=Booking` — 22 tests, 164 assertions; `vendor/bin/pint --dirty --format agent`; `npm run check`; `npm run types:check`; `npm run build`). Replaced the placeholder `bookings/Index` with a table-like list built from `BookingRow` (sport, date, courts, times, amount, `StatusBadge`, receipt action/pending label, conditional Cancel), an `EmptyState` with a Book a Court action, and accessible `Modal` dialogs for inline `ReceiptViewer` preview and cancel confirmation. Cancel uses the Wayfinder `cancel` helper and refreshes `bookings` plus the shared `bookingsCount` via `router.reload`. `HandleInertiaRequests::share()` now counts all of the authenticated user's bookings (guests: 0), and the Sidebar "My Bookings" link is enabled with an active state. `BookingController::index()`'s `can_cancel` flag now mirrors `BookingPolicy::cancel()` by excluding bookings whose first slot has already started. Added the three named Pest tests. No new dependencies or schema changes.

**Goal:** Let members review their reservations and cancel eligible ones.

**Traces to:** FR-10, FR-11, SRS §8.3.

**Depends on:** Steps 3.3, 4.1.

**Files:** Create `resources/js/pages/bookings/Index.tsx`, `resources/js/components/booking/BookingRow.tsx`; modify `app/Http/Controllers/BookingController.php`, `app/Http/Middleware/HandleInertiaRequests.php`.

**Do:**
1. `BookingController::index()` returns the authenticated user's bookings with slots, ordered by date descending, plus a count for the sidebar badge.
2. `Index.tsx` renders a table-like list with sport, court(s), date, time(s), amount, status badge, "View receipt" (or "Receipt pending"), and a Cancel action for eligible bookings. Show an empty state when there are no bookings.
3. Cancel uses the Wayfinder helper for `bookings.cancel` with a confirmation dialog; on success, refresh the list and the shared badge count.
4. Share the booking count via `HandleInertiaRequests::share()` so `Sidebar` can render the badge.

**Acceptance criteria:**
- Each entry shows all required fields and a status badge with text.
- Pending entries without a receipt are clearly indicated.
- Cancel is only offered for eligible bookings and updates the list immediately.
- The sidebar badge reflects the current booking count.

**Verify:** `npm run check`, `npm run types:check`; `php artisan test --compact --filter=Booking`; manual review.

**Tests to write:** `my_bookings_lists_only_own_bookings`, `my_bookings_shows_empty_state`, `booking_count_badge_matches_user_bookings`.

---

## 7. Phase 5 — Staff & admin portal

*Depends on Phases 1–4. Delivers reservation management, manual bookings, and schedule controls.*

### Step 5.1 — Reservation management

**Status:** Complete — 2026-12-06. Added `ReservationController` (SQL status filter, transition guard, conflict-to-validation conversion), `UpdateBookingStatusRequest`, two staff-guarded routes (`admin.bookings.index`, `admin.bookings.update`), a server-driven `ReservationsTable` with receipt/block modals, and 7 Pest tests. Verified: 7 Reservation tests / 57 assertions; full suite 75 tests / 700 assertions; Pint, PHPStan level 7, `npm run build`, `npm run check`, `npm run types:check` all pass.

**Goal:** Let staff review and action all reservations.

**Traces to:** FR-12, FR-13, BR-06, BR-11, SRS §8.3.

**Depends on:** Steps 2.4, 4.1.

**Files:** Create `app/Http/Controllers/Admin/ReservationController.php`, `app/Http/Requests/Admin/UpdateBookingStatusRequest.php`, `resources/js/pages/admin/Dashboard.tsx`, `resources/js/components/admin/ReservationsTable.tsx`; modify `routes/web.php`.

**Do:**
1. `ReservationController::index()` returns all bookings with user/customer, slots, amount, and status, with an optional `status` filter (`All`, `Pending`, `Confirmed`, `Blocked`, `Cancelled`) applied in SQL.
2. `UpdateBookingStatusRequest`: `status` required and in `BookingStatus` values; `reason` nullable string (used when blocking).
3. `ReservationController::update()` delegates to `BookingService::updateStatus()` (Step 4.1), enforcing allowed transitions: Pending → Confirmed/Blocked, any processed status → Pending, Pending/Confirmed → Cancelled. Re-check availability on Pending/Confirmed and reject conflicts.
4. `ReservationsTable` shows all required columns, a status filter control, action buttons, and a `ReceiptViewer` modal.
5. Add named routes `admin.bookings.index`, `admin.bookings.update` behind `EnsureStaff`.

**Acceptance criteria:**
- The table lists all bookings with member/customer, sport, court, date, time, amount, and status.
- Filtering by status works server-side.
- Conflicting transitions to Pending/Confirmed are rejected with a clear message and no status change.
- A reason can be recorded when blocking and is visible in the UI.

**Verify:** `php artisan test --compact --filter=Reservation`; `vendor/bin/pint --dirty --format agent`; `npm run types:check`.

**Tests to write:** `staff_can_confirm_pending_booking`, `staff_can_block_pending_booking_with_reason`, `staff_can_reset_booking_to_pending`, `status_change_to_confirmed_rejects_conflict`, `reservations_filter_by_status`, `member_cannot_access_reservations`.

---

### Step 5.2 — Dashboard statistics

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Dashboard`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run types:check`, `npm run check`, `npm run build`). `ReservationController::index()` now returns a `statistics` prop computed with four SQL aggregates (`count`, `count where Pending`, `sum(amount) where Confirmed`, `sum(total)` on `pos_sales`); no full-table loads are used for the figures. `GET /admin` was converted from a bare `Route::inertia` to the same controller action so both dashboard URLs render identical, fully-populated data while retaining the admin-only middleware. The POS figure is sent to all dashboard viewers — members are excluded by the `staff`/`admin` route middleware. Reversal is a hard delete (Step 6.3), so all remaining `pos_sales` rows are non-reversed; no filter is needed. Four `StatCard`s render above the reservations table. Added `tests/Feature/DashboardTest.php` with the three named tests. Note: the full suite has one unrelated, pre-existing time-dependent failure in `cancellation_rejects_started_slot` (hardcoded `08:00` slot is no longer in the future after 08:00 local time).

**Goal:** Show four headline figures using aggregate queries.

**Traces to:** FR-12, NFR §7.2, SRS §8.3.

**Depends on:** Step 5.1.

**Files:** Modify `app/Http/Controllers/Admin/ReservationController.php` (or create `app/Http/Controllers/Admin/DashboardController.php`), `resources/js/pages/admin/Dashboard.tsx`.

**Do:**
1. Compute with aggregate SQL: total bookings (`count`), awaiting confirmation (`count where status=Pending`), confirmed revenue (`sum(amount) where status=Confirmed`), and total POS sales (`sum(total) on non-reversed sales`).
2. Return the figures as Inertia props; hide the POS sales figure from non-staff roles (already enforced by route middleware).
3. Render four `StatCard` components at the top of the dashboard.

**Acceptance criteria:**
- Figures reflect current data immediately after any booking or sale change.
- No full-table loads are used to compute the figures.

**Verify:** `php artisan test --compact --filter=Dashboard`; `vendor/bin/phpstan analyse`.

**Tests to write:** `dashboard_statistics_use_aggregates`, `dashboard_shows_correct_booking_and_sales_totals`, `dashboard_hidden_from_members`.

---

### Step 5.3 — Manual walk-in booking

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=WalkIn` — 6 tests / 33 assertions; full suite 84 tests / 785 assertions; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `npm run check`; `npm run build`). Added `BookingService::createWalkIn()` sharing the member booking conflict/closed-court/rate checks, `StoreWalkInBookingRequest`, `ReservationController::walkIn()` behind `EnsureStaff` + `BookingPolicy::createWalkIn`, the `admin.bookings.walk-in` route, and a modal-hosted `WalkInBookingForm` on the admin dashboard. The form's 16 slots come from a server-provided `slot_times` Inertia prop sourced from `BookingSlotTime::times()`. Walk-ins are Confirmed with no receipt and an amount of current rate × one slot.

**Goal:** Let staff record in-person bookings directly as Confirmed.

**Traces to:** FR-14, BR-05, BR-06, BR-10, SRS §8.3 (and the reference limitation noted in SRS Q/A).

**Depends on:** Steps 4.1, 5.1.

**Files:** Create `app/Http/Requests/Admin/StoreWalkInBookingRequest.php`; modify `app/Http/Controllers/Admin/ReservationController.php`, `resources/js/pages/admin/Dashboard.tsx`, `resources/js/components/admin/WalkInBookingForm.tsx`; modify `routes/web.php`.

**Do:**
1. `StoreWalkInBookingRequest`: `customer_name` required; `sport`, `court`, `date`, `time` required and validated against reference data; no receipt field.
2. Reuse `BookingService::create()` with a `confirmed` flag and no receipt, or add a dedicated `createWalkIn()` method that shares the same conflict/closed-court checks and server-computed amount.
3. The form offers the **full 16 hourly slots** (08:00–23:00), not the reference's four-slot subset.
4. Add named route `admin.bookings.walk-in` behind `EnsureStaff`.

**Acceptance criteria:**
- Walk-in bookings are created as `Confirmed` with no receipt.
- The amount equals the current rate × one slot.
- Conflict and closed-court rules apply identically to member bookings.
- All 16 time slots are selectable.

**Verify:** `php artisan test --compact --filter=WalkIn`; `vendor/bin/pint --dirty --format agent`; `npm run types:check`.

**Tests to write:** `walk_in_booking_created_as_confirmed`, `walk_in_booking_uses_current_rate`, `walk_in_booking_rejects_conflict`, `walk_in_booking_rejects_closed_court`, `walk_in_form_offers_all_sixteen_slots`.

---

### Step 5.4 — Admin rate and court configuration

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Settings` — 5 tests / 35 assertions; full suite 89 tests / 820 assertions; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `npm run check`; `npm run build`). Added `UpdateSettingsRequest` (numeric non-negative rates, valid court names, `present` arrays so empty lists are accepted), `SettingsController::update()` writing all four settings inside `DB::transaction` and flashing `settings.updated`, and the `admin.settings.update` PATCH route behind `EnsureAdmin`. The plural `rates.*` request keys map to the existing singular `rate.*` setting keys via `Sport::rateSettingKey()`; services read settings on every call, so changes take effect immediately without cache invalidation. `ReservationController::index()` now supplies `rates` and `closed_courts` props to `admin/Dashboard`, where `ScheduleControls` renders rate inputs and per-court `ToggleSwitch`es for admins only (staff share the page via `/admin/bookings`). Five Pest tests cover rate updates (including new-booking amount), close/reopen with grid state, existing bookings unaffected, staff forbidden, and negative/invalid input rejection.

**Goal:** Let admins change rates and close/reopen courts with immediate effect.

**Traces to:** FR-16, BR-05, BR-07, SRS §5.5.

**Depends on:** Steps 1.5, 2.4.

**Files:** Create `app/Http/Controllers/Admin/SettingsController.php`, `app/Http/Requests/Admin/UpdateSettingsRequest.php`, `resources/js/components/admin/ScheduleControls.tsx`; modify `routes/web.php`, `resources/js/pages/admin/Dashboard.tsx`.

**Do:**
1. `UpdateSettingsRequest`: `rates.badminton` and `rates.pickleball` numeric, min 0; `closed_courts.badminton` and `closed_courts.pickleball` arrays of valid court names.
2. `SettingsController::update()` writes values via the `Setting` model inside a transaction and redirects back with a success message.
3. `ScheduleControls` shows rate inputs (save on blur or via a Save button) and per-court close/reopen toggles, visible only to admins.
4. Add named route `admin.settings.update` behind `EnsureAdmin`.

**Acceptance criteria:**
- Rate changes affect new bookings and the availability grid immediately.
- Closing a court prevents new bookings but does not alter existing bookings.
- Staff cannot reach the settings endpoint.

**Verify:** `php artisan test --compact --filter=Settings`; `vendor/bin/pint --dirty --format agent`; `npm run types:check`.

**Tests to write:** `admin_can_update_rates`, `admin_can_close_and_reopen_court`, `closed_court_does_not_affect_existing_bookings`, `staff_cannot_update_settings`, `negative_rate_is_rejected`.

---

### Step 5.5 — Role assignment endpoint

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Role` — 6 tests / 40 assertions; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; full suite 94 tests / 856 assertions). Added `UpdateUserRoleRequest` (required `role` validated with `Rule::enum(UserRole::class)`), `UserRoleController::update()` (authorises via `UserPolicy::changeRole`, surfaces denials as a `role` field error, persists the new role, redirects back with a flash message), and the named `admin.users.role` PATCH route behind `EnsureAdmin`. Five Pest tests in `UserRoleTest` cover promotion/demotion across all three roles, the last-admin guard rail (including self-demotion), staff/member/guest rejection, role changes taking effect on the next request, and invalid role input. The admin UI remains deferred to Step 7.3.

**Goal:** Provide the server-side capability for admins to change user roles.

**Traces to:** FR-17, BR-15, SRS §3.

**Depends on:** Step 2.4.

**Files:** Create `app/Http/Controllers/Admin/UserRoleController.php`, `app/Http/Requests/Admin/UpdateUserRoleRequest.php`; modify `routes/web.php`. (The admin UI is delivered in optional Step 7.3.)

**Do:**
1. `UpdateUserRoleRequest`: `role` required and in `UserRole` values.
2. `UserRoleController::update()` authorises via `UserPolicy::changeRole`, applies the last-admin guard rail, saves the new role, and redirects back.
3. Add named route `admin.users.role` behind `EnsureAdmin`.

**Acceptance criteria:**
- Admins can promote/demote users between Member, Staff, and Admin.
- The last admin cannot be demoted, including by themselves.
- Role changes take effect on the user's next request (role is read from the database, not the session).

**Verify:** `php artisan test --compact --filter=Role`; `vendor/bin/pint --dirty --format agent`.

**Tests to write:** `admin_can_change_user_role`, `admin_cannot_demote_last_admin`, `staff_cannot_change_user_role`, `role_change_takes_effect_next_request`.

---

## 8. Phase 6 — Point of Sale

*Depends on Phases 1–3. Parallel-safe with Phase 5. Delivers catalogue management, sales, history, and reversal.*

### Step 6.1 — Product catalogue management

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Product` — 9 tests passed; `vendor/bin/pint --dirty --format agent`; `npm run types:check`; `npm run build`). Added a staff-facing `pos.index` route rendering `pos/Index` with the full catalogue; all four `admin.products.*` mutations are admin-only via `EnsureAdmin` and `ProductPolicy::manage`. Hidden products remain in the catalogue for restoration.

**Goal:** Let admins add, edit, hide/show, and delete products.

**Traces to:** FR-18, SRS §5.3, BR-15.

**Depends on:** Steps 1.4, 2.4.

**Files:** Create `app/Http/Controllers/Admin/ProductController.php`, `app/Http/Requests/Admin/StoreProductRequest.php`, `app/Http/Requests/Admin/UpdateProductRequest.php`, `resources/js/pages/pos/Index.tsx`, `resources/js/components/pos/ProductManagement.tsx`; modify `routes/web.php`.

**Do:**
1. `StoreProductRequest` / `UpdateProductRequest`: `name` required, string, max 255, unique; `category` required, string, max 100; `price` required, numeric, min 0; `active` boolean.
2. `ProductController` implements `index`, `store`, `update`, `destroy`, and `toggleActive`, all authorised via `ProductPolicy::manage` (admin only).
3. `ProductManagement` renders an admin-only table with inline edit, Hide/Show, Delete, and an add-product form.
4. Add named routes `admin.products.*` behind `EnsureAdmin`.

**Acceptance criteria:**
- Prices are non-negative; names and categories are required.
- Hidden products remain in the catalogue but cannot be added to a sale.
- Staff cannot access any product-management endpoint.

**Verify:** `php artisan test --compact --filter=Product`; `vendor/bin/pint --dirty --format agent`; `npm run types:check`.

**Tests to write:** `admin_can_create_product`, `admin_can_edit_product`, `admin_can_hide_and_show_product`, `admin_can_delete_product`, `product_requires_non_negative_price`, `staff_cannot_manage_products`.

---

### Step 6.2 — Record a sale

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Sale` — 12 tests passed; full suite 108 tests passed; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `npm run check`; `npm run build`). Added `PosService::createSale()` with a transaction that loads active catalogue prices, computes the total server-side, and snapshots product names and prices. `StoreSaleRequest` accepts no client prices and rejects hidden products. `PosController` now owns `pos.index` (catalogue + minimal recent-sales list) and `pos.sales.store` behind `EnsureStaff` + `PosSalePolicy::create`. The POS page uses Wayfinder `.form()` submission, clears the cart, shows a total confirmation, and refreshes history. Full dated history and reversal remain in Step 6.3.

**Goal:** Let staff record in-club sales with server-authoritative totals.

**Traces to:** FR-19, BR-08, BR-15, SRS §5.4.

**Depends on:** Steps 1.4, 2.4, 6.1.

**Files:** Create `app/Services/PosService.php`, `app/Http/Controllers/PosController.php`, `app/Http/Requests/Pos/StoreSaleRequest.php`, `resources/js/components/pos/ProductGrid.tsx`, `resources/js/components/pos/Cart.tsx`; modify `routes/web.php`, `resources/js/pages/pos/Index.tsx`.

**Do:**
1. `StoreSaleRequest`: `customer_name` nullable; `payment_method` required and in `PaymentMethod` values; `items` required, array, min 1, each with `product_id` (exists in active products) and `quantity` (integer, min 1). **Do not accept any price from the client.**
2. `PosService::createSale()` inside a transaction: load each active product's current price, compute `total = Σ(price × quantity)`, snapshot `product_name` and `unit_price` onto each `pos_sale_items` row, create the sale with the authenticated staff user, and commit.
3. `ProductGrid` shows only active products; clicking adds them to the cart. `Cart` provides quantity steppers, payment method selection, and the total.
4. On completion, show a confirmation with the total, clear the cart, and refresh history. Submit via the Wayfinder `.form()` helper for `pos.sales.store`.
5. Add named route `pos.sales.store` behind `EnsureStaff`.

**Acceptance criteria:**
- At least one item is required; hidden products cannot be added.
- The total is computed from current catalogue prices; any client-supplied price is ignored.
- Sale items preserve name and price snapshots.
- The cart clears and the sale appears in history after completion.

**Verify:** `php artisan test --compact --filter=Sale`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`; `npm run types:check`.

**Tests to write:** `sale_requires_at_least_one_item`, `sale_computes_total_server_side`, `sale_ignores_client_supplied_prices`, `sale_snapshots_product_name_and_price`, `sale_rejects_hidden_product`, `sale_requires_valid_payment_method`, `member_cannot_create_sale`.

---

### Step 6.3 — Sales history and reversal

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Reversal` — 5 tests passed; full suite 113 tests passed; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `npm run check`; `npm run build`). `PosController::index()` now returns the full sales history with line items, staff member, item count, and a filtered aggregate total, optionally narrowed by a validated `date` query parameter via SQL `whereDate`. `PosController::destroy()` authorises `PosSalePolicy::reverse` (admin only) and hard-deletes the sale and its items inside a transaction behind the `pos.sales.destroy` route guarded by `EnsureAdmin`. The new `SalesHistory` component renders a dated table with a date filter, all required fields, and an admin-only Reverse action with confirmation; the POS page passes the aggregate and refreshes it after sales and reversals. Because reversal is a hard delete, the Step 5.2 dashboard `sum('total')` aggregate reflects reversals immediately.

**Goal:** Let staff review dated transactions and admins reverse them.

**Traces to:** FR-20, SRS §5.4, BR-15.

**Depends on:** Step 6.2.

**Files:** Modify `app/Http/Controllers/PosController.php`, `resources/js/pages/pos/Index.tsx`; create `resources/js/components/pos/SalesHistory.tsx`; modify `routes/web.php`.

**Do:**
1. `PosController::index()` returns sales with items and staff member, optionally filtered by a `date` query parameter applied in SQL. Include the aggregate total for the filtered set.
2. `PosController::destroy()` authorises via `PosSalePolicy::reverse` (admin only), deletes the sale and its items in a transaction, and redirects back.
3. `SalesHistory` renders a dated table with time, ID, customer, payment method, item count, total, and staff member, plus an admin-only Reverse action with confirmation.
4. Add named route `pos.sales.destroy` behind `EnsureAdmin`.

**Acceptance criteria:**
- History can be filtered by date and shows all required fields.
- Reversal is admin-only and removes the sale from history and totals immediately.
- Dashboard POS figures (Step 5.2) reflect reversals.

**Verify:** `php artisan test --compact --filter=Reversal`; `vendor/bin/pint --dirty --format agent`; `npm run types:check`.

**Tests to write:** `sales_history_filters_by_date`, `sales_history_shows_items_and_staff`, `admin_can_reverse_sale`, `staff_cannot_reverse_sale`, `reversal_updates_dashboard_totals`.

---

## 9. Phase 7 — Optional enhancements (Should priority)

*Clearly optional: v1 can ship without this phase. Delivers FR-15, FR-17 UI, and FR-21.*

### Step 7.1 — Booking notification preference and email

**Status:** Complete (verified 2026-12-07 via `php artisan test --compact --filter=Notification` — 4 tests passed; full suite 117 tests passed; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse --memory-limit=1G`; `npm run types:check`; `npm run check`; `npm run build`). Added `UpdateNotificationPreferenceRequest` (boolean toggle plus valid-email prerequisite), `ProfileController::updateNotifications()` behind the `profile.notifications.update` route, and a `NotificationToggle` component on the profile page for staff/admin users. `NewBookingNotification` renders member, sport, date, time, and amount; `NotifyStaffOfBooking` is auto-discovered as the sole `BookingCreated` listener, emails opted-in staff/admin users with valid addresses, and logs failures with `Log::warning()` without rethrowing. The existing post-commit dispatch in `BookingService` is unchanged.

**Goal:** Let staff opt in to best-effort new-booking emails.

**Traces to:** FR-15, FR-21, BR-14, NFR §7.5.

**Depends on:** Steps 2.3, 4.1.

**Files:** Create `app/Mail/NewBookingNotification.php`, `app/Events/BookingCreated.php`, `app/Listeners/NotifyStaffOfBooking.php`, `app/Http/Requests/Profile/UpdateNotificationPreferenceRequest.php`; modify `app/Http/Controllers/Profile/ProfileController.php`, `resources/js/pages/profile/Show.tsx`, `resources/js/components/profile/NotificationToggle.tsx`, `routes/web.php`.

**Do:**
1. Add a profile toggle for `notifications_enabled`, validated by `UpdateNotificationPreferenceRequest`, with UI copy explaining that a valid email is required.
2. Dispatch `BookingCreated` after the booking transaction commits (Step 4.1).
3. `NotifyStaffOfBooking` queries staff/admin users with `notifications_enabled = true` and a non-null, valid email, then sends `NewBookingNotification` containing member, sport, date, time, and amount.
4. Wrap sending in `try/catch`; log failures with `Log::warning()` and never rethrow. A failed email must not fail the booking.
5. Add named route `profile.notifications.update`.

**Acceptance criteria:**
- Each staff/admin user can toggle notifications independently.
- Opted-in users with valid emails receive a message identifying the booking details.
- A simulated mail failure leaves the booking successful and writes a log entry.

**Verify:** `php artisan test --compact --filter=Notification`; `vendor/bin/pint --dirty --format agent`; `vendor/bin/phpstan analyse`.

**Tests to write:** `staff_can_toggle_notification_preference`, `notification_requires_valid_email`, `notification_email_contains_booking_details`, `mail_failure_does_not_fail_booking_and_is_logged`.

---

### Step 7.2 — Profile screen

**Status:** Implemented (automated checks passed 2026-12-07; manual in-browser review pending).

**Goal:** Deliver the full profile page described in SRS §8.3.

**Traces to:** FR-05, SRS §8.3.

**Depends on:** Steps 2.3, 3.3.

**Files:** Create `resources/js/pages/profile/Show.tsx`, `resources/js/components/profile/ProfileCard.tsx`, `resources/js/components/profile/AccountDetails.tsx`, `resources/js/components/profile/PasswordChange.tsx`, `resources/js/components/profile/RecentBookings.tsx`; modify `app/Http/Controllers/Profile/ProfileController.php`.

**Do:**
1. `ProfileCard`: cover gradient, avatar (image or initials), name, email, role badge, account type/status, and member-since date.
2. Right column: three `StatCard`s (total bookings, confirmed bookings, total spend), `AccountDetails` edit form (name, email, avatar), `PasswordChange` form, and `RecentBookings` (three most recent with sport icon and status badge, plus "View all →").
3. Include `NotificationToggle` from Step 7.1 for staff/admin users.
4. Wire all forms to Wayfinder helpers from `@/actions/Profile/...`.

**Acceptance criteria:**
- All profile facts and statistics are displayed.
- Edit, password change, and notification forms validate and submit without page reload.
- Layout matches the reference at all breakpoints.

**Verify:** `npm run check`, `npm run types:check`, `npm run build`; manual review.

**Tests to write:** None (backend covered in Step 2.3 and 7.1).

---

### Step 7.3 — Role assignment UI

**Goal:** Expose the Step 5.5 endpoint in an admin screen.

**Traces to:** FR-17, SRS §3.

**Depends on:** Steps 5.5, 7.2.

**Files:** Create `resources/js/components/admin/UserRoleManagement.tsx`; modify `resources/js/pages/admin/Dashboard.tsx`.

**Do:**
1. Render an admin-only user list with a role selector per user, wired to the `admin.users.role` Wayfinder helper.
2. Show a confirmation dialog for role changes and surface the last-admin guard rail error clearly.
3. Hide the entire component from non-admin users.

**Acceptance criteria:**
- Admins can change roles from the UI; staff and members cannot see or use it.
- The last-admin guard rail is communicated clearly when triggered.

**Verify:** `npm run check`, `npm run types:check`; `php artisan test --compact --filter=Role`; manual admin review.

**Tests to write:** None new (endpoint covered in Step 5.5).

---

## 10. Phase 8 — Quality gates & launch checks

*Depends on all prior phases. Final verification before hand-off.*

### Step 8.1 — Static quality gates

**Goal:** Ensure the codebase passes all automated quality checks.

**Traces to:** NFR §7.4, SRS §12.2.

**Depends on:** Phases 0–7 as applicable.

**Files:** None (verification only).

**Do:**
1. Run `vendor/bin/pint --dirty --format agent` and fix any formatting.
2. Run `vendor/bin/phpstan analyse` and resolve all level-7 findings.
3. Run `npm run check` and `npm run check:fix` if needed.
4. Run `npm run types:check`.
5. Run `php artisan test --compact` (full suite).

**Acceptance criteria:**
- All commands exit successfully with no errors or warnings.
- No `@phpstan-ignore`, `any`, or suppressed diagnostics added solely to pass gates.

**Verify:** The commands listed above.

**Tests to write:** None.

---

### Step 8.2 — Manual visual and behavioural review

**Goal:** Confirm the rebuilt UI matches the reference and works at all breakpoints.

**Traces to:** G6, NFR §7.1, SRS §12.3.

**Depends on:** Step 8.1.

**Files:** None (manual review only).

**Do:**
1. Compare each screen against `ref/mz-booking/` for layout, colours, typography, and spacing: login/sign-up, booking steps 1–3, My Bookings, admin dashboard, POS, profile, and restricted/empty states.
2. Verify responsive behaviour at 1250px, 900px, 650px, and 480px, including the off-canvas sidebar and bottom-sheet summary.
3. Confirm the four media assets render correctly.
4. **Verify GCash payee details** (SRS Q2): the file named `gcash-qr-code.jpg` may depict an InstaPay QR. Confirm the correct payee name, number, and QR image before launch; do not assume GCash branding.
5. Walk through a complete member booking → staff confirmation → POS sale → reversal cycle.

**Acceptance criteria:**
- Every screen is visually consistent with the reference and the SRS design tokens.
- All breakpoints behave correctly; no horizontal overflow outside the availability grid.
- Payment details are confirmed accurate by the project owner.

**Verify:** Manual checklist signed off by the project owner.

**Tests to write:** None.

---

### Step 8.3 — Open questions before launch

**Goal:** Resolve the SRS's outstanding assumptions before go-live.

**Traces to:** SRS §11 (Q1–Q7).

**Depends on:** Step 8.2.

**Files:** None (decision log only).

**Do:**
1. **Q1 — Branding:** Confirm "MZ Racquet Zone" is used everywhere (already applied in Step 3.2).
2. **Q2 — Payment QR:** Confirm payee name, number, and QR image (Step 8.2).
3. **Q3 — Cancellation window:** Confirm cancellation until slot start is acceptable; consider a fixed hours-before cutoff later.
4. **Q5 — Walk-in payment:** Confirm manual bookings are Confirmed with no receipt.
5. **Q7 — Staff/admin identities:** Confirm credentials are supplied securely via environment variables at deployment (Step 1.1).
6. Record decisions in the project's issue tracker or a launch checklist; do not create a new documentation file without approval.

**Acceptance criteria:**
- Each open question has an owner and a recorded decision.
- No unresolved question blocks launch.

**Verify:** Launch checklist review.

**Tests to write:** None.

---

## 11. Requirement traceability matrix

This matrix confirms every SRS requirement is covered by at least one roadmap step.

| Requirement | Covered by | Requirement | Covered by |
| --- | --- | --- | --- |
| FR-01 Registration | 2.1, 3.2 | FR-12 Dashboard overview | 5.1, 5.2 |
| FR-02 Login/logout | 2.1, 3.2 | FR-13 Reservation management | 5.1 |
| FR-03 Google sign-in | 2.5 (gated), 3.2 | FR-14 Manual walk-in | 5.3 |
| FR-04 Password change | 2.2, 7.2 | FR-15 Notification preference | 7.1, 7.2 |
| FR-05 Profile management | 2.3, 7.2 | FR-16 Rate/court config | 5.4 |
| FR-06 RBAC | 2.4, 3.1, 3.3 | FR-17 Role assignment | 5.5, 7.3 |
| FR-07 Sport & date | 4.1, 4.3 | FR-18 Product catalogue | 6.1 |
| FR-08 Court & time | 4.2, 4.3 | FR-19 Record a sale | 6.2 |
| FR-09 Payment & submission | 4.1, 4.3 | FR-20 Sales history/reversal | 6.3 |
| FR-10 My Bookings | 4.4 | FR-21 New booking notification | 7.1 |
| FR-11 Cancel booking | 4.1, 4.4 | | |

| Business rule | Covered by | Business rule | Covered by |
| --- | --- | --- | --- |
| BR-01 Two sports | 1.2, 1.5 | BR-09 Manual GCash | 4.3, 8.2 |
| BR-02 Today/future only | 4.1 | BR-10 Status defaults | 4.1, 5.3 |
| BR-03 Fixed hourly slots | 1.5, 4.2 | BR-11 Status transitions | 4.1, 5.1 |
| BR-04 Availability rule | 1.3, 4.2 | BR-12 Normalisation/hashing | 2.1 |
| BR-05 Closed courts | 1.5, 4.1, 5.4 | BR-13 UTC timestamps | 1.2, 8.2 |
| BR-06 Atomic conflict checks | 4.1, 5.1, 5.3 | BR-14 Best-effort notifications | 7.1 |
| BR-07 Server-computed booking total | 4.1 | BR-15 Server-authorised actions | 2.4, 5.x, 6.x |
| BR-08 Server-computed POS total | 6.2 | | |

---

## 12. Definition of done

The rebuild is complete when:

1. Every Must requirement is implemented and its acceptance criteria demonstrated. The Should items (FR-15, FR-17, FR-21) are excluded from this baseline and tracked separately in Phase 7.
2. All Pest feature tests named in this roadmap pass, including conflict, cancellation, authorisation, and POS-total cases.
3. `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse` (level 7), `npm run check`, and `npm run types:check` all pass.
4. Every screen has been visually compared against `ref/mz-booking/` at 1250/900/650/480px.
5. The four approved media assets render correctly and payment details are confirmed by the project owner.
6. No code from `ref/mz-booking/` has been reused; only the four JPGs were copied.
7. All open questions in Step 8.3 have recorded decisions.
8. Optional Phase 7 items are either delivered or explicitly deferred with owner agreement.
