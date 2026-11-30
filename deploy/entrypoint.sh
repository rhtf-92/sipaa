#!/bin/sh
set -eu

if [ -r /run/secrets/app_key ]; then
    APP_KEY="$(cat /run/secrets/app_key)"
    export APP_KEY
fi
if [ -r /run/secrets/db_password ]; then
    DB_PASSWORD="$(cat /run/secrets/db_password)"
    export DB_PASSWORD
fi

if [ "${APP_ENV:-production}" = production ] && [ -z "${APP_KEY:-}" ]; then
    echo 'APP_KEY requiere un secreto antes de iniciar SIPAA.' >&2
    exit 1
fi

exec docker-php-entrypoint "$@"
