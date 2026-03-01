FROM php:8.4-fpm-alpine

RUN set -eux; \
  apk add --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    postgresql-dev \
    unzip \
    zip \
  ; \
  docker-php-ext-install -j"$(nproc)" \
    intl \
    mbstring \
    pdo_pgsql \
    zip \
  ; \
  apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
  ; \
  pecl install redis \
  ; \
  docker-php-ext-enable redis \
  ; \
  apk del .build-deps \
  ; \
  rm -rf /var/cache/apk/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
