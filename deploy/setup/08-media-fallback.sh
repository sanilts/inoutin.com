#!/usr/bin/env bash
# Step 8: let blog photos (/media/b/....jpg) reach the app. Safe to re-run.
#   sudo bash /var/www/inoutin.com/deploy/setup/08-media-fallback.sh
# The image rule served only files in public/; blog photos are kept in storage/ and served by the app.
set -euo pipefail
DOM=inoutin.com
CONF=/etc/nginx/sites-available/$DOM
[ "$(id -u)" = 0 ] || { echo "Run with sudo"; exit 1; }
[ -f "$CONF" ] || { echo "nginx site $CONF not found"; exit 1; }
cp "$CONF" "$CONF.bak-media"
python3 - "$CONF" <<'PY'
import re, sys
p = sys.argv[1]; s = open(p).read()
blk = re.compile(r'(location ~\* \\\.\(\?:svg\|png\|jpe\?g\|webp\|gif\|ico\)\$ \{[^}]*?)try_files \$uri =404;')
n = len(blk.findall(s))
if n == 0:
    print("nginx: image rule already sends missing images to the app" if "/index.php?$query_string;\n    }" in s or "try_files $uri /index.php" in s else "nginx: image rule not found, nothing changed")
else:
    s = blk.sub(lambda m: m.group(1) + 'try_files $uri /index.php?$query_string;', s)
    open(p, 'w').write(s)
    print("nginx: updated %d image rule(s)" % n)
PY
if nginx -t 2>/dev/null; then systemctl reload nginx; else cp "$CONF.bak-media" "$CONF"; echo "nginx test failed, put the old file back"; nginx -t; exit 1; fi
F=$(ls -t /var/www/inoutin.com/storage/media/b/*.jpg 2>/dev/null | head -1 || true)
if [ -n "$F" ]; then
  N=$(basename "$F")
  CODE=$(curl -s -o /dev/null -w '%{http_code}' "https://$DOM/media/b/$N" || true)
  echo "Check: newest blog photo /media/b/$N answered $CODE (200 is right)"
fi
echo "MEDIA-OK"
