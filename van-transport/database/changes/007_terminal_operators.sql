-- =========================================================
-- 007_terminal_operators.sql
-- Converts the single "admin" role into a multi-tenant
-- Terminal Operator model:
--   * users.terminal_id links an operator to one terminal (a stop)
--   * users.is_active lets the system owner deactivate accounts
--   * roles become: student, operator, super_admin
-- Run this once against an existing hosted database.
-- =========================================================

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public'
      AND table_name = 'users'
      AND column_name = 'terminal_id'
  ) THEN
    ALTER TABLE public.users
      ADD COLUMN terminal_id INTEGER REFERENCES public.stops (id) ON DELETE SET NULL;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public'
      AND table_name = 'users'
      AND column_name = 'is_active'
  ) THEN
    ALTER TABLE public.users
      ADD COLUMN is_active BOOLEAN NOT NULL DEFAULT TRUE;
  END IF;

  -- The old constraints reject the new role names, so drop them first.
  ALTER TABLE public.users DROP CONSTRAINT IF EXISTS users_role_check;
  ALTER TABLE public.users DROP CONSTRAINT IF EXISTS users_student_phone_required;

  -- Promote the existing administrator to the system owner role.
  UPDATE public.users
  SET role = 'super_admin',
      updated_at = NOW()
  WHERE role = 'admin';

  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'users_role_check'
      AND conrelid = 'public.users'::regclass
  ) THEN
    ALTER TABLE public.users
      ADD CONSTRAINT users_role_check
      CHECK (role IN ('student', 'operator', 'super_admin'));
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'users_staff_phone_not_required'
      AND conrelid = 'public.users'::regclass
  ) THEN
    ALTER TABLE public.users
      ADD CONSTRAINT users_staff_phone_not_required
      CHECK (role IN ('operator', 'super_admin') OR phone IS NOT NULL);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'users_operator_requires_terminal'
      AND conrelid = 'public.users'::regclass
  ) THEN
    ALTER TABLE public.users
      ADD CONSTRAINT users_operator_requires_terminal
      CHECK (role <> 'operator' OR terminal_id IS NOT NULL);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM pg_indexes
    WHERE schemaname = 'public'
      AND tablename = 'users'
      AND indexname = 'users_terminal_id_idx'
  ) THEN
    CREATE INDEX users_terminal_id_idx ON public.users (terminal_id);
  END IF;
END
$$;
