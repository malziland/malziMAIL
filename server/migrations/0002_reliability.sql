-- Only new tables: CREATE TABLE IF NOT EXISTS can be repeated after an interruption and works on MariaDB and MySQL.
-- A mail that could not be processed. The row is written before the attempt, so it also survives a crash.
CREATE TABLE IF NOT EXISTS mail_attempts (
  source_id VARCHAR(64)  NOT NULL PRIMARY KEY,
  attempts  INT UNSIGNED NOT NULL,
  first_at  BIGINT       NOT NULL,
  last_at   BIGINT       NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- Extra facts about a Google account; most accounts need no row.
-- unsettled_since: its creation was requested at this time and has not been confirmed.
-- tried_at: last attempt to delete it.
CREATE TABLE IF NOT EXISTS google_account_states (
  address         VARCHAR(254) NOT NULL PRIMARY KEY,
  unsettled_since BIGINT       NULL,
  tried_at        BIGINT       NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
-- end of migration
