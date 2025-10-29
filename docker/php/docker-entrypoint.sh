#!/bin/sh
set -e

cd /app

if [ ! -f composer.json ]; then
  echo "composer.json not found in /app. Did you mount the project folder?"
  exit 1
fi

# Install dependencies only if vendor is missing.
if [ ! -f vendor/autoload.php ]; then
  echo "Installing Composer dependencies (APP_ENV=${APP_ENV:-dev})..."
  if [ "${APP_ENV:-dev}" = "prod" ]; then
    composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
  else
    composer install --no-interaction --prefer-dist
  fi
fi

mkdir -p var/cache var/log var/sessions
chown -R www-data:www-data var

exec docker-php-entrypoint "$@"
