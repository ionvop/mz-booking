# Software Requirements Specification — MZ Racquet Zone Booking Portal Rebuild

| Field | Value |
| --- | --- |
| Document | Software Requirements Specification (SRS) / Project Proposal |
| Product | MZ Racquet Zone Booking Portal |
| Version | 1.0 |
| Date | 2026-12-02 |
| Status | Proposed |
| Purpose | Define the business requirements for rebuilding the website with Laravel |
| Audience | Project owner, development team, testers, stakeholders |

---

## 1. Introduction

### 1.1 Purpose

This document specifies **what** the MZ Racquet Zone website must achieve: the business goals, user needs, features, data, rules, and quality attributes that the rebuilt application must satisfy. It deliberately does **not** specify how the old implementation works internally. The existing implementation in `ref/mz-booking/` is treated as a behavioural and visual reference only; its source code will be discarded.

The rebuild will recreate the website's **look and feel** while replacing the underlying implementation with a modern Laravel application. Where the old site had gaps or awkward behaviour, this document proposes improvements rather than copying the old behaviour verbatim.

### 1.2 Scope

The rebuild covers three functional areas:

1. **Member portal** — account registration and login, court reservation, payment proof submission, booking tracking, cancellation, and profile management.
2. **Staff / administration portal** — reservation management, payment verification, schedule controls (rates and court closures), staff notifications, and manual walk-in bookings.
3. **Point of Sale (POS)** — in-club retail and equipment-rental sales, transaction history, and product catalogue management.

The reference implementation remains available at `ref/mz-booking/` during development **for visual comparison only**. No code from it is to be reused.

### 1.3 Definitions

| Term | Meaning |
| --- | --- |
| **Member** | A registered customer who can reserve courts and manage their own account. |
| **Staff** | An internal user who can manage bookings and operate the POS, but cannot change rates, close courts, manage products, or reverse sales. |
| **Admin** | An internal user with all staff capabilities plus full configuration and management privileges. |
| **Court** | A bookable playing surface. Badminton has four courts; Pickleball has two. |
| **Slot** | A single one-hour reservation unit, defined by a court and a start time. |
| **Booking / Reservation** | One or more slots reserved by a member or created manually by staff, with a payment status. |
| **Receipt** | An uploaded image or PDF proving a GCash payment, reviewed by staff. |
| **POS sale** | A recorded in-club sale of one or more catalogue products. |
| **Rate** | The hourly price for a sport, configurable by an admin. |

### 1.4 Product vision

> A single, trustworthy web portal where club members can see court availability and reserve a court in minutes, where staff can verify payments and control the schedule from one dashboard, and where the club can record in-store sales — all presented through a polished, consistent, mobile-friendly interface that reflects the club's brand.

### 1.5 Goals and non-goals

**Goals**

- **G1 — Self-service booking:** Let members reserve courts without contacting staff, with clear availability and transparent pricing.
- **G2 — Payment clarity:** Give members a simple, unambiguous way to pay and prove payment, and give staff a fast way to verify it.
- **G3 — Schedule integrity:** Prevent double-bookings and give staff direct control over rates and court availability.
- **G4 — Operational visibility:** Provide a single dashboard showing reservations, revenue, and sales.
- **G5 — Retail support:** Support in-club product sales and equipment rentals with accurate, server-authoritative totals.
- **G6 — Brand experience:** Preserve the visual identity and layout of the existing site, recreated with modern tooling.
- **G7 — Quality and maintainability:** Deliver a tested, type-safe, secure application that is straightforward to extend.

**Non-goals (explicitly out of scope for v1)**

- Automated GCash payment verification, refunds, or payment-gateway integration.
- Email notifications to members (staff notifications only).
- Inventory or stock-level tracking for POS products.
- Multi-day or range-based availability search.
- Migration of old data (the old database and uploads are not committed and are treated as disposable).
- Deployment and infrastructure configuration (handled separately if requested).

---

## 2. Target Technical Context

This section describes the environment into which the rebuild will be delivered. These are implementation constraints, not a requirement to reproduce the old architecture.

