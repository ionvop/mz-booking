# MZ Racquet Zone — Member Portal

A React + TypeScript + Vite single-page app for court bookings, member accounts, and club
point-of-sale, backed by a plain PHP + SQLite3 API that ships in the same build output.

## Stack

- **Frontend:** React 19, TypeScript, Vite 8, with the React Compiler enabled via
  `@vitejs/plugin-react` and `@rolldown/plugin-babel`. Linting is handled by Oxlint.
- **Backend:** PHP 8.1+ with the `sqlite3` extension. No framework, Composer, or Node server —
  one directory per endpoint under `public/api/`, each with a single `index.php`.
- **Deployment:** Vite copies `public/` verbatim into `dist/`, so `public/api/` becomes
  `dist/api/`. The compiled frontend and PHP source deploy together from one document root on
  one origin, which is why cookie-backed sessions work without CORS and the app also runs from a
  subdirectory (`base: "./"` in `vite.config.ts`).

## Features

- **Authentication** — username/password accounts and Google accounts share one users table and
  the same cookie-backed PHP session. Google sign-in is handled by the PHP endpoints under
  `/api/auth/google/`. Members can edit their full name, email, and avatar (JPG/PNG, max 2 MB)
  from the Profile page.
- **Court booking** — Badminton (4 courts) and Pickleball (2 courts) are booked in three steps:
  choose a sport and date, pick individual court/time cells from an availability grid
  (08:00 AM – 11:00 PM), then pay via GCash by uploading a JPG, PNG, or PDF receipt. Each selected
  cell is a separate court/time pair billed at the sport's hourly rate. Rates are configurable per
  sport in settings (defaults: ₱170/hour for Badminton, ₱180/hour for Pickleball). Pending bookings
  reserve their court/time pairs immediately; only blocked or cancelled bookings release them.
- **Availability** — the booking form hides slots already taken by `Pending` or `Confirmed`
  bookings, plus courts staff have blocked in settings.
- **My Bookings** — members see their own reservations with status and receipt links.
- **Staff/admin tools** — accounts listed in `$ADMIN_USERNAMES` / `$STAFF_USERNAMES` in the
  private `public/api/config.php` get administrator or staff access to the dashboard and POS.
  Staff can confirm/block bookings, view receipts, add confirmed manual bookings, and record
  cash/GCash/card sales; prices are owned by the backend. Admins additionally see confirmed
  revenue and POS sales totals, change hourly rates, block courts, manage the POS product catalog,
  and reverse sales. The backend is the single source of truth for roles: it returns the role in
  `/api/profile/` and enforces it on every staff-only and admin-only endpoint.
- **Roles** — members only see **Book a Court** and **My Bookings**; staff and admins also see
  **Admin Dashboard** and **Point of Sale**. Role matching is case-insensitive and uses usernames.

## Setup

Requirements: **Node.js**, **PHP 8.1+** with the `sqlite3` extension, and a web server that
executes PHP.

1. Install frontend dependencies:

   ```powershell
   npm install
   ```

2. Create the PHP config and initialize the SQLite database:

   ```powershell
   Copy-Item public/api/config-template.php public/api/config.php
   php public/api/tools/init.php
   ```

   `init.php` deletes `database.db` (if present) and recreates it from
   `public/api/tools/schema.sql`. The schema defines the `users`, `bookings`, `products`,
   `pos_sales`, `pos_sale_items`, and `settings` tables and seeds the initial POS products.
   `public/api/tools/export.php` regenerates `schema.sql` from the current database.

3. Configure roles and Google sign-in in the private `public/api/config.php` (gitignored).
   Username matching is case-insensitive; admins also have staff access:

   ```php
   $ADMIN_USERNAMES = ["club-owner"];
   $STAFF_USERNAMES = ["court-manager", "front-desk"];
   $GOOGLE_CLIENT_ID = "your-client-id.apps.googleusercontent.com";
   $GOOGLE_CLIENT_SECRET = "your-client-secret";
   ```

   The GCash name and number shown on the payment screen live in `src/config.ts`; the QR image is
   bundled in `src/assets/G-Cash QR Code.jpg`.

   For Google sign-in, create an OAuth 2.0 Web application client in Google Cloud Console and add
   `<app-root>/api/auth/google/callback/` to its authorized redirect URIs (for example
   `http://localhost:8000/api/auth/google/callback/`). The committed `config-template.php` leaves
   these values empty by default.

