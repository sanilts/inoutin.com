-- Console: blog, cookieless analytics, Search Console data, redirects and an activity log

CREATE TABLE IF NOT EXISTS blog_terms (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type        VARCHAR(10)  NOT NULL,
  name        VARCHAR(80)  NOT NULL,
  slug        VARCHAR(90)  NOT NULL,
  description VARCHAR(300) NULL,
  sort        INT          NOT NULL DEFAULT 0,
  UNIQUE KEY uq_type_slug (type, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug               VARCHAR(160) NOT NULL,
  title              VARCHAR(200) NOT NULL,
  excerpt            VARCHAR(320) NULL,
  body               MEDIUMTEXT   NULL,
  cover_file         VARCHAR(80)  NULL,
  cover_alt          VARCHAR(200) NULL,
  cover_credit       VARCHAR(200) NULL,
  status             VARCHAR(12)  NOT NULL DEFAULT 'draft',
  publish_at         DATETIME     NULL,
  first_published_at DATETIME     NULL,
  author_id          INT UNSIGNED NULL,
  category_id        INT UNSIGNED NULL,
  seo_title          VARCHAR(70)  NULL,
  seo_desc           VARCHAR(170) NULL,
  reading_min        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  featured           TINYINT(1)   NOT NULL DEFAULT 0,
  comments_open      TINYINT(1)   NOT NULL DEFAULT 1,
  views              INT UNSIGNED NOT NULL DEFAULT 0,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slug (slug),
  KEY idx_live (status, publish_at),
  KEY idx_author (author_id),
  CONSTRAINT fk_post_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_post_cat FOREIGN KEY (category_id) REFERENCES blog_terms (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_tags (
  post_id INT UNSIGNED NOT NULL,
  term_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, term_id),
  KEY idx_term (term_id),
  CONSTRAINT fk_pt_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_term FOREIGN KEY (term_id) REFERENCES blog_terms (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_places (
  post_id        INT UNSIGNED NOT NULL,
  destination_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, destination_id),
  KEY idx_dest (destination_id),
  CONSTRAINT fk_pp_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_dest FOREIGN KEY (destination_id) REFERENCES destinations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_comments (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_id     INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  body        TEXT         NOT NULL,
  status      VARCHAR(12)  NOT NULL DEFAULT 'pending',
  auto_flags  VARCHAR(255) NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at  DATETIME     NULL,
  KEY idx_post (post_id, status),
  KEY idx_status (status, created_at),
  CONSTRAINT fk_pc_post FOREIGN KEY (post_id) REFERENCES posts (id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_images (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  file        VARCHAR(80)  NOT NULL,
  width       SMALLINT UNSIGNED NOT NULL,
  height      SMALLINT UNSIGNED NOT NULL,
  uploaded_by INT UNSIGNED NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_file (file)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Analytics without cookies: a visitor is a hash of a salt that changes every day, the network and the browser,
-- so nobody can be followed from one day to the next and no IP address is ever stored.
CREATE TABLE IF NOT EXISTS stats_visits (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  day         DATE         NOT NULL,
  visitor     CHAR(16)     NOT NULL,
  started_at  DATETIME     NOT NULL,
  last_at     DATETIME     NOT NULL,
  entry_path  VARCHAR(255) NOT NULL,
  exit_path   VARCHAR(255) NOT NULL,
  pageviews   SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  duration_s  INT UNSIGNED NOT NULL DEFAULT 0,
  channel     VARCHAR(20)  NOT NULL,
  source      VARCHAR(120) NULL,
  medium      VARCHAR(60)  NULL,
  campaign    VARCHAR(120) NULL,
  ref_host    VARCHAR(120) NULL,
  country     CHAR(2)      NULL,
  device      VARCHAR(8)   NOT NULL,
  browser     VARCHAR(20)  NOT NULL,
  os          VARCHAR(20)  NOT NULL,
  lang        VARCHAR(10)  NULL,
  KEY idx_day (day),
  KEY idx_visitor (visitor, last_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stats_views (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visit_id    BIGINT UNSIGNED NOT NULL,
  day         DATE         NOT NULL,
  ts          DATETIME     NOT NULL,
  path        VARCHAR(255) NOT NULL,
  kind        VARCHAR(12)  NOT NULL DEFAULT 'page',
  seconds     INT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_day_path (day, path),
  KEY idx_visit (visit_id),
  KEY idx_ts (ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stats_events (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  visit_id    BIGINT UNSIGNED NULL,
  day         DATE         NOT NULL,
  ts          DATETIME     NOT NULL,
  name        VARCHAR(24)  NOT NULL,
  value       VARCHAR(160) NULL,
  path        VARCHAR(255) NULL,
  KEY idx_day_name (day, name),
  KEY idx_visit (visit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Google Search Console: what people searched before they saw or clicked inoutin (imported daily)
CREATE TABLE IF NOT EXISTS gsc_rows (
  day         DATE         NOT NULL,
  query       VARCHAR(255) NOT NULL,
  page        VARCHAR(255) NOT NULL,
  country     CHAR(3)      NOT NULL,
  device      VARCHAR(8)   NOT NULL,
  clicks      INT UNSIGNED NOT NULL DEFAULT 0,
  impressions INT UNSIGNED NOT NULL DEFAULT 0,
  position    DECIMAL(6,2) NOT NULL DEFAULT 0,
  qhash       BINARY(16)   NOT NULL,
  PRIMARY KEY (day, qhash),
  KEY idx_day (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redirects (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  from_path   VARCHAR(255) NOT NULL,
  to_path     VARCHAR(500) NOT NULL,
  hits        INT UNSIGNED NOT NULL DEFAULT 0,
  last_hit_at DATETIME     NULL,
  auto        TINYINT(1)   NOT NULL DEFAULT 0,
  created_by  INT UNSIGNED NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_from (from_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS console_log (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  action      VARCHAR(40)  NOT NULL,
  subject     VARCHAR(200) NULL,
  detail      VARCHAR(500) NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_time (created_at),
  CONSTRAINT fk_clog_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO blog_terms (type, name, slug, sort) VALUES
('category', 'Destination guides', 'destination-guides', 10),
('category', 'Itineraries', 'itineraries', 20),
('category', 'Food and drink', 'food-and-drink', 30),
('category', 'Travel tips', 'travel-tips', 40),
('category', 'News', 'news', 50);
