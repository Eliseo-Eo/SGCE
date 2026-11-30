# Actualizar una instalación de SGCE

Este procedimiento aplica a instalaciones con el esquema de SGCE 1.0.250. Para una base vacía, usa el procedimiento de [instalación](INSTALACION.md).

1. Antes del cambio, prepara un respaldo verificable de la base y de los archivos de planeaciones. Conserva una copia privada de la configuración local y de la clave de firma de respaldos. Haz primero el ensayo con una copia aislada.
2. Prepara el directorio de la versión en una ruta separada y ejecuta `sha256sum -c CHECKSUMS.sha256` desde esa carpeta. Comprueba los requisitos de PHP y del motor, y configura el vhost para proteger las rutas internas.
3. Durante la actualización, conserva la configuración local, el almacenamiento privado, la clave de firma y `storage/install.lock`. La instalación existente conserva su base de datos. Mantén las tareas programadas pausadas durante el cambio.
4. Con los archivos nuevos en su ubicación y la conexión apuntando a la base existente, ejecuta por CLI `php install/20261130-indice-historial-conducta.php`. La migración agrega el índice del historial de Conducta si falta y puede ejecutarse de nuevo. Si devuelve un error, conserva la versión anterior y revisa la conexión, los permisos y el motor antes de continuar.
5. Revisa el acceso, los catálogos, la captura docente, las consultas familiares, las exportaciones y la firma de un respaldo. Usa la lista de [validación](VALIDACION.md), vuelve a habilitar las tareas programadas y comprueba su estado.

Para volver a la versión anterior del código, conserva la configuración y el almacenamiento que estaban en uso. El índice nuevo es compatible con el código anterior. Una recuperación de datos se valida en una base aislada antes de aplicarla a la instalación activa.

## Preparar el directorio y comprobar su integridad

En el repositorio de trabajo, ejecuta `python3 tools/preparar-produccion.py /ruta/separada/Produccion`. El directorio de destino debe ser nuevo y su carpeta padre debe existir. Se genera un manifiesto `CHECKSUMS.sha256` con los archivos que integran el directorio. Desde ese directorio, `sha256sum -c CHECKSUMS.sha256` debe validar todos los archivos.

La selección incluye los puntos de entrada web, la aplicación, los recursos locales, el instalador, las migraciones, los procesos CLI y las plantillas de configuración. Los respaldos, los datos, las credenciales, los registros, las planeaciones subidas y las herramientas de desarrollo permanecen en sus ubicaciones de trabajo o almacenamiento privado.
