-- =========================================================
-- 008_one_active_reservation_per_user_per_date.sql
-- Enforces that each student account can hold at most one
-- active reservation per travel date across all trips.
-- Run this once against an existing hosted database.
-- =========================================================

DO $$
DECLARE
  duplicate_count INTEGER;
BEGIN
  SELECT COUNT(*) INTO duplicate_count
  FROM (
    SELECT user_id, travel_date
    FROM public.reservations
    WHERE status = 'active'
      AND user_id IS NOT NULL
    GROUP BY user_id, travel_date
    HAVING COUNT(*) > 1
  ) AS duplicates;

  IF duplicate_count > 0 THEN
    RAISE EXCEPTION 'Cannot enforce one-per-date reservation limit: % user/date pair(s) currently have multiple active reservations. Cancel duplicates first.',
      duplicate_count;
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM pg_indexes
    WHERE schemaname = 'public'
      AND tablename = 'reservations'
      AND indexname = 'reservations_one_active_per_user_date'
  ) THEN
    CREATE UNIQUE INDEX reservations_one_active_per_user_date
      ON public.reservations (user_id, travel_date)
      WHERE status = 'active' AND user_id IS NOT NULL;
  END IF;
END
$$;
