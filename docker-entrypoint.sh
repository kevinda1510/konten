#!/bin/sh
set -eu

cd /var/www/html

if [ ! -f .env ]; then
    cp .env.example .env
fi

composer install --no-interaction --prefer-dist --no-progress

if ! grep -Eq '^APP_KEY=[^[:space:]]+' .env; then
    php artisan key:generate --force --no-interaction
fi

php artisan config:cache --no-interaction
php artisan migrate --force --no-interaction

if [ ! -L public/storage ]; then
    if [ -e public/storage ]; then
        printf '%s\n' 'public/storage exists and is not a symlink; refusing to replace it.' >&2
        exit 1
    fi

    php artisan storage:link --no-interaction
fi

exec "$@"
