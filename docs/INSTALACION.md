# Instalación web de SGCE 1.0.260

La instalación usa Apache con PHP-FPM. Si el sitio recibe solicitudes a través de un proxy, el proxy debe entregar las rutas dinámicas a Apache y respetar las protecciones de las rutas privadas.

## Preparar el sitio

1. En HestiaCP, crea un dominio o subdominio de prueba y habilita HTTPS. También puedes usar una subcarpeta vacía de un sitio de pruebas.
2. En la sección de bases de datos, crea una base MySQL o MariaDB vacía y asigna un usuario propio con permisos sobre esa base. Conserva el nombre de la base, el usuario y la contraseña en un gestor de contraseñas.
3. Descarga el instalador completo y comprueba su huella publicada. Sube y extrae el ZIP con el administrador de archivos. Coloca el contenido de la carpeta interior en la ubicación del sitio, incluidos los archivos ocultos.
4. Abre la URL principal. SGCE debe enviarte al asistente de instalación.

## Completar el asistente

1. Comprueba el diagnóstico. SGCE requiere PHP 8.1 o posterior con PDO MySQL, JSON, mbstring, ZIP, SimpleXML, Fileinfo e Iconv. Usa una rama de PHP con soporte de seguridad vigente para publicar.
2. Ingresa la conexión SQL del alojamiento y compruébala desde la misma página.
3. Captura los datos institucionales y crea la primera cuenta administradora con una contraseña única.
4. Inicia la instalación. El asistente crea el esquema, los datos iniciales y la marca de instalación.
5. Entra con la cuenta creada. Desde Configuración general abre el diagnóstico del servidor y revisa acceso, almacenamiento y avisos.
6. Comprueba que abrir `Instalar.php` devuelve 404 después de completar el alta. Mantén los respaldos fuera de la carpeta pública.

## Límites de recursos

El asistente muestra los límites activos de PHP y permite continuar cuando sus valores restringen operaciones opcionales de gran tamaño. La plantilla `.user.ini` conserva los ajustes de errores y sesiones y hereda memoria, carga y tiempos del servidor. Revisa el tamaño del respaldo que piensas restaurar y conserva margen para el cuerpo multipart y los temporales.

En HestiaCP, conserva los valores adecuados que ya tenga el sitio. Cuando sea necesario ajustarlos, alinea el máximo por archivo de PHP con `post_max_size`, `client_max_body_size` de Nginx y `LimitRequestBody` de Apache. Verifica también los tiempos de espera del pool PHP-FPM y del proxy. Si usas Cloudflare, la zona puede aplicar un límite adicional. El diagnóstico informa el techo PHP y el espacio libre observado sin garantizar el tamaño aceptado por toda la cadena.

Las cargas pequeñas pueden funcionar con límites por debajo de los de un respaldo completo. Si la restauración se interrumpe, valida el transporte y el espacio de destino en una instancia aislada antes de volver a intentarla.

## Si se interrumpe la instalación

Si la base tiene datos previos o el alta quedó a medias, conserva una copia y usa la pantalla de recuperación. La opción de recuperar la marca comprueba que el esquema y la cuenta inicial estén completos. Si quedaron tablas incompletas, devuelve la copia verificada a un entorno de prueba antes de continuar. Para una instalación con datos existentes, usa el paquete de actualización web.

## Tareas programadas

Configura o reanuda las tareas de SGCE desde el panel Cron de HestiaCP con el PHP de la aplicación y las rutas de tu sitio.

| Tarea | Frecuencia esperada |
| --- | --- |
| `cron/metricas_sistema.php` | Cada minuto |
| `cron/recordatorios_academicos.php` | Cada hora, minuto 10 |
| `cron/backup_diario.php` | Todos los días a la 01:00 |
| `cron/mantenimiento_diario.php` | Todos los días a las 02:00 |
| `cron/backup_semanal.php` | Domingos a las 03:00 |

Supervisa la primera ejecución desde Configuración general. Para activaciones, recuperación de cuenta y notificaciones, comprueba la entrega de correo con una cuenta de prueba.