| Layer | Technology |
| --- | --- |
| Backend framework | Laravel 13 (PHP 8.4 runtime) |
| Frontend | React 19 with Inertia.js 3 (server-routed SPA behaviour) |
| Styling | Tailwind CSS 4 (CSS-first configuration, no `tailwind.config.js`) |
| Route typing | Laravel Wayfinder (typed route/action helpers imported from `@/routes/` and `@/actions/`) |
| Build tooling | Vite Plus 8.3 with the Inertia, React, Tailwind, and Wayfinder plugins |
| Language | TypeScript 5.9 (strict mode) |
| Testing | Pest 5 with Laravel plugin; PHPStan level 7 via Larastan; Pint formatter |

The current workspace is a blank Laravel starter: it contains only the default welcome page, the `User` model, and standard configuration. All domain code will be created from scratch following the conventions in `AGENTS.md` (Artisan generators, Form Requests, policies, factories and seeders, Pest feature tests, Pint formatting, and Wayfinder for all frontend-to-backend navigation).

The reference site's hand-written CSS, React components, and plain-PHP API endpoints are **not** part of the target design. The visual result is reproduced with Tailwind utilities and reusable React components.

---

## 3. User Roles and Permissions

| Capability | Member | Staff | Admin |
| --- | :---: | :---: | :---: |
| Register / log in / use Google sign-in | ✅ | ✅ | ✅ |
| Reserve a court and submit payment proof | ✅ | ✅ | ✅ |
| View and cancel own bookings | ✅ | ✅ | ✅ |
| Edit own profile and password | ✅ | ✅ | ✅ |
| View all bookings and receipts | — | ✅ | ✅ |
| Confirm / block / reset booking status | — | ✅ | ✅ |
| Create manual walk-in bookings | — | ✅ | ✅ |
| Operate POS and view sales history | — | ✅ | ✅ |
| Toggle own booking-notification preference | — | ✅ | ✅ |
| Edit hourly rates and close courts | — | — | ✅ |
| Add / edit / hide / delete products | — | — | ✅ |
| Reverse POS sales | — | — | ✅ |
| Assign staff/admin roles to users | — | — | ✅ |

**Notes**

- Roles are stored in the database and managed in-application. The old site derived roles from hard-coded username lists in a configuration file; the rebuild replaces this with a maintainable, auditable mechanism.
- Every staff/admin capability must be enforced on the server. Hiding a control in the UI is not sufficient authorisation.
- A user's role cannot be changed by that user through profile editing.

---

## 4. Functional Requirements

Each requirement has an identifier, a user-facing description, acceptance criteria, and a priority (**Must** = required for v1, **Should** = desirable, **Could** = optional enhancement).

### 4.1 Authentication and Accounts

#### FR-01 — Registration (Must)
As a new visitor, I can create an account so that I can reserve courts.

**Acceptance criteria**
- Registration collects a username and a password with confirmation.
- Username is required, normalised (trimmed and lower-cased), and unique; a duplicate yields a clear error.
- Password must be at least 8 characters and match the confirmation.
- On success the user is logged in and taken into the member portal.
- Passwords are stored only as secure hashes.

#### FR-02 — Login and logout (Must)
As a returning member, I can log in and out of my account.

**Acceptance criteria**
- Login accepts username and password; invalid credentials produce a generic, non-enumerating error.
- A valid session is restored automatically on page reload.
- Logout ends the session and returns the user to the login screen.
- Sessions expire after a defined period (24 hours in the reference behaviour).

#### FR-03 — Google sign-in (Must)
As a visitor or member, I can sign in with my Google account.

**Acceptance criteria**
- A "Continue with Google" option is available on both login and registration screens.
- First-time Google users get an account created automatically with a unique derived username; returning users are linked to their existing account by verified email.
- Google profile information (name, email, avatar) is imported, subject to the same avatar constraints as FR-05.
- The integration is configurable through deployment credentials and fails gracefully if not configured.

#### FR-04 — Password change (Must)
As a logged-in user, I can change my password.

**Acceptance criteria**
- Current flow requires a new password and confirmation, each at least 8 characters and matching.
- On success the session remains valid and the user is notified.

#### FR-05 — Profile management (Must)
As a logged-in user, I can view and edit my profile.

