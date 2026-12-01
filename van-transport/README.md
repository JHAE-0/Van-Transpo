# Map and Reservation System for Van Transport (PUP Lopez)

A web system for commuters and students of Polytechnic University of the Philippines (PUP) Lopez Branch in Lopez, Quezon. It provides an interactive Leaflet map of local van terminals and stops, real-time departure schedules, fares, and seat availability, allowing students to create a commuter account, sign in, and reserve seats online. An administrative portal enables van operators to manage stops, routes, and passenger boarding manifests.

---

## 1. System Features

### Student / Commuter Side
- **Commuter Accounts:** Students register with name, Philippine mobile number, and password, then verify the number with a 6-digit SMS code before signing in. Administrators sign in with email through a separate `/admin/login` page.
- **Interactive Route Map:** Leaflet + OpenStreetMap displaying van terminals and stops across Lopez, Quezon.
- **Schedule & Availability by Date:** Select any travel date (up to 7 days ahead) to view operating trips, departure times, fares, and real-time remaining seat counts.
- **Destination Search:** Instant, case-insensitive partial search (`ILIKE`) for destination towns (e.g. Lucena, Daet, Gumaca, Calauag).
- **Seat Reservations:** Pick your exact seat from a bird's-eye van layout. One seat per trip and date, linked to your account. Passenger name and mobile number come from your profile and cannot be edited during checkout.
- **Overbooking Protection:** Strict database transactions with row-level locking (`lockForUpdate`) prevent overbooking beyond vehicle capacity.
- **Reference Codes:** Automatically generates unambiguous 6-character codes (excluding `0`, `O`, `1`, `I`).
- **My Reservations & Cancellation:** View active, upcoming, past, and cancelled bookings linked to your account, and cancel active reservations online.
- **Departure Cutoff:** Automatically closes reservations 15 minutes prior to scheduled departure.
- **Rate Limiting:** Protects login, registration, phone verification, booking, and cancellation endpoints against spam (5 requests per minute per IP, 3 for resends).

### Administrator / Operator Portal (`/admin`)
- **Protected Dashboard:** Requires an admin account and sign-in through `/admin/login`. Shows today's operating schedule overview with live reservation counts, departure statuses, and quick stats.
- **Stops Management (CRUD):** Add/edit stops with an interactive Leaflet map coordinate picker (click or drag pin to set latitude and longitude).
- **Trips & Schedules (CRUD):** Configure destination, departure time, fare, vehicle capacity, active status, and operating weekdays (Monday–Sunday).
- **Boarding Lists & Manifests:** View booked passenger manifests with each passenger's seat number per trip and travel date, plus one-click status updates (`no_show`, `cancelled`, or restore `active`).
- **Safe Cascading Deletions:** Explicit confirmation prompts detailing that deleting a stop or trip removes associated passenger reservations.

### Out of Scope (By Design)
- Online card/e-wallet payments (commuters pay fare directly to the van driver upon boarding).
- Live GPS vehicle tracking or arrival prediction.
- Non-van transit modes (buses, jeepneys, tricycles).
- Routes outside Lopez pickup points.
- Social media / Google OAuth login (accounts use mobile number + password).

---

## 2. Technology Stack & Architecture

- **Backend / Web UI:** Laravel (PHP 8.2+) with Blade templates and Tailwind CSS (no SPA framework).
- **Database:** Hosted PostgreSQL (Prisma Postgres) accessed via Laravel `pgsql` driver and Eloquent models with SSL.
- **Mapping:** Leaflet.js with OpenStreetMap tiles (no API keys required).
- **Schema Management:** Manual SQL schema files. Laravel migrations (`php artisan migrate`) are intentionally disabled to preserve hosted table control.
- **Cache & Sessions:** File-based session and cache storage (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`) requiring zero auxiliary database tables.
- **Timezone:** `Asia/Manila`.

---

## 3. Prerequisites

Before installing, ensure your development or server environment has:
- **PHP 8.2+** (PHP 8.2, 8.3, 8.4, or 8.5)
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

# Non-database drivers (required)
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

# Administrator Account Initial Credentials (used by seeder)
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=your-secure-admin-password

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
> In `local` and `testing`, if TextBee is not configured or an SMS request fails, registration continues and the verification page shows the demo code. Production still blocks registration when SMS delivery fails.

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
```
If `002_require_account_for_reservations.sql` was already applied, apply `003_allow_guest_reservations.sql` first, then `004_require_account_for_reservations.sql`. The final schema requires `reservations.user_id` (account-only reservations) while enforcing one active reservation per contact number and one active reservation per user for each trip and travel date.
`005_add_reservation_seat_number.sql` enables per-seat reservations. It is idempotent and adds `reservations.seat_number`, the active-seat check constraint, and the unique seat index. Run it after the account-unification scripts.
> [!CAUTION]
> **DO NOT** run `php artisan migrate` or `php artisan migrate:fresh`. Database schema is managed strictly via SQL.

### Step 5: Seed Sample Demonstration Data
Run the Laravel seeder to create sample Lopez van stops, recurring trip schedules, and the initial administrator account:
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
- **Admin Portal:** Sign in at [http://localhost:8000/admin/login](http://localhost:8000/admin/login) using the seeded `ADMIN_EMAIL` and `ADMIN_PASSWORD`, then open [http://localhost:8000/admin](http://localhost:8000/admin)

---

## 5. Automated Feature Tests

The application includes automated feature tests covering all core business logic using `DatabaseTransactions` (all test transactions are rolled back, leaving zero test rows behind):
```bash
php artisan test --compact
```

Test coverage includes:
- **Account Authentication:** Student registration with TextBee phone verification, mobile-number login normalization, separate admin email login, logout, and guest redirects.
- **Account-Only Reservations:** Guests cannot submit reservations; every booking is linked to the signed-in student's account.
- **Seats Left Calculation:** Accurate capacity deduction, cancelled/no-show isolation, date isolation.
- **Seat Selection:** Van layout totals match capacity, taken seats cannot be chosen, and the chosen seat is saved and shown on the confirmation.
- **Overbooking Prevention:** Concurrency locking and capacity threshold rejection.
- **Duplicate Active Reservation Rule:** Restricts multiple active bookings per account per trip/date while allowing re-booking if cancelled.
- **Departure Cutoff Rule:** Rejects bookings past travel dates, beyond 7 days, or within 15 minutes of departure.
- **My Reservations:** Shows only the signed-in user's bookings and separates active/upcoming from past/cancelled.
- **Cancel Reservation:** Cancels only the signed-in user's active booking; restores available seats upon cancellation.
- **Admin Route Protection:** Guests are redirected to `/admin/login`; students receive `403` on `/admin/*` endpoints.

---

## 6. How to Modify the Database Schema

To apply future schema alterations:
1. Create a numbered SQL migration script in `database/changes/` (for example `001_add_column.sql`).
2. Execute the SQL directly in your Prisma Postgres or PostgreSQL database console.
3. Update the corresponding Eloquent model `$fillable`, `$casts`, and relations to match the new schema.
4. **Never run `php artisan migrate`**, as Laravel default migrations are deleted to protect the custom hosted schema.

---

## 7. Sample Data Notice

All seeded stops (PUP Lopez Campus Hub, Lopez Grand Central Terminal, Town Plaza Stop, Maharlika Junction, Brgy. Magsaysay Crossing) and trip destinations are placeholder demonstration data for testing transit workflows. They can be edited or replaced with live commercial terminal data via the Admin portal.
