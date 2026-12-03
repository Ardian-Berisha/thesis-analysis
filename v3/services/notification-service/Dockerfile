FROM php:8.4-fpm

ARG SERVICE

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip nginx \
    && docker-php-ext-install pdo_mysql \
    && rm -f /usr/local/etc/php/conf.d/*sqlite* \
    && rm -rf /var/lib/apt/lists/* \
    && rm -f /etc/nginx/sites-enabled/default

COPY docker/php.ini /usr/local/etc/php/conf.d/99-thesis.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/www.conf
COPY docker/wait-mysql.php /usr/local/bin/wait-mysql.php
COPY docker/entrypoint.sh /usr/local/bin/entrypoint
COPY docker/app-nginx.conf /etc/nginx/nginx.conf
RUN chmod +x /usr/local/bin/entrypoint && nginx -t

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

ENV APP_KEY=base64:oyqJLKqgWyQwb8P9WwL/Mf5Sh+7v2FjsmvJFkaa5Kx8=

COPY services/${SERVICE}/ /var/www/html/

RUN mkdir -p storage/app/faults storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && composer install --no-interaction --prefer-dist --optimize-autoloader \
    && cp .env.example .env \
    && chown -R www-data:www-data storage bootstrap/cache .env

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["php-fpm"]
