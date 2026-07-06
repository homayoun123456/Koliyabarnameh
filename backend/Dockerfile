FROM php:8.3-fpm-alpine

RUN apk add --no-cache postgresql-dev icu-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo_pgsql intl zip bcmath pcntl opcache

RUN wget -qO /usr/local/bin/composer https://getcomposer.org/composer-stable.phar \
    && chmod +x /usr/local/bin/composer

WORKDIR /var/www/html
COPY composer.json ./
RUN composer install --no-dev --no-scripts --no-autoloader || true
COPY . .
RUN composer dump-autoload --optimize || true

CMD ["php-fpm"]
