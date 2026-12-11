
-- 1. Lookup Tables
CREATE TABLE roles (
  id   SERIAL,
  name TEXT NOT NULL,

  CONSTRAINT pk_roles PRIMARY KEY (id),
  CONSTRAINT uq_roles_name UNIQUE (name),
  CONSTRAINT chk_roles_name CHECK (name IN ('student', 'operator', 'super_admin'))
);

INSERT INTO roles (id, name) VALUES
  (1, 'student'),
  (2, 'operator'),
  (3, 'super_admin')
ON CONFLICT (name) DO NOTHING;

SELECT setval(pg_get_serial_sequence('roles', 'id'), COALESCE((SELECT MAX(id) FROM roles), 1));

CREATE TABLE days_of_week (
  id       SMALLINT,
  day_name TEXT NOT NULL,

  CONSTRAINT pk_days_of_week PRIMARY KEY (id),
  CONSTRAINT uq_days_of_week_name UNIQUE (day_name),
  CONSTRAINT chk_days_of_week_id CHECK (id BETWEEN 1 AND 7)
);

INSERT INTO days_of_week (id, day_name) VALUES
  (1, 'Monday'),
  (2, 'Tuesday'),
  (3, 'Wednesday'),
  (4, 'Thursday'),
  (5, 'Friday'),
  (6, 'Saturday'),
  (7, 'Sunday')
ON CONFLICT (id) DO NOTHING;

CREATE TABLE destinations (
  id   SERIAL,
  name TEXT NOT NULL,

  CONSTRAINT pk_destinations PRIMARY KEY (id),
  CONSTRAINT uq_destinations_name UNIQUE (name)
);

-- 2. Core Entities
CREATE TABLE stops (
  id          SERIAL,
  name        TEXT NOT NULL,
  description TEXT,
  latitude    NUMERIC(9, 6) NOT NULL,
  longitude   NUMERIC(9, 6) NOT NULL,
  created_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_stops PRIMARY KEY (id),
  CONSTRAINT uq_stops_name UNIQUE (name)
);

CREATE TABLE users (
  id             SERIAL,
  role_id        INTEGER NOT NULL,
  first_name     TEXT NOT NULL,
  middle_initial VARCHAR(5),
  last_name      TEXT NOT NULL,
  email          TEXT,
  phone          TEXT,
  password       TEXT NOT NULL,
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  remember_token TEXT,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_users PRIMARY KEY (id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id),
  CONSTRAINT uq_users_email UNIQUE (email),
  CONSTRAINT uq_users_role_phone UNIQUE (role_id, phone)
);

CREATE INDEX users_role_id_idx ON users (role_id);

CREATE TABLE operator_terminals (
  user_id     INTEGER NOT NULL,
  stop_id     INTEGER NOT NULL,
  assigned_at TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_operator_terminals PRIMARY KEY (user_id),
  CONSTRAINT fk_operator_terminals_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_operator_terminals_stop FOREIGN KEY (stop_id) REFERENCES stops (id) ON DELETE CASCADE
);

CREATE INDEX operator_terminals_stop_id_idx ON operator_terminals (stop_id);

CREATE TABLE operator_requests (
  id          SERIAL,
  user_id     INTEGER NOT NULL,
  status      TEXT NOT NULL DEFAULT 'pending',
  reviewed_by INTEGER,
  reviewed_at TIMESTAMP(0),
  created_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_operator_requests PRIMARY KEY (id),
  CONSTRAINT uq_operator_requests_user UNIQUE (user_id),
  CONSTRAINT fk_operator_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_operator_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_operator_requests_status CHECK (status IN ('pending', 'approved', 'rejected'))
);

CREATE INDEX operator_requests_status_idx ON operator_requests (status);

CREATE TABLE trips (
  id             SERIAL,
  stop_id        INTEGER NOT NULL,
  destination_id INTEGER NOT NULL,
  departure_time TIME(0) NOT NULL,
  fare           NUMERIC(8, 2) NOT NULL,
  capacity       INTEGER NOT NULL,
  is_active      BOOLEAN NOT NULL DEFAULT TRUE,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_trips PRIMARY KEY (id),
  CONSTRAINT fk_trips_stop FOREIGN KEY (stop_id) REFERENCES stops (id) ON DELETE CASCADE,
  CONSTRAINT fk_trips_destination FOREIGN KEY (destination_id) REFERENCES destinations (id),
  CONSTRAINT chk_trips_fare CHECK (fare >= 0),
  CONSTRAINT chk_trips_capacity CHECK (capacity IN (12, 13))
);

CREATE INDEX trips_stop_id_idx ON trips (stop_id);
CREATE INDEX trips_destination_id_idx ON trips (destination_id);

CREATE TABLE trip_operating_days (
  trip_id INTEGER NOT NULL,
  day_id  SMALLINT NOT NULL,

  CONSTRAINT pk_trip_operating_days PRIMARY KEY (trip_id, day_id),
  CONSTRAINT fk_trip_operating_days_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
  CONSTRAINT fk_trip_operating_days_day FOREIGN KEY (day_id) REFERENCES days_of_week (id) ON DELETE CASCADE
);

CREATE TABLE reservations (
  id          SERIAL,
  trip_id     INTEGER NOT NULL,
  user_id     INTEGER NOT NULL,
  travel_date DATE NOT NULL,
  seat_number INTEGER,
  code        TEXT NOT NULL,
  status      TEXT NOT NULL DEFAULT 'active',
  created_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_reservations PRIMARY KEY (id),
  CONSTRAINT fk_reservations_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
  CONSTRAINT fk_reservations_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT uq_reservations_code UNIQUE (code),
  CONSTRAINT chk_reservations_status CHECK (status IN ('active', 'boarded', 'cancelled', 'no_show')),
  CONSTRAINT chk_reservations_active_seat CHECK (status NOT IN ('active', 'boarded') OR seat_number IS NOT NULL)
);

CREATE INDEX reservations_trip_date_status_idx
  ON reservations (trip_id, travel_date, status);

CREATE INDEX reservations_user_id_idx
  ON reservations (user_id);

-- One active reservation per user per trip per date
CREATE UNIQUE INDEX reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status IN ('active', 'boarded');

-- One active reservation per user per travel date across all trips
CREATE UNIQUE INDEX reservations_one_active_per_user_date
  ON reservations (user_id, travel_date)
  WHERE status IN ('active', 'boarded');

-- Two active bookings cannot hold the same seat on the same trip and date
CREATE UNIQUE INDEX reservations_unique_active_seat
  ON reservations (trip_id, travel_date, seat_number)
  WHERE status IN ('active', 'boarded') AND seat_number IS NOT NULL;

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
  id          BIGSERIAL,
  actor_id    INTEGER,
  terminal_id INTEGER,
  action      TEXT NOT NULL,
  description TEXT NOT NULL,
  method      VARCHAR(10) NOT NULL DEFAULT 'GET',
  path        TEXT NOT NULL DEFAULT '/',
  ip_address  VARCHAR(45),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_activity_logs PRIMARY KEY (id),
  CONSTRAINT fk_activity_logs_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_activity_logs_terminal FOREIGN KEY (terminal_id) REFERENCES stops (id) ON DELETE SET NULL
);

CREATE INDEX activity_logs_created_at_idx
  ON activity_logs (created_at);

CREATE INDEX activity_logs_actor_id_idx
  ON activity_logs (actor_id);

CREATE INDEX activity_logs_terminal_id_idx
  ON activity_logs (terminal_id);
