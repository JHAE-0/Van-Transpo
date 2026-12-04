# Build Plan: Map and Reservation System for Van Transport

## How to work (read first)

- Work **one phase at a time**. At the end of each phase, run its checks, report what passed and what didn't, then **stop**. Do not start the next phase until I say so.
- If something is unclear or a choice isn't covered here, **ask me**. Do not guess.
- Do not invent real-world data. Seed data (stops, fares, schedules) is placeholder sample data and must be labelled as such.
- **Never ask for, print, echo, or log the database connection string.** I create the `.env` file myself. Any file that gets committed uses placeholders only.
- `.env` must be in `.gitignore`. Commit a `.env.example` with placeholders only.
- Keep it simple: Blade templates and plain controllers. No SPA framework.

## 1. What we are building

A web system for PUP Lopez students commuting in Lopez, Quezon. It shows van stops on an interactive map with each stop's destinations, departure times, and fares. Students register with their name, Philippine mobile number, and password, sign in, and reserve a seat on a trip. A van operator/admin signs in through the same login page to manage stops, trips, and reservations.

**Out of scope (do not build):** online payments, live tracking or arrival prediction, buses/jeepneys/tricycles, routes outside Lopez, social/Google OAuth login.

## 2. Stack and architecture rules

| Layer | Choice |
|---|---|
| Web app / UI | Laravel (latest stable) with Blade templates |
| Database | Prisma Postgres (hosted PostgreSQL) |
| Schema owner | **Me.** I create the tables by running `van-transport/database/schema.sql` in Prisma Postgres |
| DB access in the app | Laravel `pgsql` driver and Eloquent models on the same database |
| Map | Leaflet + OpenStreetMap tiles (no API key) |

Rules that follow from this:

1. **I create and change all tables with SQL. Laravel and opencode never do.** Delete Laravel's default migrations in `van-transport/database/migrations/` (users, cache, jobs). Never run `php artisan migrate`, `migrate:fresh`, or use `RefreshDatabase` in tests, and never run any command that creates, alters, or drops tables. They would wipe or break the schema I manage.
2. Do not install or use Prisma Client or the Prisma CLI in the app. Prisma Postgres is only the hosted database.
3. Keep `QUEUE_CONNECTION=sync`. Use file sessions/cache for local development, but hosted/stateless deployments (e.g. Vercel) must use the `sessions`, `cache`, and `cache_locks` tables from `010_sessions_cache_tables.sql` with `SESSION_DRIVER=database` and `CACHE_STORE=database`. These tables are managed through the SQL change scripts, never `php artisan migrate`.
4. Tables and columns are **snake_case and plural** so Eloquent works with its defaults.
5. Use one root `.env`: `DATABASE_URL` for the connection string, and `DB_URL=${DATABASE_URL}` plus `DB_CONNECTION=pgsql` and `DB_SSLMODE=require` for Laravel. Verify the connection actually works over SSL.
6. Laravel timezone is `Asia/Manila`. Always set `created_at` / `updated_at` from Laravel (Eloquent does this; in seeders set them explicitly with `now()`).

## 3. Assumptions (my decisions are still open; build to these)

These come from the Overview file's open decisions. Build to them unless I say otherwise.

- Vans run on repeating weekly schedules, so a reservation is for a **specific travel date**.
- **One seat per reservation.**
- A student can reserve up to **7 days ahead** (configurable) and up to **15 minutes before departure** (configurable).
- A reservation holds its seat until the trip's departure. There is **no scheduler or cron**. A reservation whose departure time has passed is shown as expired; it simply no longer matters for availability.
- **One admin role** (no separate operator role). The admin account is created by a seeder, with no registration screen.
- Students self-register with a name, Philippine mobile number, and password. Login is required before reserving a seat; guest checkout is not supported.
- English only.

## 4. Data model (SQL)

I create the tables myself by running this SQL in Prisma Postgres. In Phase 2, save it as `van-transport/database/schema.sql` exactly as written. **Do not run it.**

> **Current schema:** The SQL below is the original Phase 2 design with a separate `admins` table and guest reservations. The current schema is in `van-transport/database/schema.sql`: a unified `users` table with a `role` column and an optional `reservations.user_id`. Existing databases should apply `van-transport/database/changes/001_unified_users.sql` and `van-transport/database/changes/003_allow_guest_reservations.sql`. If `002_require_account_for_reservations.sql` was already applied, script 003 restores the current nullable-user behavior.

