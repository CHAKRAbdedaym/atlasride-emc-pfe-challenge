#!/bin/sh
set -eu
mkdir -p var
if [ -z "${APP_SECRET:-}" ]; then
    if [ ! -s var/runtime-secret ]; then
        umask 077
        php -r 'echo bin2hex(random_bytes(32));' > var/runtime-secret
    fi
    APP_SECRET="$(cat var/runtime-secret)"
    export APP_SECRET
fi
if [ "${APP_ENV:-prod}" != 'test' ]; then
    php bin/console doctrine:migrations:migrate --no-interaction
    php bin/console app:seed
    php bin/console cache:clear
fi
chown -R www-data:www-data var
exec "$@"
