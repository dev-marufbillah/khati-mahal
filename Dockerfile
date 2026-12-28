# KHATI MAHAL — Laravel 13 on Vercel (Container Runtime)
# Experimental deployment. See docs/VERCEL_DEPLOYMENT.md for limitations.
#
# Vercel Containers listen on port 8080. FrankenPHP serves PHP + static
# files from a single process, which suits Laravel's public/index.php.

FROM dunglas/frankenphp:php8.4

# System dependencies + PHP extensions required by Laravel 13 / Livewire 4
RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip \
        libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
        libonig-dev libxml2-dev libcurl4-openssl-dev libicu-dev \
        libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql pdo_sqlite mbstring xml curl zip gd bcmath intl sockets pcntl exif \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node.js 22 (for Vite asset build)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# --- PHP dependencies (cached layer) ---
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# --- JS dependencies (cached layer) ---
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts

# --- Application source ---
COPY . .

# Finalize autoloader + build frontend assets
RUN composer dump-autoload --optimize --no-dev \
    && npm run build

# Writable directories (container filesystem is ephemeral on Vercel;
# these exist so the app can boot — data does not persist across restarts)
RUN mkdir -p storage/app/public storage/framework/cache/data \
        storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# FrankenPHP / Caddy config
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile", "--adapter", "caddyfile"]
