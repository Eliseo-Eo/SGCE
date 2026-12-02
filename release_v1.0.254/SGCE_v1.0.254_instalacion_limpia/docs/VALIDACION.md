# Validación de producción

## Acceso y seguridad

- Iniciar y cerrar sesión con la cuenta administradora.
- Confirmar que `config/`, `storage/`, `install/`, `includes/`, `modules/`, `services/`, `views/`, `app/`, `src/`, `tools/` y `cron/` respondan 403 o 404 desde Internet.
- Confirmar que `Instalar.php` quede bloqueado después de instalar.
- Confirmar HTTPS y que la cuenta SQL se restrinja al esquema SGCE. Verificar que los registros del servidor y del proxy excluyan los parámetros de activación y recuperación.
- Verificar el vínculo de tutoría si las consultas familiares se publican en Internet o restringir el acceso.
- Probar activación de una cuenta docente, recuperación de contraseña y rechazo de un token vencido o reutilizado.

## Operación académica

- Crear ciclo, oferta, periodos, grupos, materias y una asignación de prueba.
- Importar y registrar alumnos y docentes. Probar duplicados y el reingreso de un alumno dado de baja en el mismo ciclo.
- Registrar asistencia, calificaciones, conducta y una planeación.
- Descargar la planeación individual y el ZIP administrativo.
- Consultar calificaciones mediante el acceso público autorizado.

## Reportes y administración

- Abrir Maestros, Alumnos, Asignaciones, Avisos, Bitácora, Configuración y Actividad.
- Probar filtros, paginadores, PDF, Excel e impresión.
- Revisar escritorio, tableta y teléfono sin controles ocultos ni contenido recortado.

## Automatización y recuperación

- Ejecutar manualmente cada tarea programada desde CLI y comprobar código de salida cero.
- Confirmar la fecha de última ejecución en Configuración.
- Generar y verificar un respaldo completo.
- Ensayar en una base aislada la restauración escolar. Comprobar que se conserven las cuentas vigentes y que una operación incompleta pueda revertirse.
- Ensayar aparte la recuperación completa del ZIP de contingencia. Validar los archivos de planeaciones y la descarga de un archivo histórico.
- Medir importación y exportación con los volúmenes de la escuela y confirmar que PHP-FPM y el proxy acepten las cargas previstas.
