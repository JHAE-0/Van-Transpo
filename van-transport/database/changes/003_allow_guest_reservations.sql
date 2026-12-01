-- Align existing databases with the current schema, where reservations may
-- optionally be linked to a user account.
ALTER TABLE reservations ALTER COLUMN user_id DROP NOT NULL;

CREATE UNIQUE INDEX IF NOT EXISTS reservations_one_active_per_contact
  ON reservations (trip_id, travel_date, contact_number)
  WHERE status = 'active';

CREATE INDEX IF NOT EXISTS reservations_user_id_idx
  ON reservations (user_id);

CREATE UNIQUE INDEX IF NOT EXISTS reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status = 'active' AND user_id IS NOT NULL;
