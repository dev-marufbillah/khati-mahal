# KHATI MAHAL — Laravel 13 on Vercel Container Runtime
# Modelled on the official Vercel KB guide "Deploy PHP on Vercel with Docker":
# FrankenPHP (PHP runtime + Caddy) on Alpine, no custom ENTRYPOINT, port 80.
#
# Why Alpine: the previous Debian image was ~486 MB compressed and the container
# never became reachable within the invocation window. The official example is
# roughly a quarter of that size.

FROM dunglas/frankenphp:1-php8.4-alpine AS base

WORKDIR /app

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Extensions required by Laravel 13 / Livewire 4 / intervention-image
RUN install-php-extensions \
        pdo_mysql \
        pdo_sqlite \
        mbstring \
        gd \
        intl \
        bcmath \
        zip \
        exif

# ---------------------------------------------------------------- frontend ---
FROM base AS assets

RUN apk add --no-cache nodejs npm

COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ---------------------------------------------------------------- composer ---
FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader \
        --prefer-dist --no-interaction

# ----------------------------------------------------------------- runtime ---
FROM base AS runtime

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=dependencies /app/vendor ./vendor

COPY . .
COPY --from=assets /app/public/build ./public/build

COPY docker/Caddyfile /etc/caddy/Caddyfile

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/app/public \
                storage/framework/cache/data \
                storage/framework/sessions \
                storage/framework/views \
                storage/logs \
                bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Bake a migrated demo database into the image: Vercel containers are stateless,
# so /tmp is wiped on every restart and running 40+ migrations at boot would
# block the port from opening.
#
# The starter .env stops public/index.php from running bootstrap/first-run.php,
# which would otherwise write HELLOSQUARE_SETUP=true and send every visitor to
# /setup. Laravel loads .env immutably, so the real values always come from the
# Vercel environment variables; only the keys below are baked in.
RUN printf 'APP_NAME="khati mahal"\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_MODE=demo\n' > .env

RUN APP_ENV=production \
    APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    APP_MODE=demo \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/demo.sqlite \
    CACHE_STORE=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    php artisan migrate --force --no-interaction \
    || echo "WARN: build-time migrate failed"

# Demo catalogue + the shared demo admin (admin / admin) so the storefront is
# browsable. The seeder refuses to run outside demo mode.
RUN APP_ENV=production \
    APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    APP_MODE=demo \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/demo.sqlite \
    CACHE_STORE=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    php artisan db:seed --class=DemoSeeder --force --no-interaction \
    || echo "WARN: build-time demo seed failed"

ENV PORT=80

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
