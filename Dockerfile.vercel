# KHATI MAHAL — Laravel 13 on Vercel Container Runtime
# Modelled on the official Vercel KB guide "Deploy PHP on Vercel with Docker":
# FrankenPHP (PHP runtime + Caddy) on Alpine, small shell entrypoint, port 80.
#
# Why Alpine: the previous Debian image was ~486 MB compressed and the container
# never became reachable within the invocation window. The official example is
# roughly a quarter of that size.

FROM dunglas/frankenphp:1-php8.4-alpine AS base

WORKDIR /app

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# php.ini-production stops every request after 30 s. Bulk work (image sync,
# reports, exports, the media audit) legitimately runs longer than that, and the
# limit has to stay under the 300 s container limit so the app, not PHP, decides
# when a request ends.
RUN printf 'max_execution_time = 290\nmax_input_time = 290\nmemory_limit = 512M\npost_max_size = 12M\nupload_max_filesize = 10M\n' \
    > "$PHP_INI_DIR/conf.d/zz-khatimahal.ini"

# Extensions required by Laravel 13 / Livewire 4 / intervention-image
RUN install-php-extensions \
        pdo_mysql \
        pdo_sqlite \
        pdo_pgsql \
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
COPY docker/entrypoint.sh /usr/local/bin/shop-entrypoint
RUN chmod +x /usr/local/bin/shop-entrypoint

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
RUN printf 'APP_NAME="khati mahal"\nAPP_ENV=production\nAPP_DEBUG=false\nAPP_MODE=production\n' > .env

# Vercel-only patch (this image only; the repository keeps its MariaDB index):
# SQLite cannot create FULLTEXT indexes, and migrate stops dead on the catalog
# migration without it. Swap that one line for a plain index here.
RUN php -r '$f="database/migrations/2026_12_02_000100_create_catalog_tables.php";$s=file_get_contents($f);$s=str_replace("\$table->fullText([\x27name\x27, \x27short_description\x27]);","\$table->index([\x27name\x27, \x27short_description\x27]);",$s);file_put_contents($f,$s);' \
 && echo "patched fullText -> index for sqlite"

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

# Production seed: roles + permissions, Bangladesh districts/thanas/delivery
# zones, the starter pages (About, Contact, policies) and the product catalog
# (CatalogSeeder: products, categories, images, banners, offers). It creates no
# accounts, orders or payments, so there is no demo admin login (no admin/admin).
# Demo staff accounts, customers and orders stay demo-mode only.
RUN APP_ENV=production \
    APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    APP_MODE=production \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/app/database/demo.sqlite \
    CACHE_STORE=array \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    php artisan db:seed --force --no-interaction \
    || echo "WARN: build-time seed failed"

# Public storage symlink so seeded demo images resolve.
RUN php artisan storage:link --force || echo "WARN: storage link failed"


ENV PORT=80

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/shop-entrypoint"]
