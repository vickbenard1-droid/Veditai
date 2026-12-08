#!/usr/bin/env bash
set -euo pipefail

echo "=== Vedit AI Video Editor — Ubuntu 24.04 LTS Server Setup ==="
sudo apt-get update
sudo apt-get install -y nginx mysql-server redis-server supervisor ffmpeg unzip curl git \
    php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath php8.3-redis

echo "Verifying FFmpeg & FFprobe..."
ffmpeg -version | head -n 1
ffprobe -version | head -n 1

echo "Installing Composer..."
if ! command -v composer >/dev/null 2>&1; then
  curl -sS https://getcomposer.org/installer | php
  sudo mv composer.phar /usr/local/bin/composer
fi

echo "Done! Next: extract vedit-portable-production-package.zip into /var/www/vedit and follow DEPLOYMENT_AND_MIGRATION_GUIDE.md"
