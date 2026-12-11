-- Travel times from Google Routes, cached so the same trip at the same hour of the week costs one lookup.
-- Origins are rounded to about 1 km and hold no link to any visitor.
CREATE TABLE IF NOT EXISTS route_cache (
  cache_key    CHAR(40)     NOT NULL PRIMARY KEY,
  mode         VARCHAR(12)  NOT NULL,
  seconds      INT UNSIGNED NULL,
  static_seconds INT UNSIGNED NULL,
  meters       INT UNSIGNED NULL,
  found        TINYINT(1)   NOT NULL DEFAULT 1,
  fetched_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_fetched (fetched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Route lookups sent to Google per day, for the daily limit set in admin
CREATE TABLE IF NOT EXISTS route_usage (
  day       DATE         NOT NULL PRIMARY KEY,
  elements  INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
