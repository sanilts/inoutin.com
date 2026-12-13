#!/usr/bin/env bash
# Step 7: the console at console.inoutin.com. Safe to re-run.
#   sudo bash /var/www/inoutin.com/deploy/setup/07-console.sh
# Needs a DNS A record for "console" pointing at this server first.
set -euo pipefail

DOM=inoutin.com
W=www
WWW="$W.$DOM"
CON="console.$DOM"
APP=/var/www/inoutin.com
CONF=/etc/nginx/sites-available/$DOM
EMAIL=sanil@astrizon.com

[ "$(id -u)" = 0 ] || { echo "Run with sudo"; exit 1; }
[ -f "$CONF" ] || { echo "nginx site $CONF not found (run step 4 first)"; exit 1; }

# 1. DNS must already point here, or the certificate request fails
ME=$(curl -4 -s --max-time 8 https://api.ipify.org || true)
THERE=$(getent ahostsv4 "$CON" | awk 'NR==1{print $1}' || true)
if [ -z "$THERE" ]; then echo "DNS: $CON does not resolve yet. Add an A record: console -> $ME, wait a few minutes, run again."; exit 1; fi
if [ -n "$ME" ] && [ "$THERE" != "$ME" ]; then echo "DNS: $CON points to $THERE, this server is $ME. Fix the A record, then run again."; exit 1; fi
echo "DNS ok: $CON -> $THERE"

# 2. nginx: serve the console from the same app (the app tells the two apart by host name)
if grep -q "server_name $DOM $CON;" "$CONF"; then
  echo "nginx: already has $CON"
else
  cp "$CONF" "$CONF.bak-console"
  sed -i "s/server_name $DOM;/server_name $DOM $CON;/g" "$CONF"
  if nginx -t 2>/dev/null; then systemctl reload nginx; echo "nginx: added $CON"; else cp "$CONF.bak-console" "$CONF"; echo "nginx test failed, put the old file back"; nginx -t; exit 1; fi
fi

# 3. certificate: add the console name to the existing one
if openssl x509 -in /etc/letsencrypt/live/$DOM/fullchain.pem -noout -text 2>/dev/null | grep -q "DNS:$CON"; then
  echo "SSL: certificate already covers $CON"
else
  certbot --nginx --non-interactive --agree-tos -m "$EMAIL" --redirect --expand --cert-name "$DOM" -d "$DOM" -d "$WWW" -d "$CON"
  nginx -t && systemctl reload nginx
fi

# 4. tell the app where the console lives (then /admin forwards there)
ENVF="$APP/.env"
if grep -q '^CONSOLE_URL=' "$ENVF"; then
  sed -i "s#^CONSOLE_URL=.*#CONSOLE_URL=https://$CON#" "$ENVF"
else
  printf '\nCONSOLE_URL=https://%s\n' "$CON" >> "$ENVF"
fi
echo "env: CONSOLE_URL=https://$CON"

# 5. nightly Google Search Console import (does nothing until the key is saved in the console)
LINE="15 23 * * * cd $APP && php bin/search-console.php >> storage/logs/search-console.log 2>&1"
if crontab -u www-data -l 2>/dev/null | grep -q 'bin/search-console.php'; then
  echo "cron: Search Console import already set"
else
  (crontab -u www-data -l 2>/dev/null; echo "$LINE") | crontab -u www-data -
  echo "cron: Search Console import every night"
fi

systemctl reload "$(systemctl list-units --type=service --no-legend 'php*-fpm*' | awk 'NR==1{print $1}')" || true
CODE=$(curl -s -o /dev/null -w '%{http_code}' "https://$CON/signin" || true)
echo "Check: https://$CON/signin answered $CODE (200 is right)"
echo "CONSOLE-OK"
