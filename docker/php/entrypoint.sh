#!/bin/bash
set -e

# Run migrations and seed only if dependencies are installed
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  if [ -f vendor/autoload.php ]; then
    php artisan migrate --force
    php artisan db:seed --force
  else
    echo "Dependencies not installed. Please run: docker compose run --rm app composer install"
  fi
fi

exec "$@"
