-- Times are Unix milliseconds. Addresses are kept so that they are never issued twice.
CREATE TABLE IF NOT EXISTS workshops (
  token            VARCHAR(64)  NOT NULL PRIMARY KEY,
  name             VARCHAR(255) NOT NULL,
  daily_used_limit INT UNSIGNED NULL,
  daily_gen_limit  INT UNSIGNED NULL,
  active_until     BIGINT       NOT NULL DEFAULT 0,
  enabled          TINYINT      NOT NULL DEFAULT 1,
  created_at       BIGINT       NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS addresses (
  address             VARCHAR(254) NOT NULL PRIMARY KEY,
  created_at          BIGINT       NOT NULL,
  expires_at          BIGINT       NOT NULL,
  first_mail_at       BIGINT       NULL,
  workshop_token      VARCHAR(64)  NULL,
  google_login        VARCHAR(254) NULL,
  google_password_enc TEXT         NULL,
  KEY idx_addresses_workshop_created (workshop_token, created_at),
  KEY idx_addresses_workshop_first (workshop_token, first_mail_at),
  KEY idx_addresses_google (google_login),
  KEY idx_addresses_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- source_id identifies the mail in the catch-all mailbox: a retry after a crash
-- must not store the same mail twice.
CREATE TABLE IF NOT EXISTS messages (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  source_id   VARCHAR(64)  NOT NULL,
  to_addr     VARCHAR(254) NOT NULL,
  from_addr   VARCHAR(320) NOT NULL,
  subject     TEXT         NULL,
  text_body   LONGTEXT     NULL,
  html_body   LONGTEXT     NULL,
  raw_size    INT UNSIGNED NULL,
  received_at BIGINT       NOT NULL,
  UNIQUE KEY uq_messages_source (source_id, to_addr),
  KEY idx_messages_to_received (to_addr, received_at),
  KEY idx_messages_received (received_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE IF NOT EXISTS settings (
  name       VARCHAR(191) NOT NULL PRIMARY KEY,
  value      TEXT         NULL,
  updated_at BIGINT       NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
