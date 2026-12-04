-- =========================================================
-- 011_activity_logs.sql
-- Moves the activity/audit log from the local JSONL file into
-- PostgreSQL so entries persist across stateless deployments.
-- Actor and terminal details are stored as snapshots (no
-- foreign keys) so history survives account/terminal deletion.
-- Run this once against an existing hosted database.
-- =========================================================

CREATE TABLE IF NOT EXISTS activity_logs (
  id            BIGSERIAL PRIMARY KEY,
  actor_id      INTEGER NULL,
  actor_name    TEXT NULL,
  actor_email   TEXT NULL,
  actor_role    TEXT NULL,
  terminal_id   INTEGER NULL,
  terminal_name TEXT NULL,
  action        TEXT NOT NULL,
  description   TEXT NOT NULL,
  method        VARCHAR(10) NOT NULL DEFAULT 'GET',
  path          TEXT NOT NULL DEFAULT '/',
  ip_address    VARCHAR(45) NULL,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS activity_logs_created_at_idx
  ON activity_logs (created_at);

CREATE INDEX IF NOT EXISTS activity_logs_actor_role_idx
  ON activity_logs (actor_role);

CREATE INDEX IF NOT EXISTS activity_logs_terminal_id_idx
  ON activity_logs (terminal_id);
