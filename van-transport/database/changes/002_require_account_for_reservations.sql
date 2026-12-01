-- =========================================================
-- 002_require_account_for_reservations.sql
-- Enforces that every reservation belongs to a user account.
-- Run this once against the existing hosted database after
-- 001_unified_users.sql.
-- =========================================================

-- Abort if any legacy/guest reservations still have no owner.
DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM reservations WHERE user_id IS NULL) THEN
    RAISE EXCEPTION 'Cannot enforce account-only reservations: % reservation(s) have no user_id. Reassign or delete them first.',
      (SELECT COUNT(*) FROM reservations WHERE user_id IS NULL);
  END IF;
END $$;

ALTER TABLE reservations ALTER COLUMN user_id SET NOT NULL;

-- Guest checkout is no longer allowed, so the per-contact duplicate
-- rule is replaced by the per-account rule (reservations_one_active_per_user).
DROP INDEX IF EXISTS reservations_one_active_per_contact;
