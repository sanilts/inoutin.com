-- Members can review destinations as well as things to do
ALTER TABLE destinations ADD COLUMN rating_avg DECIMAL(3,2) NULL AFTER attr_count, ADD COLUMN rating_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER rating_avg;
