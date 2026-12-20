#!/bin/sh
# Prepares the app and starts the web server. Runs on every start of the container.
set -e
cd /var/www/html

export PORT="${PORT:-10000}"
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"
echo "Listen ${PORT}" > /etc/apache2/ports.conf

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set. Create one with: php artisan key:generate --show" >&2
    exit 1
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Creates or updates the tables, then the admin and ccis accounts if they don't exist yet.
php artisan migrate --force
php artisan db:seed --force

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
