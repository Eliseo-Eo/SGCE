# Actualización y recuperación en SGCE 1.0.260

## Actualizar una instalación existente

1. Usa el actualizador web 1.0.260 distribuido para el perfil de la instalación. Verifica la suma SHA-256 del paquete y consulta su matriz de compatibilidad. Para una instalación personalizada, identifica el origen con el diagnóstico de solo lectura y prueba el paquete correspondiente en una réplica.
2. Comprueba que se pueda restaurar el respaldo de la base, la configuración privada, la clave de firma y el almacenamiento. Guarda esas copias fuera del directorio servido.
3. Abre el actualizador como administrador y ejecuta la simulación. Si el origen queda sin coincidencia, detén la operación y revisa el inventario. Para aplicar un origen verificado, programa mantenimiento y sigue las etapas de respaldo y publicación del asistente. El actualizador verifica la admisión de las tareas de SGCE antes de publicar.
4. Revisa el diagnóstico del servidor, las pantallas representativas y las consultas familiares. Descarga el registro y confirma que las tareas programadas vuelvan a ejecutarse después de reabrir el acceso.

Los perfiles web acreditados de origen son 1.0.259 R2 oficial, 1.0.259 R3 oficial, 1.0.259 VPS Actualizador V1 y 1.0.259 R3 Diseño VPS. El actualizador exige la firma de archivos del perfil y la versión registrada en la base. Una instalación que ya declara 1.0.260 requiere su propio perfil de actualización acreditado. Conserva el paquete, la configuración y la base actuales mientras verificas ese origen en réplica.

Las migraciones CLI de versiones anteriores permanecen en `install/`. Usa la ruta documentada por el paquete correspondiente a la versión de origen.

## Recuperar el servicio o los datos

Si una actualización web se interrumpe, abre el mismo actualizador y consulta su fase. Usa su opción de continuar o restaurar la versión anterior según el estado y conserva el respaldo privado hasta haber verificado el acceso.

Para restaurar datos escolares, usa el flujo administrativo y una copia SQL firmada. Ensaya primero en una base aislada y conserva la clave de firma y los adjuntos por separado. Una recuperación completa del alojamiento requiere además los archivos y la configuración privada. Puedes contrastar el resultado con Diagnóstico del servidor.

Si el navegador pierde la respuesta, vuelve a abrir el panel por la ruta administrativa autorizada y comprueba la confirmación persistente de la ventana. El sistema registra la confirmación en la misma transacción que los datos e identifica el mismo respaldo y modo dentro de esa ventana. Si necesitas aplicar de nuevo exactamente esa combinación de forma deliberada, verifica el estado y abre una nueva ventana de mantenimiento.

El formulario carga el archivo SQL en una sola solicitud. Antes de restaurar un respaldo grande, verifica los límites de carga, espera y espacio de toda la ruta administrativa. Usa el procedimiento de recuperación de la entrega cuando el proxy público tenga límites menores.

## Preparar una distribución desde el repositorio

Ejecuta `python3 tools/preparar-produccion.py /ruta/nueva/fuera-del-repositorio` y verifica el manifiesto SHA-256 del árbol generado. Instala ese árbol sobre una base vacía siguiendo la [guía de instalación](INSTALACION.md). El actualizador es un paquete independiente.
