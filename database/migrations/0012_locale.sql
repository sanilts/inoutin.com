-- Visitor country and currency (TripAdvisor-style localisation), from IPzentra.
-- Only a keyed hash of the visitor's network (IPv4 /24, IPv6 /48) is stored, never the IP itself.
CREATE TABLE IF NOT EXISTS visitor_geo (
  net_hash   BINARY(32)  NOT NULL PRIMARY KEY,
  country    CHAR(2)     NULL,
  currency   CHAR(3)     NULL,
  time_zone  VARCHAR(64) NULL,
  is_eu      TINYINT(1)  NOT NULL DEFAULT 0,
  fetched_at DATETIME    NOT NULL,
  KEY fetched_at (fetched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Viator "from" prices per currency, so each visitor sees tours in their own currency.
CREATE TABLE IF NOT EXISTS viator_prices (
  product_code VARCHAR(40)   NOT NULL,
  currency     CHAR(3)       NOT NULL,
  price_from   DECIMAL(12,2) NULL,
  fetched_at   DATETIME      NOT NULL,
  PRIMARY KEY (product_code, currency),
  KEY fetched_at (fetched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
