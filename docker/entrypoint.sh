#!/bin/sh
set -e

if [ ! -f .env ] && [ -z "$DB_HOST" ] && [ -f .env.example ]; then
  cp .env.example .env
fi

if [ -z "$APP_KEY" ]; then
  if [ ! -f .env ]; then
    touch .env
  fi
  php artisan key:generate --force
fi

php artisan config:cache
php artisan migrate --force
if [ "${RUN_SEEDER:-true}" = "true" ]; then
  php artisan db:seed --force
fi

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php -S "0.0.0.0:${PORT:-8000}" -t public public/index.php