**Acceptance criteria**
- Profile displays the member's name, email, role, account status, member-since date, and booking statistics (total bookings, confirmed bookings, total spend).
- The user can edit full name (max 100 characters) and email (optional, valid format, max 255 characters, unique).
- The user can upload an avatar (JPG/PNG, max 2 MB); invalid type or size is rejected with a clear message.
- Recent bookings are listed with sport, date, and status.

#### FR-06 — Role-based access control (Must)
As the system, I restrict features to the appropriate role.

**Acceptance criteria**
- Unauthenticated users cannot access any portal page other than login/registration.
- Members cannot reach staff/admin pages; a clear "Staff access required" state is shown instead.
- Staff cannot perform admin-only actions, even if they attempt to call the underlying endpoint directly.

---

### 4.2 Court Booking (Member)

#### FR-07 — Booking wizard: sport and date (Must)
As a member, I can start a reservation by choosing a sport and a date.

**Acceptance criteria**
- The two sports offered are **Badminton** and **Pickleball**, each with a photo, short description, and current hourly rate.
- A date picker prevents selecting a date in the past.
- A live summary shows the selected sport, date, rate, and available slot count.
- Changing the sport or date clears any previously selected slots.

#### FR-08 — Booking wizard: court and time selection (Must)
As a member, I can see which courts and times are free and select one or more slots.

**Acceptance criteria**
- An availability grid shows time slots as rows (hourly, 8:00 AM to 11:00 PM) and courts as columns.
- Each cell clearly indicates one of: **Available**, **Selected**, **Booked**, or **Closed**.
- Booked and closed cells cannot be selected.
- Multiple slots may be selected; the running total updates as `rate × number of slots`.
- A legend explains the cell states.
- The grid is usable on small screens (horizontal scrolling with a readable layout).

#### FR-09 — Booking wizard: payment and submission (Must)
As a member, I can pay for and submit my reservation.

**Acceptance criteria**
- The payment step displays the club's GCash payee name, number, QR code, and the exact amount due, each copyable where appropriate.
- Instructions state that payment will be verified by the club.
- The member uploads a receipt as JPG, PNG, or PDF; the file is required.
- On submission the booking is created with status **Pending** and the member is taken to "My Bookings".
- The submitted amount is calculated by the system from the current rate and selected slots; the member cannot alter it.
- If a selected slot becomes unavailable before submission, the booking is rejected with a clear conflict message and no duplicate reservation is created.

#### FR-10 — My Bookings (Must)
As a member, I can review all of my reservations.

**Acceptance criteria**
- Each entry shows sport, court(s), date, time(s), amount, and a status badge.
- A "View receipt" action opens the uploaded receipt; pending entries without a receipt are indicated clearly.
- An empty state is shown when the member has no bookings.
- A navigation badge shows the number of bookings.

#### FR-11 — Cancel a booking (Must — new capability)
As a member, I can cancel my own reservation.

**Acceptance criteria**
- Members can cancel their own **Pending** or **Confirmed** bookings up until the booked slot starts.
- Cancelling frees the affected slots for re-booking immediately.
- The booking's status becomes **Cancelled** and remains visible in history with its receipt for audit.
- Cancellation of another member's booking, or of a booking whose slot has already started, is rejected.
- Staff/admin retain the ability to set any booking to Cancelled for operational reasons.

---

### 4.3 Staff / Administration

#### FR-12 — Admin dashboard overview (Must)
As a staff member, I can see the operational state of the club at a glance.

**Acceptance criteria**
- The dashboard shows four headline figures: total bookings, bookings awaiting confirmation, confirmed revenue, and total POS sales.
- Figures reflect current data and are visible only to authorised roles (POS sales figure to staff/admin).

#### FR-13 — Reservation management (Must)
As a staff member, I can review and action reservations.

**Acceptance criteria**
- A table lists all bookings with member/customer, sport, court, date, time, amount, and status.
- The table can be filtered by status (All / Pending / Confirmed / Blocked / Cancelled).
- Staff can open the uploaded receipt in a viewer to verify payment.
- Allowed status transitions: **Pending → Confirmed**, **Pending → Blocked**, and **any processed status → Pending**. Setting a booking to Pending or Confirmed re-checks availability and rejects the change on conflict.
- A reason may be recorded when blocking a booking (recommended enhancement).

