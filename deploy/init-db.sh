#!/bin/sh
set -eu

export SIPAA_DB_BOOTSTRAP_PASSWORD="$(cat /run/secrets/db_password)"
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<'SQL'
\getenv app_password SIPAA_DB_BOOTSTRAP_PASSWORD
CREATE ROLE sipaa LOGIN PASSWORD :'app_password';
ALTER DATABASE sipaa OWNER TO sipaa;
SQL
unset SIPAA_DB_BOOTSTRAP_PASSWORD
