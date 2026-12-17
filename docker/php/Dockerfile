# FROM php:8.3-fpm-alpine
FROM php:8.4-fpm-alpine

# RUN docker-php-ext-install pdo_mysql
RUN apk add --no-cache icu-dev \
    && docker-php-ext-install pdo_mysql intl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