#### FR-14 — Manual walk-in booking (Must)
As a staff member, I can record a booking made in person.

**Acceptance criteria**
- The form collects customer name, sport, court, date, and time.
- The amount is derived automatically from the current rate for the sport.
- The booking is created directly as **Confirmed** with no receipt required.
- The same conflict and closed-court rules as member bookings apply.
- The time selector offers the full set of hourly slots (the old site offered only four; the rebuild must not repeat this limitation).

#### FR-15 — Booking notification preference (Should)
As a staff member, I can opt in to email notifications for new booking requests.

**Acceptance criteria**
- Each staff/admin user can enable or disable notifications independently.
- Notifications require a valid email on the user's profile; the UI explains this prerequisite.
- Delivery is best-effort: a failed email must never fail the booking or block the member.
- Notification delivery failures are logged for diagnosis.

#### FR-16 — Rate and court configuration (Must — admin only)
As an admin, I can control pricing and court availability.

**Acceptance criteria**
- The admin can set the hourly rate for each sport (numeric, non-negative).
- The admin can close or reopen individual courts per sport.
- Changes take effect immediately for new bookings and for the availability grid.
- Closing a court does not alter existing bookings; it only prevents new ones.

#### FR-17 — Role assignment (Should — admin only)
As an admin, I can assign or change a user's role.

**Acceptance criteria**
- The admin can promote/demote users between Member, Staff, and Admin.
- An admin cannot accidentally remove their own last admin account (guard rail).
- Role changes take effect on the user's next request.

---

### 4.4 Point of Sale

#### FR-18 — Product catalogue (Must)
As an admin, I can manage the products available for sale.

**Acceptance criteria**
- Products have a name, category, price, and active/hidden flag.
- The admin can add, edit, hide/show, and delete products.
- Prices are numeric and non-negative; names and categories are required.
- The catalogue is seeded with the reference items: bottled water, replacement grip, sports towel, pickleball paddle rental, badminton racket rental, and shuttlecock tube (categories: Drinks, Accessories, Rentals, Equipment).
- Hidden products cannot be added to a sale but remain in the catalogue.

#### FR-19 — Record a sale (Must)
As a staff member, I can record an in-club sale.

**Acceptance criteria**
- The staff member can optionally enter a customer name.
- Active products are presented for selection; quantities can be adjusted in the cart.
- A payment method is selected from Cash, GCash, or Card.
- At least one item is required to complete a sale.
- The total is computed by the system from current catalogue prices; any client-supplied price is ignored.
- On completion, a confirmation shows the sale total, the cart clears, and the sale appears in history.

#### FR-20 — Sales history and reversal (Must)
As a staff member, I can review sales; as an admin, I can reverse them.

**Acceptance criteria**
- Transactions can be filtered by date and show customer, items, payment method, total, and staff member.
- An admin can reverse a sale, which removes it from sales totals and history.
- Reversal is restricted to admins and is reflected immediately in dashboard figures.

---

### 4.5 Notifications

#### FR-21 — New booking notification (Should)
As an opted-in staff member, I am notified when a new booking request arrives.

**Acceptance criteria**
- A best-effort email is sent to staff who have opted in and have a valid email address.
- The email identifies the member, sport, date, time, and amount.
- Failure to send does not affect the booking workflow and is logged.

---

## 5. Domain Model and Data Requirements

The following entities and fields are required. Names are conceptual; final schema naming follows Laravel conventions.

### 5.1 User
`id`, `username` (unique, normalised), `full_name`, `email` (unique, optional), `avatar_path`, `password_hash`, `role` (`member | staff | admin`), `email_verified_at`, `created_at`, `updated_at`.

### 5.2 Booking
`id`, `user_id` (nullable for walk-ins), `customer_name`, `customer_email`, `sport`, `booking_date`, `slots` (one or more court + time pairs), `amount`, `status` (`Pending | Confirmed | Blocked | Cancelled`), `receipt_path`, `receipt_name`, `created_at`, `updated_at`.

### 5.3 Product
`id` (stable identifier/slug), `name`, `category`, `price`, `active`, `created_at`, `updated_at`.

