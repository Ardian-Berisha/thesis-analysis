FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /opt/tools

# Pin the maintained Packagist package. qossmic/deptrac is abandoned.
RUN composer require --no-interaction --prefer-dist --update-no-dev deptrac/deptrac:4.7.3 \
    && ln -sf /opt/tools/vendor/bin/deptrac /usr/local/bin/deptrac

WORKDIR /work
