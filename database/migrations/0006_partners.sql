-- Affiliate partners (hotels now; tours, flights and cars later) and anonymous click counts
CREATE TABLE IF NOT EXISTS partners (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug           VARCHAR(40)   NOT NULL,
  name           VARCHAR(80)   NOT NULL,
  kind           VARCHAR(20)   NOT NULL DEFAULT 'hotels',
  enabled        TINYINT(1)    NOT NULL DEFAULT 0,
  affiliate_id   VARCHAR(190)  NULL,
  link_template  VARCHAR(1000) NULL,
  wrap_template  VARCHAR(1000) NULL,
  help           VARCHAR(600)  NULL,
  sort           SMALLINT      NOT NULL DEFAULT 100,
  updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per click on a partner button. No IP, no cookie, no member id: only where the click came from.
CREATE TABLE IF NOT EXISTS partner_clicks (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  partner_id    INT UNSIGNED  NOT NULL,
  source        VARCHAR(20)   NOT NULL,
  subject_type  VARCHAR(20)   NULL,
  subject_id    INT UNSIGNED  NULL,
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_partner_time (partner_id, created_at),
  KEY idx_subject (subject_type, subject_id),
  CONSTRAINT fk_click_partner FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO partners (slug, name, kind, sort, link_template, help) VALUES
('booking', 'Booking.com', 'hotels', 10,
 'https://www.booking.com/searchresults.html?ss={place}&checkin={checkin}&checkout={checkout}&group_adults={adults}&no_rooms={rooms}&group_children=0&aid={id}&label={label}',
 'Your affiliate ID (aid) from the Booking.com Partner Centre. Joined through Awin or Travelpayouts instead? Leave the ID empty and put their tracking link in "Wrap with", using {url} where the Booking.com address goes.'),
('agoda', 'Agoda', 'hotels', 20,
 'https://www.agoda.com/search?textToSearch={place}&checkIn={checkin}&checkOut={checkout}&rooms={rooms}&adults={adults}&cid={id}',
 'Your CID from Agoda Partners (partners.agoda.com). Strong for Asia.'),
('expedia', 'Expedia', 'hotels', 30, NULL,
 'Join the Expedia Group Travel Creator Program. Make a hotel search link in its link builder, paste it here and replace the place and dates with {place}, {checkin}, {checkout} and {adults}.'),
('hotelscom', 'Hotels.com', 'hotels', 40, NULL,
 'Part of the Expedia Group Travel Creator Program. Paste a tracked Hotels.com search link and replace the place and dates with the {placeholders}.'),
('tripcom', 'Trip.com', 'hotels', 50, NULL,
 'Available directly or through Travelpayouts. Paste a tracked hotel search link and replace the place and dates with the {placeholders}.'),
('stay22', 'Stay22', 'hotels', 60,
 'https://www.stay22.com/allez/wildcard?aid={id}&campaign={label}&lat={lat}&lng={lng}&checkin={checkin}&checkout={checkout}&adults={adults}',
 'Your Stay22 AID. One link that sends travellers to the best-paying of several booking sites near the exact map point.');
