# Map and Reservation System for Van Transport (PUP Lopez)

A web system for commuters and students of Polytechnic University of the Philippines (PUP) Lopez Branch in Lopez, Quezon. It provides an interactive Leaflet map of local van terminals and stops, real-time departure schedules, fares, and seat availability, allowing students to create a commuter account, sign in, and reserve seats online. A multi-tenant terminal operator portal lets each operator manage only their own terminal, trips, and passenger boarding manifests, while a system owner console provisions operator accounts.

---

## 1. System Features

### Student / Commuter Side
- **Commuter Accounts:** Students register with name, Philippine mobile number, and password, then verify the number with a 6-digit SMS code before signing in. Terminal operators sign in with email through `/operator/login`; the system owner signs in at `/system/login`.
- **Interactive Route Map:** Leaflet + OpenStreetMap displaying van terminals and stops across Lopez, Quezon.
- **Schedule & Availability by Date:** Select any travel date (up to 7 days ahead) to view operating trips, departure times, fares, and real-time remaining seat counts.
- **Destination Search:** Instant, case-insensitive partial search (`ILIKE`) for destination towns (e.g. Lucena, Daet, Gumaca, Calauag).
- **Seat Reservations:** Pick your exact seat from a bird's-eye van layout. One seat per trip and date, linked to your account. Passenger name and mobile number come from your profile and cannot be edited during checkout.
- **Overbooking Protection:** Strict database transactions with row-level locking (`lockForUpdate`) prevent overbooking beyond vehicle capacity.
- **Reference Codes:** Automatically generates unambiguous 6-character codes (excluding `0`, `O`, `1`, `I`).
- **My Reservations & Cancellation:** View active, upcoming, past, and cancelled bookings linked to your account, and cancel active reservations online.
- **Departure Cutoff:** Automatically closes reservations 15 minutes prior to scheduled departure.
- **Rate Limiting:** Protects login, registration, phone verification, booking, and cancellation endpoints against spam (5 requests per minute per IP, 3 for resends).

### Terminal Operator Portal (`/operator`)
- **Terminal-Scoped Access:** Each operator account is linked to one terminal and can only see and manage that terminal's trips, schedules, and boarding lists. Cross-terminal access is blocked.
- **Protected Dashboard:** Requires an operator account and sign-in through `/operator/login`. Shows today's operating trips for the operator's terminal with live reservation counts, departure statuses, and seats left.
- **My Terminal:** Edit the terminal's name, description, and map coordinates with an interactive Leaflet picker.
- **Trips & Schedules (CRUD):** Configure destination, departure time, fare, vehicle capacity (12 or 13 seats), active status, and operating weekdays. A live van-interior preview sits beside the form and updates with the selected capacity. Trips are always tied to the operator's terminal.
- **Boarding Lists & Manifests:** View booked passenger manifests with each passenger's seat number per trip and travel date, a visual van-interior seat occupancy map, and one-click status updates (`no_show`, `cancelled`, or restore `active`).
- **Safe Cascading Deletions:** Explicit confirmation prompts detailing that deleting a trip removes associated passenger reservations.

### System Owner Console (`/system`)
- **Operator Provisioning:** A super-admin signs in at `/system/login` to create terminal operators, optionally creating a new terminal inline, and to deactivate, reactivate, reset passwords for, or delete operator accounts.
- **Account-Only Deletion:** Deleting an operator removes only the account; the terminal, trips, and reservations are preserved.

### Out of Scope (By Design)
- Online card/e-wallet payments (commuters pay fare directly to the van driver upon boarding).
- Live GPS vehicle tracking or arrival prediction.
- Non-van transit modes (buses, jeepneys, tricycles).
- Routes outside Lopez pickup points.
- Social media / Google OAuth login (accounts use mobile number + password).

---

## 2. Technology Stack & Architecture

