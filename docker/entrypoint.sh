#!/bin/sh
set -e
php artisan package:discover --ansi
php artisan migrate --force
if [ "$SEED_DEMO" = "true" ]; then php artisan db:seed --force; fi
php artisan config:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
exec "$@"
