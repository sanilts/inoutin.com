-- When each country's restaurants were last taken from its OpenStreetMap download (bin/import-restaurants.php --extract)
ALTER TABLE countries ADD COLUMN rest_at TIMESTAMP NULL AFTER attr_count;
