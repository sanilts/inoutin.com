-- Cache for place search / reverse lookups (OpenStreetMap Nominatim), keeps us well inside their usage policy
CREATE TABLE IF NOT EXISTS geo_cache (
  cache_key   CHAR(64)     NOT NULL PRIMARY KEY,
  kind        VARCHAR(16)  NOT NULL,
  payload     MEDIUMTEXT   NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
