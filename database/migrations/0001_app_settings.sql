-- Key/value settings for the app (feature flags, API toggles, etc.)
CREATE TABLE IF NOT EXISTS app_settings (
  setting_key   VARCHAR(100)  NOT NULL PRIMARY KEY,
  setting_value TEXT          NULL,
  updated_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES ('site_mode', 'coming_soon');
