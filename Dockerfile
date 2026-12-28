# KHATI MAHAL — Laravel 13 on Vercel Container Runtime
# Follows Vercel KB: "Deploy PHP on Vercel with Docker" (FrankenPHP + Caddy).
#
# Vercel routes traffic to port 80 by default; PORT env var can override.
# EXPOSE does not set Vercel's routing port — the Caddyfile reads {$PORT}.

FROM dunglas/frankenphp:1-php8.4 AS base

WORKDIR /app

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# System packages + PHP extensions required by Laravel 13 / Livewire 4
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip \
        libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libonig-dev libxml2-dev libcurl4-openssl-dev libicu-dev \
        libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql pdo_sqlite mbstring xml curl zip gd bcmath intl sockets pcntl exif \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node.js 22 for the Vite asset build
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# --- dependency stage: PHP ---
FROM base AS dependencies

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader \
        --prefer-dist --no-interaction

# --- dependency stage: JS / Vite ---
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

# --- runtime stage ---
FROM base AS runtime

COPY --from=dependencies /app/vendor ./vendor
COPY --from=dependencies /app/node_modules ./node_modules

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && npm run build

RUN mkdir -p storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Vercel's container router defaults to 80
ENV PORT=80

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
