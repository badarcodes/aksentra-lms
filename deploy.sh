#!/usr/bin/env bash
set -euo pipefail

echo "==> Deploying AKSENTRA (Production)"
php artisan down --retry=60 || true

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build

php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan queue:restart || true
php artisan up

echo "==> AKSENTRA deployment completed successfully."
