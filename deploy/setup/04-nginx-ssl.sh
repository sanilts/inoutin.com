#!/usr/bin/env bash
# Step 4: nginx site + free Let's Encrypt SSL for the apex, the www host and the console. Safe to re-run.
set -euo pipefail

DOM=inoutin.com
W=www
WWW="$W.$DOM"
CON="console.$DOM"
APP=/var/www/inoutin.com
EMAIL=sanil@astrizon.com

SOCK=$(ls /run/php/php*-fpm.sock | head -1)
[ -S "$SOCK" ] || { echo "PHP-FPM socket not found"; exit 1; }

sed -e "s#__DOMAIN__#$DOM#g" -e "s#__WWW__#$WWW#g" -e "s#__CONSOLE__#$CON#g" -e "s#__ROOT__#$APP/public#g" -e "s#__PHPSOCK__#$SOCK#g" \
  "$APP/deploy/nginx/inoutin.com.conf" > /etc/nginx/sites-available/$DOM
ln -sf /etc/nginx/sites-available/$DOM /etc/nginx/sites-enabled/$DOM
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

# certbot adds the 443 blocks and the http->https redirect to the file above
certbot --nginx --non-interactive --agree-tos -m "$EMAIL" --redirect -d "$DOM" -d "$WWW" -d "$CON"
nginx -t && systemctl reload nginx
echo "STEP 4 DONE: https://$DOM"
