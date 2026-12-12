#!/bin/sh
set -e

# .env is never copied into the image, so each new container makes its own with a fresh APP_KEY
if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --force
fi

php artisan migrate --force

exec "$@"
