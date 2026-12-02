#!/bin/sh
# Prepara o banco e sobe o servidor. Roda a cada início do container.
set -e
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
touch "$DB_DATABASE"
if [ -z "$APP_KEY" ]; then
  echo "Defina APP_KEY (gere com: php artisan key:generate --show)" >&2
  exit 1
fi
php artisan migrate --force
php artisan config:cache
php artisan view:cache
exec frankenphp php-server --root public/ --listen :80
