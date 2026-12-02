# Savage Solo: Laravel + SQLite servido pelo FrankenPHP (um só container).
# O banco fica em /app/storage/database.sqlite: monte um volume em /app/storage para não perder dados.
FROM dunglas/frankenphp:1-php8.3

RUN install-php-extensions pdo_sqlite intl zip opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .
RUN composer install --no-dev --optimize-autoloader --no-interaction \
 && chmod +x docker/start.sh

ENV APP_ENV=production APP_DEBUG=false SERVER_NAME=:80 \
    DB_CONNECTION=sqlite DB_DATABASE=/app/storage/database.sqlite \
    SESSION_DRIVER=file CACHE_STORE=file LOG_CHANNEL=stderr

EXPOSE 80
HEALTHCHECK --interval=15s --timeout=5s --start-period=15s --retries=3 CMD curl -fsS http://127.0.0.1:80/up || exit 1
CMD ["docker/start.sh"]
