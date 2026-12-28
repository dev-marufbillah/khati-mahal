#!/bin/sh
# KHATI MAHAL container entrypoint (Vercel experimental deployment)
# Prepares the ephemeral filesystem and runs migrations on start.
set -e

cd /app

# Ensure writable dirs exist (fresh container filesystem)
mkdir -p storage/app/public storage/framework/cache/data \
    storage/framework/sessions storage/framework/views \
    storage/logs bootstrap/cache

# SQLite database lives in /tmp (writable on Vercel containers, but ephemeral)
export DB_DATABASE="${DB_DATABASE:-/tmp/khati_mahal.sqlite}"
touch "$DB_DATABASE"

# Run migrations (idempotent — safe on every start)
php artisan migrate --force --no-interaction || true

# Clear stale caches so config/env changes apply
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

exec "$@"
