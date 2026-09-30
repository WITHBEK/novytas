#!/usr/bin/env bash
# Pull the latest main from GitHub and rebuild. Run on the server from the project folder:
#   bash scripts/deploy.sh
# The site shows a maintenance page for the few seconds the update takes.
set -euo pipefail
cd "$(dirname "$0")/.."

php artisan down --retry=15 || true
trap 'php artisan up' EXIT

git pull --ff-only origin main
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Commands above may run as root; the web server (www-data) must still write logs, cache and uploads.
if [ "$(id -u)" -eq 0 ]; then chown -R www-data:www-data storage bootstrap/cache; fi

echo "Deploy done: $(git log -1 --format='%h %s')"
