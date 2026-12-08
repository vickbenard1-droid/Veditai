#!/usr/bin/env bash
# ==============================================================================
# Vedit API - cPanel / Shared Hosting Deployment Script
# Target: api.solidschooldigitals.xyz
# ==============================================================================
# Usage in cPanel Terminal / SSH:
#   cd /path/to/vedit-api
#   chmod +x deploy.sh
#   ./deploy.sh
# ==============================================================================

set -e

echo ">>> [1/7] Ensuring correct PHP CLI version..."
PHP_BIN=$(which php || echo "php")
echo "Using PHP: $($PHP_BIN -v | head -n 1)"

echo ">>> [2/7] Checking .env configuration..."
if [ ! -f ".env" ]; then
    echo "ERROR: .env file is missing! Please copy .env.example or create one with your live credentials."
    exit 1
fi

echo ">>> [3/7] Installing production composer dependencies (no dev)..."
$PHP_BIN /usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction || composer install --no-dev --optimize-autoloader --no-interaction

echo ">>> [4/7] Generating application key if unset..."
$PHP_BIN artisan key:generate --force --ansi || true

echo ">>> [5/7] Running database migrations and seeders..."
$PHP_BIN artisan migrate --force --ansi
$PHP_BIN artisan db:seed --class=PlanSeeder --force --ansi

echo ">>> [6/7] Optimizing caches for production..."
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

echo ">>> [7/7] Ensuring storage and bootstrap cache permissions..."
chmod -R 775 storage bootstrap/cache || true

echo ""
echo "================================================================================"
echo "Deployment completed successfully for api.solidschooldigitals.xyz!"
echo "Don't forget to configure your cPanel Cron Job for background tasks:"
echo "* * * * * cd $(pwd) && $PHP_BIN artisan schedule:run >> /dev/null 2>&1"
echo "================================================================================"
