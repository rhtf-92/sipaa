#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -ne 2 ]; then
    printf '%s\n' 'Uso: backup.sh destinatarios.age copia.dump.age' >&2
    exit 2
fi

umask 077
copy_path="$2"
if [ -e "$copy_path" ]; then
    printf '%s\n' 'La copia indicada ya existe.' >&2
    exit 2
fi

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
partial="$(mktemp "${copy_path}.partial.XXXXXX")"
trap 'rm -f -- "$partial"' EXIT

docker compose -f "$script_dir/compose.production.yml" exec -T postgres \
    pg_dump --format=custom --no-owner --no-privileges -U postgres -d sipaa \
    | age --encrypt --recipients-file "$1" > "$partial"
ln -- "$partial" "$copy_path"
