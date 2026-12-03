# SGCE · Auditoría de rendimiento, configuración y escalabilidad

**Fecha:** 2 de diciembre de 2026, Ciudad de México  
**Instalación:** `/var/www/html/SGCE`  
**Versión de código:** 1.0.256

## 1. Estado inicial y punto de restauración

Git estaba en `5823d87`, con 39 archivos modificados y un archivo nuevo. Las diferencias previas cubrían, entre otros, diseño, reportes, diagnóstico y mantenimiento. Antes de editar se archivaron 1.037 rutas del árbol de código en `.git/sgce-auditoria-yupDo4I9/codigo.tar.gz.bak`. El punto conserva el estado Git, el commit, el parche binario de los cambios previos y la huella SHA-256 del TAR. Se verificó la lectura del TAR y su compresión. También se hicieron respaldos `.bak` de cada archivo intervenido.

SGCE usa puntos de entrada PHP en la raíz, módulos protegidos, un cargador PSR-4 para `src/`, servicios y repositorios con PDO. El instalador crea el esquema y la marca operativa. El actualizador web comprueba huellas, guarda archivos y filas afectados y aplica cambios bajo mantenimiento. El respaldo SQL usa HMAC. El ZIP completo tiene un flujo de contingencia distinto de la restauración SQL del navegador.

La referencia web fue Apache 2.4.66 con PHP-FPM 8.5.4 y OPcache activo. Se midió el acceso anónimo con siete peticiones equivalentes por etapa. La instancia de datos local usada para las lecturas de consultas reportó MySQL 8.4.13. La instalación, la actualización con base y la restauración de prueba usaron MariaDB 11.4.14 en contenedores aislados. Toda la ejecución y las modificaciones se realizaron en el entorno local. El VPS de 12 CPU y 32 GB se usó como perfil de referencia.

## 2. Origen del límite de 80 MiB

| Ubicación | Hallazgo | Resultado |
|---|---|---|
| `modules/RestaurarBD.php`, commit `7d054af`, líneas 285–286 | `80 * 1024 * 1024`, 83.886.080 bytes. El mensaje decía «80 MB». | Confirmado con el historial. |
| `modules/RestaurarBD.php`, desde `eb53085` hasta el inicio de esta auditoría | El mismo control pasó a `512 * 1024 * 1024`. | Se retiró el máximo fijo. La comprobación de archivo vacío, el transporte HTTP y la validación del respaldo siguen activos. |
| `includes/SGCE_Archivos.php`, validación OOXML | 80 MiB por entrada expandida, 160 MiB acumulados, 200 entradas y relación 120. | Protección conservada. Se aplica a la estructura interna de documentos de planeaciones. |
| Documentación, herramientas y paquetes anteriores | La plantilla Nginx activa fijaba 520 MiB para el cuerpo. Auditorías históricas también registraban un preflight de 80/82 MiB. | Se corrigieron la plantilla activa y el preflight. Los paquetes históricos mantienen sus huellas originales. |

Un archivo multipart de 90 MiB completó su transporte en PHP con `upload_max_filesize=100M` y `post_max_size=120M`. Otro de 520 MiB completó el transporte con `1G` y `1200M`. Ambos se probaron en un receptor aislado. La restauración web de un SQL firmado se probó aparte contra MariaDB.

## 3. Comparativa de configuración

La columna «Valor efectivo» muestra la sonda del servidor local por Apache y PHP-FPM salvo donde se indica otro entorno. El valor observado de 300 s después del cambio corresponde a este servidor.

