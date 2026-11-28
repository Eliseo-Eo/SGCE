# Validación de producción

## Acceso y seguridad

- Iniciar y cerrar sesión con la cuenta administradora.
- Confirmar que `config/`, `storage/`, `install/`, `includes/`, `modules/`, `services/`, `views/`, `app/`, `src/`, `tools/` y `cron/` respondan 403 o 404 desde Internet.
- Confirmar que `Instalar.php` quede bloqueado después de instalar.
- Probar activación de una cuenta docente, recuperación de contraseña y rechazo de un token vencido o reutilizado.

## Operación académica

- Crear ciclo, oferta, periodos, grupos, materias y una asignación de prueba.
- Importar y registrar alumnos y docentes.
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
- Ensayar la restauración solamente en una base aislada.
