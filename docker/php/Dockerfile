FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    icu-dev \
    libzip-dev \
    postgresql-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" intl opcache pdo_pgsql pgsql zip

COPY --from=composer:2.9 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-interaction --prefer-dist --no-progress --no-scripts

COPY . .
COPY docker/php/entrypoint.sh /usr/local/bin/task-manager-entrypoint
RUN chmod +x /usr/local/bin/task-manager-entrypoint \
    && mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var public

ENTRYPOINT ["task-manager-entrypoint"]
CMD ["php-fpm"]

EXPOSE 9000