### 5.4 POS Sale and Sale Item
Sale: `id`, `staff_user_id`, `customer_name` (optional), `payment_method` (`Cash | GCash | Card`), `total`, `created_at`.
Sale item: `id`, `sale_id`, `product_id`, `product_name` (snapshot), `unit_price` (snapshot), `quantity`.

> Snapshotting name and price preserves an accurate historical record if a product is later renamed, repriced, or deleted.

### 5.5 Settings / Reference data
- Hourly rate per sport (default: Badminton ₱170, Pickleball ₱180).
- Closed/blocked courts per sport.
- Per-user booking-notification preference.
- Sports, courts, and time slots are reference data: Badminton — 4 courts; Pickleball — 2 courts; 16 hourly slots from 08:00 to 23:00.

### 5.6 Uploaded files
- Payment receipts (JPG, PNG, PDF) stored outside public source control and served through an authorised route.
- Avatars (JPG, PNG, max 2 MB).

---

## 6. Business Rules and Constraints

| ID | Rule |
| --- | --- |
| BR-01 | Only two sports are offered: Badminton and Pickleball. |
| BR-02 | Bookings may only be made for today or a future date; past dates are rejected. |
| BR-03 | Time slots are fixed one-hour periods from 08:00 to 23:00. |
| BR-04 | A slot is unavailable if a **Confirmed** booking occupies it. A **Pending** booking does not block availability: another booking may take the same slot, with a warning that it may be rescheduled if the pending booking is confirmed. **Blocked** and **Cancelled** bookings do not block availability. |
| BR-05 | A court closed by an admin rejects all new bookings for that sport and date range. |
| BR-06 | Availability is re-checked atomically at booking creation, manual booking creation, rescheduling, and any status change to Confirmed. Confirmed conflicts are rejected with a clear message; no duplicate reservation is ever created. Overlaps involving Pending bookings are allowed and flagged as potential conflicts on the staff/admin dashboard. |
| BR-07 | Booking total = current sport rate × number of selected slots. The system computes it; the client cannot override it. |
| BR-08 | POS sale total = sum of (current active catalogue price × quantity) for all items. Client-submitted prices are ignored. |
| BR-09 | Member payments are manual GCash transfers evidenced by an uploaded receipt. There is no automated verification, partial payment, or refund in v1. |
| BR-10 | New member bookings start as **Pending**; staff verify and confirm them. Confirming a pending booking over another pending booking is allowed and flags the overlap for staff resolution. Manual staff bookings start as **Confirmed** and require no receipt. |
| BR-11 | Status transitions: Pending → Confirmed or Blocked; any processed status → Pending; Pending/Confirmed → Cancelled (member until slot start, staff at any time). A Pending → Confirmed transition is rejected only when another **Confirmed** booking holds the same slot. |
| BR-12 | Usernames are trimmed and lower-cased; passwords are at least 8 characters and stored hashed; emails are unique. |
| BR-13 | Timestamps are stored in UTC and displayed in the club's local timezone. |
| BR-14 | Notification delivery is best-effort and never blocks a booking. |
| BR-15 | All staff/admin actions are server-authorised; UI hiding alone is insufficient. |

---

## 7. Non-Functional Requirements

### 7.1 Usability and accessibility
- The interface must be fully usable on desktop, tablet, and mobile, matching the reference breakpoints (900px, 650px, 480px).
- All form controls have visible labels and clear validation messages.
- Interactive elements are keyboard accessible with visible focus states.
- Status information is conveyed with text and colour, not colour alone.

### 7.2 Performance
- Availability for a sport/date is retrieved efficiently without per-slot queries (no N+1).
- Dashboard figures are computed with aggregate queries rather than loading all records into memory.
- Pages remain responsive with realistic data volumes (hundreds of bookings and sales).

### 7.3 Security
- CSRF protection on all state-changing requests (Laravel default).
- Server-side validation for every input, including file type and size.
- Uploaded files are stored outside the public web root and served via authorised routes.
- Passwords hashed; no secrets committed to the repository.
- Authorisation enforced by policies/middleware for every staff/admin action.
- Generic authentication errors to avoid account enumeration.

