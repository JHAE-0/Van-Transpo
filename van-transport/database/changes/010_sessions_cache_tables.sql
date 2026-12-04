-- =========================================================
-- 010_sessions_cache_tables.sql
-- Adds the database-backed session and cache tables required
-- when the app runs on an ephemeral filesystem (e.g. Vercel
-- containers). Laravel's default file drivers cannot survive
-- a stateless deployment, so sessions and cache move to the
-- existing PostgreSQL database.
-- Run this once against an existing hosted database.
-- =========================================================

CREATE TABLE IF NOT EXISTS sessions (
  id            VARCHAR(255) PRIMARY KEY,
  user_id       BIGINT NULL,
  ip_address    VARCHAR(45) NULL,
  user_agent    TEXT NULL,
  payload       TEXT NOT NULL,
  last_activity INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS sessions_user_id_index
  ON sessions (user_id);

CREATE INDEX IF NOT EXISTS sessions_last_activity_index
  ON sessions (last_activity);

CREATE TABLE IF NOT EXISTS cache (
  "key"      VARCHAR(255) PRIMARY KEY,
  value      TEXT NOT NULL,
  expiration INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS cache_locks (
  "key"      VARCHAR(255) PRIMARY KEY,
  owner      VARCHAR(255) NOT NULL,
  expiration INTEGER NOT NULL
);
