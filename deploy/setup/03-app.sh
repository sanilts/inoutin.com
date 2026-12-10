#!/usr/bin/env bash
# Step 3: database, .env, folders, first migration. Run from the cloned repo. Safe to re-run
# (an existing .env and its password are kept).
set -euo pipefail

APP=/var/www/inoutin.com
DB=inoutin
DBUSER=inoutin
cd "$APP"

if [ -f .env ]; then
  DBPASS=$(grep '^DB_PASS=' .env | cut -d= -f2-)
  echo ".env exists, keeping it"
else
  DBPASS=$(openssl rand -base64 48 | tr -dc 'A-Za-z0-9' | head -c 28)
  sed -e "s/^DB_PASS=.*/DB_PASS=$DBPASS/" .env.example > .env
fi

mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DBUSER'@'localhost' IDENTIFIED BY '$DBPASS';
ALTER USER '$DBUSER'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL PRIVILEGES ON \`$DB\`.* TO '$DBUSER'@'localhost';
FLUSH PRIVILEGES;
SQL

chown root:www-data .env && chmod 640 .env
mkdir -p storage/logs && chown -R www-data:www-data storage
chmod +x bin/deploy.sh

php bin/migrate.php
git rev-parse --short HEAD > REVISION
echo "STEP 3 DONE"
