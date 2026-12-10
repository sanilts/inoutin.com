#!/usr/bin/env bash
# inoutin-deploy: pull the latest main, lint, migrate, reload PHP-FPM.
# Installed on the server as /usr/local/bin/inoutin-deploy (see deploy/setup/05-deploy-command.sh).
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/inoutin.com}"
BRANCH="${BRANCH:-main}"
cd "$APP_DIR"

before=$(git rev-parse --short HEAD 2>/dev/null || echo none)
git fetch --quiet origin "$BRANCH"
git reset --quiet --hard "origin/$BRANCH"
after=$(git rev-parse --short HEAD)

# lint every PHP file; abort (and roll back) on the first syntax error
if ! find app bin public -name '*.php' -print0 | xargs -0 -n1 php -l >/tmp/inoutin-lint.log 2>&1; then
  grep -v '^No syntax errors' /tmp/inoutin-lint.log || true
  if [ "$before" != "none" ]; then
    git reset --quiet --hard "$before"
    echo "Lint failed: rolled back to $before"
  fi
  exit 1
fi

php bin/migrate.php
echo "$after" > REVISION

mkdir -p storage/logs
chown -R www-data:www-data storage
for svc in $(systemctl list-units --type=service --no-legend 'php*-fpm.service' | awk '{print $1}'); do
  systemctl reload "$svc"
done

echo "Deployed $before -> $after"
git log --oneline -1
