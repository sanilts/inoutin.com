#!/usr/bin/env bash
# Step 5: install the `inoutin-deploy` command (pull main, lint, migrate, reload). Safe to re-run.
set -euo pipefail
APP=/var/www/inoutin.com
chmod +x "$APP/bin/deploy.sh"
ln -sf "$APP/bin/deploy.sh" /usr/local/bin/inoutin-deploy
echo "STEP 5 DONE: run  inoutin-deploy  any time to update the site"
