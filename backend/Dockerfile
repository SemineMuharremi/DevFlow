# syntax=docker/dockerfile:1

# --- Composer dependencies (separate stage so the vendor/ layer caches
#     independently of application code changes) ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN composer dump-autoload --optimize --no-dev

# --- Runtime image ---
FROM php:8.3-fpm-alpine AS app

RUN apk add --no-cache \
        postgresql-dev \
        icu-dev \
        oniguruma-dev \
        libzip-dev \
        $PHPIZE_DEPS \
    && docker-php-ext-install pdo_pgsql intl mbstring zip opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

# Opcache tuned for a long-lived container — not for local `php artisan serve`.
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.memory_consumption=192'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini

WORKDIR /var/www/html

COPY --from=vendor /app /var/www/html

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod +x /var/www/html/docker/entrypoint.sh

USER www-data

EXPOSE 9000

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["php-fpm"]

# --- Nginx stage: bundles just the public/ directory from the app stage so
#     nginx can serve static files and route PHP requests to the app
#     container's php-fpm over the shared "app" hostname (see
#     docker-compose.yml) — without needing a shared volume or duplicating
#     the whole codebase into the webserver image. ---
FROM nginx:1.27-alpine AS webserver
COPY --from=app /var/www/html/public /var/www/html/public
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --start-period=10s \
    CMD wget -q --spider http://localhost/up || exit 1
