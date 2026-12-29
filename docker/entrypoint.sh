#!/bin/sh
# Container entrypoint: prepare the database, then serve.
#
# When a persistent database is configured (DB_URL or DB_CONNECTION != sqlite)
# the schema is migrated BEFORE the port opens, so the first visitor never hits
# a half-migrated shop. Migrations are additive only (never migrate:fresh), and
# seeding happens once, only while the database is still empty. A hard timeout
# keeps the container from hanging forever if the database is unreachable.
set -u

if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] || [ -n "${DB_URL:-}" ]; then
    echo "[entrypoint] persistent database detected — preparing schema"
    timeout 200 php artisan shop:prepare-db || echo "[entrypoint] WARN: database preparation failed or timed out; serving anyway"
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
