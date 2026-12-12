-- Restaurants and cafes from OpenStreetMap (ODbL, credited on each page), each filed under its nearest destination.
-- Kept in its own table, apart from our reviews, so the OpenStreetMap-derived data can be shared on request as the licence asks.
CREATE TABLE IF NOT EXISTS restaurants (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  osm_type          CHAR(1)       NOT NULL,
  osm_id            BIGINT UNSIGNED NOT NULL,
  country_id        INT UNSIGNED  NOT NULL,
  destination_id    INT UNSIGNED  NULL,
  distance_km       DECIMAL(6,1)  NULL,
  name              VARCHAR(190)  NOT NULL,
  slug              VARCHAR(200)  NOT NULL,
  kind              VARCHAR(12)   NOT NULL DEFAULT 'restaurant',
  cuisine           VARCHAR(190)  NULL,
  diet              VARCHAR(120)  NULL,
  address           VARCHAR(255)  NULL,
  phone             VARCHAR(60)   NULL,
  website           VARCHAR(255)  NULL,
  opening_hours     VARCHAR(255)  NULL,
  reservation       VARCHAR(20)   NULL,
  outdoor_seating   TINYINT(1)    NOT NULL DEFAULT 0,
  wheelchair        VARCHAR(10)   NULL,
  lat               DECIMAL(9,6)  NOT NULL,
  lon               DECIMAL(9,6)  NOT NULL,
  qid               VARCHAR(16)   NULL,
  sitelinks         INT UNSIGNED  NOT NULL DEFAULT 0,
  description       VARCHAR(255)  NULL,
  image_file        VARCHAR(255)  NULL,
  image_author      VARCHAR(255)  NULL,
  image_license     VARCHAR(80)   NULL,
  image_license_url VARCHAR(255)  NULL,
  score             INT           NOT NULL DEFAULT 0,
  rank_in_dest      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  rating_avg        DECIMAL(3,2)  NULL,
  rating_count      INT UNSIGNED  NOT NULL DEFAULT 0,
  seen_at           TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_osm (osm_type, osm_id),
  UNIQUE KEY uq_country_slug (country_id, slug),
  KEY idx_dest_rank (destination_id, rank_in_dest),
  KEY idx_country (country_id),
  KEY idx_geo (lat, lon),
  CONSTRAINT fk_rest_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE CASCADE,
  CONSTRAINT fk_rest_dest FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A table-booking partner's own id for a restaurant (OpenTable restaurant id, TheFork restaurant path), added once approved
CREATE TABLE IF NOT EXISTS restaurant_partner_refs (
  restaurant_id  INT UNSIGNED  NOT NULL,
  partner_id     INT UNSIGNED  NOT NULL,
  ref            VARCHAR(255)  NOT NULL,
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (restaurant_id, partner_id),
  CONSTRAINT fk_rref_rest FOREIGN KEY (restaurant_id) REFERENCES restaurants (id) ON DELETE CASCADE,
  CONSTRAINT fk_rref_partner FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE destinations ADD COLUMN rest_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER attr_count,
                         ADD COLUMN rest_at TIMESTAMP NULL AFTER nearby_at;

INSERT IGNORE INTO partners (slug, name, kind, sort, link_template, help) VALUES
('opentable', 'OpenTable', 'dining', 10, NULL,
 'Table bookings in the US, UK, Canada, Australia, Germany, Japan and more. Apply at the OpenTable partner portal (dev.opentable.com). Once approved, paste the reservation link format from your partner account here, with {ref} where the restaurant ID goes and {id} where your affiliate ID goes. Restaurant IDs come from their Directory API and are added with bin/restaurant-links.php.'),
('thefork', 'TheFork', 'dining', 20, 'https://www.thefork.com/restaurant/{ref}',
 'Table bookings across Europe (also TheFork.co.uk, LaFourchette, ElTenedor). Joined through Awin or Kwanko: leave the ID empty and put their tracking link in "Wrap with", using {url} where the TheFork address goes. {ref} is the end of the restaurant''s TheFork address, for example le-comptoir-r12345, added with bin/restaurant-links.php.');
