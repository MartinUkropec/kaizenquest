# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# 1. PHP dependencies (production only)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi

# ---------------------------------------------------------------------------
# 2. Frontend build. Wayfinder generates typed routes via `php artisan` during
#    the Vite build, so this stage needs PHP and Node together.
# ---------------------------------------------------------------------------
FROM php:8.4-cli-bookworm AS assets
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
WORKDIR /app
COPY package.json package-lock.json ./
# `npm install` instead of `npm ci`: see the note in .github/workflows/ci.yml.
RUN npm install --no-save --no-audit --no-fund
COPY --from=vendor /app /app
RUN npm run build && rm -rf node_modules

# ---------------------------------------------------------------------------
# 3. Runtime: PHP-FPM + nginx under supervisord. The same image runs the queue
#    worker and the scheduler (see docker-compose.yml), selected by CMD.
# ---------------------------------------------------------------------------
FROM php:8.4-fpm-bookworm AS app

RUN apt-get update \
    && apt-get install -y --no-install-recommends nginx supervisor libicu-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip bcmath opcache pcntl \
    && apt-get purge -y --auto-remove libicu-dev libzip-dev \
    && apt-get install -y --no-install-recommends libicu72 libzip4 \
    && rm -rf /var/lib/apt/lists/* \
    && rm /etc/nginx/sites-enabled/default

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-app.conf
COPY docker/nginx.conf /etc/nginx/conf.d/app.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/app.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN rm -rf tests .github docker node_modules \
    && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s CMD php -r "exit(@file_get_contents('http://127.0.0.1:8080/up') === false ? 1 : 0);"

ENTRYPOINT ["entrypoint"]
CMD ["web"]
