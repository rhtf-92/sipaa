# Operación de SIPAA

## Construcción y arranque

Registra el commit, las versiones, los digests de las tres imágenes y los resultados de CI como evidencia de la entrega. Construye las imágenes con las bases fijadas por digest y las actualizaciones disponibles para los paquetes Debian.

```sh
docker build --pull --no-cache -f deploy/php.Dockerfile -t sipaa/php:release .
docker build --pull -f deploy/web.Dockerfile -t sipaa/web:release .
docker build --pull --no-cache -f deploy/postgres.Dockerfile -t sipaa/postgres:release .
```

Para desplegar desde un registro, asigna las referencias por digest a `SIPAA_PHP_IMAGE`, `SIPAA_WEB_IMAGE` y `SIPAA_POSTGRES_IMAGE`.

Provisiona un host con Docker Engine 29.10.1 y Compose 5.8.1 o sus parches compatibles. Configura el DNS de `SIPAA_HOST` y permite 80/443 para Caddy. Define `SIPAA_SECRET_DIR` con una ruta absoluta a un directorio privado de modo 0700. Provisiona `app_key` con una clave Laravel `base64:`, `db_password` con una contraseña aleatoria del rol aplicativo y `postgres_admin` con otra del servidor. Los archivos montados deben ser legibles en los contenedores correspondientes. En Compose local con secretos desde archivos, mantenerlos en un directorio 0700 del host y usar 0444 para los que deben leer PHP y PostgreSQL como usuarios sin privilegios. Mantén el secreto de respaldos fuera de estos servicios.

Para preparar el candidato en GitHub Actions, ejecuta SIPAA CI con `package_candidate=true` desde el commit revisado. Conserva `release-evidence`, los tres archivos `candidate-*`, los escaneos y los SBOM de esa ejecución. Comprueba el SHA-256 de cada archivo antes de cargarlo con `docker image load` y compara su ID con el registrado en `*.image-id`. Publica esas imágenes en el registro institucional y vuelve a escanear sus referencias por digest con el mismo umbral antes de promoverlas. Registra los digests en el acta de salida.

Desde la raíz, con las variables ya configuradas:

```sh
docker compose -f deploy/compose.production.yml up -d postgres
docker compose -f deploy/compose.production.yml run --rm php php artisan migrate --force
docker compose -f deploy/compose.production.yml run --rm php php artisan db:seed --class=RolePermissionSeeder --force
docker compose -f deploy/compose.production.yml run --rm php php artisan sipaa:admin correo@institucion.example
docker compose -f deploy/compose.production.yml up -d
curl --fail "https://$SIPAA_HOST/up"
curl --fail "https://$SIPAA_HOST/ready"
```

El seeder de permisos establece los roles iniciales. En una instalación existente, concilia las personalizaciones antes de ejecutarlo, porque sincroniza los roles del catálogo. La aplicación guarda instantes en UTC y calcula fechas académicas en America/Lima. Habilita `SIPAA_CIERRE_HABILITADO=true` en producción tras aprobar ponderaciones, umbrales, ausencias y el formato operativo de actas.

## Copia y restauración

Ejecuta `php artisan sipaa:auditar-notas ID_PERIODO_CLASE` en la copia de preproducción por cada periodo activo. El inventario emite identificadores de matrícula y evaluación y un total por estado. Concilia los faltantes de evaluaciones abiertas con el operador académico. Deriva los de evaluaciones cerradas al procedimiento institucional y conserva el informe con acceso restringido.

Usa PostgreSQL 19 como cliente de respaldo, incluso cuando el origen sea PostgreSQL 18. La herramienta `age` cifra la copia para el destinatario de recuperación. Conserva las copias fuera del host y verifica periódicamente su retención y restauración.