| Parámetro | Archivo | Valor anterior | Valor nuevo | Valor efectivo | Configuración heredada o propia | Justificación | Impacto | Resultado de la prueba |
|---|---|---|---|---|---|---|---|---|
| `upload_max_filesize` | `.user.ini` | 512M | Heredar | 512M local, 1 GiB en perfil de prueba | Heredada | El tamaño pertenece al servidor por sitio. | Conserva límites superiores. | Sonda web y multipart de 520 MiB. |
| `post_max_size` | `.user.ini` | 520M | Heredar | 600M local | Heredada | El tope del cuerpo incluye campos y envoltura multipart. | Aviso si el techo POST es inferior o igual al del archivo. | Perfil 100M/82M y descarte multipart al exceder POST. |
| `memory_limit` | `.user.ini` | 256M | Heredar | 1024M local | Heredada | Presupuesto por proceso PHP. | Los lotes de respaldo se ajustan dentro del presupuesto. | Lectura a 16 MiB, instalación a 64 MiB y perfiles hasta 1 GiB. |
| `max_file_uploads` | `.user.ini` | 10 | Heredar | 50 local | Heredada | Respeta política de la SAPI. | Afecta el número simultáneo permitido por petición. | Sonda web. |
| `max_execution_time` | `.user.ini`, `.htaccess`, reportes y lanzador heredado | 300 s en plantillas, 120/180/300 s en rutas | Heredar | 300 s local, 30 s en asistente aislado | Heredada | El pool y el servidor deciden el tiempo permitido. | El código deja de elevar o recortar el tiempo en esas rutas. | Sondas PHP-FPM y servidor integrado. |
| `max_input_time` | `.user.ini` | 300 s | Heredar | 600 s local | Heredada | El valor se aplica al procesamiento de entrada. | El diagnóstico identifica `-1` como herencia del tiempo de ejecución. | Sonda web. |
| Límite por archivo SQL | `modules/RestaurarBD.php` | 512 MiB | Techo de la cadena HTTP y controles de archivo | PHP informa hasta 512 MiB local con margen POST. El máximo completo de la cadena queda sin verificar. | Heredada y guardas de SGCE | Conserva HMAC, lista de sentencias y exclusión. | Permite usar techos superiores sin editar el código. | Restauración web con SQL válido y rechazo de firma alterada. |
| Nginx `client_max_body_size` | `docs/nginx/sgce-production.conf` | Directiva activa de 520m al copiarla | Ejemplo comentado de 520m | Depende del vhost y la ruta. | Administrador | La plantilla de seguridad puede aplicarse sin pisar el tamaño del sitio. | Conserva valores superiores del administrador. | Revisión de plantilla. Pendiente aplicar en una réplica Hestia. |
| Guardas de instalación | `install/installer/InstallerRuntime.php` | 512/520 MiB, ≥192 MiB y ≥180 s obligatorios | Información efectiva y advertencia situacional | Alta completada con 2/8/64 MiB y 30 s | SGCE | Instalar requiere menos recursos que restaurar un respaldo grande. | Deja instalar en alojamientos pequeños. | Alta web en MariaDB aislada y 404 posterior al instalador. |
| Sesiones, errores y zona horaria | `.user.ini` | Sesiones estrictas, solo cookies, HttpOnly, SameSite Strict, errores ocultos, registro activo y `America/Mexico_City` | Misma política | Strict y errores ocultos verificados en PHP-FPM | SGCE | Mantiene privacidad y compatibilidad de sesión. | Preserva el comportamiento operativo esperado. | Valores INI y cookie HTTP verificados. |
| Caché y compresión estática | `.htaccess` | DEFLATE/Brotli condicionales, `public, max-age=15552000, immutable` | Se conserva | Gzip y Cache-Control en un CSS local | SGCE y servidor HTTP | El servidor ya puede comprimir y reutilizar recursos estáticos. | Evita recalcular o volver a transferir recursos versionados. | Respuesta HTTP local observada. |
| Archivos ocultos y `php.ini` | `.htaccess` y plantilla Nginx | La regla Apache para archivos ocultos no cubría nombres completos. | Denegación de rutas ocultas, salvo `.well-known`, y de `php.ini` | HTTP 403 local para `.user.ini`, `.git/HEAD` y rutas internas comprobadas | SGCE y servidor HTTP | Protege metadatos, configuraciones y respaldos. | Evita servir esos archivos vía Apache. | Acceso HTTP 200→403 en los dos casos observados. |
| Operaciones de importación y documentos | `includes/importacion/`, `includes/SGCE_Archivos.php`, `DescargarPlaneacionesZip.php` | CSV/XLSX 10 MiB, planeación 25 MiB, ZIP de planeaciones 2.500 archivos/1 GiB | Reglas conservadas. ZIP limita filas en SQL y comprueba el temporal. | Variable por operación. | SGCE | Acota complejidad, volumen y consumo de disco de estos flujos. | Respuestas de límite propio independientes de PHP. | Código revisado, archivos OOXML y CSV sintéticos probados. |

