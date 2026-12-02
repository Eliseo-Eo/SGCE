# Auditoría de consolidación

La edición se construyó comparando la instalación limpia de referencia con una copia del sistema operativo vigente. Se conservaron los archivos funcionales más recientes y se recuperó el instalador únicamente desde la distribución limpia.

## Consolidación realizada

- El esquema inicial contiene las mismas 35 tablas detectadas en la estructura del respaldo de producción analizado.
- Las capas visuales incrementales fueron reunidas respetando su orden original de cascada.
- La presentación específica de Actividad fue reunida en una sola hoja de módulo.
- Se retiraron del instalador los actualizadores, payloads, migraciones históricas, manuales anteriores y marcadores de versiones.
- El paquete no contiene configuración local, credenciales, respaldos, registros, bloqueos, sesiones, reportes temporales ni planeaciones reales.
- Se mantuvieron las bibliotecas de terceros, sus licencias y los componentes operativos.

## Límites de la validación local

Se validan estructura, integridad, referencias, inventario, esquema, privacidad, sintaxis JavaScript y equivalencia de la cascada CSS. La aceptación final de PHP, MariaDB, correo, permisos, cron y representación en navegador debe ejecutarse en el servidor aislado descrito en `docs/VALIDACION.md` antes de publicar una instalación nueva.
