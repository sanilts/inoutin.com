#!/usr/bin/env bash
# Step 9: restaurants for every country (a few countries each night until all are done, then each is refreshed
# every 30 days) and the flight search cities and airports. Safe to re-run.
#   sudo bash /var/www/inoutin.com/deploy/setup/09-nightly-imports.sh
set -euo pipefail

APP=/var/www/inoutin.com
[ "$(id -u)" = 0 ] || { echo "Run with sudo"; exit 1; }
[ -d "$APP/bin" ] || { echo "App not found at $APP"; exit 1; }

# 1. osmium filters each country's OpenStreetMap download down to restaurants and cafes
if command -v osmium >/dev/null 2>&1; then
  echo "osmium: installed"
else
  apt-get update -qq && apt-get install -y -qq osmium-tool && echo "osmium: installed now"
fi

# 2. cron for www-data (the app's user): restaurants at 01:40, flight places on the 3rd of each month
add_cron() {
  local tag="$1" line="$2"
  if crontab -u www-data -l 2>/dev/null | grep -qF "$tag"; then
    echo "cron: $tag already set"
  else
    (crontab -u www-data -l 2>/dev/null; echo "$line") | crontab -u www-data -
    echo "cron: $tag added"
  fi
}
add_cron "bin/import-restaurants.php" "40 1 * * * cd $APP && php bin/import-restaurants.php --extract --countries=4 >> storage/logs/restaurants.log 2>&1"
add_cron "bin/import-flight-places.php" "20 3 3 * * cd $APP && php bin/import-flight-places.php >> storage/logs/flight-places.log 2>&1"

# 3. disk: each country download is deleted after filtering, but the biggest need a few GB free while they run
df -h "$APP" | awk 'NR==2{print "disk: " $4 " free of " $2}'
echo "IMPORTS-OK"
