#!/bin/sh
set -e
# Clé Laravel générée au démarrage si elle n'est pas fournie
[ -n "$APP_KEY" ] || export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"

if [ "$RUN_MIGRATIONS" = "true" ]; then
    # Seed uniquement au premier démarrage, pour ne pas écraser les données
    if php artisan migrate:status >/dev/null 2>&1; then
        php artisan migrate --force
    else
        php artisan migrate --force --seed
    fi
fi

exec "$@"
