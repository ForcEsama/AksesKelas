#!/usr/bin/env sh
set -e

PORT="${PORT:-10000}"

# Bind Apache to Render's dynamic $PORT
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime storage directories exist and are writable
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Ensure public storage symlink exists
php artisan storage:link --force >/dev/null 2>&1 || true

# Run safe pending migrations only when explicitly enabled
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force
fi

# Warm production caches for fast response times
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