```sh
deploy/backup.sh /ruta/segura/destinatarios.age /ruta/segura/sipaa.dump.age
age -d -i /ruta/segura/identidad.age /ruta/segura/sipaa.dump.age \
  | docker compose -f deploy/compose.production.yml exec -T postgres \
      pg_restore --exit-on-error --single-transaction --no-owner --no-privileges -U sipaa -d sipaa
```

La restauración requiere una instancia aislada y una base vacía provisionada para el rol aplicativo. Ejecuta con `set -o pipefail`. Registra tiempos y compara recuentos por tabla, máximos de folios, notas finales y actas contra el inventario del origen antes de aplicar migraciones nuevas. Comprueba las rutas de acceso y un cierre con datos de prueba. Antes de migrar una instalación antigua, concilia metas con ocupación superior al cupo y actas repetidas para una unidad del mismo cierre. Las restricciones nuevas requieren que esos registros ya sean consistentes.

Ejecuta `psql -X -f deploy/preflight.sql` con la conexión al origen o a la copia restaurada antes de aplicar migraciones. Emplea un rol con permisos de lectura. El control lista las vacantes fuera de rango y las actas duplicadas y devuelve error si hay incidencias.

Para una migración desde 18, ensaya primero con una copia. En el corte, suspende las escrituras y pon en pausa colas y programador. Genera la copia final, restaura en el volumen 19 aislado, aplica las migraciones y verifica la conciliación y el recorrido funcional antes de volver a aceptar escrituras. Conserva el volumen anterior y sus imágenes. Para revertir antes de admitir escrituras en 19, vuelve a las imágenes y base originales. Si ya hubo escrituras, mantén el servicio en mantenimiento y concilia esas operaciones antes de seleccionar la base que volverá a aceptar tráfico.

Al actualizar desde la versión previa, las sesiones web usan cookies y se eliminan los tokens del almacenamiento del navegador. Los tokens Bearer se rigen por el TTL configurado. Revisa cuentas de ejemplo, credenciales heredadas y sesiones de personal antes de habilitar datos reales.

## Control de salida

- Comprueba la matriz de permisos con los responsables de cada módulo, incluida la visibilidad de datos personales.
- Valida los builds nativos y un recorrido de navegador del mismo commit. La auditoría de las tres imágenes debe pasar el umbral de severidad alta y crítica configurado en SIPAA CI.
- Define volumen de carga realista y objetivos de recuperación. Mide consultas, restauración y reversión en preproducción.
- Supervisa `/ready`, errores 5xx, latencia HTTP, uso de PostgreSQL, retraso y fallos de cola y antigüedad de la última copia. Configura terceros responsables y comprueba la entrega de alertas.
- Comienza con un piloto. Usa los registros `sipaa.*` para revisar cambios sensibles y conserva los plazos de retención aprobados.

## Verificación operativa del piloto

Sondea `/ready` desde el monitor externo con la cadena TLS del destino. En el host, programa la siguiente comprobación cada cinco minutos una vez que la cola y el programador hayan arrancado. Requiere Docker Compose, `curl` y `jq`. Conecta su código de salida y su salida de error a la guardia operativa.

```sh
deploy/check-health.sh "https://$SIPAA_HOST" /ruta/segura/ultima-copia.dump.age
```

El sondeo comprueba el HTTPS, la señal del programador en los últimos tres minutos, una tarea procesada por la cola en los últimos diez minutos, la antigüedad de la tarea disponible más antigua, fallos recientes y una copia de hasta 24 horas. Verifica también fallos y latencia en el monitor HTTP y recursos de PostgreSQL, con alertas notificadas al responsable de turno.

Ratifica con Operaciones y Secretaría Académica los objetivos iniciales de recuperación de 24 horas de datos y cuatro horas de servicio. En el ensayo, mide la restauración, reconcilia todas las escrituras del origen y conserva la evidencia junto con el candidato. Durante los primeros cinco días hábiles, revisa accesos, errores, colas, respaldo y conciliación académica a diario. Amplía la cohorte tras resolver los incidentes críticos y altos y registrar la aprobación.
