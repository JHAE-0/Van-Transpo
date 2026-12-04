-- =========================================================
-- 009_operator_phone_numbers.sql
-- Requires a phone number for terminal operators:
--   * Sets existing operators without a number to '09*********'
--   * Replaces the full UNIQUE constraint on users.phone with
--     a partial unique index so multiple existing operators
--     can temporarily hold '09*********' while real numbers
--     remain unique
--   * Requires phone IS NOT NULL for students and operators
-- Run this once against an existing hosted database.
-- =========================================================

DO $$
BEGIN
  ALTER TABLE public.users DROP CONSTRAINT IF EXISTS users_phone_key;

  DROP INDEX IF EXISTS public.users_phone_unique;
  CREATE UNIQUE INDEX users_phone_unique
    ON public.users (phone)
    WHERE phone IS NOT NULL AND phone <> '09*********';

  UPDATE public.users
  SET phone = '09*********',
      updated_at = NOW()
  WHERE role = 'operator'
    AND (phone IS NULL OR BTRIM(phone) = '');

  ALTER TABLE public.users DROP CONSTRAINT IF EXISTS users_staff_phone_not_required;

  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'users_staff_phone_not_required'
      AND conrelid = 'public.users'::regclass
  ) THEN
    ALTER TABLE public.users
      ADD CONSTRAINT users_staff_phone_not_required
      CHECK (role = 'super_admin' OR phone IS NOT NULL);
  END IF;
END
$$;
