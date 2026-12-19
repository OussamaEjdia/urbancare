#!/bin/sh
set -eu

if [ "${1:-}" = apache2-foreground ] && [ "${URBANCARE_SERVICE:-}" = main ]; then
    php artisan migrate --force --no-interaction
fi

exec docker-php-entrypoint "$@"
