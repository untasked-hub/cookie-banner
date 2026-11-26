FROM composer:2 AS composer
FROM node:22-bookworm-slim AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.ts ./
COPY resources ./resources
RUN npm run build

FROM php:8.4-cli AS runtime
WORKDIR /app
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libsqlite3-dev libonig-dev unzip \
    && docker-php-ext-install pdo_pgsql pdo_sqlite mbstring \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer /usr/bin/composer /usr/bin/composer

FROM runtime AS test
RUN pecl install pcov && docker-php-ext-enable pcov
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts
COPY . .
COPY --from=frontend /app/public/build ./public/build
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && touch .env.testing \
    && composer dump-autoload --no-interaction
CMD ["php", "vendor/bin/pest"]

FROM runtime AS web
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts
COPY . .
COPY --from=frontend /app/public/build ./public/build
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction
ENV APP_NAME=CookieBanner APP_ENV=production
EXPOSE 8080
CMD ["sh", "docker/entrypoint.sh"]
