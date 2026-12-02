# SGCE 1.0.253

- La importación de alumnos reactiva la inscripción de un alumno dado de baja en el mismo ciclo cuando lo identifica en el grupo correspondiente. La repetición del registro se informa como duplicado.
- La restauración escolar conserva las cuentas vigentes. Usa el respaldo completo de servidor para recuperar en conjunto todas las tablas, cuentas, configuración y archivos. El respaldo SQL de datos usa el catálogo de tablas admitido por la restauración.
- El Centro de reportes busca alumnos en lotes paginados según el ciclo. Planeaciones reúne sus conteos filtrados y el total del listado en la misma consulta. Actividad obtiene el resumen y la página de resultados del mismo conjunto agrupado.
- El instalador usa el estilo de SGCE y adapta formularios y diagnósticos a pantalla estrecha. El Excel aplica separación visual en las columnas numéricas donde hay espacio.
- El diagnóstico de producción comprueba concesiones directas de MySQL, ejecución y archivos recientes de respaldo, y disponibilidad de archivos referenciados por Planeaciones.

El parche admite la base oficial de 1.0.251 y 1.0.252. Verifica el esquema y registra la nueva versión sin ejecutar cambios de esquema. Para activar la versión en un servidor, sigue la [guía de actualización](ACTUALIZACION.md) y completa las comprobaciones del entorno en la [validación de producción](VALIDACION.md).
