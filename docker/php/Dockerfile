# syntax=docker/dockerfile:1.6

FROM php:8.3-fpm AS symfony_app

ENV APP_HOME=/app \
    COMPOSER_ALLOW_SUPERUSER=1

WORKDIR ${APP_HOME}

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
       git \
       unzip \
       libpq-dev \
       libicu-dev \
       libzip-dev \
       libonig-dev \
    && docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
       intl \
       mbstring \
       opcache \
       pdo_pgsql \
       zip \
    && pecl install apcu \
    && docker-php-ext-enable apcu \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

COPY docker/php/conf.d/app.ini $PHP_INI_DIR/conf.d/app.ini
COPY docker/php/docker-entrypoint.sh /usr/local/bin/project-entrypoint

ENTRYPOINT ["project-entrypoint"]
CMD ["php-fpm"]