- **Backend / Web UI:** Laravel (PHP 8.3+) with Blade templates and Tailwind CSS (no SPA framework).
- **Database:** Hosted PostgreSQL (Prisma Postgres) accessed via Laravel `pgsql` driver and Eloquent models with SSL.
- **Mapping:** Leaflet.js with OpenStreetMap tiles (no API keys required).
- **Schema Management:** Manual SQL schema files. Laravel migrations (`php artisan migrate`) are intentionally disabled to preserve hosted table control.
- **Cache & Sessions:** Local development may use file storage; stateless deployments (e.g. Vercel) use the database-backed `sessions`, `cache`, and `cache_locks` tables (`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`).
- **Timezone:** `Asia/Manila`.

---

## 3. Prerequisites

Before installing, ensure your development or server environment has:
- **PHP 8.3+** (PHP 8.3, 8.4, or 8.5)
- **`pdo_pgsql` PHP extension** enabled
- **Composer** (v2.x+)
- **Node.js** (v18.x+ or v20.x+) & **npm**
- Access to a PostgreSQL database (such as Prisma Postgres)

---

## 4. Installation & Setup Guide

### Step 1: Clone or Open the Repository
```bash
cd van-transport
```

### Step 2: Install PHP & Node Dependencies
```bash
composer install
npm install
npm run build
```

### Step 3: Configure Environment (.env)
Copy the example environment template:
```bash
cp .env.example .env
```
Generate an application key:
```bash
php artisan key:generate
```
Open `.env` and configure your database connection string and administrator credentials:
```ini
APP_NAME="Van Transport System"
APP_ENV=local
APP_DEBUG=true
APP_TIMEZONE=Asia/Manila
APP_URL=http://localhost:8000

# PostgreSQL Connection String (Prisma Postgres or standard PostgreSQL)
DATABASE_URL="postgresql://user:password@host:port/database?sslmode=require"
DB_URL="${DATABASE_URL}"
DB_CONNECTION=pgsql
DB_SSLMODE=require

# Sessions & cache (database drivers require the 010 tables)
SESSION_DRIVER=database
SESSION_ENCRYPT=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

# System Owner Account Initial Credentials (used by seeder)
SUPER_ADMIN_EMAIL=owner@example.com
SUPER_ADMIN_PASSWORD=your-secure-owner-password

# Optional: password for seeded sample terminal operator accounts
SAMPLE_OPERATOR_PASSWORD=your-secure-sample-operator-password

# TextBee SMS Gateway (registration phone verification)
# Create an API key and register an Android device at https://textbee.dev
TEXTBEE_API_KEY=
TEXTBEE_DEVICE_ID=
TEXTBEE_BASE_URL=https://api.textbee.dev/api/v1

# Optional Transport Settings
MAX_RESERVATION_DAYS_AHEAD=7
RESERVATION_CUTOFF_MINUTES=15
```
> [!IMPORTANT]
> Never commit `.env` or connection credentials to version control. The `.env` file is included in `.gitignore`.

> [!NOTE]
> In `local` and `testing`, if TextBee is not configured or an SMS request fails, registration continues and the verification page shows the demo code. In production the demo code is never exposed: a missing key or failed send blocks registration.

