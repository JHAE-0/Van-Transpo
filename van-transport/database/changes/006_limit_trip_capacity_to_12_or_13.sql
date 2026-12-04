-- =========================================================
-- 006_limit_trip_capacity_to_12_or_13.sql
-- Limits every trip to 12 or 13 seats.
-- Existing 14/16-seat trips become 13-seat trips.
-- Active reservations that no longer fit are cancelled and
-- their seat numbers are cleared so they can be restored later.
-- Run this once against an existing hosted database.
-- =========================================================

DO $$
DECLARE
  cancelled_count INTEGER;
BEGIN
  UPDATE public.reservations AS r
  SET status = 'cancelled',
      seat_number = NULL,
      updated_at = NOW()
  FROM public.trips AS t
  WHERE t.id = r.trip_id
    AND r.status = 'active'
    AND r.seat_number > CASE WHEN t.capacity = 12 THEN 12 ELSE 13 END;

  GET DIAGNOSTICS cancelled_count = ROW_COUNT;
  RAISE NOTICE 'Cancelled % active reservation(s) that no longer fit the new trip capacity.', cancelled_count;

  UPDATE public.trips
  SET capacity = 13,
      updated_at = NOW()
  WHERE capacity NOT IN (12, 13);

  IF EXISTS (
    SELECT 1
    FROM public.reservations AS r
    JOIN public.trips AS t ON t.id = r.trip_id
    WHERE r.status = 'active'
      AND r.seat_number > t.capacity
  ) THEN
    RAISE EXCEPTION 'Active reservations still exceed their trip capacity.';
  END IF;

  IF NOT EXISTS (
    SELECT 1
    FROM pg_constraint
    WHERE conname = 'trips_capacity_only_12_or_13'
      AND conrelid = 'public.trips'::regclass
  ) THEN
    ALTER TABLE public.trips
      ADD CONSTRAINT trips_capacity_only_12_or_13
      CHECK (capacity IN (12, 13));
  END IF;
END
$$;
