#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 2 ] || [[ "$1" != https://* ]]; then
    printf '%s\n' 'Uso: check-health.sh https://dominio-sipaa ruta-de-la-ultima-copia.age' >&2
    exit 2
fi

url="${1%/}"
backup_path="$2"
script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
result=0

if ! curl --fail --silent --show-error --max-time 10 "$url/ready" | jq -e '.status == "ready"' >/dev/null; then
    printf '%s\n' 'SIPAA no está listo por HTTPS.' >&2
    result=1
fi

if ! docker compose -f "$script_dir/compose.production.yml" exec -T php \
    sipaa-entrypoint php artisan sipaa:estado-operativo --no-ansi; then
    printf '%s\n' 'Revise el estado del programador y la cola de SIPAA.' >&2
    result=1
fi

if [ ! -f "$backup_path" ] || [ ! -s "$backup_path" ]; then
    printf '%s\n' 'La última copia cifrada no está disponible.' >&2
    result=1
else
    backup_age=$(($(date +%s) - $(stat -Lc %Y -- "$backup_path")))
    if [ "$backup_age" -lt 0 ] || [ "$backup_age" -gt 86400 ]; then
        printf '%s\n' 'La fecha de la última copia queda fuera de las últimas 24 horas.' >&2
        result=1
    fi
fi

exit "$result"
