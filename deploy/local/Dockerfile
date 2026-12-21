FROM node:22-bookworm-slim AS frontend
WORKDIR /src
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js ./
COPY resources ./resources
COPY lang ./lang
RUN npm run build

FROM php:8.3-apache-bookworm AS php
WORKDIR /var/www/html
RUN apt-get update \
    && apt-get install -y --no-install-recommends curl unzip libicu-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" gd exif intl pdo_mysql \
    && rm -rf /var/lib/apt/lists/*

FROM php AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
COPY app ./app
COPY database/factories ./database/factories
COPY database/seeders ./database/seeders
RUN COMPOSER_MAX_PARALLEL_HTTP=1 composer install --no-dev --no-interaction --prefer-dist --no-progress --no-scripts --classmap-authoritative

FROM php AS runtime
COPY --from=dependencies /var/www/html/vendor ./vendor
COPY --from=frontend /src/public/build ./public/build
COPY app ./app
COPY bootstrap/app.php bootstrap/providers.php ./bootstrap/
COPY config ./config
COPY database/migrations ./database/migrations
COPY database/factories ./database/factories
COPY database/seeders ./database/seeders
COPY lang ./lang
COPY resources ./resources
COPY routes ./routes
COPY artisan composer.json ./
COPY public/favicon.ico public/robots.txt ./public/
COPY public/images/urbancare.svg public/images/urbancare-admin-brand.svg public/images/marrakech-dashboard-panorama.jpg public/images/marrakech-dashboard-hero.jpg public/images/marrakech-dashboard-hero-banner.jpg ./public/images/
COPY deploy/local/index.php ./public/index.php
COPY deploy/local/WebRuntime.php ./deploy/local/WebRuntime.php
COPY deploy/local/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/local/entrypoint.sh /usr/local/bin/urbancare-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/urbancare-entrypoint \
    && chmod +x /usr/local/bin/urbancare-entrypoint \
    && mkdir -p storage/app/private storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && printf '%s\n' 'upload_max_filesize=25M' 'post_max_size=130M' > /usr/local/etc/php/conf.d/uploads.ini
ENTRYPOINT ["urbancare-entrypoint"]
CMD ["apache2-foreground"]