### Step 4: Create or Upgrade Database Schema
For a fresh database, run the SQL schema in your PostgreSQL database (e.g. Prisma Postgres query console, `psql`, or pgAdmin) using the file located at:
```
database/schema.sql
```
For an existing database created before unified accounts, apply:
```
database/changes/001_unified_users.sql
database/changes/003_allow_guest_reservations.sql
database/changes/004_require_account_for_reservations.sql
database/changes/005_add_reservation_seat_number.sql
database/changes/006_limit_trip_capacity_to_12_or_13.sql
database/changes/007_terminal_operators.sql
database/changes/008_one_active_reservation_per_user_per_date.sql
database/changes/009_operator_phone_numbers.sql
database/changes/010_sessions_cache_tables.sql
database/changes/011_activity_logs.sql
```
If `002_require_account_for_reservations.sql` was already applied, apply `003_allow_guest_reservations.sql` first, then `004_require_account_for_reservations.sql`. The final schema requires `reservations.user_id` (account-only reservations) while enforcing one active reservation per contact number and one active reservation per user for each trip and travel date.
`005_add_reservation_seat_number.sql` enables per-seat reservations. It is idempotent and adds `reservations.seat_number`, the active-seat check constraint, and the unique seat index. Run it after the account-unification scripts.
`007_terminal_operators.sql` adds `users.terminal_id` and `users.is_active`, migrates the old `admin` role to `super_admin`, and allows the `student`, `operator`, and `super_admin` roles. Run it after `006`.
`010_sessions_cache_tables.sql` adds the database-backed `sessions`, `cache`, and `cache_locks` tables required for stateless deployments.
`011_activity_logs.sql` adds the `activity_logs` table so audit entries persist in PostgreSQL instead of a local JSONL file.
> [!CAUTION]
> **DO NOT** run `php artisan migrate` or `php artisan migrate:fresh`. Database schema is managed strictly via SQL.

### Step 5: Seed Sample Demonstration Data
Run the Laravel seeder to create sample Lopez van terminals, recurring trip schedules, the initial system owner account, and sample terminal operator accounts (when `SAMPLE_OPERATOR_PASSWORD` is set):
```bash
php artisan db:seed
```
*Note: The seeder uses idempotent `updateOrCreate` logic and can safely be re-run without duplicating records.*

