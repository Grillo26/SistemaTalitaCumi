# syntax=docker/dockerfile:1.7

ARG PHP_VERSION=8.4.27

FROM php:${PHP_VERSION}-fpm-alpine3.24

ARG UID=1000
ARG GID=1000

# ---------------------------------------------------------------------------
# Extensiones requeridas por Laravel, Inertia y las pruebas (SQLite).
# ---------------------------------------------------------------------------
RUN apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev \
        oniguruma-dev \
        sqlite-dev \
    && apk add --no-cache \
        freetype \
        git \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libzip \
        oniguruma \
        sqlite-libs \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pdo_mysql \
        zip \
    && apk del .build-deps

COPY --from=composer:2.11.2 /usr/bin/composer /usr/local/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-talitacumi.ini
COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/99-talitacumi-opcache.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-talitacumi.conf

# Usuario con el UID/GID del host para conservar permisos en el bind mount.
RUN addgroup -g "${GID}" app \
    && adduser -u "${UID}" -D -G app -h /home/app -s /bin/sh app \
    && mkdir -p \
        /var/www/html/vendor \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
        /var/www/html/bootstrap/cache \
    && chown -R app:app /var/www/html /home/app

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_CACHE_DIR=/tmp/composer/cache

USER app

WORKDIR /var/www/html

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm", "-F"]
