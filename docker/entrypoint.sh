#!/bin/sh
# KHATI MAHAL container entrypoint (Vercel Container Runtime, experimental).
# Vercel containers are stateless: the filesystem is wiped when the instance
# stops, so /tmp SQLite and uploads do not survive a scale-down.
set -e

cd /app

mkdir -p storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache

# SQLite lives in /tmp (writable, ephemeral) for the experimental deployment
export DB_DATABASE="${DB_DATABASE:-/tmp/khati_mahal.sqlite}"
touch "$DB_DATABASE"

echo "[entrypoint] php $(php -v | head -1)"
echo "[entrypoint] port=${PORT:-80} db=${DB_CONNECTION:-sqlite}"

# Idempotent: safe on every cold start
php artisan config:clear --no-interaction || true
php artisan migrate --force --no-interaction || echo "[entrypoint] WARN: migrate failed"

exec "$@"
