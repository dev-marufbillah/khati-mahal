#!/bin/sh
# Container entrypoint.
#
# When a persistent database is configured (DB_URL or DB_CONNECTION != sqlite) the
# schema is migrated and the shop is seeded in the BACKGROUND, so the port opens
# immediately and a slow first seed never blocks a visitor or gets cut off. Every
# seeder guards itself and commits as it goes, so a container restart resumes
# instead of starting over. Migrations are additive only — never migrate:fresh.
set -u

if [ "${DB_CONNECTION:-sqlite}" != "sqlite" ] || [ -n "${DB_URL:-}" ]; then
    echo "[entrypoint] persistent database detected — preparing schema in the background"
    ( php artisan shop:prepare-db || echo "[entrypoint] WARN: database preparation failed" ) &
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
