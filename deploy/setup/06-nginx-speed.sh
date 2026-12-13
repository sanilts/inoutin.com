#!/usr/bin/env bash
# Step 6: speed settings for the live nginx site (compression, long browser caching, HTTP/2).
# Edits the live file in place (certbot's SSL lines stay), tests it, and puts the old file back if the test fails.
# Safe to re-run.  sudo bash deploy/setup/06-nginx-speed.sh
set -euo pipefail
CONF=/etc/nginx/sites-available/inoutin.com
[ -f "$CONF" ] || { echo "No $CONF"; exit 1; }
cp -a "$CONF" "$CONF.bak-speed"
NGV=$(nginx -v 2>&1 | sed -E 's#.*/([0-9]+)\.([0-9]+).*#\1 \2#')
python3 - "$CONF" $NGV <<'PY'
import re, sys
path, major, minor = sys.argv[1], int(sys.argv[2]), int(sys.argv[3])
s = open(path).read()
if 'gzip_vary' not in s:
    s = re.sub(r'\n(\s*)gzip_types [^;]*;', lambda m: (
        f"\n{m.group(1)}gzip_vary on;\n{m.group(1)}gzip_proxied any;\n{m.group(1)}gzip_comp_level 5;\n{m.group(1)}gzip_min_length 512;"
        f"\n{m.group(1)}gzip_types text/css text/plain text/xml application/javascript application/json application/ld+json application/xml image/svg+xml;"
        f"\n\n{m.group(1)}add_header X-Content-Type-Options \"nosniff\" always;\n{m.group(1)}add_header Referrer-Policy \"strict-origin-when-cross-origin\" always;"), s, count=1)
old = re.compile(r'location ~\* \\\.\(\?:css\|js\|svg\|png\|jpe\?g\|webp\|gif\|ico\|woff2\?\)\$ \{.*?\n(\s*)\}', re.S)
if 'immutable' not in s and old.search(s):
    ind = '    '
    new = ('location ~* \\.(?:css|js|woff2?)$ {\n' + ind*2 + 'expires 365d;\n' + ind*2 + 'add_header Cache-Control "public, immutable";\n'
           + ind*2 + 'add_header X-Content-Type-Options "nosniff" always;\n' + ind*2 + 'access_log off;\n' + ind*2 + 'try_files $uri =404;\n' + ind + '}\n\n'
           + ind + 'location ~* \\.(?:svg|png|jpe?g|webp|gif|ico)$ {\n' + ind*2 + 'expires 30d;\n' + ind*2 + 'add_header Cache-Control "public";\n'
           + ind*2 + 'add_header X-Content-Type-Options "nosniff" always;\n' + ind*2 + 'access_log off;\n' + ind*2 + 'try_files $uri /index.php?$query_string;\n' + ind + '}')
    s = old.sub(lambda m: new, s, count=1)
# HTTP/2 on the SSL listeners
if (major, minor) >= (1, 25):
    if 'http2 on;' not in s:
        s = re.sub(r'(\n(\s*)listen 443 ssl;[^\n]*)', r'\1\n\2http2 on;', s, count=1)
else:
    s = re.sub(r'listen (\[::\]:)?443 ssl;', lambda m: f'listen {m.group(1) or ""}443 ssl http2;', s)
open(path, 'w').write(s)
PY
if nginx -t 2>/tmp/nginx-test.txt; then
  systemctl reload nginx && echo "SPEED-OK: compression, caching and HTTP/2 are on"
else
  cp -a "$CONF.bak-speed" "$CONF"; cat /tmp/nginx-test.txt; echo "nginx test failed: the old settings were put back"; exit 1
fi
