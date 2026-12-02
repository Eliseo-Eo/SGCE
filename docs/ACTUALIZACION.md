# Actualizar SGCE 1.0.251 o 1.0.252 a 1.0.253

El paquete de actualización contiene el código de SGCE y una migración CLI. Para una escuela nueva utiliza el paquete de instalación y su [guía](INSTALACION.md).

1. Verifica `CHECKSUMS.sha256` en la carpeta recién extraída. Ensaya primero el cambio en una copia aislada de la base y el almacenamiento de destino. Para consultar si el origen cumple los requisitos de la migración sin modificar la base, ejecuta `SGCE_CONFIG_FILE=/ruta/privada/database.local.php php install/actualizar-1.0.253.php --verificar` desde el directorio extraído. Repite la validación contra la base de destino antes de activar el código nuevo.
2. Pon el sitio en mantenimiento y pausa los procesos programados. Respalda el código, la base, la configuración privada, la clave de firma y los archivos de planeaciones. Comprueba que puedes restaurarlos.
3. Prepara los archivos nuevos en un directorio separado. Conecta el código nuevo a la misma configuración privada y al mismo almacenamiento. Conserva `storage/install.lock`. Si cambias el directorio web, ajusta el vhost y las rutas de las tareas. Si superpones los archivos en el directorio original, archiva fuera de la web el anterior `Instalar.php`, `install/installer/` y `install/SGCE.sql` si aún están presentes. Conserva la migración nueva. En Apache el paquete bloquea la ruta antigua del instalador. Si usas Nginx/Hestia, aplica también el bloqueo en el vhost con la regla de `docs/nginx/sgce-production.conf`.
4. Con el código nuevo y la conexión configurada para una base 1.0.251 o 1.0.252, ejecuta por CLI `php install/actualizar-1.0.253.php`. El script valida la versión y las tablas requeridas, verifica los índices requeridos y registra la versión únicamente al final. El comando se puede repetir.
5. Ejecuta `php tools/production-healthcheck.php` y aplica la [lista de validación](VALIDACION.md). Comprueba acceso, captura, reportes, planeaciones y respaldo. Comprueba que `Instalar.php` y las rutas privadas devuelvan HTTP 403 o 404. Si PHP-FPM tiene OPcache con la revalidación de archivos desactivada, recarga el servicio según el procedimiento del alojamiento mientras el sitio está en mantenimiento. Reactiva las tareas al finalizar.

Si la base todavía registra 1.0.250, aplica primero el parche oficial a 1.0.251 en una copia aislada.

Si el ensayo falla, conserva el sitio en mantenimiento. Para una reversión completa, restaura el punto de recuperación tomado antes del cambio y valida la base y los archivos juntos.

