# FROM php:8.3-fpm-alpine
FROM php:8.4-fpm-alpine

# Install ekstensi PHP dan tzdata untuk timezone
RUN apk add --no-cache icu-dev tzdata \
    && cp /usr/share/zoneinfo/Asia/Jakarta /etc/localtime \
    && echo "Asia/Jakarta" > /etc/timezone \
    && docker-php-ext-install pdo_mysql intl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
