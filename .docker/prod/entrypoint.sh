#!/bin/sh
# Builds Laravel caches from the mounted .env, then runs the command (FrankenPHP by default).
# bootstrap/cache lives in the container, so caches are rebuilt on every (re)creation.
set -e

if [ ! -f /app/.env ]; then
    echo "OCC: /app/.env is missing (mount the root .env, see install.sh)." >&2
    exit 1
fi

php artisan optimize --quiet

exec "$@"