Los tamaños de 20, 50, 64, 80, 96, 100, 128, 256 y 512 MiB se buscaron como literales, bytes y operaciones en configuración, PHP y JavaScript. El 64 MiB del ZIP del actualizador, 128 MiB de expansión y su reserva de espacio pertenecen a un paquete de código controlado. Las referencias de 20, 96, 100 y 512 MiB de los escenarios describen configuraciones del entorno. Se conservaron los presupuestos pequeños de lotes y bloques expresados en KiB. Los 4 MiB por línea y sentencia SQL, 250.000 sentencias, y los máximos de contingencia ZIP de 20.000 entradas y 3 GiB mantienen la protección de procesamiento. Una exportación con una fila o sentencia excepcionalmente grande todavía puede superar las guardas de la restauración.

## 4. Recursos, capas de subida y configuración adaptativa

`src/Foundation/CapacidadesServidor.php` centraliza los tamaños PHP, el techo de carga y espacio utilizable por el usuario PHP, el margen de memoria por proceso, la afinidad y las cifras de memoria de Linux. Cuando están visibles, lee la cuota de CPU y el tope de memoria del cgroup v2 propio y de sus ancestros visibles. `MemAvailable` se presenta como estimación del entorno. El margen de un cgroup refleja la diferencia observada entre su límite y su uso. PHP, MariaDB, Redis y los demás servicios comparten el entorno. El diagnóstico no infiere que un recurso es exclusivo de SGCE.

La lectura de `/proc` y cgroups se ejecuta bajo demanda en diagnóstico y se memoiza solo durante esa petición. Las rutas de operación consultan los valores PHP o el disco cuando los necesitan. El código no ejecuta comandos del sistema para esas consultas. Sistemas sin `/proc`, cgroup v1, montajes no visibles, cuotas de alojamiento y recursos ocultos por namespaces pueden quedar como no verificables. El código mantiene límites operativos conservadores cuando falta información.

PHP define cotas por archivo y tamaño total de POST. El menor techo finito que se puede leer es un máximo teórico por archivo. El multipart necesita margen. `file_uploads`, la lectura de datos POST, el número de archivos, el tamaño de temporales y las reglas de SGCE pueden reducir la capacidad. El navegador puede rechazar o interrumpir una solicitud. Apache, Nginx, el proxy y Cloudflare tienen sus propios límites de cuerpo y espera. El intermediario puede emitir un 413 antes de que PHP reciba la solicitud. El espacio devuelto por el sistema de archivos es una observación puntual y puede variar por cuotas o concurrencia.

| Capa | Verificación y control |
|---|---|
| Navegador y JavaScript | Las operaciones compartidas por XHR conservan 10 minutos de espera. Algunas descargas se reciben como `Blob`. Los enlaces de respaldo admiten descarga nativa con apertura del enlace sin el manejador XHR. |
| SGCE | Validación por operación, CSRF, permisos, tipo y firma. Restauración identifica el POST descartado por PHP. |
| PHP y PHP-FPM | `upload_max_filesize`, `post_max_size` y `max_input_time` se resuelven antes de ejecutar la aplicación. Los valores activos son visibles en PHP. `memory_limit` y `max_execution_time` pueden admitir modificaciones en ejecución según el modo y el pool, y SGCE los hereda. El pool controla `pm.max_children`, `request_terminate_timeout` y valores administrativos. |
| Apache y Nginx | `LimitRequestBody`, `client_max_body_size` y tiempos de espera del proxy se configuran en el servidor. SGCE muestra la falta de comprobación de esta capa. |
| Cloudflare | El máximo depende del plan y del ajuste de zona. La presencia de un encabezado del proxy resulta insuficiente para afirmar el límite aplicado. |
| Disco y temporales | PHP informa espacio disponible cuando el montaje y la ruta son accesibles. Los ZIP se generan con temporales y se verifica su cierre. El sistema puede imponer cuotas o agotarse después de la comprobación. |

