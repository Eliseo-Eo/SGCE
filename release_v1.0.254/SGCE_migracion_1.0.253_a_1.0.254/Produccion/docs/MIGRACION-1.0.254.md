# Actualizar SGCE 1.0.253 a 1.0.254

Este procedimiento es para una instalación existente de SGCE 1.0.253. Usa Python 3.11 o posterior y PHP CLI con el controlador PDO MySQL. El paquete `SGCE_1.0.254_ACTUALIZACION_DESDE_1.0.253.zip` contiene los cambios de código, su manifiesto y un asistente de archivos. El ZIP de instalación limpia se usa para un sitio con base vacía.

El asistente de base comprueba el esquema esperado, las claves únicas de captura y los índices que utilizan los reportes. La actualización modifica únicamente `ConfiguracionSistema.VersionSistema`. La reversión restablece ese mismo valor a 1.0.253. Ambas operaciones se pueden repetir y protegen la escritura con un bloqueo de actualización y una comparación del valor anterior.

## Antes del cambio

1. Extrae el ZIP fuera de la carpeta pública. Entra en `SGCE_migracion_1.0.253_a_1.0.254` y ejecuta `sha256sum -c CHECKSUMS.sha256`.
2. Ensaya sobre una copia de la instalación 1.0.253 y su base. Usa la configuración privada de esa copia mediante `SGCE_CONFIG_FILE`. El asistente de base acepta la ruta del socket Unix en la clave opcional `unix_socket` o un host y puerto mediante `host` y `port`.
3. Identifica las personalizaciones que debas conservar. Desde la carpeta extraída, ejecuta `python3 aplicar-archivos.py /ruta/SGCE /ruta/privada/respaldo-254 --verificar`. El asistente comprueba las huellas de los archivos que cambiarán y del código invariante del manifiesto. Conserva los archivos operativos no enumerados, incluidos configuración privada y adjuntos. Si rechaza una variante local, compara esos archivos y prepara una integración explícita antes de aplicar el parche.
4. Activa mantenimiento en el servidor web y pausa los crons de SGCE antes de respaldar y desplegar. Conserva una copia privada del árbol 1.0.253, la configuración, los adjuntos, el almacenamiento y la llave con que se firmaron respaldos anteriores.
5. Registra los conteos de alumnos, inscripciones, calificaciones, asistencias activas y archivadas, y planeaciones. Exporta la BD con una cuenta de respaldo y configuración de cliente privada. Comprueba la integridad del comprimido y ensaya la restauración en otra base desechable.

Ejemplo para MySQL con Bash y archivo de credenciales del cliente de permisos restringidos. Sustituye las rutas, el nombre de la base y el nombre del archivo de salida.

```bash
umask 077
set -o pipefail
mysqldump --defaults-extra-file=/ruta/privada/mysql-respaldo.cnf \
  --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF \
  --routines --triggers --events --databases NOMBRE_BD_SGCE |
  gzip -c > /ruta/privada/sgce-1.0.253.sql.gz
gzip -t /ruta/privada/sgce-1.0.253.sql.gz
```

En MariaDB se puede usar `mariadb-dump` con las opciones equivalentes de ese motor, sin `--set-gtid-purged`. Verifica el código de salida del respaldo antes de avanzar.

## Aplicar

1. Desde la carpeta extraída, ejecuta `python3 aplicar-archivos.py /ruta/SGCE /ruta/privada/respaldo-254`. El asistente crea la carpeta privada de respaldo fuera de SGCE y guarda los archivos anteriores y el estado de la aplicación del parche. Conserva esa ruta.
2. Desde la raíz de SGCE, ejecuta los comandos siguientes en el orden mostrado.

```bash
export SGCE_CONFIG_FILE=/ruta/privada/database.local.php
php install/actualizar-1.0.254.php --verificar
php install/actualizar-1.0.254.php
php install/actualizar-1.0.254.php --verificar
```

El primer diagnóstico debe indicar base 1.0.253 y el último, 1.0.254. Si ya aplicaste la actualización y estás comprobando su estado, repetir el comando de actualización confirmará que la base ya registra 1.0.254. Si aparece un error de estructura, conserva el modo de mantenimiento y revisa la diferencia antes de abrir el sitio.

3. Desde SGCE ejecuta `php tools/production-healthcheck.php` con la conexión ya seleccionada y compara los conteos con los registrados antes del cambio. Prueba login, captura de calificaciones y asistencia, listados y filtros, generación PDF/Excel, subida y descarga de una planeación, respaldo y restauración en copia. Revisa una consulta a un ciclo archivado.
4. Actualiza la caché de PHP según tu alojamiento, valida las rutas privadas con el vhost y vuelve a habilitar el servicio y las tareas cuando todas las comprobaciones pasen.

## Si se interrumpe una aplicación

Mantén el sitio en mantenimiento. Conserva el ZIP y la misma carpeta privada de respaldo. Usa `--verificar` con esas mismas rutas y vuelve a ejecutar la aplicación de archivos para completar las copias que falten. El asistente admite archivos de origen y de destino únicamente cuando encuentra un estado de respaldo verificable y serializa las ejecuciones sobre el mismo sitio. Una modificación ajena causa rechazo. Verifica el manifiesto de código en el sitio antes de correr el asistente de base.

## Revertir

1. Mantén el sitio en mantenimiento, pausa tareas y conserva un respaldo separado de la base y del almacenamiento tal como están antes de revertir. Necesitas obtener las posibles capturas realizadas después del corte.
2. Con los archivos 1.0.254 aún disponibles y la misma conexión privada, restablece el número de versión.

```bash
export SGCE_CONFIG_FILE=/ruta/privada/database.local.php
php install/actualizar-1.0.254.php --revertir
```

3. Desde la carpeta extraída ejecuta `python3 aplicar-archivos.py /ruta/SGCE /ruta/privada/respaldo-254 --revertir` con la copia creada al aplicar el parche. Si recurres a una copia manual, recupera el árbol 1.0.253 verificado. Conserva configuración, documentos y adjuntos. Vuelve a comprobar la versión, los conteos y el acceso. Restaura la copia integral anterior al cambio solo cuando el procedimiento de recuperación lo requiera y hayas resguardado las operaciones posteriores.
4. Reactiva el acceso únicamente tras verificar que código, base y almacenamiento sean consistentes.

## Alcance de la verificación

El asistente usa exclusivamente la conexión elegida y el diagnóstico no escribe en las tablas de negocio. Si el diagnóstico rechaza una base o el asistente encuentra archivos locales divergentes, resuelve la discrepancia sobre una copia.

El procedimiento CLI se probó sobre MySQL 8.4 con el esquema de referencia y registros ficticios. Repetir la prueba sobre una copia de la instalación de destino valida su estructura y sus personalizaciones.
