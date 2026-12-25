FROM docker.io/library/composer:2 AS composer
FROM docker.io/library/php:8.5-apache AS base
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev curl \
    && docker-php-ext-install pdo_pgsql bcmath \
    && rm -rf /var/lib/apt/lists/* \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' 'upload_max_filesize=32M' 'post_max_size=128M' 'expose_php=Off' > "$PHP_INI_DIR/conf.d/loja.ini" \
    && a2enmod rewrite headers \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' 'ServerName localhost' 'SetEnvIf X-Forwarded-Proto "^https$" HTTPS=on' \
        '<Directory /var/www/html/public>' 'AllowOverride All' 'Options -Indexes' '</Directory>' \
        '<Directory /var/www/html/storage/app/public>' 'AllowOverride None' 'Options -Indexes -ExecCGI' \
        'php_admin_flag engine off' 'Header always set X-Content-Type-Options nosniff' '</Directory>' \
        > /etc/apache2/conf-enabled/loja.conf
WORKDIR /var/www/html

FROM base AS backend
COPY --from=composer /usr/bin/composer /usr/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public \
    && COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover --no-interaction

FROM docker.io/library/node:26-bookworm-slim AS frontend
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit
COPY --from=backend /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views vendor/laravel/framework/src/Illuminate/Pagination/resources/views
COPY resources resources
COPY vite.config.js ./
RUN npm run build

FROM base
COPY --from=backend /var/www/html/ ./
COPY --from=frontend /build/public/build public/build
RUN ln -s ../storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["sh", "/var/www/html/docker-entrypoint.sh"]
CMD ["apache2-foreground"]
