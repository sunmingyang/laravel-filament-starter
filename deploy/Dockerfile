# Laravel 13 / PHP 8.4 / FrankenPHP (Octane)
FROM dunglas/frankenphp:1-php8.4-alpine

RUN apk add --no-cache supervisor libcap-setcap \
    && install-php-extensions pdo_pgsql pgsql gd mbstring xml zip opcache pcntl bcmath intl redis

RUN setcap 'cap_net_bind_service=+eip' /usr/local/bin/frankenphp \
    && mkdir -p /data/caddy /config/caddy \
    && chown -R www-data:www-data /data /config

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf '%s\n' \
    'opcache.enable=1' \
    'opcache.enable_cli=1' \
    'opcache.memory_consumption=256' \
    'opcache.max_accelerated_files=20000' \
    'opcache.validate_timestamps=0' \
    'memory_limit=256M' \
    'upload_max_filesize=50M' \
    'post_max_size=55M' \
    > /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN rm -f bootstrap/cache/*.php \
    && composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && php artisan filament:assets --ansi \
    && php artisan icons:cache --ansi \
    && test -s public/css/filament/filament/app.css \
    && test -s public/js/filament/filament/app.js

RUN mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache /var/log/supervisor \
    && chown -R www-data:www-data storage bootstrap/cache \
    && if [ -f /var/www/html/.env ]; then chown www-data:www-data /var/www/html/.env && chmod 600 /var/www/html/.env; fi

COPY deploy/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

EXPOSE 80
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