### Step 6: Launch the Application
Start the local Laravel development server:
```bash
php artisan serve
```
Open your browser and navigate to:
- **Student Map & Booking:** [http://localhost:8000](http://localhost:8000)
- **Search Trips:** [http://localhost:8000/search](http://localhost:8000/search)
- **My Reservations:** [http://localhost:8000/my-reservations](http://localhost:8000/my-reservations)
- **Student Login / Register:** [http://localhost:8000/login](http://localhost:8000/login) and [http://localhost:8000/register](http://localhost:8000/register)
- **Terminal Operator Portal:** Sign in at [http://localhost:8000/operator/login](http://localhost:8000/operator/login) using a seeded operator email and `SAMPLE_OPERATOR_PASSWORD`, then open [http://localhost:8000/operator](http://localhost:8000/operator)
- **System Owner Console:** Sign in at [http://localhost:8000/system/login](http://localhost:8000/system/login) using `SUPER_ADMIN_EMAIL` and `SUPER_ADMIN_PASSWORD`, then open [http://localhost:8000/system](http://localhost:8000/system)

---

## 5. Automated Feature Tests

The application includes automated feature tests covering all core business logic using `DatabaseTransactions` (all test transactions are rolled back, leaving zero test rows behind):
```bash
php artisan test --compact
```

Test coverage includes:
- **Account Authentication:** Student registration with TextBee phone verification, mobile-number login normalization, separate operator and system-owner email logins, logout, and guest redirects.
- **Account-Only Reservations:** Guests cannot submit reservations; every booking is linked to the signed-in student's account.
- **Seats Left Calculation:** Accurate capacity deduction, cancelled/no-show isolation, date isolation.
- **Seat Selection:** Van layout totals match capacity, taken seats cannot be chosen, and the chosen seat is saved and shown on the confirmation.
- **Overbooking Prevention:** Concurrency locking and capacity threshold rejection.
- **Duplicate Active Reservation Rule:** Restricts multiple active bookings per account per trip/date while allowing re-booking if cancelled.
- **Departure Cutoff Rule:** Rejects bookings past travel dates, beyond 7 days, or within 15 minutes of departure.
- **My Reservations:** Shows only the signed-in user's bookings and separates active/upcoming from past/cancelled.
- **Cancel Reservation:** Cancels only the signed-in user's active booking; restores available seats upon cancellation.
- **Operator Route Protection & Tenant Isolation:** Guests are redirected to `/operator/login`; students receive `403` on `/operator/*` endpoints; an operator cannot view or modify another terminal's trips or reservations.
- **System Owner Provisioning:** Only a super-admin can access `/system/*` to create, deactivate, reset, and delete operator accounts.

---

## 6. How to Modify the Database Schema

To apply future schema alterations:
1. Create a numbered SQL migration script in `database/changes/` (for example `001_add_column.sql`).
2. Execute the SQL directly in your Prisma Postgres or PostgreSQL database console.
3. Update the corresponding Eloquent model `$fillable`, `$casts`, and relations to match the new schema.
4. **Never run `php artisan migrate`**, as Laravel default migrations are deleted to protect the custom hosted schema.

---

## 7. Sample Data Notice

All seeded terminals (PUP Lopez Campus Terminal and Lopez Grand Central Terminal) and sample operator accounts, plus the manually created demo terminal, trip destinations, are placeholder demonstration data for testing transit workflows. Terminals can be edited by their operator via **My Terminal**, and operators can be managed from the System Owner Console.

---

## 8. Deploying to Vercel (Docker + FrankenPHP)

The app ships with a container deployment: `Dockerfile.vercel`, `Caddyfile`, `docker-entrypoint.sh`, and `vercel.json`. Set the Vercel project **Root Directory** to `van-transport`.

### Connection strings
Prisma Postgres provides two strings that share the same credentials but differ by host:

- **Direct** (`db.prisma.io`) — use this for `DB_URL`, the SQL change scripts, and `php artisan db:seed`. The rate limiter and reservation code rely on database transactions with row locks, which fail through Prisma's PgBouncer pooler (`SQLSTATE[25P02]`).
- **Pooled** (`pooled.db.prisma.io`) — do **not** use it as `DB_URL` while `CACHE_STORE=database`; every throttled POST (login, register, etc.) returns 500. It is only safe if you replace all transaction/lock-based code and stop using the database cache.

The direct host has a smaller connection limit, but the Vercel container runtime keeps a long-lived process, so it is fine at this app's scale.

### Environment variables (Production)

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://lopezvantranspo.vercel.app
APP_KEY=base64:<stable-production-key>
PORT=8080

DB_CONNECTION=pgsql
DB_URL=postgres://USER:PASSWORD@db.prisma.io:5432/postgres?sslmode=require
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

LOG_CHANNEL=stderr
LOG_LEVEL=warning

TEXTBEE_API_KEY=<key>
TEXTBEE_DEVICE_ID=<device-id>
TEXTBEE_BASE_URL=https://api.textbee.dev/api/v1

SUPER_ADMIN_EMAIL=<owner-email>
SUPER_ADMIN_PASSWORD=<strong-password>
```

Use a **separate `APP_KEY`** for Preview deployments and never reuse the production key there.

The container filesystem is read-only except `/tmp`, so `Dockerfile.vercel` points the compiled views plus config/route/event/service/package caches at `/tmp/laravel`, and `docker-entrypoint.sh` creates those directories on boot. `PORT=8080` must match the port Caddy listens on.

### Deploy steps
1. Apply `database/changes/010_sessions_cache_tables.sql` and `database/changes/011_activity_logs.sql` using the **direct** URL.
2. Seed the production database once with the direct URL **only if it is empty**: `php artisan db:seed --force`.
3. Set the environment variables above in Vercel (Production and Preview). Name the project `lopezvantranspo` so the default domain matches `APP_URL`.
4. Deploy with `vercel deploy --prod` (or import the Git repository with **Root Directory** set to `van-transport` and framework preset **Other**).
5. Smoke-test `/health` (returns `{"status":"ok","database":"ok"}`), then registration with a real TextBee SMS, operator login, reservations, and the activity logs.

> [!NOTE]
> The container filesystem is ephemeral: sessions, cache, and audit logs live in PostgreSQL, and application logs go to Vercel runtime logs via `LOG_CHANNEL=stderr`. Never run `php artisan migrate` in any environment.
