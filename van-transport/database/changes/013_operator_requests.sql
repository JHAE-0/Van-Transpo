-- ============================================================================
-- 013_operator_requests.sql
-- Adds operator_requests table to track self-registered operator approvals.
-- ============================================================================

BEGIN;

CREATE TABLE IF NOT EXISTS operator_requests (
  id          SERIAL,
  user_id     INTEGER NOT NULL,
  status      TEXT NOT NULL DEFAULT 'pending',
  reviewed_by INTEGER,
  reviewed_at TIMESTAMP(0),
  created_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),
  updated_at  TIMESTAMP(0) NOT NULL DEFAULT NOW(),

  CONSTRAINT pk_operator_requests PRIMARY KEY (id),
  CONSTRAINT uq_operator_requests_user UNIQUE (user_id),
  CONSTRAINT fk_operator_requests_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_operator_requests_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT chk_operator_requests_status CHECK (status IN ('pending', 'approved', 'rejected'))
);

CREATE INDEX IF NOT EXISTS operator_requests_status_idx ON operator_requests (status);

COMMIT;
