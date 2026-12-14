FROM php:8.5-cli

# libpq-dev is needed to build pdo_pgsql; unzip lets Composer extract packages
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev unzip \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependencies first, so this layer stays cached until composer.lock changes
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize \
    && chown www-data:www-data /app \
    && chown -R www-data:www-data storage bootstrap/cache

# Pest keeps its cache inside vendor, which the app user can't write to
RUN mkdir -p vendor/pestphp/pest/.temp vendor/pestphp/pest-plugin-mutate/.temp \
    && chown www-data:www-data vendor/pestphp/pest/.temp vendor/pestphp/pest-plugin-mutate/.temp

USER www-data
EXPOSE 8000

ENTRYPOINT ["sh", "docker/entrypoint.sh"]
# shortcut: artisan serve is PHP's dev server, fine for a local assessment; use php-fpm + nginx or FrankenPHP for production
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]