```sql
CREATE TABLE stops (
  id          SERIAL PRIMARY KEY,
  name        TEXT NOT NULL,
  description TEXT,
  latitude    NUMERIC(9, 6) NOT NULL,
  longitude   NUMERIC(9, 6) NOT NULL,
  created_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMP(0) NOT NULL DEFAULT NOW()
);

CREATE TABLE trips (
  id             SERIAL PRIMARY KEY,
  stop_id        INTEGER NOT NULL REFERENCES stops (id) ON DELETE CASCADE,
  destination    TEXT NOT NULL,
  departure_time TIME(0) NOT NULL,
  fare           NUMERIC(8, 2) NOT NULL,
  capacity       INTEGER NOT NULL CHECK (capacity > 0),
  days_of_week   JSONB NOT NULL DEFAULT '[1,2,3,4,5,6,7]',
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW()
);

CREATE INDEX trips_stop_id_idx ON trips (stop_id);
CREATE INDEX trips_destination_idx ON trips (destination);

CREATE TABLE reservations (
  id             SERIAL PRIMARY KEY,
  trip_id        INTEGER NOT NULL REFERENCES trips (id) ON DELETE CASCADE,
  travel_date    DATE NOT NULL,
  name           TEXT NOT NULL,
  contact_number TEXT NOT NULL,
  code           TEXT NOT NULL UNIQUE,
  status         TEXT NOT NULL DEFAULT 'active'
                 CHECK (status IN ('active', 'cancelled', 'no_show')),
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW()
);

CREATE INDEX reservations_trip_date_status_idx
  ON reservations (trip_id, travel_date, status);

-- One active reservation per contact number per trip per date
CREATE UNIQUE INDEX reservations_one_active_per_contact
  ON reservations (trip_id, travel_date, contact_number)
  WHERE status = 'active';

CREATE TABLE admins (
  id             SERIAL PRIMARY KEY,
  name           TEXT NOT NULL,
  email          TEXT NOT NULL UNIQUE,
  password       TEXT NOT NULL,
  remember_token TEXT,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW()
);
```

Notes:

- `days_of_week` holds ISO weekday numbers (Monday = 1 ... Sunday = 7).
- `status` is plain text limited to `active`, `cancelled`, and `no_show` by a CHECK constraint. Validate it in the app too.
- Timestamps are set by Laravel. The database defaults are only a fallback.
- **Future schema changes:** write a new numbered SQL file in `van-transport/database/changes/` (for example `001_add_column.sql`), tell me, and I run it myself. Then update the Eloquent models to match. Never run schema changes yourself.

## 5. Build phases

### Phase 0: Environment check

- Verify PHP 8.2+, Composer, Node.js and npm, and that the `pdo_pgsql` PHP extension is enabled.
- Report anything missing. Do not install system packages without asking.

**Check:** a short report of versions and what is missing.

### Phase 1: Laravel scaffold and database connection

- Download and install Laravel with `composer create-project laravel/laravel` (latest stable). Create it in the current folder if that folder is empty; otherwise create it in a new `van-transport/` folder and tell me.
- Run `composer install` and `npm install` if they weren't already run by the installer.
- Confirm the fresh app runs with `php artisan serve` (the Laravel welcome page loads) before changing anything.
- Then set the timezone, app name, and the `.env.example` placeholders (no real values).
- Apply architecture rules 1 to 3 and 5 from section 2: remove default migrations, switch session/cache/queue to non-database drivers, configure `pgsql` through `DB_URL`.
- Add `.env` to `.gitignore` if it is not already there.
- Stop and tell me to fill in my own `.env`. Do not ask me to paste the connection string.

**Check:** the fresh Laravel app served its welcome page, and later `php artisan db:show` connects successfully using SSL.

### Phase 2: Database tables (I create them with SQL)

- Save the SQL from section 4 as `van-transport/database/schema.sql`, exactly as written.
- **Do not run it**, and do not run any Prisma, Artisan, or other command that creates, alters, or drops tables.
- Tell me the file is ready, then stop. I will run it myself in Prisma Postgres.
- When I say the tables are created, verify them with **read-only** queries only (for example through `php artisan tinker` or `DB::select`): the four tables exist with the expected columns, and the `reservations_one_active_per_contact` index exists. Report the table, column, and index names, not any connection details.
- If anything differs from section 4, tell me exactly what is different and give me corrected SQL to run. Do not fix it yourself.

**Check:** all four tables, their columns, and the partial unique index are confirmed with read-only queries.

### Phase 3: Eloquent models and seed data

