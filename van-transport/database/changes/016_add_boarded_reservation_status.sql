-- ============================================================================
-- 016_add_boarded_reservation_status.sql
-- Adds the 'boarded' reservation status and updates seat/user partial unique
-- indexes so boarded passengers continue to hold their seat and daily slot.
-- Safe to run repeatedly inside a single transaction.
-- ============================================================================

BEGIN;

DO $$
DECLARE
  constraint_name TEXT;
BEGIN
  FOR constraint_name IN
    SELECT c.conname
    FROM pg_constraint c
    JOIN pg_class t ON t.oid = c.conrelid
    WHERE t.relname = 'reservations'
      AND c.contype = 'c'
      AND (
        pg_get_constraintdef(c.oid) ILIKE '%status%'
        OR c.conname IN ('chk_reservations_status', 'chk_reservations_active_seat', 'reservations_status_check')
      )
  LOOP
    EXECUTE format('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS %I', constraint_name);
  END LOOP;
END $$;

ALTER TABLE reservations
  ADD CONSTRAINT chk_reservations_status
  CHECK (status IN ('active', 'boarded', 'cancelled', 'no_show'));

ALTER TABLE reservations
  ADD CONSTRAINT chk_reservations_active_seat
  CHECK (status NOT IN ('active', 'boarded') OR seat_number IS NOT NULL);

DROP INDEX IF EXISTS reservations_one_active_per_user;
CREATE UNIQUE INDEX reservations_one_active_per_user
  ON reservations (trip_id, travel_date, user_id)
  WHERE status IN ('active', 'boarded');

DROP INDEX IF EXISTS reservations_one_active_per_user_date;
CREATE UNIQUE INDEX reservations_one_active_per_user_date
  ON reservations (user_id, travel_date)
  WHERE status IN ('active', 'boarded');

DROP INDEX IF EXISTS reservations_unique_active_seat;
CREATE UNIQUE INDEX reservations_unique_active_seat
  ON reservations (trip_id, travel_date, seat_number)
  WHERE status IN ('active', 'boarded') AND seat_number IS NOT NULL;

COMMIT;
