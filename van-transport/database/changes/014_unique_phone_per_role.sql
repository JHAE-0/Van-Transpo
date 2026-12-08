-- ============================================================================
-- 014_unique_phone_per_role.sql
-- Allows the same phone number to exist on both a student account and an
-- operator account (one per role), while preventing duplicates within a role.
-- ============================================================================

BEGIN;

ALTER TABLE users DROP CONSTRAINT IF EXISTS uq_users_phone;
ALTER TABLE users DROP CONSTRAINT IF EXISTS users_phone_key;
DROP INDEX IF EXISTS users_phone_unique;

DO $$
BEGIN
  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'uq_users_role_phone') THEN
    ALTER TABLE users ADD CONSTRAINT uq_users_role_phone UNIQUE (role_id, phone);
  END IF;
END $$;

COMMIT;