- Create models `Stop`, `Trip`, `Reservation`, `User` with explicit `$table`, relationships, casts (`days_of_week` as array, `departure_time` handled as a time string, `travel_date` as date, `fare` as decimal), and `$fillable`.
- Configure authentication to use the unified `User` model, with an `isAdmin()` check based on the `role` column.
- Create a seeder for **sample data**: 4 to 5 stops around Lopez, Quezon (the town proper is roughly 13.88, 122.26; verify before use) with a few trips each. Label them clearly as sample data. Create the admin from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`, hashed with `Hash::make`, with no default password in code.

**Check:** `php artisan db:seed` works and can be run twice without duplicating rows or erroring.

### Phase 4: Student side, map and search

Routes:

| Route | Purpose |
|---|---|
| `GET /` | Home page with the stop map |
| `GET /stops.json` | Stops with their trips, for the map |
| `GET /stops/{stop}` | Stop details page |
| `GET /search?destination=` | Search results by destination |

Requirements:

- Leaflet loaded through Vite (npm). Fix the known default marker icon path issue with bundlers.
- OpenStreetMap tiles with the attribution "© OpenStreetMap contributors" visible.
- Map centred on Lopez, Quezon. A marker per stop; clicking it shows destinations, departure times, fares, and seats left for the selected date.
- A date selector (default today, up to the 7-day limit). Seats left = trip capacity minus active reservations for that trip and date.
- Search is case-insensitive partial match on destination (`ILIKE`). Results list trip, stop to board at, departure time, fare, and seats left, with a Reserve button.
- Only trips that are active and run on the selected weekday are shown. Trips already past their cutoff for today are shown as unavailable.
- Mobile-first layout. Include empty states ("No trips found").

**Check:** map loads with markers, popups show correct data, search returns expected results for sample destinations.

### Phase 5: Reservations

Routes:

| Route | Purpose |
|---|---|
| `GET /trips/{trip}/reserve?date=` | Reservation form |
| `POST /trips/{trip}/reserve` | Create a reservation |
| `GET /reservation/confirmation` | Shows the code after creation (from session flash, not guessable by URL) |
| `GET /reservation/lookup` and `POST /reservation/lookup` | Find a reservation by code + contact number |
| `POST /reservation/cancel` | Cancel by code + contact number |

Rules:

- Login is required. Passenger name and contact number come from the authenticated student's account (name plus a `09XXXXXXXXX` mobile number); there are no guest name/contact fields.
- The trip must be active and run on the chosen weekday. The date must be today up to 7 days ahead. Reject if the cutoff before departure has passed.
- **Prevent overbooking:** inside a database transaction, lock the trip row (`lockForUpdate`), count active reservations for that trip and date, and reject if the count has reached capacity.
- Handle the partial unique index violation (same contact number already holds an active seat on this trip and date) with a friendly error.
- Generate a 6-character code from an unambiguous alphabet (no `0`, `O`, `1`, `I`), unique, retrying on collision.
- Rate limit the reservation and lookup endpoints (for example 5 per minute per IP).
- Show a short privacy notice on the form: only a name and contact number are collected, and they are used only for this reservation.
- My Reservations, lookup, and cancel operate only on the signed-in student's own reservations. Cancel sets status to `cancelled`.

**Check:** reserve a seat, see seats left drop, hit capacity and get rejected, make a duplicate and get rejected, cancel and see the seat return.

### Phase 6: Admin module

- Login at `/login` using the unified `User` model (admins sign in with email, students with mobile number), logout, and middleware protecting every `/admin/*` route.
- Dashboard: today's trips with reservation counts.
- CRUD for stops (with latitude and longitude; a small Leaflet picker to click a location is a nice-to-have) and trips (destination, departure time, fare, capacity, days of week, active toggle). Validate all input.
- Reservations page: choose a trip and date to see a **boarding list** (name, contact number, code, status). The admin can mark `no_show` or `cancelled`.
- Deleting a stop or trip that has reservations must ask for confirmation and explain that the reservations will be deleted too.

**Check:** log in, create and edit a stop and a trip, see them on the student map, view and update a boarding list. Unauthenticated access to `/admin` redirects to login.

### Phase 7: Tests

- Feature tests with PHPUnit or Pest covering: seats left calculation, overbooking prevention, duplicate contact rule, cutoff rule, lookup and cancel, and admin route protection.
- Tests must use `DatabaseTransactions` (rolled back after each test). **Never** `RefreshDatabase`.
- Tests run against the same hosted database, so every test must clean up after itself. Tell me if a separate test database would be safer.

**Check:** all tests pass and leave no rows behind.

### Phase 8: Polish and README

- Review every page on a narrow (phone-sized) viewport.
- Friendly 404 and error pages.
- `README.md` with setup steps: prerequisites, `.env` setup using `.env.example`, `npm install`, running `van-transport/database/schema.sql` in Prisma Postgres, `php artisan db:seed`, how to run the app, and how to change the schema (write a SQL file, run it, then update the Eloquent model).

**Check:** a fresh clone can be set up from the README alone.

## 6. Definition of done

- Every feature in section 1's description works as listed, and nothing from the out-of-scope list was built.
- No credentials in any committed file.
- Tests pass, and the README is accurate.
- All sample data is clearly marked and easy to replace with real stops, fares, and schedules.