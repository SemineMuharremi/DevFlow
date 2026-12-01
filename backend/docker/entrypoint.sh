#!/bin/sh
set -e

php artisan config:clear

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set — refusing to start. Generate one with: php artisan key:generate --show"
    exit 1
fi

php artisan migrate --force

php artisan config:cache
php artisan route:cache

exec "$@"
