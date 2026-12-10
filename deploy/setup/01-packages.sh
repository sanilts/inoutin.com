#!/usr/bin/env bash
# Step 1 (fresh Ubuntu droplet, run as root): packages, swap, firewall. Safe to re-run.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

apt-get update -y
apt-get upgrade -y
apt-get install -y nginx mysql-server git unzip curl ufw certbot python3-certbot-nginx \
  php-fpm php-cli php-mysql php-curl php-mbstring php-xml php-zip php-intl php-gd php-bcmath

# 2 GB swap on small droplets (only if there is none yet)
if ! swapon --show | grep -q .; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable

systemctl enable --now nginx mysql
php -v | head -1
echo "STEP 1 DONE"
