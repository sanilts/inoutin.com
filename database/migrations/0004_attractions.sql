-- Things to do: notable attractions from Wikidata (CC0), each filed under its nearest destination
CREATE TABLE IF NOT EXISTS attractions (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  qid               VARCHAR(16)   NOT NULL,
  country_id        INT UNSIGNED  NOT NULL,
  destination_id    INT UNSIGNED  NULL,
  distance_km       DECIMAL(6,1)  NULL,
  name              VARCHAR(190)  NOT NULL,
  slug              VARCHAR(200)  NOT NULL,
  description       VARCHAR(255)  NULL,
  category          VARCHAR(20)   NOT NULL DEFAULT 'landmarks',
  type_label        VARCHAR(190)  NULL,
  heritage          TINYINT(1)    NOT NULL DEFAULT 0,
  lat               DECIMAL(9,6)  NULL,
  lon               DECIMAL(9,6)  NULL,
  sitelinks         INT UNSIGNED  NOT NULL DEFAULT 0,
  rank_in_country   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  rank_in_dest      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  wikipedia_title   VARCHAR(255)  NULL,
  website           VARCHAR(255)  NULL,
  image_file        VARCHAR(255)  NULL,
  image_author      VARCHAR(255)  NULL,
  image_license     VARCHAR(80)   NULL,
  image_license_url VARCHAR(255)  NULL,
  summary           TEXT          NULL,
  summary_fetched_at TIMESTAMP    NULL,
  updated_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_qid (qid),
  UNIQUE KEY uq_country_slug (country_id, slug),
  KEY idx_country_rank (country_id, rank_in_country),
  KEY idx_dest_rank (destination_id, rank_in_dest),
  KEY idx_category (category),
  CONSTRAINT fk_attr_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE CASCADE,
  CONSTRAINT fk_attr_dest FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE countries ADD COLUMN attr_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER dest_count;
ALTER TABLE destinations ADD COLUMN attr_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER rank_in_country;
