#!/bin/sh
# APONER/KHATI MAHAL container entrypoint.
#
# When a persistent database is configured (DB_URL or DB_CONNECTION != sqlite)
# the schema is brought up to date in the BACKGROUND so the port opens at once;
# otherwise the image's throwaway SQLite copy is used exactly as before.
set -u

if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] || [ -n "${DB_URL:-}" ]; then
    echo "[entrypoint] persistent database detected — preparing schema in the background"
    ( php artisan shop:prepare-db || echo "[entrypoint] WARN: database preparation failed" ) &
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