En CGI/FastCGI, `.user.ini` puede configurar directivas de ámbito por directorio, entre ellas `upload_max_filesize`, `post_max_size`, `max_file_uploads` y `max_input_time` en las ramas de PHP comprobadas. Estas directivas se fijan antes de ejecutar la aplicación. `memory_limit` y `max_execution_time` tienen ámbito general, sujeto a los valores administrativos. `upload_tmp_dir`, `file_uploads` y los parámetros del pool se administran en el servidor. Los modos de modificación se verificaron con el manual y el registro de directivas en las ramas soportadas. [PHP 8.1](https://github.com/php/php-src/blob/PHP-8.1/main/main.c) · [PHP 8.5](https://github.com/php/php-src/blob/PHP-8.5/main/main.c).

Se evaluó la carga fragmentada. Su implementación queda pendiente porque requiere un protocolo de sesión de transferencia autenticada, cuotas y reservas, manifiesto de fragmentos, control de duplicados, comprobación criptográfica final y limpieza. La descarga y recepción multipart existentes conservan sus controles. Una transferencia cortada antes del final no dejó un archivo confirmado en el receptor de prueba. El sistema actual requiere reiniciar la carga.

Documentación primaria consultada. [Directivas PHP](https://www.php.net/manual/en/ini.core.php) · [Ámbitos PHP](https://www.php.net/manual/en/configuration.changes.modes.php) · [Archivos .user.ini](https://www.php.net/manual/en/configuration.file.per-user.php) · [PHP-FPM](https://www.php.net/manual/en/install.fpm.configuration.php) · [Apache](https://httpd.apache.org/docs/current/mod/core.html#limitrequestbody) · [Nginx](https://nginx.org/en/docs/http/ngx_http_core_module.html#client_max_body_size) · [Cloudflare 413](https://developers.cloudflare.com/support/troubleshooting/http-status-codes/4xx-client-error/error-413/) · [Cgroup v2](https://docs.kernel.org/admin-guide/cgroup-v2.html).

## 5. Procesamiento pesado

- **Importaciones.** Docentes, grupos, materias y asignaciones recorren CSV por flujo en las rutas intervenidas. La prevalidación inspecciona encabezados y primeras filas sin materializar el CSV completo. Se mantienen el orden, la numeración y las validaciones. El lector de Excel reduce copias al cargar textos compartidos. Los topes XLSX de 200 entradas, expansión por entrada y total de 15/60 MiB, relación 120 y cuadrícula de 10.000 × 80 se conservan. La validación probada rechaza fórmulas en captura y columnas fuera de rango.
- **Alumnos.** Se conserva la validación y la transacción existentes. Los cambios compartidos de XLSX se aplican en la ruta que usa el lector común. La importación completa de grandes padrones sigue pendiente de una medición con navegador y datos sintéticos representativos.
- **Excel y PDF.** El escritor Excel ya trabaja incrementalmente. Se mantiene esa ruta. PDF multibloque utiliza un temporal para reducir la memoria máxima. Asistencia y calificaciones heredan el tiempo PHP. En calificaciones se emiten filas con un iterador en los modos intervenidos y se conservaron resultados en los cuatro modos probados.
- **Respaldos.** El respaldo automático y de premigración agrega tuplas hasta 200 por lote, acotado a 1 MiB, con margen para `max_allowed_packet` de la sesión y el consumo PHP. Se calcula HMAC durante la escritura al temporal y se publica por renombre local. Continúa la lectura PDO sin búfer y la instantánea consistente. La descarga SQL de datos ajusta su tamaño de lote.
- **Restauración.** El analizador recorre grupos de caracteres, mantiene la firma HMAC obligatoria, acota cabecera y línea y mantiene la transacción. Se comprueba autorización antes del diagnóstico 413. Se conserva el mecanismo de exclusión y la preservación de cuentas donde corresponde.
- **ZIP.** Se evita recomprimir los formatos OOXML ya comprimidos en los flujos intervenidos. El ZIP de planeaciones limita el resultado a 2.501 filas para detectar el máximo funcional de 2.500, comprueba espacio libre con margen y utiliza un temporal protegido. Los archivos siguen entrando al ZIP mediante `ZipArchive::addFile`. La sesión se libera al comenzar la descarga autorizada. En MariaDB aislada se descargó un ZIP de planeaciones por su ruta web, se comprobó la igualdad del documento y la limpieza del temporal.
- **Migración.** El diagnóstico agrupa tres familias de conteos antes repetidos por grupo. Se mantienen las transacciones de migración y las condiciones de conteo. Concurrencia adicional queda supeditada a pruebas de carga del pool y de la base.

## 6. Consultas e índices

`EXPLAIN` de solo lectura en MySQL local verificó acceso por `unico_materia_por_grupo` al buscar una materia de un grupo, el índice por grupo para sumar horas y el índice único para la calificación por periodo, asignación y alumno. En migración los conteos agrupados utilizan los índices de ciclo y grupo. En el agregado observado de materias el motor estimó 306 filas y usó una tabla temporal, frente a estimaciones de 11 filas por grupo en las consultas anteriores. La reducción de viajes a la base se midió con los mismos 27 grupos.

La importación de materias reutiliza el estado obtenido bajo bloqueo y evita consultas y escrituras redundantes. La comparación con 480 registros sintéticos en tablas temporales de sesión mantuvo la huella de las filas. Con la evidencia disponible no se justificaron índices nuevos. Quedan por evaluar consultas de mayor carga y cardinalidad particular del VPS con su propia instrumentación. No se alteró el esquema del sitio local.

## 7. Tecnologías de optimización

| Tecnología | Evidencia y uso |
|---|---|
| OPcache | Activo en PHP-FPM local, verificado con consulta de estado sin listar scripts. Beneficia el código PHP ejecutado. |
| APCu | Ausente en los perfiles comprobados. El diagnóstico informa la activación cuando se puede consultar. |
| Redis | Extensión PHP ausente en los perfiles comprobados. El estado del servicio de producción queda como no verificable. SGCE conserva el funcionamiento sin Redis y no agrega caché de datos académicos. |
| Compresión y caché HTTP | Se observó gzip y `Cache-Control` en un CSS local. Brotli está previsto de forma condicional en Apache. Las respuestas del diagnóstico llevan `no-store`. El estado de un proxy externo queda sin comprobar. |
| Consultas preparadas y conexión | SGCE comparte PDO en la petición. El SQL revisado conserva consultas preparadas. Se evitan cambios de persistencia de conexiones sin medir las consecuencias en el pool. |
| Paginación y carga diferida | Se mantienen paginación existente y flujos incrementales de reportes. Búsquedas masivas adicionales quedan fuera de las mejoras comprobadas. |

## 8. Diagnóstico y privacidad

El diagnóstico mantiene el permiso `configuracion`, reservado a administradores por el mapa vigente. Con la misma presentación reporta SGCE, PHP/SAPI, motor SQL, extensiones, OPcache, APCu, Redis, memoria, CPU, disco, temporales, techo de PHP y avisos de infraestructura. Usa los estados Óptimo, Adecuado, Mejorable, Limitado, No disponible y No verificable. Exporta HTML, JSON, PDF y XLSX. La prueba con cuenta administradora confirmó los cuatro formatos, respuesta privada, método POST rechazado y ausencia de rutas del entorno y credenciales en el JSON. El acceso anónimo redirigió al inicio de sesión. Una cuenta docente autenticada recibió HTTP 403.

## 9. Instalación nueva

Se verificó el archivo del instalador limpio con sus huellas internas y se probó desde una extracción en un sitio de ensayo. El preflight mostró advertencia con 2 MiB de archivo y 8 MiB de POST. La base MariaDB aislada se instaló, registró la versión 1.0.256 y bloqueó el instalador con 404 al terminar. La lista del empaquetador ahora exige `config/Mysql.php`, dependencia del asistente y de la conexión. El instalador conserva las rutas protegidas, requisitos de extensiones y HTTPS fuera de direcciones locales.

El instalador publicado previamente en V4 conserva su contenido histórico. La compilación auditada utiliza el mismo número de versión y un nombre de archivo que identifica la auditoría local. El ZIP de 457 archivos y su SHA-256 están en `.git/sgce-auditoria-yupDo4I9/paquetes/`.

`b9eae7f9140247fbf400e95e8db76e78c508ef4d56fb0474a890f069c3970fe6` · `SGCE-1.0.256-instalador-auditoria-local.zip`

## 10. Actualizador web

El actualizador activo distingue configuraciones oficiales de configuraciones particulares. Sustituye las plantillas oficiales, conserva `.user.ini` personalizada byte a byte, respeta su ausencia y excluye `php.ini` de la actualización. Puede conservar un sufijo Apache claramente separado y bloquea configuraciones con cambios internos ambiguos o enlaces antes de modificar el sitio. Las credenciales y rutas de datos permanecen fuera del objetivo de archivos. El plan conserva huellas, modos verificados, respaldo previo y reversión. Se añadió un perfil que coincide con la instalación limpia oficial 1.0.255 de V3, cuyo árbol no incluía dos archivos de herramientas.

Se probó el motor completo contra una copia aislada del origen 1.0.255 y MariaDB 11.4.14. La versión avanzó a 1.0.256, las comprobaciones de archivos y datos pasaron y la reversión devolvió el inventario inicial y la versión 1.0.255. Las atestaciones de corte y los pasos de pantallas se simularon en ese ensayo. El ZIP histórico de V4 usa otro lanzador y conserva sus huellas. Los perfiles de origen con diferencias desconocidas se bloquean antes del mantenimiento. La instalación local ya se encuentra en 1.0.256. El actualizador está destinado a orígenes anteriores compatibles. El paquete de 12 archivos y su SHA-256 están en `.git/sgce-auditoria-yupDo4I9/actualizador/`.

`acd2c453a10ccd3e2df21d7984e52e2d5a207e6ba19da970ea8fd61d3392f7b9` · `SGCE-1.0.256-actualizador-web-auditoria-local.zip`

## 11. Perfiles y escenarios probados

| Perfil | Tipo de prueba | Limitación impuesta | Techo PHP comprobado |
|---|---|---|---|
| 2 CPU / 2 GiB | Contenedor local con CPU, afinidad y RAM efectivamente acotadas, PHP 8.1 | 64M por proceso, 20M archivo, 22M POST | 20 MiB |
| 4 CPU / 8 GiB | Contenedor local acotado, PHP 8.3 | 128M, 100M archivo, 82M POST | 82 MiB teóricos con margen multipart |
| 8 CPU / 16 GiB | Contenedor local acotado, PHP 8.3 | 256M, 512M archivo, 600M POST | 512 MiB |
| 12 CPU / 32 GiB | Contenedor local acotado, PHP 8.3 | 1024M, 1G archivo, 1200M POST | 1 GiB |
| 32 CPU / 128 GiB | Análisis teórico | La memoria y cuota se leen según cgroup. Los lotes mantienen sus guardas. | Depende de las cotas PHP y del entorno. |

Un temporal tmpfs de 2 MiB ocupado en 1,5 MiB permitió comprobar que el detector informa los 524.288 bytes libres. Se comprobaron el funcionamiento sin Redis y APCu, dos clientes multipart concurrentes contra una sonda con servidor integrado, interrupción sin archivo confirmado, archivo superior al techo PHP, POST descartado y 90/520 MiB recibidos. El servidor integrado puede serializar la ejecución de las peticiones. La exclusión de una segunda operación de restauración se verificó en una prueba independiente con candado. Quedan por medir la saturación de un pool concurrente, Redis/APCu activos y escenarios de volumen realmente lleno.

## 12. Rendimiento antes y después

Los tiempos son medianas en el entorno local con entradas equivalentes. Los picos se midieron con PHP cuando la prueba lo permite. Cada ensayo registra el alcance de su muestra. La medición de inicio es una observación de red local y calentamiento de caché, insuficiente para atribuir una reducción a cambios concretos.

| Prueba | Muestra | Tiempo anterior → nuevo | Pico PHP anterior → nuevo | Otras verificaciones |
|---|---|---:|---:|---|
| Acceso HTTP anónimo, PHP-FPM | 7 por estado | TTFB 8,358 → 5,854 ms. Total 8,485 → 5,947 ms. | No medido | HTTP 200 en las 14 solicitudes. |
| Lectura CSV | 120.001 filas, 5 repeticiones | 514,607 → 570,110 ms | 45.824.552 → 574.504 B | Misma huella. Lectura nueva a 16 MiB. |
| Lectura XLSX | 8.000 filas × 8 celdas, 5 repeticiones | 229,662 → 256,735 ms | 32.118.544 → 13.631.312 B | Misma huella. Lectura nueva a 16 MiB. |
| PDF multibloque | 10.000 filas y 1.170 páginas, 3 repeticiones | 1.573,650 → 1.794,817 ms | 7.930.880 → 1.604.728 B | Texto extraído equivalente. |
| Importación de materias en MySQL, tablas temporales | 480 registros, 5 repeticiones | 364,051 → 291,783 ms | 878.544 → 878.520 B | 4.923 → 3.483 ejecuciones PDO. Misma huella. |
| Diagnóstico de migración, MySQL en solo lectura | 27 grupos, 7 repeticiones | 13,055 → 2,147 ms | No medido | 81 → 3 consultas. Igualdad exacta. |
| Validación de respaldo firmado | 22.269.078 B, 5 repeticiones | 4.323,437 → 516,455 ms | 4.961.736 → 4.962.168 B | Firma de prueba real. Preserva el resultado del análisis. |
| Respaldo SQL con PDO simulado | 100.000 filas, 5 repeticiones | 318,716 → 179,966 ms | 2.806.144 → 843.696 B | 100.000 → 500 INSERT. 25.788.996 → 21.211.996 B. |
| Cierre ZIP de OOXML sintético | 24 documentos, 5 repeticiones | 586,903 → 72,614 ms | 1.552.704 → 1.552.704 B | SHA-256 igual por entrada. |
| Lector de actualizador, mismo paquete | 9 repeticiones, PHP CLI a 16 MiB | 57,01 → 55,68 ms | 4.584.376 → 3.213.968 B | El paquete auditado ampliado midió 56,84 ms y 3.399.528 B. |

La menor memoria de CSV, XLSX y PDF tiene un coste de tiempo en estas pruebas. Los picos PHP de la sonda multipart fueron 621.504 B para 90 y 520 MiB. Esa métrica excluye memoria nativa del servidor y disco temporal. La restauración web real trasladó un SQL de 20.752 bytes en la prueba ampliada y verificó el resultado en MariaDB. Los tiempos de restauración de bases grandes y la presión concurrente sobre PHP-FPM, MariaDB y almacenamiento quedan pendientes de mediciones específicas. La cantidad de peticiones HTTP de una sesión real completa tampoco se midió.

## 13. Seguridad e integridad

- Apache respondió 403 para los archivos ocultos comprobados, `config/database.php`, el almacenamiento y las herramientas. La entrada principal respondió 200.
- El diagnóstico exige permiso, protege la caché y rechaza POST. La respuesta JSON de prueba excluyó credenciales y la ruta absoluta del sitio aislado.
- MariaDB aislada recibió un respaldo SQL auténtico y restauró un valor sintético. Alterar la firma dejó intacto el valor que se había cambiado antes de restaurar. El ZIP completo y el XLSX de diagnóstico superaron comprobación de integridad.
- Las pruebas de SQL también rechazaron firma incorrecta, SQL ajeno, línea superior a 4 MiB, archivo vacío y SQL truncado. Las pruebas OOXML y de importación conservaron sus validaciones de formato.
- Git registraba cambios previos de privacidad y presentación. Se verificó su preservación mediante comparación del punto inicial con el árbol actualizado. Los permisos y las rutas de consulta familiar se conservaron. La regresión funcional con cuentas familiares queda pendiente.
- Se verificaron sintaxis PHP y Python de los cambios, el INI, Apache por HTTP, la integridad de los ZIP y las huellas de los contenidos preparados. El manifiesto histórico del árbol local conserva diferencias de modificaciones anteriores. El instalador auditado y el actualizador generan o validan sus propios manifiestos para su contenido.

## 14. Archivos intervenidos

| Área | Archivos |
|---|---|
| Plantillas y operación | `.user.ini`, `.htaccess`, `docs/INSTALACION.md`, `docs/nginx/sgce-production.conf`, `install/installer/InstallerRuntime.php`, `tools/preparar-produccion.py`, `tools/production-healthcheck.php` |
| Capacidades y diagnóstico | `src/Foundation/CapacidadesServidor.php`, `modules/DiagnosticoServidor.php`, `views/admin/configuracion/DiagnosticoServidor.php`, `assets/css/sgce-diagnostico.css` |
| Respaldos y migración | `modules/RestaurarBD.php`, `includes/SGCE_Archivos.php`, `reports/ExportarDatosBD.php`, `reports/RespaldoCompleto.php`, `services/migracion/MigracionService.php` |
| Importaciones | `includes/SGCE_AcademicoMaterias.php`, `includes/importacion/SGCE_ImportacionArchivos.php`, `SGCE_ImportacionAsignaciones.php`, `SGCE_ImportacionPrevia.php`, `SGCE_ImportacionXlsx.php` en la misma carpeta, y `services/importacion/ImportarAsignacionesService.php`, `ImportarDocentesService.php`, `ImportarGruposService.php`, `ImportarMateriasService.php` en la misma carpeta |
| Reportes y planeaciones | `includes/SGCE_Pdf.php`, `includes/SGCE_PlaneacionesExport.php`, `DescargarPlaneacionesZip.php`, `reports/ExportarAsistencia.php`, `reports/ExportarCalificaciones.php` |
| Actualizador | `ActualizarSGCE.php`, `install/actualizador-web-1.0.256/archivos.php`, `motor.php`, `operacion.php`, `paquete.php` y `vista.php` en la misma carpeta |
| Evidencia | Este informe y los paquetes, huellas, scripts de prueba y copias de restauración en el área privada `.git/sgce-auditoria-yupDo4I9/`. |

## 15. Clasificación y pendientes

| Hallazgo o mejora | Clasificación |
|---|---|
| Herencia de límites PHP, retirada de tope SQL, aviso multipart, recursos y diagnóstico autorizado | Implementada y verificada |
| Instalación limpia, respaldo y restauración web en MariaDB aislada | Implementada y verificada |
| CSV, XLSX, PDF, importación de materias, agrupación de migración, respaldo por lotes y lector del actualizador | Implementada y verificada en las muestras descritas |
| HMAC, sesiones estrictas, Excel incremental, OPcache local, compresión estática e índices revisados | Ya existía y fue verificada |
| Plantilla Nginx y actualización web con corte real de Hestia/Apache/PHP-FPM | Implementada, pendiente de prueba externa |
| Perfiles fuera de las huellas conocidas del actualizador | Pendiente de un origen verificable para ampliar compatibilidad |
| Pool de producción, límite del proxy/Cloudflare, Redis/APCu activos y cuotas externas | No verificable con la evidencia local |
| Capacidad física y rendimiento de 32 CPU/128 GiB, saturación concurrente, volumen lleno, importaciones completas y restauración masiva | Pendiente |
| Carga reanudable | Pendiente. El transporte actual es multipart en una solicitud. |
| Aumento automático de trabajadores, memoria o permisos basado en la RAM del anfitrión | No aplicable. Los presupuestos del pool los decide el administrador. |

## 16. Restauración local

El respaldo de código se encuentra en `/var/www/html/SGCE/.git/sgce-auditoria-yupDo4I9`. Valida su huella con `sha256sum -c .git/sgce-auditoria-yupDo4I9/sha256` desde la raíz de SGCE. El TAR archivó versiones modificadas y el archivo nuevo que ya existía antes de la auditoría. Los respaldos puntuales se encuentran en `originales/`, `actualizador/`, `respaldos/` y `.git/sgce-procesamiento/`.

Para revertir un cambio de la auditoría, compara primero el archivo vigente con su versión anterior y con el estado del respaldo. Extrae las rutas requeridas del TAR en un directorio local de ensayo. Reemplaza únicamente las rutas seleccionadas desde esa copia, resguardando las modificaciones posteriores antes de hacerlo. Retira un archivo nuevo de esta auditoría solo después de confirmar que carece de cambios posteriores. Verifica sintaxis y vuelve a comprobar las rutas HTTP protegidas. Restaurar la plantilla Apache histórica puede reabrir el acceso a archivos ocultos, por lo que conviene conservar las reglas de protección si reviertes únicamente rendimiento.

La reversión del actualizador web se probó en la instalación de ensayo y debe utilizar el punto de recuperación de esa operación. El respaldo de código de esta auditoría excluye bases activas y datos privados ignorados por Git. Una reversión de operaciones de datos requiere el respaldo correspondiente a esa instalación.

## 17. Veredicto

SGCE 1.0.256 hereda la capacidad de PHP y del servidor HTTP para la subida general. Las operaciones pesadas usan cotas por propósito y recursos observables. La instalación web y la restauración firmada funcionan en MariaDB aislada con un perfil reducido, el diagnóstico separa los límites PHP de los externos y el actualizador conserva configuraciones particulares verificables. Las mejoras de memoria y consultas tienen resultados reproducibles en muestras locales. La capacidad sostenible del VPS y los tiempos de extremo a extremo bajo concurrencia requieren una prueba representativa de su infraestructura.
