# syntax=docker/dockerfile:1

# ---------------------------------------------------------------------------
# 1) Assets: Vite + Tailwind (Node)
# ---------------------------------------------------------------------------
FROM node:24-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm run build

# ---------------------------------------------------------------------------
# 2) Dependencias PHP (Composer, sin dev)
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --ignore-platform-req=ext-intl

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---------------------------------------------------------------------------
# 3) Runtime: PHP 8.4 + NGINX (serversideup/php)
#
# Se elige serversideup/php por: imagen multi-arch (amd64/arm64), NGINX ya
# configurado para Laravel, usuario no-root para PHP-FPM, automations nativas
# y un entrypoint extensible (/etc/entrypoint.d). El contenedor arranca como
# root únicamente para mapear PUID/PGID y preparar los bind mounts; los
# procesos de la aplicación corren como www-data.
# ---------------------------------------------------------------------------
FROM serversideup/php:8.4-fpm-nginx AS runtime

USER root

RUN apt-get update \
    && apt-get install -y --no-install-recommends passwd \
    && install-php-extensions intl \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && php artisan filament:assets \
    && php artisan storage:link --force \
    && chown -R www-data:www-data storage bootstrap/cache

COPY --chmod=755 docker/entrypoint.d/2-focusmybrain-init.sh /etc/entrypoint.d/2-focusmybrain-init.sh
COPY --chmod=755 docker/healthcheck.sh /usr/local/bin/focusmybrain-healthcheck

ENV APP_ENV=production \
    APP_BASE_DIR=/var/www/html \
    PORT=8080 \
    PHP_OPCACHE_ENABLE=1 \
    PHP_OPCACHE_VALIDATE_TIMESTAMPS=0 \
    SHOW_WELCOME_MESSAGE=false \
    AUTORUN_ENABLED=false

EXPOSE 8080

HEALTHCHECK --interval=20s --timeout=5s --start-period=45s --retries=5 \
    CMD ["/usr/local/bin/focusmybrain-healthcheck"]
