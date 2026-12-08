-- ============================================================================
-- 012_normalize_schema.sql
-- Migrates the existing PostgreSQL database to the normalized 3NF schema:
--   - Lookup tables: roles, days_of_week, destinations
--   - users: role_id, first_name, middle_initial, last_name (drops name, role, terminal_id)
--   - operator_terminals: (user_id, stop_id, assigned_at)
--   - trips: destination_id (drops destination, days_of_week)
--   - trip_operating_days: (trip_id, day_id)
--   - reservations: drops redundant name & contact_number
--   - activity_logs: drops redundant actor/terminal snapshot columns, adds FKs
-- Safe to run repeatedly inside a single transaction.
-- ============================================================================

BEGIN;

-- 1. Lookup Tables
CREATE TABLE IF NOT EXISTS roles (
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

CREATE TABLE IF NOT EXISTS days_of_week (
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

CREATE TABLE IF NOT EXISTS destinations (
  id   SERIAL,
  name TEXT NOT NULL,
  CONSTRAINT pk_destinations PRIMARY KEY (id),
  CONSTRAINT uq_destinations_name UNIQUE (name)
);

CREATE TABLE IF NOT EXISTS operator_terminals (
  user_id     INTEGER NOT NULL,
  stop_id     INTEGER NOT NULL,
  assigned_at TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  CONSTRAINT pk_operator_terminals PRIMARY KEY (user_id),
  CONSTRAINT fk_operator_terminals_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_operator_terminals_stop FOREIGN KEY (stop_id) REFERENCES stops (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS operator_terminals_stop_id_idx ON operator_terminals (stop_id);

CREATE TABLE IF NOT EXISTS trip_operating_days (
  trip_id INTEGER NOT NULL,
  day_id  SMALLINT NOT NULL,
  CONSTRAINT pk_trip_operating_days PRIMARY KEY (trip_id, day_id),
  CONSTRAINT fk_trip_operating_days_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
  CONSTRAINT fk_trip_operating_days_day FOREIGN KEY (day_id) REFERENCES days_of_week (id) ON DELETE CASCADE
);

-- 2. Normalize users & operator_terminals
DO $$
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'role'
  ) THEN
    ALTER TABLE users
      ADD COLUMN IF NOT EXISTS role_id INTEGER,
      ADD COLUMN IF NOT EXISTS first_name TEXT,
      ADD COLUMN IF NOT EXISTS middle_initial VARCHAR(5),
      ADD COLUMN IF NOT EXISTS last_name TEXT;

    UPDATE users u
    SET role_id = r.id
    FROM roles r
    WHERE r.name = u.role
      AND u.role_id IS NULL;

    -- Parse full name into first_name, optional middle_initial, and last_name
    UPDATE users
    SET
      first_name = COALESCE(
        first_name,
        CASE
          WHEN TRIM(name) ~ '^.+\s+[A-Za-z]{1,4}\.\s+\S+$' THEN
            REGEXP_REPLACE(TRIM(name), '\s+[A-Za-z]{1,4}\.\s+\S+$', '')
          WHEN POSITION(' ' IN TRIM(name)) > 0 THEN
            REGEXP_REPLACE(TRIM(name), '\s+\S+$', '')
          ELSE
            TRIM(name)
        END
      ),
      middle_initial = COALESCE(
        middle_initial,
        CASE
          WHEN TRIM(name) ~ '^.+\s+[A-Za-z]{1,4}\.\s+\S+$' THEN
            UPPER(SUBSTRING(TRIM(name) FROM '\s+([A-Za-z]{1,4})\.\s+\S+$'))
          ELSE
            NULL
        END
      ),
      last_name = COALESCE(
        last_name,
        CASE
          WHEN POSITION(' ' IN TRIM(name)) > 0 THEN
            SUBSTRING(TRIM(name) FROM '(\S+)$')
          ELSE
            TRIM(name)
        END
      );

    -- Migrate operator terminal assignments
    IF EXISTS (
      SELECT 1 FROM information_schema.columns
      WHERE table_schema = 'public' AND table_name = 'users' AND column_name = 'terminal_id'
    ) THEN
      INSERT INTO operator_terminals (user_id, stop_id)
      SELECT u.id, u.terminal_id
      FROM users u
      WHERE u.role = 'operator'
        AND u.terminal_id IS NOT NULL
      ON CONFLICT (user_id) DO NOTHING;
    END IF;

    -- Replace masked placeholder phones so uq_users_phone succeeds
    UPDATE users SET phone = NULL WHERE phone = '09*********';

    ALTER TABLE users DROP CONSTRAINT IF EXISTS users_staff_phone_not_required;
    ALTER TABLE users DROP CONSTRAINT IF EXISTS users_operator_requires_terminal;
    DROP INDEX IF EXISTS users_phone_unique;
    DROP INDEX IF EXISTS users_terminal_id_idx;

    ALTER TABLE users
      ALTER COLUMN role_id SET NOT NULL,
      ALTER COLUMN first_name SET NOT NULL,
      ALTER COLUMN last_name SET NOT NULL;

    ALTER TABLE users
      DROP COLUMN IF EXISTS name,
      DROP COLUMN IF EXISTS role,
      DROP COLUMN IF EXISTS terminal_id;
  END IF;
END $$;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_users_role') THEN
    ALTER TABLE users ADD CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'uq_users_phone') THEN
    ALTER TABLE users ADD CONSTRAINT uq_users_phone UNIQUE (phone);
  END IF;
END $$;

CREATE INDEX IF NOT EXISTS users_role_id_idx ON users (role_id);

-- 3. Normalize trips, destinations & trip_operating_days
DO $$
BEGIN
  IF EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public' AND table_name = 'trips' AND column_name = 'destination'
  ) THEN
    INSERT INTO destinations (name)
    SELECT DISTINCT TRIM(destination)
    FROM trips
    WHERE TRIM(destination) <> ''
    ON CONFLICT (name) DO NOTHING;

    ALTER TABLE trips ADD COLUMN IF NOT EXISTS destination_id INTEGER;

    UPDATE trips t
    SET destination_id = d.id
    FROM destinations d
    WHERE d.name = TRIM(t.destination)
      AND t.destination_id IS NULL;

    IF EXISTS (
      SELECT 1 FROM information_schema.columns
      WHERE table_schema = 'public' AND table_name = 'trips' AND column_name = 'days_of_week'
    ) THEN
      INSERT INTO trip_operating_days (trip_id, day_id)
      SELECT t.id, elem::SMALLINT
      FROM trips t
      CROSS JOIN LATERAL jsonb_array_elements_text(t.days_of_week) AS elem
      WHERE elem::INTEGER BETWEEN 1 AND 7
      ON CONFLICT (trip_id, day_id) DO NOTHING;
    END IF;

    DROP INDEX IF EXISTS trips_destination_idx;

    ALTER TABLE trips ALTER COLUMN destination_id SET NOT NULL;

    ALTER TABLE trips
      DROP COLUMN IF EXISTS destination,
      DROP COLUMN IF EXISTS days_of_week;
  END IF;
END $$;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_trips_destination') THEN
    ALTER TABLE trips ADD CONSTRAINT fk_trips_destination FOREIGN KEY (destination_id) REFERENCES destinations (id);
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_trips_fare') THEN
    ALTER TABLE trips ADD CONSTRAINT chk_trips_fare CHECK (fare >= 0);
  END IF;
END $$;

CREATE INDEX IF NOT EXISTS trips_destination_id_idx ON trips (destination_id);

-- 4. Normalize reservations
DROP INDEX IF EXISTS reservations_one_active_per_contact;

ALTER TABLE reservations
  DROP COLUMN IF EXISTS name,
  DROP COLUMN IF EXISTS contact_number;

CREATE UNIQUE INDEX IF NOT EXISTS reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status = 'active';

CREATE UNIQUE INDEX IF NOT EXISTS reservations_one_active_per_user_date
  ON reservations (user_id, travel_date)
  WHERE status = 'active';

CREATE UNIQUE INDEX IF NOT EXISTS reservations_unique_active_seat
  ON reservations (trip_id, travel_date, seat_number)
  WHERE status = 'active' AND seat_number IS NOT NULL;

-- 5. Normalize activity_logs
DROP INDEX IF EXISTS activity_logs_actor_role_idx;

ALTER TABLE activity_logs
  DROP COLUMN IF EXISTS actor_name,
  DROP COLUMN IF EXISTS actor_email,
  DROP COLUMN IF EXISTS actor_role,
  DROP COLUMN IF EXISTS terminal_name;

UPDATE activity_logs al
SET actor_id = NULL
WHERE actor_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM users u WHERE u.id = al.actor_id);

UPDATE activity_logs al
SET terminal_id = NULL
WHERE terminal_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM stops s WHERE s.id = al.terminal_id);

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_activity_logs_actor') THEN
    ALTER TABLE activity_logs
      ADD CONSTRAINT fk_activity_logs_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL;
  END IF;
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'fk_activity_logs_terminal') THEN
    ALTER TABLE activity_logs
      ADD CONSTRAINT fk_activity_logs_terminal FOREIGN KEY (terminal_id) REFERENCES stops (id) ON DELETE SET NULL;
  END IF;
END $$;

CREATE INDEX IF NOT EXISTS activity_logs_actor_id_idx ON activity_logs (actor_id);

COMMIT;
