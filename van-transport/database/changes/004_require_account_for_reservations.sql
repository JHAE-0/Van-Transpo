-- =========================================================
-- 004_require_account_for_reservations.sql
-- Enforces that every reservation belongs to a user account.
-- Supersedes the nullable behavior introduced by
-- 003_allow_guest_reservations.sql.
-- Run this once against an existing hosted database after
-- 001_unified_users.sql (and 003, if it was applied).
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
