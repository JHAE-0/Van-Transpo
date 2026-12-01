-- =========================================================
-- 001_unified_users.sql
-- Converts the separate admins table into a unified users
-- table and links reservations to user accounts.
-- Run this once against the existing hosted database.
-- =========================================================

ALTER TABLE admins RENAME TO users;

ALTER TABLE users ADD COLUMN phone TEXT UNIQUE;
ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'student'
  CHECK (role IN ('student', 'admin'));

-- Existing administrator rows become admins.
UPDATE users SET role = 'admin';

-- Students do not need an email address.
ALTER TABLE users ALTER COLUMN email DROP NOT NULL;

-- Students must have a mobile number; admins may omit it.
ALTER TABLE users ADD CONSTRAINT users_student_phone_required
  CHECK (role = 'admin' OR phone IS NOT NULL);

ALTER TABLE reservations
  ADD COLUMN user_id INTEGER REFERENCES users (id) ON DELETE CASCADE;

CREATE INDEX reservations_user_id_idx ON reservations (user_id);

CREATE UNIQUE INDEX reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status = 'active' AND user_id IS NOT NULL;
