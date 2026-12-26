#!/bin/sh
# Portfolio demo: a throwaway SQLite database, rebuilt with demo data on each start.
set -e
export DB_DATABASE=/tmp/database.sqlite
touch "$DB_DATABASE"
php artisan package:discover --ansi
php artisan migrate:fresh --seed --force
chown www-data:www-data "$DB_DATABASE"
php artisan config:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
exec "$@"