### 7.4 Maintainability and quality
- Form Requests for validation, policies for authorisation, and service classes for booking/POS business logic.
- Factories and seeders for all domain models.
- Pest feature tests covering authentication, booking conflicts, cancellation, status transitions, POS totals, and authorisation.
- PHPStan level 7 and Pint formatting must pass.
- Frontend uses reusable components and typed Wayfinder helpers; no hard-coded URLs.

### 7.5 Observability
- Log failed notification deliveries and unexpected payment-verification errors.
- Standard Laravel logging for exceptions and access to restricted resources.

---

## 8. UI/UX Specification

The rebuilt interface must **match the visual appearance** of the reference site while being implemented with Tailwind CSS 4 and reusable React components. The reference's hand-written CSS must not be copied.

### 8.1 Design tokens

| Token | Value |
| --- | --- |
| Primary accent | `#16a34a` (green) |
| Dark accent | `#15803d` |
| Ink / primary text | `#111111` |
| Muted text | `#5f6b61` |
| Borders | `#dfe7df` |
| Page background | `#f5f7f5` |
| Card background | `#ffffff` |
| Success / confirmed text | `#166534` |
| Error | `#dc2626` on `#fdf0f0` |
| Body font | DM Sans |
| Heading / number font | Space Grotesk |
| Card radius | 12px |
| Content max width | 1250px |
| Sidebar width | 254px |
| Topbar height | 76px |
| Breakpoints | 900px, 650px, 480px |

Green-tinted surfaces (`#f0fdf4`, `#e8f5e9`, `#dcfce7`) are used for payment information, active navigation, badges, and profile covers. Small uppercase eyebrow labels precede headings throughout.

### 8.2 Shared shell
- Fixed left sidebar: brand logo, navigation (Book a Court, My Bookings, Admin Dashboard, Point of Sale, Profile, Log out), and account section.
- Top bar with breadcrumb/page title and user avatar.
- Centred content area with a minimal footer (`© 2026 MZ Racquet Zone`).
- On screens ≤650px the sidebar becomes an off-canvas drawer with a hamburger toggle, overlay, and Escape-to-close; a fixed mobile header appears.

### 8.3 Screens

| Screen | Layout summary |
| --- | --- |
| **Login / Sign up** | Centred ~430px white card on a soft green-tinted background; logo, eyebrow, heading, Google button, divider, labelled inputs, primary button, error box, switch link. |
| **Booking — Step 1** | Three-dot progress indicator; two-column grid: sport cards + date picker on the left, sticky summary card (photo, rate, slots) on the right. |
| **Booking — Step 2** | Availability grid with sticky time/court headers, colour-coded cells, legend, and live total in the summary card. |
| **Booking — Step 3** | Payment instructions, QR code, copyable payee details, receipt upload dropzone, and total summary. |
| **My Bookings** | Table-like list with status badges, receipt links, and a cancel action; empty state. |
| **Admin Dashboard** | Four stat cards; filterable reservations table with action buttons and receipt modal; manual booking form; notification toggle; admin-only rate and court-closure controls. |
| **Point of Sale** | Product grid and customer input on the left; cart with quantity steppers, payment method, and total on the right; dated transaction history below; admin-only product management table. |
| **Profile** | Left card with cover, avatar, identity, and account facts; right column with stat cards, account details/edit form, password change, and recent bookings. |
| **Restricted / empty states** | Simple centred card with explanatory copy and optional call to action. |

On mobile, the booking summary becomes a fixed bottom sheet and the availability grid scrolls horizontally.

### 8.4 Media assets to reuse

The following files may be copied from the reference into the Laravel public assets directory:

| Reference file | Proposed use |
| --- | --- |
| `ref/mz-booking/src/assets/MZ Logo.jpg` | Brand mark in sidebar, auth screens, and favicon |
| `ref/mz-booking/src/assets/Badminton Court.jpg` | Sport card / booking summary thumbnail |
| `ref/mz-booking/src/assets/Pickleball Court.jpg` | Sport card / booking summary thumbnail |
| `ref/mz-booking/src/assets/G-Cash QR Code.jpg` | Payment step QR image — **verify payee details before launch** |

