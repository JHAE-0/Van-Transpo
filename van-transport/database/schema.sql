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

CREATE TABLE users (
  id             SERIAL PRIMARY KEY,
  name           TEXT NOT NULL,
  email          TEXT UNIQUE,
  phone          TEXT UNIQUE,
  password       TEXT NOT NULL,
  role           TEXT NOT NULL DEFAULT 'student'
                 CHECK (role IN ('student', 'admin')),
  remember_token TEXT,
  created_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at     TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  CONSTRAINT users_student_phone_required
    CHECK (role = 'admin' OR phone IS NOT NULL)
);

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

-- Two active bookings cannot hold the same seat on the same trip and date
CREATE UNIQUE INDEX reservations_unique_active_seat
  ON reservations (trip_id, travel_date, seat_number)
  WHERE status = 'active' AND seat_number IS NOT NULL;
