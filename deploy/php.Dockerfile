# syntax=docker/dockerfile:1
FROM composer:2.11.3@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365 AS composer

FROM php:8.6.0-fpm-trixie@sha256:df9ead21fc3a43c80587a5461db3b859b0f6e3effe5da33a22fc762d5d8a4364 AS base
WORKDIR /app
RUN --mount=type=secret,id=proxy_ca \
    set -eux; \
    if [ -f /run/secrets/proxy_ca ]; then \
        install -m 0644 /run/secrets/proxy_ca /usr/local/share/ca-certificates/build-proxy.crt; \
        update-ca-certificates; \
    fi; \
    sed -i 's|http://deb.debian.org|https://deb.debian.org|g' /etc/apt/sources.list.d/debian.sources; \
    apt-get update; \
    apt-get upgrade -y; \
    apt-get install -y --no-install-recommends libonig5 libpq5 libzip5; \
    if [ -f /usr/local/share/ca-certificates/build-proxy.crt ]; then \
        rm /usr/local/share/ca-certificates/build-proxy.crt; \
        update-ca-certificates --fresh; \
    fi; \
    rm -rf /var/lib/apt/lists/*

FROM base AS extensions
RUN --mount=type=secret,id=proxy_ca,mode=0444 \
    set -eux; \
    if [ -f /run/secrets/proxy_ca ]; then \
        printf 'Acquire::https::CaInfo "/run/secrets/proxy_ca";\n' > /etc/apt/apt.conf.d/99build-ca; \
    fi; \
    apt-get update; \
    apt-get install -y --no-install-recommends libonig-dev libpq-dev libzip-dev; \
    docker-php-ext-install -j"$(nproc)" mbstring pdo_pgsql zip

FROM base AS fpm
RUN apt-get purge -y --auto-remove $PHPIZE_DEPS linux-libc-dev
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

FROM fpm AS runtime
RUN --mount=type=secret,id=proxy_ca,mode=0444 \
    set -eux; \
    if [ -f /run/secrets/proxy_ca ]; then \
        printf 'Acquire::https::CaInfo "/run/secrets/proxy_ca";\n' > /etc/apt/apt.conf.d/99build-ca; \
    fi; \
    apt-get update; \
    apt-get install -y --no-install-recommends unzip git; \
    rm -rf /var/lib/apt/lists/* /etc/apt/apt.conf.d/99build-ca
COPY --from=composer /usr/bin/composer /usr/bin/composer

FROM runtime AS dependencies
ARG COMPOSER_INSTALL_METHOD=dist
COPY backend/composer.json backend/composer.lock ./
RUN --mount=type=secret,id=proxy_ca --mount=type=cache,target=/tmp/composer-cache \
    if [ -f /run/secrets/proxy_ca ]; then \
        export COMPOSER_CAFILE=/run/secrets/proxy_ca GIT_SSL_CAINFO=/run/secrets/proxy_ca; \
    fi; \
    export COMPOSER_CACHE_DIR=/tmp/composer-cache; \
    composer install --no-dev --no-scripts --no-interaction --no-progress --prefer-install="$COMPOSER_INSTALL_METHOD" \
    && find vendor -type d -name .git -prune -exec rm -rf {} +
COPY backend/ .
# The framework's splitsh executable is only used to publish its components.
RUN rm -rf vendor/laravel/framework/bin \
    && composer dump-autoload --no-dev --no-interaction --classmap-authoritative \
    && composer check-platform-reqs --no-dev

FROM fpm AS application
ENV APP_ENV=production APP_DEBUG=false
COPY --chown=www-data:www-data backend/ .
COPY --from=dependencies /app/vendor/ ./vendor/
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=755 deploy/entrypoint.sh /usr/local/bin/sipaa-entrypoint
USER www-data
ENTRYPOINT ["/usr/local/bin/sipaa-entrypoint"]
CMD ["php-fpm"]
