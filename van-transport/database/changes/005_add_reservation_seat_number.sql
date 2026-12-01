-- Phase 5 extension: per-seat reservations
-- Run this once in Prisma Postgres before using the seat picker.
-- Kept as a single idempotent DO block because Prisma's SQL editor
-- rolls back multi-statement batches that reference the new column.

DO $$
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = 'public'
      AND table_name = 'reservations'
      AND column_name = 'seat_number'
  ) THEN
    ALTER TABLE public.reservations ADD COLUMN seat_number INTEGER;
  END IF;

  EXECUTE $sql$
    WITH numbered AS (
      SELECT id,
             ROW_NUMBER() OVER (
               PARTITION BY trip_id, travel_date
               ORDER BY created_at, id
             ) AS rn
      FROM public.reservations
      WHERE status = 'active' AND seat_number IS NULL
    )
    UPDATE public.reservations AS r
    SET seat_number = n.rn
    FROM numbered AS n
    WHERE r.id = n.id
  $sql$;

  IF NOT EXISTS (
    SELECT 1 FROM pg_constraint
    WHERE conname = 'reservations_active_requires_seat'
      AND conrelid = 'public.reservations'::regclass
  ) THEN
    ALTER TABLE public.reservations
      ADD CONSTRAINT reservations_active_requires_seat
      CHECK (status <> 'active' OR seat_number IS NOT NULL);
  END IF;

  IF NOT EXISTS (
    SELECT 1 FROM pg_indexes
    WHERE schemaname = 'public'
      AND tablename = 'reservations'
      AND indexname = 'reservations_unique_active_seat'
  ) THEN
    CREATE UNIQUE INDEX reservations_unique_active_seat
      ON public.reservations (trip_id, travel_date, seat_number)
      WHERE status = 'active' AND seat_number IS NOT NULL;
  END IF;
END
$$;
