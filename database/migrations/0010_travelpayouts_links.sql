-- Partner links made through Travelpayouts (Links API): any brand address becomes a tracked link.
ALTER TABLE partners ADD COLUMN via VARCHAR(20) NULL AFTER wrap_template;

CREATE TABLE IF NOT EXISTS tp_links (
  url_hash     CHAR(40)      NOT NULL PRIMARY KEY,
  sub_id       VARCHAR(40)   NOT NULL DEFAULT '',
  partner_url  VARCHAR(1000) NOT NULL,
  created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Programs already joined in Travelpayouts (on, ready once the API token is saved)
INSERT IGNORE INTO partners (slug, name, kind, enabled, sort, via, link_template, help) VALUES
('tiqets', 'Tiqets', 'tickets', 1, 10, 'travelpayouts', 'https://www.tiqets.com/en/search?q={city}', 'Museum and attraction tickets. Joined through Travelpayouts.'),
('klook', 'Klook', 'tickets', 1, 20, 'travelpayouts', 'https://www.klook.com/en-US/search/result/?query={city}', 'Tickets, passes and activities, strong in Asia. Joined through Travelpayouts.'),
('kiwitaxi', 'Kiwitaxi', 'transfers', 1, 10, 'travelpayouts', 'https://kiwitaxi.com/en', 'Pre-booked airport and city transfers. Joined through Travelpayouts.'),
('welcomepickups', 'Welcome Pickups', 'transfers', 1, 20, 'travelpayouts', 'https://www.welcomepickups.com/', 'Airport pickups with a named driver. Joined through Travelpayouts.'),
('localrent', 'Localrent', 'cars', 1, 10, 'travelpayouts', 'https://localrent.com/en/', 'Car rental from local companies. Joined through Travelpayouts.'),
('economybookings', 'EconomyBookings', 'cars', 1, 20, 'travelpayouts', 'https://www.economybookings.com/', 'Car rental comparison. Joined through Travelpayouts.'),
('airalo', 'Airalo', 'esim', 1, 10, 'travelpayouts', 'https://www.airalo.com/{country_slug}-esim', 'Mobile data eSIMs by country. Joined through Travelpayouts.'),
('yesim', 'Yesim', 'esim', 1, 20, 'travelpayouts', 'https://yesim.app/country/{country_slug}/', 'Mobile data eSIMs by country. Joined through Travelpayouts.');
