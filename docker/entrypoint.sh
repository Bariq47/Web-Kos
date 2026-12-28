#!/bin/sh
set -e

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

# Real environment variables (docker-compose) take precedence over .env,
# but artisan still needs an APP_KEY in .env to boot encryption etc.
if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

# Wait for PostgreSQL to accept connections.
DB_HOST="${DB_HOST:-db}"
DB_PORT="${DB_PORT:-5432}"
until pg_isready -h "$DB_HOST" -p "$DB_PORT" >/dev/null 2>&1; do
    echo "Waiting for PostgreSQL at $DB_HOST:$DB_PORT..."
    sleep 2
done

php artisan migrate --force
php artisan db:seed --force
php artisan storage:link || true

mkdir -p storage/app/public/files/DocumentPhotoKost \
    storage/framework/sessions storage/framework/views storage/framework/cache_data \
    storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
