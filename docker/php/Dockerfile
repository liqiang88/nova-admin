FROM php:8.2-fpm-alpine

RUN apk add --no-cache \
        bash \
        curl \
        freetype \
        libjpeg-turbo \
        libpng \
        libzip \
        oniguruma \
        unzip \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        gd \
        mbstring \
        opcache \
        pdo_mysql \
        zip \
    && apk del .build-deps

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-nova.ini
COPY docker/php/docker-entrypoint.sh /usr/local/bin/nova-entrypoint.sh
RUN chmod +x /usr/local/bin/nova-entrypoint.sh

WORKDIR /var/www/html

COPY tp-api/composer.json tp-api/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY tp-api/ .
RUN if [ ! -f .env ]; then cp .env.example .env; fi \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && php think service:discover \
    && mkdir -p runtime public/storage \
    && chown -R www-data:www-data runtime public/storage

ENTRYPOINT ["nova-entrypoint.sh"]
CMD ["php-fpm"]
