#!/bin/sh
set -eu

# A preview without credentials can serve the public pages in isolation.
# Never run migrations against a configured database, even in a preview.
if [ "${VERCEL_ENV:-}" = preview ] && [ -z "${APP_KEY:-}${DB_URL:-}${DB_HOST:-}${DB_DATABASE:-}${DB_USERNAME:-}${DB_PASSWORD:-}" ]; then
    APP_KEY=$(php -r 'echo "base64:".base64_encode(random_bytes(32));')
    DB_DATABASE=$(mktemp /tmp/dctr-XXXXXXXX.sqlite)
    export APP_KEY DB_DATABASE DB_CONNECTION=sqlite SESSION_DRIVER=database CACHE_STORE=database
    export MAIL_MAILER=array FILESYSTEM_DISK=local
    php artisan migrate --database=sqlite --force --quiet
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
