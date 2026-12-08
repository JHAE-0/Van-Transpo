-- ============================================================================
-- 015_unique_stop_name_and_missing_indexes.sql
-- Adds the missing UNIQUE (name) constraint on stops (matching app validation)
-- and ensures the sessions and activity_logs indexes declared in schema.sql
-- exist on upgraded databases.
-- Safe to run repeatedly inside a single transaction.
-- ============================================================================

BEGIN;

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'uq_stops_name'
      AND conrelid = 'stops'::regclass
  ) THEN
    IF EXISTS (
      SELECT 1 FROM stops
      GROUP BY name
      HAVING COUNT(*) > 1
    ) THEN
      RAISE EXCEPTION 'Cannot add uq_stops_name: duplicate stop names exist in stops.';
    END IF;

    ALTER TABLE stops
      ADD CONSTRAINT uq_stops_name UNIQUE (name);
  END IF;
END $$;

CREATE INDEX IF NOT EXISTS sessions_user_id_index
  ON sessions (user_id);

CREATE INDEX IF NOT EXISTS sessions_last_activity_index
  ON sessions (last_activity);

CREATE INDEX IF NOT EXISTS activity_logs_created_at_idx
  ON activity_logs (created_at);

COMMIT;
