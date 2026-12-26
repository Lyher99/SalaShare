FROM php:8.5-fpm AS backend

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip ffmpeg \
    && docker-php-ext-install pdo_mysql pcntl \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php-uploads.ini /usr/local/etc/php/conf.d/salashare-uploads.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_HOME=/tmp/composer
WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
USER www-data
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY --chown=www-data:www-data artisan phpunit.xml ./
COPY --chown=www-data:www-data app ./app
COPY --chown=www-data:www-data bootstrap ./bootstrap
COPY --chown=www-data:www-data config ./config
COPY --chown=www-data:www-data database ./database
COPY --chown=www-data:www-data lang ./lang
COPY --chown=www-data:www-data public ./public
COPY --chown=www-data:www-data resources ./resources
COPY --chown=www-data:www-data routes ./routes
COPY --chown=www-data:www-data storage ./storage
COPY --chown=www-data:www-data tests ./tests
RUN mkdir -p storage/app/private \
    && composer install --no-interaction --prefer-dist --optimize-autoloader

FROM node:24-bookworm-slim AS assets
WORKDIR /build
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY --from=backend /var/www/html/vendor ./vendor
RUN npm run build

FROM backend AS app
COPY --from=assets --chown=www-data:www-data /build/public/build ./public/build

FROM nginx:stable-alpine AS nginx
RUN addgroup -g 33 salashare-files && addgroup nginx salashare-files
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /var/www/html/public /var/www/html/public
