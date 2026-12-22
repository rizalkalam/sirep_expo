FROM php:8.5-apache AS base
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl zip gd \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
RUN sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf
ARG APP_UID=1000
RUN groupmod -o -g "$APP_UID" www-data && usermod -o -u "$APP_UID" www-data \
    && mkdir -p /var/www/html/vendor \
    && chown -R www-data:www-data /var/www
WORKDIR /var/www/html
USER www-data
EXPOSE 8080

FROM base AS vendor
COPY --chown=www-data:www-data . .
RUN composer install --no-dev --optimize-autoloader --no-interaction

FROM node:24-alpine AS assets
WORKDIR /app
COPY --from=vendor /var/www/html ./
RUN npm install && npm run build

FROM vendor AS production
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build
CMD ["sh", "-c", "php artisan migrate --force && php artisan optimize && exec apache2-foreground"]
