# Instalación de SGCE

## Requisitos

- En producción, usa una rama de PHP con soporte y sus parches de seguridad. Los requisitos del asistente y el acceso inicial se validan en el ensayo de instalación del paquete.
- PDO MySQL, JSON, mbstring, ZIP, SimpleXML, Fileinfo e Iconv.
- MariaDB 10.4 o posterior, o MySQL 8.0.16 o posterior, con una base exclusiva y vacía.
- `mail()` enlazado a un MTA para activación, recuperación y recordatorios.
- HTTPS y acceso de escritura de PHP a `config/` y `storage/`.

## Procedimiento

1. Crea un dominio o subdominio nuevo y una base de datos vacía. Asigna a la aplicación un usuario de MySQL con acceso limitado a ese esquema. Usa una cuenta de administración separada para crear la base y conceder permisos.
2. Verifica `CHECKSUMS.sha256` y sube la carpeta del sistema conservando su estructura. Incluye todos los directorios de `storage/` del paquete.
3. Restringe el acceso al sitio durante la instalación y abre `Instalar.php` mediante HTTPS.
4. Revisa el diagnóstico y corrige cualquier elemento marcado como error.
5. Captura la conexión, los datos institucionales y la cuenta administradora.
6. Ejecuta la instalación una sola vez. El asistente escribe la configuración privada y el marcador del sistema en rutas protegidas. Comprueba el bloqueo de `config/` y `storage/` en el servidor. Usa una carpeta de respaldos fuera de la raíz pública cuando esté disponible.
7. Confirma el acceso del administrador, ejecuta `php tools/production-healthcheck.php` desde el servidor y completa `docs/VALIDACION.md`.
8. Antes de abrir el sitio, verifica que `Instalar.php` devuelva HTTP 403 o 404. En Apache, el paquete bloquea esa ruta cuando existe `storage/install.lock`. En Nginx/HestiaCP aplica al vhost las reglas de `docs/nginx/sgce-production.conf`, incluida la regla de bloqueo del instalador una vez concluida la instalación.

El instalador rechaza bases que ya contienen tablas y genera `storage/install.lock` al concluir. El código del asistente permanece bloqueado después de instalar. El esquema de instalación no incluye datos de producción. Si SGCE ya tiene datos, sigue el procedimiento de [actualización](MIGRACION-1.0.254.md).

## Restauración y recuperación

El paquete configura restauraciones SQL de hasta 512 MiB. Ajusta también el límite del proxy, el espacio temporal y los tiempos del servidor para el volumen esperado. El SQL «Solo datos» admite restauración desde SGCE. El ZIP de contingencia incluye estructura y archivos. Comprueba ese ZIP en un entorno aislado con una base vacía, la configuración privada original y la misma clave de firma. Instala allí el esquema del respaldo con la herramienta de base de datos del servidor, recupera los documentos en el directorio de planeaciones y verifica que se puedan descargar. Si el proceso de instalación se interrumpe fuera del control de PHP y deja una base parcial, inspecciona esa base desechable antes de usar una nueva.

## Tareas programadas de SGCE

- `cron/metricas_sistema.php`: cada minuto.
- `cron/recordatorios_academicos.php`: cada hora, minuto 10.
- `cron/backup_diario.php`: todos los días a la 01:00.
- `cron/mantenimiento_diario.php`: todos los días a las 02:00.
- `cron/backup_semanal.php`: domingos a las 03:00.

El cron de Moodle, si existe en el mismo servidor, es independiente.
