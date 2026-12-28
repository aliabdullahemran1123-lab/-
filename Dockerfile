FROM php:8.3-apache-bookworm AS php-base

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libsqlite3-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        curl \
        gd \
        intl \
        mbstring \
        opcache \
        pdo_sqlite \
        zip \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

FROM php-base AS vendor

ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY app/ ./app/
COPY bootstrap/app.php bootstrap/providers.php ./bootstrap/
COPY config/ ./config/
COPY database/factories/ ./database/factories/
COPY database/migrations/ ./database/migrations/
COPY database/seeders/ ./database/seeders/
COPY resources/views/ ./resources/views/
COPY routes/ ./routes/
COPY artisan ./

RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/views storage/logs storage/app/private \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM node:22-bookworm-slim AS assets

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci

COPY resources/ ./resources/
COPY public/ ./public/
COPY vite.config.js ./
COPY --from=vendor /var/www/html/vendor ./vendor

RUN npm run build

FROM php-base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/storage/app/private/database.sqlite \
    SEED_DEMO_DATA=false \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    LOG_CHANNEL=stderr

COPY app/ ./app/
COPY bootstrap/app.php bootstrap/providers.php ./bootstrap/
COPY config/ ./config/
COPY database/factories/ ./database/factories/
COPY database/migrations/ ./database/migrations/
COPY database/seeders/ ./database/seeders/
COPY public/ ./public/
COPY resources/ ./resources/
COPY routes/ ./routes/
COPY artisan composer.json composer.lock ./
COPY --from=vendor /var/www/html/vendor ./vendor
COPY --from=assets /var/www/html/public/build ./public/build

RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && printf '\n<Directory /var/www/html/public>\n    AllowOverride All\n    Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf \
    && mkdir -p bootstrap/cache storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data bootstrap/cache storage \
    && chmod -R ug+rwX bootstrap/cache storage

EXPOSE 8080

CMD ["sh", "-c", "set -e; port=\"${PORT:-8080}\"; sed -ri \"s/^Listen 80$/Listen ${port}/\" /etc/apache2/ports.conf; sed -ri \"s#<VirtualHost \\\\*:80>#<VirtualHost *:${port}>#\" /etc/apache2/sites-available/000-default.conf; mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; touch storage/app/private/database.sqlite; chown -R www-data:www-data storage/framework bootstrap/cache; chown www-data:www-data storage/app/private storage/app/private/database.sqlite; php artisan migrate --force; if [ \"${SEED_DEMO_DATA:-false}\" = \"true\" ] && [ ! -f storage/app/private/.demo-data-seeded ]; then php artisan db:seed --force; touch storage/app/private/.demo-data-seeded; fi; chown -R www-data:www-data storage/app/private; rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; exec apache2-foreground"]
