# Instalación de SGCE

## Requisitos

- PHP 8.1 o superior; PHP 8.3 recomendado.
- PDO MySQL, JSON, mbstring, ZIP, SimpleXML, Fileinfo e Iconv.
- MariaDB 10.4 o posterior, o MySQL 8.0.16 o posterior, con una base exclusiva y vacía.
- `mail()` enlazado a un MTA para activación, recuperación y recordatorios.
- HTTPS y acceso de escritura de PHP a `config/` y `storage/`.

## Procedimiento

1. Crea un dominio o subdominio nuevo y una base de datos vacía.
2. Sube la carpeta `Produccion` completa conservando su estructura.
3. Abre `Instalar.php` mediante HTTPS.
4. Revisa el diagnóstico y corrige cualquier elemento marcado como error.
5. Captura la conexión, los datos institucionales y la cuenta administradora.
6. Ejecuta la instalación una sola vez y conserva las credenciales fuera del directorio público.
7. Confirma el acceso del administrador y completa `docs/VALIDACION.md`.
8. Aplica al vhost las reglas de `docs/nginx/sgce-production.conf` si utilizas Nginx/HestiaCP.

El instalador rechaza bases que ya contienen tablas y genera `storage/install.lock` al concluir. Si SGCE ya tiene datos, sigue el procedimiento de [actualización](ACTUALIZACION.md).

## Tareas programadas de SGCE

- `cron/metricas_sistema.php`: cada minuto.
- `cron/recordatorios_academicos.php`: cada hora, minuto 10.
- `cron/backup_diario.php`: todos los días a la 01:00.
- `cron/mantenimiento_diario.php`: todos los días a las 02:00.
- `cron/backup_semanal.php`: domingos a las 03:00.

El cron de Moodle, si existe en el mismo servidor, es independiente.
