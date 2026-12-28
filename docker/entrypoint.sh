#!/bin/sh
# KHATI MAHAL container entrypoint (Vercel Container Runtime, staging/demo).
# Must return control to the HTTP server as fast as possible: Vercel fails the
# invocation if the container is not listening when a request arrives.
set -e

cd /app

mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache 2>/dev/null || true

export DB_DATABASE="${DB_DATABASE:-/tmp/khati_mahal.sqlite}"

# The image ships a pre-migrated demo database built at image build time.
# Copy it into the writable (ephemeral) location; never run migrations here,
# because cold-start migrations block the port from opening.
if [ -f "$DB_DATABASE" ]; then
    :
elif [ -f /app/database/demo.sqlite ]; then
    cp /app/database/demo.sqlite "$DB_DATABASE" 2>/dev/null || true
else
    touch "$DB_DATABASE" 2>/dev/null || true
fi

echo "[entrypoint] boot: php $(php -r 'echo PHP_VERSION;' 2>/dev/null) port=${PORT:-80} db=${DB_CONNECTION:-sqlite} db_file=${DB_DATABASE}" >&2

exec "$@"
