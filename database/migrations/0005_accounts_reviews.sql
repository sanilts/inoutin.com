-- Member accounts
CREATE TABLE IF NOT EXISTS users (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email             VARCHAR(190)  NOT NULL,
  display_name      VARCHAR(60)   NOT NULL,
  password_hash     VARCHAR(255)  NOT NULL,
  role              VARCHAR(20)   NOT NULL DEFAULT 'member',
  email_verified_at TIMESTAMP     NULL,
  terms_version     VARCHAR(20)   NOT NULL,
  terms_accepted_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at     TIMESTAMP     NULL,
  created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One-time links (email verification, password reset); only a hash of the token is stored
CREATE TABLE IF NOT EXISTS user_tokens (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  purpose     VARCHAR(20)  NOT NULL,
  token_hash  CHAR(64)     NOT NULL,
  expires_at  TIMESTAMP    NOT NULL,
  used_at     TIMESTAMP    NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_hash (token_hash),
  KEY idx_user (user_id, purpose),
  CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sign-in and sign-up throttling (hashed, deleted after a day by bin/housekeeping.php)
CREATE TABLE IF NOT EXISTS auth_attempts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  action      VARCHAR(20)  NOT NULL,
  key_hash    CHAR(64)     NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_key (action, key_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reviews of things to do (subject_type leaves room for destinations, hotels, restaurants later)
CREATE TABLE IF NOT EXISTS reviews (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  subject_type   VARCHAR(20)  NOT NULL,
  subject_id     INT UNSIGNED NOT NULL,
  rating         TINYINT UNSIGNED NOT NULL,
  title          VARCHAR(120) NOT NULL,
  body           TEXT         NOT NULL,
  body_hash      CHAR(64)     NOT NULL,
  visit_month    DATE         NOT NULL,
  trip_type      VARCHAR(20)  NULL,
  status         VARCHAR(20)  NOT NULL DEFAULT 'pending',
  status_reason  VARCHAR(255) NULL,
  auto_flags     VARCHAR(255) NULL,
  certified_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  helpful_count  INT UNSIGNED NOT NULL DEFAULT 0,
  report_count   INT UNSIGNED NOT NULL DEFAULT 0,
  published_at   TIMESTAMP    NULL,
  edited_at      TIMESTAMP    NULL,
  moderated_by   INT UNSIGNED NULL,
  moderated_at   TIMESTAMP    NULL,
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_one_per_place (user_id, subject_type, subject_id),
  KEY idx_subject (subject_type, subject_id, status, published_at),
  KEY idx_status (status, created_at),
  KEY idx_hash (body_hash),
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_reports (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  review_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,
  reason      VARCHAR(30)  NOT NULL,
  note        VARCHAR(500) NULL,
  resolved_at TIMESTAMP    NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_once (review_id, user_id),
  KEY idx_open (resolved_at, created_at),
  CONSTRAINT fk_report_review FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE,
  CONSTRAINT fk_report_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_votes (
  review_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (review_id, user_id),
  CONSTRAINT fk_vote_review FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE,
  CONSTRAINT fk_vote_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE attractions ADD COLUMN rating_avg DECIMAL(3,2) NULL AFTER sitelinks, ADD COLUMN rating_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER rating_avg;
