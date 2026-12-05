# SGCE 1.0.259 R2

SGCE es un sistema web de control escolar para gestionar ciclos, grupos, calificaciones, asistencia, conducta y planeaciones. Incluye reportes administrativos y consultas familiares.

## Requisitos

- Apache con PHP-FPM 8.1 o posterior y extensiones PDO MySQL, JSON, mbstring, ZIP, SimpleXML, Fileinfo e Iconv.
- Una base de datos vacía en MySQL 8.0.16 o posterior, o MariaDB 10.4 o posterior. Asigna una cuenta SQL propia con permisos sobre esa base.
- Permisos para que PHP cree la configuración privada de la instalación y escriba en los directorios de almacenamiento indicados por el asistente.

La aplicación usa PHP, JavaScript, CSS y Bootstrap. Los recursos necesarios están incluidos y la aplicación carga sus clases sin Composer.

## Instalación

1. Copia el contenido del proyecto a un directorio de Apache y conserva los archivos ocultos de protección. Consulta la [guía de instalación](docs/INSTALACION.md) para configurar el sitio y la base.
2. Abre `Instalar.php`, comprueba los requisitos, registra la conexión y crea la cuenta administradora.
3. Entra a Configuración general y ejecuta el diagnóstico del servidor. En una instalación existente consulta la guía del paquete independiente de actualización antes de cambiar el código.

La configuración de cada instalación y el almacenamiento de usuarios se mantienen fuera del control de versiones.