## Running locally

- **Development (frontend only):** `npm run dev` starts the Vite dev server. The PHP API must be
  served separately from the same origin for cookie-backed requests to work; the simplest option
  is to build and use the PHP development server below.
- **Full app (frontend + PHP API):** `npm run serve` initializes the database, builds the app, and
  serves `dist/` with `php -S localhost:8000 -t dist`. Open `http://localhost:8000`.
- **Build only:** `npm run build` type-checks and bundles into `dist/`.
- **Preview the build:** `npm run preview` (Vite's static preview server; PHP endpoints will not
  execute).
- **Lint:** `npm run lint` runs Oxlint on the frontend.

## API overview

All endpoints live under `/api/` and return a JSON envelope of the form
`{ "status": "success" | "fail" | "error", "data"?: ..., "message"?: ... }`. Validation errors
use `fail` with `data` keyed by field name. Mutations use `POST` with a `_method` field of `PUT`
or `DELETE` in the body; real `PUT`/`DELETE` requests are not used. Protected endpoints require
the `session` cookie set by `/api/login/`.

| Endpoint | Purpose |
| --- | --- |
| `GET /api/` | Health check. |
| `POST /api/register/` | Create a username/password account. |
| `POST /api/login/` | Start a session (sets the `session` cookie). |
| `POST /api/logout/` | End the current session. |
| `GET /api/profile/` | Load the signed-in user's profile. |
| `POST /api/profile/` (`_method: PUT`) | Update full name, email, and/or avatar (multipart form). |
| `GET /api/bookings/` | List the user's bookings; staff see all bookings. |
| `POST /api/bookings/` | Submit a booking with a GCash receipt (multipart form). |
| `POST /api/bookings/?id=N` (`_method: PUT`) | Staff-only status update (`Pending`, `Confirmed`, `Blocked`). |
| `POST /api/bookings/manual/` | Staff-only confirmed booking without a receipt. |
| `GET /api/availability/?date=YYYY-MM-DD&sport=...` | Blocked slots and blocked courts for a date/sport. |
| `GET /api/settings/` | Hourly rates and blocked courts. |
| `POST /api/settings/` (`_method: PUT`) | Staff-only rates/blocked-courts update. |
| `GET /api/products/` | List POS products (staff only). |
| `POST /api/products/` | Create a product (staff only). |
| `POST /api/products/?id=X` (`_method: PUT` / `DELETE`) | Update or delete a product (staff only). |
| `GET /api/pos-sales/` | List recorded sales (staff only). |
| `POST /api/pos-sales/` | Record a sale (staff only). |

See `public/api/README.md` for the backend's conventions and `public/api/AGENTS.md` for the
coding rules that apply when working in that folder.

## Project layout

```
src/
  App.tsx, api.ts, auth.ts, authApi.ts   app shell, API clients, auth helpers
  config.ts                             non-sensitive frontend configuration (GCash details)
  Login.tsx, Signup.tsx, Profile.tsx     authentication and account screens
  admin/AdminDashboard.tsx               staff booking dashboard and settings
  admin/PointOfSale.tsx                  product catalog and sales
public/api/                              PHP + SQLite3 backend (copied to dist/api/)
  common.php, config-template.php        shared helpers and config template
  tools/schema.sql, init.php, export.php  database definition and CLI tools
  <endpoint>/index.php                   one directory per API endpoint
  uploads/                               user-uploaded avatars and receipts (gitignored)
```

## Notes

- Uploaded avatars and receipts are stored under `public/api/uploads/` and are gitignored.

