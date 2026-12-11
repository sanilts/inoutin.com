-- When each destination last had the places around it imported (bin/import-nearby.php)
ALTER TABLE destinations ADD COLUMN nearby_at TIMESTAMP NULL AFTER viator_id;
