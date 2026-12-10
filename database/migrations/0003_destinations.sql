-- Countries and territories (from Wikidata, CC0)
CREATE TABLE IF NOT EXISTS countries (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  qid         VARCHAR(16)   NOT NULL,
  iso2        CHAR(2)       NOT NULL,
  name        VARCHAR(120)  NOT NULL,
  slug        VARCHAR(140)  NOT NULL,
  continent   VARCHAR(40)   NOT NULL DEFAULT 'Other',
  capital     VARCHAR(120)  NULL,
  lat         DECIMAL(9,6)  NULL,
  lon         DECIMAL(9,6)  NULL,
  sitelinks   INT UNSIGNED  NOT NULL DEFAULT 0,
  dest_count  INT UNSIGNED  NOT NULL DEFAULT 0,
  imported_at TIMESTAMP     NULL,
  updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_qid (qid),
  UNIQUE KEY uq_iso2 (iso2),
  UNIQUE KEY uq_slug (slug),
  KEY idx_continent (continent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tourist destinations per country (Wikidata items that have an English Wikivoyage guide)
CREATE TABLE IF NOT EXISTS destinations (
  id                INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  qid               VARCHAR(16)   NOT NULL,
  country_id        INT UNSIGNED  NOT NULL,
  name              VARCHAR(190)  NOT NULL,
  slug              VARCHAR(200)  NOT NULL,
  description       VARCHAR(255)  NULL,
  category          VARCHAR(20)   NOT NULL DEFAULT 'sights',
  type_label        VARCHAR(190)  NULL,
  lat               DECIMAL(9,6)  NULL,
  lon               DECIMAL(9,6)  NULL,
  sitelinks         INT UNSIGNED  NOT NULL DEFAULT 0,
  rank_in_country   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  wikivoyage_title  VARCHAR(255)  NULL,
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
  KEY idx_category (category),
  CONSTRAINT fk_dest_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
