-- Viator (tours and experiences). Destinations are Viator's own list, stored locally as Viator asks,
-- and matched to our destinations. Products are short-lived copies of search results (under 24 hours).
CREATE TABLE IF NOT EXISTS viator_destinations (
  viator_id      INT UNSIGNED  NOT NULL PRIMARY KEY,
  name           VARCHAR(190)  NOT NULL,
  type           VARCHAR(30)   NULL,
  parent_id      INT UNSIGNED  NULL,
  lookup_id      VARCHAR(120)  NULL,
  lat            DECIMAL(9,6)  NULL,
  lon            DECIMAL(9,6)  NULL,
  currency       CHAR(3)       NULL,
  time_zone      VARCHAR(64)   NULL,
  country_id     INT UNSIGNED  NULL,
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_country (country_id),
  KEY idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE destinations ADD COLUMN viator_id INT UNSIGNED NULL AFTER attr_count;
ALTER TABLE countries ADD COLUMN viator_id INT UNSIGNED NULL AFTER dest_count;

CREATE TABLE IF NOT EXISTS viator_products (
  product_code   VARCHAR(40)   NOT NULL PRIMARY KEY,
  viator_dest_id INT UNSIGNED  NULL,
  title          VARCHAR(255)  NOT NULL,
  summary        VARCHAR(400)  NULL,
  url            VARCHAR(1000) NOT NULL,
  image_url      VARCHAR(500)  NULL,
  rating         DECIMAL(3,2)  NULL,
  reviews        INT UNSIGNED  NOT NULL DEFAULT 0,
  price_from     DECIMAL(10,2) NULL,
  currency       CHAR(3)       NULL,
  minutes        INT UNSIGNED  NULL,
  minutes_to     INT UNSIGNED  NULL,
  free_cancel    TINYINT(1)    NOT NULL DEFAULT 0,
  tags           VARCHAR(400)  NULL,
  fetched_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dest (viator_dest_id),
  KEY idx_fetched (fetched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which products a search returned, so a page can be drawn from the local copy (refreshed within a day)
CREATE TABLE IF NOT EXISTS viator_lists (
  list_key       CHAR(40)      NOT NULL PRIMARY KEY,
  codes          TEXT          NOT NULL,
  fetched_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO partners (slug, name, kind, enabled, sort, link_template, help) VALUES
('viator', 'Viator', 'tours', 1, 10, NULL,
 'Tours and experiences. Set up at Admin, Integrations, Viator; tours appear once the API key is saved. Switch this off to hide all Viator tours.');

-- Trip plans. Anyone can open a plan by its link for 30 days; members can keep it in My trips.
-- Holds only the trip choices (place, days, interests): never a home address or location.
CREATE TABLE IF NOT EXISTS trips (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  token          CHAR(24)      NOT NULL,
  user_id        INT UNSIGNED  NULL,
  destination_id INT UNSIGNED  NULL,
  title          VARCHAR(190)  NOT NULL,
  params         TEXT          NOT NULL,
  plan           MEDIUMTEXT    NOT NULL,
  ai_text        TEXT          NULL,
  saved_at       TIMESTAMP     NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token (token),
  KEY idx_user (user_id, saved_at),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
