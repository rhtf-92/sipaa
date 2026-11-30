# SIPAA

API Laravel, aplicación web React y plantilla móvil Expo. El repositorio fija PHP 8.6.0, Composer 2.11.3, Node 26.13.1, npm 12.2.3 y PostgreSQL 19.0. Los manifiestos y lockfiles contienen el resto de las versiones reproducibles.

## Desarrollo

1. Genera una contraseña local y define `POSTGRES_PASSWORD`. Ejecuta `docker compose up -d postgres`. La base local escucha en `127.0.0.1:5433`; el volumen de PostgreSQL 19 tiene un nombre propio.
2. Copia `backend/.env.example` a `backend/.env`. Usa `DB_USERNAME=sipaa` y la contraseña creada para la base. Desde `backend`, ejecuta `composer install`, `php artisan key:generate`, `php artisan migrate --seed` y `php artisan sipaa:admin correo@institucion.example`. `DemoSeeder` añade datos ficticios en un entorno local o de pruebas.
3. Arranca la API con `php artisan serve`. En `frontend`, ejecuta `npm ci` y `npm run dev`. La web usa el proxy de Vite para `/api`, `/auth` y `/sanctum`. Si la API usa otro puerto, define `SIPAA_API_PROXY_TARGET` antes de iniciar Vite. Incluye el origen de la SPA local en `SANCTUM_STATEFUL_DOMAINS`.
4. En `mobile`, ejecuta `npm ci`, `npm run typecheck` y `npm start`. El workflow de compilación nativa genera proyectos locales con Expo Prebuild.

Para habilitar pgAdmin local, define `PGADMIN_EMAIL` y `PGADMIN_PASSWORD`, y ejecuta `docker compose --profile admin up -d`.

## Pruebas

La suite de integración admite PostgreSQL mediante `DB_CONNECTION=pgsql` y las variables de conexión habituales. Usa una base exclusiva para pruebas, porque la suite reconstruye el esquema. `composer test` ejecuta PHPUnit. La web usa `npm run lint`, `npm run build` y `npm run test:e2e`. La configuración de CI arranca la API, inicializa las cuentas ficticias de Playwright y realiza el recorrido académico completo.

## Operación

[Despliegue, restauración y criterios de apertura](deploy/README.md).
