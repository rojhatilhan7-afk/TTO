FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip zip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libicu-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql gd zip intl bcmath mbstring pcntl exif \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN { echo "upload_max_filesize=64M"; echo "post_max_size=64M"; echo "memory_limit=512M"; } > /usr/local/etc/php/conf.d/tto.ini

WORKDIR /var/www/html
