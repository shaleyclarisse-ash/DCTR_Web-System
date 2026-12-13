#!/bin/sh
set -eu

if [ "${VERCEL_ENV:-}" = production ]; then
    if [ -z "${APP_URL:-}" ] && [ -n "${VERCEL_PROJECT_PRODUCTION_URL:-}" ]; then
        export APP_URL="https://$VERCEL_PROJECT_PRODUCTION_URL"
    fi
    : "${APP_KEY:?Missing production APP_KEY}"
    if [ -z "${DB_URL:-}" ]; then
        : "${DB_HOST:?Missing production DB_HOST}" "${DB_DATABASE:?Missing production DB_DATABASE}"
        : "${DB_USERNAME:?Missing production DB_USERNAME}" "${DB_PASSWORD:?Missing production DB_PASSWORD}"
    fi
    export DB_SSLMODE="${DB_SSLMODE:-require}"
    if [ "${DB_PORT:-}" = 6543 ]; then
        export DB_EMULATE_PREPARES="${DB_EMULATE_PREPARES:-true}"
    fi
fi
if [ -z "${APP_URL:-}" ] && [ -n "${VERCEL_URL:-}" ]; then
    export APP_URL="https://$VERCEL_URL"
fi

# A preview without credentials can serve the public pages in isolation.
# Never run migrations against a configured database, even in a preview.
if [ "${VERCEL_ENV:-}" = preview ] && [ -z "${APP_KEY:-}${DB_URL:-}${DB_HOST:-}${DB_DATABASE:-}${DB_USERNAME:-}${DB_PASSWORD:-}" ]; then
    APP_KEY=$(php -r 'echo "base64:".base64_encode(random_bytes(32));')
    DB_DATABASE=$(mktemp /tmp/dctr-XXXXXXXX.sqlite)
    export APP_KEY DB_DATABASE DB_CONNECTION=sqlite SESSION_DRIVER=database CACHE_STORE=database
    export MAIL_MAILER=array FILESYSTEM_DISK=local
    if [ "${VERCEL_GIT_COMMIT_REF:-}" = preview/vercel-container ]; then
        # Only the protected demo branch with a new disposable database gets sample accounts.
        export APP_ENV=previewdemo APP_DEBUG=false BCRYPT_ROUNDS=10
        php artisan migrate --database=sqlite --seed --force --quiet
    else
        php artisan migrate --database=sqlite --force --quiet
    fi
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
