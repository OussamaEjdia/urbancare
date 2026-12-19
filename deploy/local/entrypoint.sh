#!/bin/sh
set -eu

if [ "${1:-}" = apache2-foreground ] && [ "${URBANCARE_SERVICE:-}" = main ]; then
    mkdir -p /var/www/html/storage/app/private/report-photos
    chown -R www-data:www-data /var/www/html/storage/app/private/report-photos
    php artisan migrate --force --no-interaction
fi

exec docker-php-entrypoint "$@"
