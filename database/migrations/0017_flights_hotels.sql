-- Flights through Travelpayouts (Aviasales): cities, airports and airlines from the Travelpayouts data files
-- (bin/import-flight-places.php), and the Aviasales partner. Hotels: hotel brands can now be tracked through Travelpayouts.

CREATE TABLE IF NOT EXISTS fl_cities (
  code          CHAR(3)       NOT NULL PRIMARY KEY,
  name          VARCHAR(120)  NOT NULL,
  country_code  CHAR(2)       NOT NULL,
  lat           DECIMAL(9,6)  NULL,
  lon           DECIMAL(9,6)  NULL,
  time_zone     VARCHAR(48)   NULL,
  flightable    TINYINT(1)    NOT NULL DEFAULT 0,
  airports      SMALLINT      NOT NULL DEFAULT 0,
  KEY idx_name (name),
  KEY idx_country (country_code),
  KEY idx_lat (lat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fl_airports (
  code          CHAR(3)       NOT NULL PRIMARY KEY,
  name          VARCHAR(160)  NOT NULL,
  city_code     CHAR(3)       NOT NULL,
  country_code  CHAR(2)       NOT NULL,
  lat           DECIMAL(9,6)  NULL,
  lon           DECIMAL(9,6)  NULL,
  KEY idx_city (city_code),
  KEY idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fl_airlines (
  code          VARCHAR(3)    NOT NULL PRIMARY KEY,
  name          VARCHAR(120)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO partners (slug, name, kind, enabled, sort, via, link_template, help) VALUES
('aviasales', 'Aviasales', 'flights', 1, 10, 'travelpayouts', 'https://www.aviasales.com/',
 'Flight search and prices (Travelpayouts Aviasales program). The /flights page and the flights box on destination pages use it. Join the Aviasales program in Travelpayouts; for live results on your own address, create a White Label and add it at Admin, Integrations, Flights.');

-- hotel brands joined through Travelpayouts need no affiliate ID: give them search links and let Travelpayouts track them
UPDATE partners SET link_template = 'https://www.expedia.com/Hotel-Search?destination={place}&startDate={checkin}&endDate={checkout}&adults={adults}&rooms={rooms}'
  WHERE slug = 'expedia' AND link_template IS NULL;
UPDATE partners SET link_template = 'https://www.hotels.com/Hotel-Search?destination={place}&startDate={checkin}&endDate={checkout}&adults={adults}&rooms={rooms}'
  WHERE slug = 'hotelscom' AND link_template IS NULL;
UPDATE partners SET link_template = 'https://www.trip.com/hotels/list?keyword={place}&checkIn={checkin}&checkOut={checkout}&adult={adults}&crn={rooms}'
  WHERE slug = 'tripcom' AND link_template IS NULL;
UPDATE partners SET via = 'travelpayouts'
  WHERE kind = 'hotels' AND slug IN ('booking', 'agoda', 'expedia', 'hotelscom', 'tripcom') AND enabled = 0
    AND (affiliate_id IS NULL OR affiliate_id = '') AND (wrap_template IS NULL OR wrap_template = '');