**Asset naming decision (2026-12-03):** The reference files above keep their original names in `ref/mz-booking/src/assets/`. When copied into `public/images/`, they are renamed to lowercase kebab-case — `mz-logo.jpg`, `badminton-court.jpg`, `pickleball-court.jpg`, and `gcash-qr-code.jpg` — so they are served at `/images/<name>` without percent-encoding. This follows the URL-friendly naming convention for static assets served directly from `public/`.

Do **not** copy any `.tsx`, `.ts`, CSS, PHP, or Vite-template SVG files from the reference. The Google brand mark can be recreated inline in the new component.

---

## 9. Data Migration and Seeding

- No migration of old data is required; the old database and uploads are not part of the repository.
- Seeders must populate: sports, courts, time slots, default rates, the six reference POS products, and at least one staff and one admin account (credentials supplied securely at deployment, never committed).
- Factories must exist for User, Booking, Product, and POS Sale to support tests and local development.
- Database migrations are version-controlled and run on a fresh install without manual steps.

---

## 10. Out of Scope / Deliberate Exclusions

1. Automated GCash verification, refunds, or payment-gateway APIs.
2. Member-facing email notifications (v1 sends staff notifications only).
3. Inventory/stock tracking for POS products.
4. Multi-day or range-based availability search and advanced filters.
5. Reuse of any old implementation code (React components, hand-written CSS, plain-PHP API).
6. Deployment and infrastructure configuration.
7. Application implementation in this session — this document is the sole deliverable.

---

## 11. Open Questions and Assumptions

| # | Item | Recommendation / status |
| --- | --- | --- |
| Q1 | Brand naming: the old login copy says "MatchPoint" while the rest says "MZ Racquet Zone". | Standardise on **MZ Racquet Zone** throughout. |
| Q2 | The payment QR file is named "G-Cash" but depicts an InstaPay QR. | Confirm the correct payee name, number, and QR image before launch; do not assume GCash branding. |
| Q3 | Cancellation window. | Allow cancellation until the booked slot starts; consider a fixed hours-before cutoff later. |
| Q4 | Multiple sports in one booking. | Allow only one sport per booking (matches the reference). |
| Q5 | Staff manual bookings require no payment. | Confirm; assumed confirmed walk-in with no receipt. |
| Q6 | Database-backed roles and an admin role-management UI. | Included as an improvement; confirm scope during implementation. |
| Q7 | Initial staff/admin identities. | Supply via secure seeder configuration at deployment. |

---

## 12. Acceptance and Verification Plan

Each functional requirement will be considered complete when its acceptance criteria are demonstrated. Verification will combine automated tests and manual visual review.

### 12.1 Automated tests (Pest feature tests)

- **Authentication:** registration validation and uniqueness, login/logout, session restore, Google sign-in callback behaviour, password change, profile update and avatar validation.
- **Authorisation:** member cannot access staff/admin endpoints; staff cannot perform admin-only actions.
- **Booking:** sport/date validation, availability states, multi-slot selection, server-computed total, conflict rejection (no duplicate booking), receipt upload validation, pending status on creation.
- **Cancellation:** member can cancel own eligible booking, slot is freed, ineligible cancellations rejected, history retained.
- **Admin:** status transitions including conflict re-check, manual booking creation, rate and court-closure changes, notification preference.
- **POS:** product management, sale creation with server-computed totals, payment-method validation, date-filtered history, admin-only reversal.

### 12.2 Static quality gates

- `vendor/bin/pint --dirty --format agent` passes.
- PHPStan level 7 passes.
- TypeScript type checking and frontend linting pass.

### 12.3 Manual visual checks

- Compare each screen against the reference site's layout, colours, typography, and spacing.
- Verify responsive behaviour at desktop, tablet, and mobile widths, including the off-canvas sidebar and bottom-sheet summary.
- Verify the four reused media assets render correctly and payment details are accurate.

---

## 13. Conclusion

This specification defines a complete, testable rebuild of the MZ Racquet Zone portal: a member booking experience with transparent availability and payment proof, a staff dashboard that protects schedule integrity and revenue, and a point-of-sale system for in-club sales. The rebuild preserves the established visual identity while replacing the old implementation with a modern, maintainable Laravel/Inertia/React/Tailwind application, and introduces targeted improvements — member cancellation, database-backed roles, and full hourly-slot support for manual bookings — without expanding into out-of-scope areas such as automated payments or inventory management.
