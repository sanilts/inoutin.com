#!/usr/bin/env bash
# Step 2: a read-only GitHub deploy key so the server can pull sanilts/inoutin.com. Safe to re-run.
set -euo pipefail

KEY=/root/.ssh/inoutin_deploy
mkdir -p /root/.ssh && chmod 700 /root/.ssh
[ -f "$KEY" ] || ssh-keygen -t ed25519 -N "" -C "inoutin-server" -f "$KEY" >/dev/null

if ! grep -q '^Host github-inoutin$' /root/.ssh/config 2>/dev/null; then
  cat >> /root/.ssh/config <<CFG
Host github-inoutin
  HostName github.com
  User git
  IdentityFile $KEY
  IdentitiesOnly yes
CFG
  chmod 600 /root/.ssh/config
fi
ssh-keyscan -t ed25519 github.com 2>/dev/null >> /root/.ssh/known_hosts
sort -u -o /root/.ssh/known_hosts /root/.ssh/known_hosts

echo
echo "Add this key on GitHub: repo sanilts/inoutin.com > Settings > Deploy keys > Add deploy key"
echo "Title: inoutin-server   (leave 'Allow write access' unticked)"
echo "-------------------------------------------------------------"
cat "$KEY.pub"
echo "-------------------------------------------------------------"
echo "STEP 2 DONE"
