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
  capacity       INTEGER NOT NULL CHECK (capacity IN (12, 13)),
  days_of_week   JSONB NOT NULL DEFAULT '[1,2,3,4,5,6,7]',
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW()
);

CREATE INDEX trips_stop_id_idx ON trips (stop_id);
CREATE INDEX trips_destination_idx ON trips (destination);

CREATE TABLE users (
  id             SERIAL PRIMARY KEY,
  name           TEXT NOT NULL,
  email          TEXT UNIQUE,
  phone          TEXT,
  password       TEXT NOT NULL,
  role           TEXT NOT NULL DEFAULT 'student'
                 CHECK (role IN ('student', 'operator', 'super_admin')),
  terminal_id    INTEGER REFERENCES stops (id) ON DELETE SET NULL,
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  remember_token TEXT,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  CONSTRAINT users_staff_phone_not_required
    CHECK (role = 'super_admin' OR phone IS NOT NULL),
  CONSTRAINT users_operator_requires_terminal
    CHECK (role <> 'operator' OR terminal_id IS NOT NULL)
);

CREATE UNIQUE INDEX users_phone_unique
  ON users (phone)
  WHERE phone IS NOT NULL AND phone <> '09*********';

CREATE INDEX users_terminal_id_idx ON users (terminal_id);

CREATE TABLE reservations (
  id             SERIAL PRIMARY KEY,
  trip_id        INTEGER NOT NULL REFERENCES trips (id) ON DELETE CASCADE,
  user_id        INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  travel_date    DATE NOT NULL,
  name           TEXT NOT NULL,
  contact_number TEXT NOT NULL,
  code           TEXT NOT NULL UNIQUE,
  status         TEXT NOT NULL DEFAULT 'active'
                 CHECK (status IN ('active', 'cancelled', 'no_show')),
  seat_number    INTEGER,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  CONSTRAINT reservations_active_requires_seat
    CHECK (status <> 'active' OR seat_number IS NOT NULL)
);

CREATE INDEX reservations_trip_date_status_idx
  ON reservations (trip_id, travel_date, status);

CREATE INDEX reservations_user_id_idx
  ON reservations (user_id);

-- One active reservation per contact number per trip per date
CREATE UNIQUE INDEX reservations_one_active_per_contact
  ON reservations (trip_id, travel_date, contact_number)
  WHERE status = 'active';

-- One active reservation per user per trip per date
CREATE UNIQUE INDEX reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status = 'active' AND user_id IS NOT NULL;

-- One active reservation per user per travel date across all trips
CREATE UNIQUE INDEX reservations_one_active_per_user_date
  ON reservations (user_id, travel_date)
  WHERE status = 'active' AND user_id IS NOT NULL;

-- Two active bookings cannot hold the same seat on the same trip and date
CREATE UNIQUE INDEX reservations_unique_active_seat
  ON reservations (trip_id, travel_date, seat_number)
  WHERE status = 'active' AND seat_number IS NOT NULL;

-- ---------------------------------------------------------------------------
-- Database-backed sessions and cache (required for stateless deployments)
-- ---------------------------------------------------------------------------

CREATE TABLE sessions (
  id            VARCHAR(255) PRIMARY KEY,
  user_id       BIGINT NULL,
  ip_address    VARCHAR(45) NULL,
  user_agent    TEXT NULL,
  payload       TEXT NOT NULL,
  last_activity INTEGER NOT NULL
);

CREATE INDEX sessions_user_id_index
  ON sessions (user_id);

CREATE INDEX sessions_last_activity_index
  ON sessions (last_activity);

CREATE TABLE cache (
  "key"      VARCHAR(255) PRIMARY KEY,
  value      TEXT NOT NULL,
  expiration INTEGER NOT NULL
);

CREATE TABLE cache_locks (
  "key"      VARCHAR(255) PRIMARY KEY,
  owner      VARCHAR(255) NOT NULL,
  expiration INTEGER NOT NULL
);

-- ---------------------------------------------------------------------------
-- Activity / audit log
-- ---------------------------------------------------------------------------

CREATE TABLE activity_logs (
  id            BIGSERIAL PRIMARY KEY,
  actor_id      INTEGER NULL,
  actor_name    TEXT NULL,
  actor_email   TEXT NULL,
  actor_role    TEXT NULL,
  terminal_id   INTEGER NULL,
  terminal_name TEXT NULL,
  action        TEXT NOT NULL,
  description   TEXT NOT NULL,
  method        VARCHAR(10) NOT NULL DEFAULT 'GET',
  path          TEXT NOT NULL DEFAULT '/',
  ip_address    VARCHAR(45) NULL,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX activity_logs_created_at_idx
  ON activity_logs (created_at);

CREATE INDEX activity_logs_actor_role_idx
  ON activity_logs (actor_role);

CREATE INDEX activity_logs_terminal_id_idx
  ON activity_logs (terminal_id);
