# Auditoría de salida a producción de SGCE 1.0.254

**Fecha** 1 de diciembre de 2026 · **Etapa 1** · **Árbol evaluado** `/var/www/html/SGCE` · **Versión visible** 1.0.253

## 1. Resumen ejecutivo

**Dictamen: NO LISTA PARA PRODUCCIÓN. Calificación global provisional: 4.5 de 10.**

- La consulta pública entrega datos escolares de menores sin verificar la relación del solicitante con el alumno. El historial de Git conserva secretos en texto claro. Ambos bloquean la salida.
- La captura docente requiere impedir pérdida de cambios y sobrescrituras. En el pase web de asistencia, un valor inválido puede convertirse en presente. La captura web no revalida la pertenencia de la asignación bajo el bloqueo de escritura.
- El manifiesto local tiene 95 entradas sin correspondencia exacta. El actualizador empaquetado y la copia local declaran 1.0.253, pero divergen en 31 archivos de aplicación. El árbol local carece de instalador y DDL de instalación.
- Pasaron 261 archivos PHP propios, 35 JS y 11 comprobaciones aisladas con datos sintéticos. La sintaxis y las pruebas en CLI cubren solo una parte de los riesgos.
- Faltan el esquema exacto de la 1.0.253 desplegada y una copia local anonimizada para medir SQL y verificar restauración, migración, permisos, pantallas y los flujos móviles completos.
- No se modificó código, configuración ni datos del proyecto durante la auditoría. Las correcciones y paquetes son materia de la etapa 2.

## 2. Calificación por área

La nota global es la media aritmética de las once áreas, redondeada a un decimal. Las notas miden preparación demostrada para publicar.

| Área | Nota / 10 | Justificación |
| --- | ---: | --- |
| Código y depuración | 6 | Sintaxis correcta y auxiliares comprobados en CLI. Los formularios de captura y la firma Excel tienen defectos de integración. |
| Seguridad | 3 | Consultas públicas de menores, secretos en Git, cierre de sesión por GET y autorización de escritura susceptible a una carrera. |
| Base de datos | 5 | Hay transacciones y controles en código. Faltan esquema efectivo, verificación de huérfanos y concurrencia de captura. |
| Paginación | 6 | Hay paginación en SQL en varios listados administrativos. Filtros y colecciones de algunos módulos siguen cargando conjuntos completos. |
| Rendimiento web | 5 | Hay tamaño y gzip de archivos medidos y código para caché. Faltan perfiles servidor/navegador y tiempos comparables. |
| Responsividad | 4 | Hay reglas para las tablas docentes. Persisten defectos de flujo y falta verificación con sesión y datos. |
| Modales | 5 | Existe un componente común. Quedan variantes y no se ha certificado cada diálogo con teclado y en móvil. |
| Homologación | 5 | Hay sistema de diseño y referencias del proyecto. Coexisten bundles, sobrescrituras y controles divergentes. |
| Arquitectura | 6 | Separación por módulos, servicios, repositorios y vistas. Autoload propio confirmado. El empaquetador está acoplado al esquema anterior. |
| Pruebas | 3 | Se localizaron herramientas de diagnóstico, sin una suite end-to-end ejecutable localizada. Faltan pruebas por rol, carga y migración. |
| Despliegue | 2 | Manifiesto local desfasado, variantes 1.0.253 y compilación de una instalación limpia bloqueada. |

## 3. Reconocimiento y versiones

- `index.php:2–3` define `SGCE_APP` y delega a `public/index.php`; los PHP de entrada en raíz son en gran parte envoltorios que conservan rutas históricas. `app/bootstrap.php:12–16` inicializa rutas y `app/autoload.php:21–33` registra Composer si está y un cargador PSR-4 local.
- `config/Conexion.php` construye PDO, carga configuración y auxiliares. La aplicación combina controladores de página (`public/`, `modules/`, `reports/`), endpoints (`api/admin/`), lógica (`services/`, `includes/`), acceso a datos (`repositories/`) y vistas (`views/`). Los trabajos programados están en `cron/`. El actualizador web de la 1.0.253 tiene punto de entrada y motor separados.
- `VERSION.txt:1`, `src/Foundation/Version.php:6`, `README.md:1` y `docs/CAMBIOS-1.0.253.md:1` coinciden en 1.0.253. `includes/SGCE_UI.php:17–25` y `src/Foundation/Version.php:14–35` enlazan la versión del código y el mtime de CSS/JS propios. La versión que realmente registra la BD no se consultó. `composer.json` no declara versión independiente. No se encontró `composer.lock`, `package.json` ni `package-lock.json`.
- Git local `6a03e34` y referencia local `origin/main` en `5818185` declaran 1.0.250. No hay etiquetas en el clon. Se observaron 84 entradas en `git status --porcelain=v1 --untracked-files=all`, incluidas modificaciones y eliminaciones preexistentes. Git por sí solo no identifica la 1.0.253 desplegada.
- El ZIP exterior de actualización 1.0.253 contiene 7 archivos. El PHP contenedor incluye un ZIP interno con 402 archivos, 401 de ellos en su manifiesto. Pasó CRC y SHA-256, con 370 archivos idénticos al árbol y 31 diferentes. El manifiesto local separado tiene 400 entradas, 51 con huella diferente y 44 ausentes. Usar el ZIP auténtico del despliegue como base de comparación sigue sujeto a confirmar que fue el instalado.
- El ZIP de instalación 1.0.250 pasó CRC y verifica sus 410 entradas de manifiesto. Sirve como material histórico. La versión 1.0.253 interna trae un preflight de actualización, sin instalador ni SQL de creación. El histórico de Git sí contiene un instalador y un DDL anterior. Ninguno certifica por sí mismo la estructura, los índices y la versión de la base efectiva.
- Excluir del paquete `.git`, respaldos `.bak`/ZIP, archivos temporales, logs y datos de `storage/`, `config/database.local.php`, informes de desarrollo y utilidades no operativas. El archivo privado local está presente fuera del seguimiento actual de Git. Su contenido no aparece en el informe.

## 4. Hallazgos de ingeniería y despliegue

**CRÍTICO** bloquea producción. **ALTO** corregir antes de liberar. **MEDIO** siguiente iteración, salvo dependencia de un bloqueador. **BAJO** limpieza. Las propuestas son para una copia o entorno de ensayo.

| ID | Severidad | Archivo y evidencia | Impacto | Corrección sugerida, beneficio y riesgo | Esfuerzo |
| --- | --- | --- | --- | --- | --- |
| REL-01 | CRÍTICO | `tools/preparar-produccion.py:21,86–93` exige `Instalar.php`, `install/SGCE.sql` e `install/20261130-indice-historial-conducta.php`, ausentes. `docs/INSTALACION.md:15–22` dirige al instalador. `.htaccess:1–4` lo bloquea incondicionalmente. | El árbol actual no produce una instalación limpia con el proceso documentado. | Separar manifiestos de instalación y migración. Recuperar insumos de referencia después de validar el DDL exacto. Para instalación por CLI, mantener el bloqueo web. Si se conserva instalador web, limitarlo a entorno de instalación y cerrarlo con verificación. Riesgo de dejar una ruta sin bloquear o fallar la instalación. Probar base vacía, reintento, permisos y ruta tras instalación. Ventana al activar. | Alto |
| REL-02 | CRÍTICO | `CHECKSUMS.sha256` y `install/actualizador-web-1.0.253/motor.php:286–320`. Dos manifiestos diferentes, 95 discrepancias del local y 31 contenidos distintos respecto del ZIP interno. | La misma etiqueta puede desplegar conductas distintas. No se puede reconstruir un delta fiable a partir del nombre del ZIP. | Congelar origen confirmado y candidato en commits distintos, etiquetar al aprobar y producir manifiesto de rutas y SHA-256 desde el árbol empaquetado. Verificar cada huella en copia recién extraída y comprobar exclusiones. Riesgo de omitir archivos nuevos de captura. Validar el paquete, su delta y el arranque. Ventana de activación. | Medio |
| REL-03 | ALTO | `tools/preparar-produccion.py:27,34–37,60–63` omite `tools/production-healthcheck.php`, que `docs/INSTALACION.md:19` y `docs/ACTUALIZACION.md:9` mandan ejecutar. El ZIP interno sí lo lleva. | El diagnóstico no es reproducible desde todos los métodos de paquete. | Entregar el diagnóstico CLI por una ruta privada de operaciones y hacerlo obligatorio en la verificación del artefacto. Revisar entrada PHP-SAPI y reglas del vhost. Riesgo de desalinear las guías o dejar diagnósticos accesibles. Probar script en CLI y acceso web denegado en pruebas. | Bajo |
| REL-04 | MEDIO | `tools/production-healthcheck.php:256–264` pasa con 80 MiB de subida y 82 MiB de POST. `.user.ini:12–13` y `docs/INSTALACION.md:26` ofrecen 512/520 MiB. | Falso positivo del preflight para restauraciones admitidas. PHP CLI y PHP-FPM pueden aplicar límites distintos. | Declarar un límite por entorno, comparar los límites efectivos de FPM/proxy con él e informar discrepancias. No subir límites sin medir espacio, memoria, tiempo y tamaño simultáneo. Probar archivos sintéticos por debajo y encima del límite en copia. Requiere recarga de configuración si cambia. | Bajo |
| COD-01 | ALTO | `includes/SGCE_CapturaExcel.php:7–11` exige `SGCE_BACKUP_SIGNING_KEY` no vacía. `includes/SGCE_Archivos.php:398–416,476–496` tiene resolución y persistencia adicionales. Se observó la excepción con la constante ausente en CLI. | Un entorno que resuelve la firma de respaldos por archivo puede quedarse sin descargar/importar Excel de captura. | Resolver una clave persistente dedicada a captura o reutilizar un resolutor común con separación de propósito, sin cambiar la firma exigida por respaldos vigentes. Probar constante, provisión por archivo, clave ausente y plantillas exportadas antes de una rotación. Aplicación con ventana si se cambia la clave. | Medio |
| COD-02 | ALTO | `modules/Calificar.php:39–43,65–66` guarda el texto de cualquier `Throwable` en sesión para mostrarlo como mensaje. | Un error inesperado de BD puede exponer información técnica a usuarios y borrar el contexto de edición al redirigir. | Distinguir excepciones funcionales de errores técnicos. Registrar los técnicos con ID de correlación y mostrar texto genérico. Mantener datos editados si el guardado falla. Probar validación, caída de BD simulada y reenvío. | Bajo |
| COD-03 | BAJO | `src/Support/Text.php:48–52` sustituye los tres literales por sí mismos. `services/CalificacionService.php:106–110` acumula `$Suma` y retorna un promedio calculado por separado en :116. | Código redundante que dificulta identificar la regla real. | Quitar las dos operaciones al entrar a la etapa 2 con regresiones de nombres de etapa y promedios. Cambio de código reversible. | Bajo |
| COD-04 | MEDIO | `assets/js/Instalar.js` y CSS del instalador no tienen consumidor PHP activo localizado. El historial y los informes sí los mencionan. `assets/vendor/jquery/jquery.min.js:1` identifica jQuery 3.7.1 y no se encontró referencia PHP directa. | Carga o huella innecesaria en el paquete si se conservan sin consumidor. Los estilos del instalador pueden ser necesarios en una edición limpia. | Confirmar referencias dinámicas y por bundle en copia. Incluir recursos de instalación solo si el flujo elegido los consume. Retirar jQuery solo tras verificar paridad de todas las pantallas. No se certificó el historial de avisos de las dependencias. | Bajo |

## 5. Depuración y verificación ejecutada

| Comprobación | Resultado | Alcance |
| --- | --- | --- |
| `php -l`, PHP 8.5.4 CLI | 261/261 | PHP propio del árbol, incluido el envoltorio con payload ZIP. Se excluyó la configuración privada. |
| `node --check`, Node v26.13.1 | 35/35 | JS propio, incluidas utilidades del árbol. |
| Parseo Python/JSON | 2/2 scripts y 1/1 manifiesto JSON | Sintaxis AST y JSON respectivamente. |
| Pruebas sintéticas aisladas | 11/11 | Autoload, versión, búsqueda UTF-8, promedio, XLSX de ida y vuelta, matrícula con ceros, cambio por fila, discrepancia de padrón y firma. El simulador inicial omitió el módulo de texto, que la entrada normal carga vía `config/Conexion.php:69` y `includes/SGCE_Helpers.php:5`. La ejecución final incorporó ese módulo. |
| Integridad de los dos ZIP y ZIP interno | 3 CRC correctos | Lectura sin extraer en el árbol ni ejecutar instaladores. Comparaciones SHA-256 de los manifiestos aplicables. |
| Apache local `apache2ctl -t` | Inconcluso | El sandbox impidió abrir el socket de escucha. No se puede inferir error de sintaxis de SGCE de ese resultado. |
| `composer install --no-dev`, `dump-autoload -o` y analizadores | No ejecutados | Composer, PHPStan, Psalm, PHPCS y ESLint no se localizaron en el entorno usado. No hay dependencias empaquetadas vía Composer en el manifiesto salvo extensiones PHP. |
| `tools/production-healthcheck.php`, cron, migradores y exportación/restore real | Inspección estática, sin ejecución | Abren conexión a BD o pueden escribir archivos/datos. No había una copia de prueba validada. |

Los rastros de consola encontrados en primera inspección están en `tools/auditar_css.js:149` y `tools/proteger_reglas.js:42`. Los `error_log` indexados requieren revisión de propósito por ruta. `.user.ini:1–4` desactiva la presentación de errores e identifica logging activo. La configuración efectiva de FPM sigue pendiente. El anexo enumera coincidencias de rastros y comentarios del barrido. La búsqueda de referencias no prueba por sí sola que un archivo generado o un selector nunca se use.

## 6. Rendimiento y medición

Se midieron bytes en disco y gzip con Python, sin HTTP. Los tamaños son reproducibles para estos archivos. El gzip de una hoja suelta no representa lo transferido por el vhost. TTFB, la carga total, número real de peticiones, memoria de PHP, bloqueo de sesión, caché efectiva, uso de CSS, CLS, FOUC y tiempos de login/logout siguen sin medición. Lo mismo aplica a portada, panel administrativo/docente, tablas, captura, consultas públicas y reportes. Los diez SQL más lentos no se pueden ordenar sin trazas y planes.

| Antes observado | Cambio propuesto | Después estimado y validación | Riesgo/ventana |
| --- | --- | --- | --- |
| Los listados amplios cargan todos sus datos o calculan el universo antes de limitar, según anexo SQL. | Limitar primero donde se pueda y paginar selectores remotos, con filtros e índices medidos. | Para una página de 25 filas, máximo 25 elementos de datos. Filas examinadas y latencia pendientes de `EXPLAIN ANALYZE`. | Riesgo de orden/pérdida de selección. DDL en ventana si se confirma. |
| `includes/SGCE_Layout.php:148–191` enlaza varios CSS en el head y aplica capas por área. | Medir cobertura en cada módulo, mover CSS exclusivo a la vista correspondiente y revisar el manifiesto de construcción. | Peso frío menor en las rutas que dejen de cargar capas ajenas. No se asigna porcentaje sin Coverage y comparación visual. | Cambios de especificidad, foco y tema. Validar en los nueve tamaños antes del corte. |
| `.htaccess:51–57,66–81` prevé gzip/Brotli y caché larga. Hay URLs de imágenes/fuentes sin huella en `includes/SGCE_Layout.php:4–21`. | Caché inmutable únicamente para recursos versionados y menor TTL para el resto, con una única capa de compresión. | Validar `Content-Encoding`, `Vary`, `Cache-Control` y versión del recurso en frío, caliente y tras despliegue. | Un TTL largo puede conservar iconos o fuentes antiguos. Recarga del vhost durante validación. |
| El guardado de captura usa POST completo, por alumno. Hay peticiones largas de reportes y exportación. | Captura compacta en lote y cierre de escritura de la sesión una vez fijado el contexto de operaciones largas de solo lectura. | Reducción de variables POST y potencial reducción de esperas entre pestañas. Medir p50/p95 y tiempo del logout con otra petición activa. | Una sesión cerrada antes de tiempo puede perder notificaciones, progreso o actualización de tokens. Probar operaciones concurrentes en copia. |
| `.user.ini` aplica límites generales para operaciones de hasta 512 MiB. | Separar el presupuesto de restauración del pool ordinario; iterar/exportar en flujo y validar límites de memoria con datos sintéticos. | Menor máximo de recursos comprometidos por petición normal. Sin estimación de segundos. | Límites demasiado bajos pueden cortar importaciones admitidas. Requiere ventana de configuración. |

**Configuración de servidor para ensayo.** Apache local tiene archivos de módulos `deflate`, `headers` y `expires` habilitados; no se verificó el comportamiento HTTP. El archivo Nginx del proyecto es un ejemplo de rutas y restricciones. Aplicar compresión al menos a estáticos públicos antes de evaluar HTML/JSON con sesión y tokens. Ejemplos para el ámbito de assets de la copia:

```apache
<Directory "/ruta/sgce/assets">
    AddOutputFilterByType DEFLATE text/css text/javascript application/javascript application/json image/svg+xml
</Directory>
```

```nginx
# Dentro del location ya existente que sirve assets públicos
gzip on;
gzip_min_length 1024;
gzip_vary on;
gzip_types text/css text/plain text/javascript application/javascript application/json image/svg+xml;
```

- Para PHP-FPM, empezar con `opcache.enable=1`, `opcache.validate_timestamps=1` y `opcache.revalidate_freq=2`. Evaluar desactivar revalidación solo con releases inmutables, recarga controlada y verificación posterior de versión. Medir la memoria del pool antes de ajustar OPcache y el número de workers. [Configuración PHP OPcache](https://www.php.net/manual/en/opcache.configuration.php)
- Verificar filtros, tipos MIME, compresión y cacheado mediante solicitudes autorizadas al vhost de ensayo. [Apache mod_deflate](https://httpd.apache.org/docs/2.4/mod/mod_deflate.html) · [Nginx gzip](https://nginx.org/en/docs/http/ngx_http_gzip_module.html)
- En MySQL de laboratorio, habilitar por tiempo acotado `slow_query_log=ON` y empezar con `long_query_time=0.2` para capturar regresiones. Mantener los logs fuera de la web con acceso limitado. Decidir `innodb_buffer_pool_size` según memoria, conjunto de trabajo y cohabitación con PHP/otros servicios. No cambiar compresión de InnoDB ni particionar sin datos de presión, I/O y compatibilidad con la estrategia de retención. [InnoDB I/O](https://dev.mysql.com/doc/refman/8.4/en/optimizing-innodb-diskio.html) · [Registro de consultas lentas](https://dev.mysql.com/doc/refman/8.4/en/slow-query-log.html)

## 7. Bloqueadores y orden de trabajo

1. **Proteger los datos y asegurar el acceso.** Cerrar consultas y exportaciones estudiantiles públicas sin relación verificada. Confirmar revocación y rotar credenciales históricas. Asegurar almacenamiento y configuración fuera de la raíz web. Decidir la separación del respaldo escolar de la restauración de identidades.
2. **Fijar el punto de partida.** Confirmar la huella del artefacto 1.0.253 que realmente se instaló y obtener su esquema o una copia local anonimizada. Generar una lista de exclusiones y un manifiesto por producto. REL-01 y REL-02 impiden generar entregables aprobables.
3. **Corregir la integridad de la captura.** Hacer atómica la autorización, validar cada valor y la completitud del cuerpo, conservar borrador ante fallos y rechazar sobrescrituras obsoletas. Alinear web/Excel. Certificar captura móvil con listas de 60 y con el mayor grupo admitido.
4. **Medir y completar paginación.** Empezar por colecciones grandes y reportes con mayor tráfico en copia. Ensayar volúmenes de 1.000, 10.000 y 100.000, comparar planes, corregir índices y conservar filtros/orden al volver.
5. **Cerrar homologación, rendimiento y accesibilidad.** Una vez estabilizados los flujos, validar CSS, estados, diálogos y temas. Medir frío/caliente, red lenta, dispositivos y sesión concurrente con reportes.
6. **Ensayar ambos paquetes.** Instalación desde cero, migración dos veces y reversión, además de los controles posteriores. Abrir el servicio solo tras aprobar los casos críticos y ensayar una restauración de archivos y BD.

## 8. Plan de la instalación limpia y la migración

**Instalación limpia.** Permitir los puntos de entrada de raíz que tengan rutas activas, `api/`, `app/`, `includes/`, `modules/`, `public/`, `reports/`, `repositories/`, `services/`, `src/`, `views/`, estáticos requeridos y licencias en `assets/`, plantillas de configuración, cron y diagnóstico privados, reglas del vhost, guía, versión y manifiesto. De `storage/` solo directorios vacíos de ejecución y, si el diseño los conserva, archivos estáticos de protección. Preferir que la configuración y el almacenamiento real vivan fuera del document root. Mantener el actualizador como producto de actualización separado si se conserva.

El esquema candidato debe pasar una comparación contra el DDL de la 1.0.253 instalada. `install.sql` se generaría con estructura, índices y FK aprobadas, configuración base y catálogos mínimos que el código realmente requiere. Confirmar si los roles son valores de `Usuarios` y de la política PHP, para evitar semillas artificiales. Crear la cuenta administrativa de una sola vez con secreto aleatorio entregado localmente y cambio obligatorio. No incluir registros reales, contraseñas de ejemplo funcionales, sesiones, claves ni archivos institucionales. La guía debe cubrir PHP y extensiones, motor probado, creación y permisos de BD, HTTPS, almacenamiento, correo, cron, diagnóstico y primer acceso. El instalador histórico es un insumo de revisión y requiere revalidación completa antes de reutilizar código.

**Migración 1.0.253 → 1.0.254.** Preparar un preflight de versión, DDL, motores, columnas e índices, comprobar huérfanos/duplicados y emitir conteos sin modificar datos. Usar listas de cambios explícitas, comprobación de forma y compatibilidad antes de cada paso, bloqueo de operación y versión al final. Mantener tablas y columnas existentes. La duración y el bloqueo de índices dependen del motor, tamaño, I/O y escrituras. Quedan sin estimar hasta ensayar con la copia realista. Emplear ventana para los pasos medidos con DDL o parada de escrituras, no para ajustes que se acrediten compatibles. Guardar evidencia de un segundo pase sin mutaciones inesperadas y de reversión de código y datos como conjunto. Las transacciones del motor no sustituyen un punto de recuperación para DDL.

**Información necesaria.** Copia local anonimizada de SGCE 1.0.253 y un export de estructura sin datos (tablas, índices, FK y versión MySQL/MariaDB), o indicar una ruta a esos archivos si ya existen. También hace falta confirmar qué paquete 1.0.253 se instaló, su SHA si está disponible y el motor/servidor/PHP de destino. Para verificación de UX, disponer de cuentas ficticias y conexión explícita a la copia. No enviar claves ni una copia con datos personales.

## 9. Plan de pruebas y criterios de aceptación

| Perfil o flujo | Casos positivos | Casos negativos y regresión |
| --- | --- | --- |
| Administrador | Login, cambio obligatorio inicial, usuarios/roles, todos los CRUD y reasignación. Cambiar ciclo, oferta, periodos y ventanas. | Dos cambios de último administrador simultáneos. Reasignación durante captura. Usuario inactivo, sesión expirada y permisos de consulta. |
| Administrativo | Catálogos, expedientes, conducta, planeaciones, reportes y asistencia según permisos. | Comprobar denegación de administración de seguridad y alcance de asistencia histórica conforme a la matriz de permisos. |
| Docente | Ver portal y solo sus asignaciones, capturar notas/asistencia, revisar resumen, descargar e importar XLSX, subir planeación y consultar reportes propios. | Lista vacía y 60 alumnos, nota inválida o vacía, acentos, estado inválido, doble clic, recarga, navegador sin red, segunda pestaña, sesión expirada y reasignación. Confirmar que ningún guardado es parcial ni pisa cambios vigentes. |
| Tutor y alumno | Con el mecanismo nuevo, tutor ficticio vinculado y descarga autorizada. Si no se implementa, confirmar que las consultas de ese tipo siguen cerradas. | Tutor sin vínculo, acceso anónimo y descarga fuera del vínculo. La versión revisada no tiene esos roles autenticados. |
| Identidad | Activación y recuperación por buzón de pruebas, revocación, logout POST y segundo factor si se incorpora. | Token vencido, cuenta sin activar, credencial rotada durante login, operación sin sesión, retorno al flujo de captura sin perder borrador. |
| Listados, filtros y AJAX | Probar cada fila del inventario de paginación en carga inicial, búsqueda, orden, tamaño y vuelta desde detalle. | Página negativa/fuera de rango, máximo permitido, múltiples resultados iguales y orden determinista, texto largo y multibyte. |
| Modales e importación | Recorrer todos los tipos de diálogo y focos, carga local de archivos ficticios, QR o segundo factor si se incorpora. | Esc, clic externo donde aplique, doble activación, cancelación, teléfono con teclado, errores de red y ficheros fuera de formato o tamaño. |
| Respaldo y restauración | SQL de datos escolares, ZIP de contingencia, archivos de planeación y claves de prueba, respaldo antes de migrar. | Restauración incompleta simulada, validación posterior, continuidad de cuentas en modo escolar, rollback del cambio y ensayo desde entorno vacío. |
| Estado inicial de PHP y servidor | Lint con versión destino, arranque de FPM, HTTPS, cookies y protección del webroot. | Rutas privadas denegadas en copia, manifiesto alterado detectado, código anterior no activo tras recarga y respuestas sin trazas. |

**Matriz de captura que debe ejecutarse.** Probar notas y asistencia a 320, 360, 375, 390, 414 y 768 px en vertical y horizontal, y a 1024, 1366 y 1920 px en escritorio. En móvil comprobar captura con teclado real, reanudación de foco, 44 px táctiles, navegación completa, acciones masivas y conservación de valores. En todos los tamaños verificar un grupo ordinario, grupo de 60 y mayor caso admitido. Combinar Chrome/Chromium con Safari iOS o equipo equivalente y Firefox. Los ensayos aislados de marcado que figuran en el anexo no certifican el sistema con sesión.

**Automatización prioritaria.** Primero pruebas de autorización/principio de titularidad y datos sensibles, luego transacciones/idempotencia y concurrencia de capturas, seguido de importación/restore, contrato de paginación y flujos visuales. En cada ejecución guardar versión, motor, semilla y resultados sin datos personales.

**Medición en copia.** Para un primer control de portada, con el servidor aislado explícitamente en el puerto 8089 de loopback, `ab -n 300 -c 10 http://127.0.0.1:8089/SGCE/`. El comando mide GET, no autentica. Los casos de login, listados y guardado requieren crear antes un escenario de k6 con sesión y CSRF de cuentas sintéticas por usuario; correr `k6 run --vus 10 --duration 45s -e SGCE_BASE_URL=http://127.0.0.1:8089/SGCE/ escenario-sgce.js` una vez exista ese fixture. El escenario debe iniciar sesión una vez por usuario, recorrer listados con filtros y guardar solo asignaciones ficticias independientes, verificando respuesta y datos finales. Repetir 1, 10 y 25 usuarios concurrentes, y 1.000/10.000/100.000 filas por colección objetivo. Registrar código de respuesta, errores, filas, bytes, TTFB, memoria si se instrumenta, consultas/petición y p50/p95. Para interacciones y diseño, capturar HAR frío/caliente y trazas de rendimiento por pantalla. Ninguno de esos escenarios de servidor fue ejecutado en esta etapa.

## 10. Checklist de salida a producción

- [ ] Consultas de menores requieren relación comprobada o siguen cerradas.
- [ ] Se revocaron los secretos históricos y se probó la restauración con la estrategia de rotación.
- [ ] Sesiones, cierre, recuperación y permisos por rol aprobados en el vhost de destino.
- [ ] Captura web y Excel preservan cambios, revalidan asignación, revierten errores y funcionan en teléfono.
- [ ] Listados y AJAX grandes paginan en SQL con orden determinista, filtros y límites aprobados.
- [ ] Se obtuvieron planes medidos con los datos de prueba y se revisó el top de consultas por tiempo y frecuencia.
- [ ] UI validada por ancho y orientación, incluidas tablas, controles, modales, foco, red inestable y contraste.
- [ ] Diagnóstico CLI limpio; almacenamiento, configuración, tareas, HTTPS y caché verificados.
- [ ] Dos paquetes reproducibles, sin datos ni archivos de desarrollo, con SHA-256 válido y origen 1.0.253 documentado.
- [ ] Instalación limpia, migración doble, rollback y restauración con archivos probados.
- [ ] Revisión de incidentes, plan de ventana y criterios de reversión aprobados por la operación.

## 11. Comparación histórica

El árbol activo añade o cambia soporte Excel de captura, estructura de restauración/fusión, catálogos remotos, estilos y detalles de reportes frente a distintos puntos históricos. El ZIP interno 1.0.253 ya incorpora parte de esos cambios. Su comparación exacta de huellas permite reconstruir un candidato de delta, con listas en el anexo. La retirada de `Instalar.php` en el árbol local puede ser intencional para una instalación existente y coincide con la política del diagnóstico de producción. La ruptura es del proceso que promete generar una instalación desde ese mismo árbol sin recuperar insumos. No hay evidencia funcional para afirmar que una mejora o regresión visual esté presente en todas las instalaciones 1.0.253 que puedan tener distinta procedencia.

## 12. NO REVISADO o pendiente de verificación

- Las ~40 mil líneas de texto recibieron inventario y barridos por patrones. No se terminó una lectura semántica manual de cada línea ni una prueba por cada función, uso de SQL, contexto de escape, selector o ruta. La cobertura de lectura dirigida queda en los capítulos por área. El inventario marca el método y no implica una certificación de cada archivo.
- Se excluyeron los subárboles de terceros `vendor`, el contenido completo de `.git` fuera de versiones/cambios y rastreo focalizado de secretos, los archivos de respaldos y derivados por línea, y el contenido privado en operación y documentos de `storage/`. Se encontraron elementos en un directorio de locks cuyo listado interno no fue accesible. El inventario muestra el directorio y la razón.
- Sin copia existente verificable de la 1.0.253, quedan pendientes los planes de consulta, rendimiento real, DDL exacto de destino, integridad física, migración, reversión, restauración y QA integral en servidor. No se conectó a una base existente.
- No se verificaron tasas de errores ni tiempos de correos, 2FA, Chrome con usuarios de prueba, orientación, foco notificado por lector de pantalla o informes reales. Los gráficos de layout, listas de tamaños estáticos y pruebas sintéticas solo se atribuyen al entorno indicado en cada apartado.
- No se ejecutó el instalador histórico. Su código y los respaldos históricos sirven de insumo preliminar para la siguiente etapa. Sus resultados operativos, procedencia y datos semilla requieren comprobación.

## 13. Seguridad, permisos y operación

Cobertura estática focalizada. Se inspeccionaron directamente autenticación y salida en `public/index.php:1–133`, `public/Logout.php:1–59`, `includes/SGCE_Seguridad.php:1–513`, `config/Conexion.php:1–78`, `config/database.php:1–45`, `app/bootstrap.php:1–16` y `app/autoload.php:1–33`. Se siguieron las rutas públicas y sus descargas, los guardados web y Excel, consultas a repositorios de asignaciones, restauración, generación de respaldos, carga/descarga individual y masiva de planeaciones, actualización web, correo y bitácora. Se hizo inventario de guardas de los módulos, 19 scripts PHP de `reports/`, los PHP de `api/admin/`, sinks DOM y ejecución de procesos en fuentes propias. La cobertura de esos inventarios es por patrones y trazas seleccionadas. Quedan pendientes un barrido manual integral de todos los contextos de escape y todas las consultas dinámicas, las pruebas con roles y cuentas sintéticas, análisis del SAPI web/proxy real y la comprobación de los permisos efectivos del despliegue. No se consultó la BD ni se ejecutaron rutas HTTP.

| ID | Severidad | Evidencia | Impacto | Cambio y criterio de aceptación | Esfuerzo |
|---|---|---|---|---|---|
| SEG-01 | CRÍTICO | `public/ConsultaCalificaciones.php:45–49,63–94`, `public/ConsultaPadre.php:53–58,77–114`, `includes/SGCE_PublicConsultas.php:181–193`, `reports/ExportarBoletaPublica.php:11–20`, `reports/ExportarConsultaAsistencia.php:12–21`. La coincidencia usa `Al.NombreCompleto = ?` y filtros de grupo antes de entregar datos a una sesión anónima. | Las calificaciones, boleta, asistencia y conducta de menores carecen de una comprobación de relación con el tutor. Los límites, el token y la cookie protegen la solicitud y la sesión, sin acreditar esa relación. | Bloquear en el vhost las dos vistas y sus exportaciones hasta integrar una cuenta de tutor y una relación tutor–alumno verificada en cada solicitud y descarga. La pausa es reversible en línea. La incorporación de un modelo nuevo requiere ventana y migración validada. Confirmar con cuentas ficticias vinculada y no vinculada, sesión vencida y descarga individual. | Alto para habilitar |
| SEG-02 | CRÍTICO | `7d054af04:config/database.local.php:6,16`, `933860e2a:config/database.local.php:6`, `6040dffcd:config/database.local.php:6`. Hay contraseñas y una clave de firma en literales que no tienen aspecto de marcadores. `config/database.local.php` actual es configuración local no rastreada, modo 0640 con ACL. | Las copias del historial pueden conservar esos valores. Falta confirmar revocación y distribución. Los respaldos históricos dependen de la llave de firma de su instalación. | Verificar y revocar credenciales históricas, rotar credenciales y planes de firma afectados, excluir `.git` y secretos del artefacto. Coordinar cambio de cuenta PDO y continuidad de restauración con ventana. Ensayar conexión con secreto nuevo, fallo de credenciales retiradas y restauración legítima de copia antes/después de rotación. Evitar republicar valores. | Medio |
| SEG-03 | ALTO condicionado al despliegue | `includes/SGCE_Correo.php:180–204` permite URL de BD y luego de entorno, e introduce `HTTP_HOST` si ninguna es absoluta. `includes/SGCE_Cuentas.php:278–291` construye y envía el enlace con token. `includes/SGCE_Seguridad.php:99–129` también conserva un fallback a Host al redirigir. | El destino de enlaces de seguridad depende del Host recibido cuando se omite la configuración autorizada. | Exigir URL fija HTTPS de entorno en producción y vhost con nombres permitidos. Las URLs de identidad se construyen con esa configuración. Si falta, rechazar emisión con error interno rastreable. Cambio de configuración coordinable en línea. Probar subcarpeta, proxy, variantes de Host y correo mediante buzón de captura local. | Bajo–medio |
| SEG-04 | ALTO | `public/Logout.php:9–28` revoca el token sin condición de método ni CSRF. Lo invocan con enlaces `modules/admin/AdminVista.php:38`, `modules/Maestro.php:95`, `views/cuenta/Activar.php:18` y `views/cuenta/MiCuenta.php:22`. También existen redirecciones en `public/index.php:109`, `modules/ActivarCuenta.php:11`, `modules/MiCuenta.php:9`. | Salir cambia estado mediante una navegación susceptible a activación accidental. SameSite Strict atenúa solicitudes de otros sitios. | Exigir POST, 405 y Allow para el resto, luego `RequerirCsrfPost()`. Usar formularios con `CampoCsrf()`, el modal como confirmación del envío y un helper interno para redirecciones de sesión inválida. Igualar atributo Secure del borrado con la emisión. Aplicable en línea coordinando cliente/servidor; probar rutas autorizadas, CSRF ausente y redirecciones. | Medio |
| SEG-05 | ALTO | La pertenencia se resuelve antes de la transacción en `modules/Calificar.php:14,35–37` y `modules/Asistencia.php:23,51,65–68`. Los locks de `services/CalificacionService.php:32–35` y `services/AsistenciaService.php:77–80` filtran asignación activa sin propietario. El relevo existe en `includes/SGCE_AcademicoAsignaciones.php:168`. | Si un relevo se confirma entre comprobación y escritura, puede quedar una captura con autorización desactualizada. | Dentro de la transacción, bloquear y revalidar `MaestroId` para el rol docente, grupo, ciclo y estado antes de escribir, siguiendo el patrón de `includes/SGCE_CapturaExcel.php:70–76`. Aplicable con cuidado y revisión del orden de locks. Probar concurrencia, captura válida, permisos administrativos y flujo Excel. | Medio |
| SEG-06 | ALTO | `modules/RestaurarBD.php:173–182,269–284,307–313` valida HMAC y acepta por tipo/prefijo y tabla permitida. Luego ejecuta la sentencia completa con `$Pdo->exec($Sentencia)`. El modo fusión deja `$ConservarCuentas` falso, líneas 396–408, y el generador permite actualización de usuarios y sus campos ante colisión, `reports/ExportarDatosBD.php:98–107`. La rutina de sesión y tokens realiza cambios adicionales, líneas 95–121. | Fusionar puede cambiar hashes, roles y estados, y revocar tokens de recuperación. La verificación de firma autentica el artefacto, pero el contrato del importador no valida una gramática completa de filas escolares. | Mantener la firma y restaurar con un formato de datos versionado, esquema de columnas aprobado y valores enlazados, sin ejecutar texto SQL de los registros. Interrumpir restauraciones si hay tablas/columnas inesperadas y aislar restauración de identidades como operación explícita. Solo en ventana con copia probada. Ensayar fusión escolar con seguridad intacta, restauración integral, error a mitad, relaciones y rollback. | Alto |
| SEG-07 | ALTO | `config/database.php:36–38` deja como fallback respaldos, logs y documentos en `storage` bajo el árbol web. `includes/SGCE_Archivos.php:15–29,42–76` ignora fallos al escribir protección y luego el marcador puede impedir comprobaciones posteriores. `docs/nginx/sgce-production.conf:3–24` es una plantilla de vhost. | Si el servidor no aplica la protección prevista, quedan en riesgo documentos, claves y respaldos. La presencia del marcador no acredita que se bloquearon las rutas. | Aprovisionar almacenamiento privado fuera del document root y requerir al iniciar permisos y rutas configurados explícitamente. Mantener reglas de denegación en vhost y validar con archivos ficticios controlados. Requiere ventana si se trasladan datos; conservar rutas históricas de planeaciones y ensayar descargas autorizadas y recuperación por copia. | Medio |
| SEG-08 | ALTO | `includes/SGCE_Seguridad.php:493–502` calcula en PHP un contador leído antes de su UPSERT. `public/index.php:39–41,55–60,116–124` separa control y registro del intento y solo verifica el hash para usuario encontrado. `modules/RecuperarPassword.php:16–32` usa el modo que permite continuar al fallar la lectura y tramita correo en línea según existencia y estado. | Incrementos concurrentes se pueden pisar. Las rutas de cuenta encontrada y no encontrada tienen costos distintos y la recuperación tiene distinta tolerancia a fallos. | Usar reserva/incremento atómico con ventana y claves coherentes con la colación. Aplicar verificación de hash de referencia segura para inexistentes y diferir correo autorizado. Coordinar con el proxy y no usar datos de cabecera sin confianza explícita. Probar umbrales, error de almacenamiento, expiración, latencias de cuentas ficticias y falsos bloqueos tras proxy. | Medio–alto |
| SEG-09 | ALTO | El login emite un token único por cuenta con vigencia de 24 h, `public/index.php:75–96`; cada petición verifica la fecha absoluta, `includes/SGCE_Seguridad.php:433–463`. El modelo de presencia independiente marca inactividad en `includes/SGCE_Actividad.php:91–97`. `includes/SGCE_Cuentas.php:4–10` y `includes/SGCE_Seguridad.php:455–463` tratan la ausencia del esquema de activación como cuenta completa. La rama de inicio directo desde contraseña vive en `public/index.php:60–112`, sin un segundo factor identificado. | Una sesión inactiva puede continuar hasta 24 h. Un despliegue con esquema parcial puede saltar el requisito de completar cuenta. Los flujos administrativos sensibles dependen del primer factor. | Retirar fallback de seguridad en producción tras preflight, exigir expiración absoluta e inactiva en la sesión de autenticación y definir segundo factor o autenticación adicional para administradores y acciones destructivas. Coordinar con recuperación y captura no guardada. Verificar bloqueo por esquema, cuenta pendiente, vencimiento, revocación y accesibilidad de recuperación. | Alto |
| SEG-10 | MEDIO | `includes/SGCE_Seguridad.php:269–279` usa `PASSWORD_DEFAULT` y admite hasta 255 bytes. En PHP 8.5.4 CLI local, el algoritmo efectivo fue bcrypt y una comprobación aislada de PHP confirmó que solo considera los primeros 72 bytes. | La política de alta promete distinguir valores que bcrypt no distingue. Las contraseñas Unicode ocupan más de un byte por carácter. | Elegir Argon2id explícito si está disponible y calibrado, verificar hashes previos con `password_verify` y migrar al autenticarse. Si se mantiene bcrypt, aplicar límite por bytes en creación/cambio y dar pauta de rotación para cuentas existentes. Probar acentos y compatibilidad de hashes sin registrar contraseñas. | Medio |
| SEG-11 | ALTO condicionado | `includes/SGCE_CapturaExcel.php:7–11` exige la constante de firma; `includes/SGCE_Archivos.php:398–416,476–496` admite clave persistida sin definirla. | El tablero Excel no funciona cuando los respaldos ya funcionan con una llave persistida. | Usar un proveedor único de claves con distinción de propósito, provisionamiento previo y política de transición. Aplicable tras inventario de plantillas y claves. Verificar descarga, importación, reintento y plantillas previas si se conservan. | Medio |
| SEG-12 | MEDIO | `includes/SGCE_Bitacora.php:4–19` absorbe la excepción de escritura. Se registra después de confirmar cambios en `modules/Calificar.php:38–39`, `modules/Asistencia.php:69–70`, `modules/RestaurarBD.php:411–414`. El log técnico registra mensajes y trazas, `includes/SGCE_ErrorHandler.php:22–40`. | Pueden quedar acciones sensibles sin rastro y los registros técnicos requieren revisión de datos personales y retención. | Para operaciones críticas registrar evento de auditoría transaccional o pendiente de entrega y alertar ante fallos. Controlar campos de log, acceso y permisos, retención y volumen. Probar indisponibilidad del log y correlación por un identificador sin detalles personales. Cambio requiere pruebas y despliegue coordinado. | Medio |
| SEG-13 | MEDIO | `includes/SGCE_CapturaExcel.php:55–63,101–107` lee acción GET para cualquier operación. El helper CSRF de `includes/SGCE_Seguridad.php:249–254` retorna sin validar fuera de POST. Si se alcanza la rama de vista previa, elimina la previa de sesión antes de comprobar que hay archivo. | Una navegación puede invalidar una vista previa de captura. El token de confirmación sí se obtiene de POST y se compara. | Despachar descarga únicamente GET, y vista previa/confirmación únicamente POST con CSRF antes de alterar la sesión. Cambiar de forma coordinada con formularios. Probar método no permitido y retención de vista previa ante error. | Bajo |
| SEG-14 | ALTO | `services/admin/UsuariosAdminService.php:90–124,143–158` lee y cuenta administradores antes de editar/desactivar en operaciones separadas. Las dos comprobaciones no se serializan. | Dos cambios simultáneos pueden dejar cero administradores activos. La revocación de enlaces también ocurre después de la mutación, fuera de transacción. | Serializar cambios de rol/estado y restauración de identidades con un guardia compartido, revalidar al actor y mantener las mutaciones en la misma transacción. Cambio coordinado con administración. Probar dos cambios concurrentes y rutas legítimas de recuperación. | Medio |
| SEG-15 | ALTO | `public/index.php:55–67,75–84` lee y verifica el hash, luego reescribe el hash por Id en la rama de rehash y emite el token por Id sin condición del estado de la credencial comprobada. `includes/SGCE_Cuentas.php:369–378` modifica la contraseña y revoca sesión. | Un cambio concurrente puede quedar desfasado respecto al login, y el rehash intercalado puede pisar la credencial cambiada. | Conservar la verificación costosa fuera del lock y después confirmar que la cuenta activa y la versión de credencial siguen iguales en la transacción, mediante condición de actualización o bloqueo y relectura, antes de aplicar rehash y token conjuntamente. Probar rehash, inhabilitación y restablecimiento concurrentes con cuentas ficticias. | Medio |

Controles observados: PDO usa preparaciones nativas y excepciones (`config/Conexion.php:54–57`). Las consultas públicas de datos exactos usan preparadas (`includes/SGCE_PublicConsultas.php:173–193`). El POST de login tiene CSRF, token aleatorio de 32 bytes, hash almacenado en BD y regeneración de sesión. `includes/SGCE_Seguridad.php:37–48,141–151` aplica parámetros de cookie, CSP, SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy, COOP y HSTS condicionado. La verificación de valores efectivos depende de HTTP y del proveedor. COEP está ausente en esas directivas, pero activarlo necesita un caso de uso y pruebas de compatibilidad. Las páginas de reset confirman credencial mediante token, y al cambiar contraseña se revoca el token de sesión y se invalidan tokens relacionados en `includes/SGCE_Cuentas.php:349–389`.

Autorización inspeccionada: solo existen `admin`, `administrativo` y `maestro` en `includes/SGCE_Seguridad.php:300–347`. Los reportes de asistencia y calificaciones con asignación individual verifican su titularidad (`reports/ExportarAsistencia.php:52–56`, `reports/ExportarCalificaciones.php:106–113`). El archivo de planeación individual comprueba propiedad o permiso administrativo y usa resolución bajo carpeta controlada (`modules/DescargarPlaneacion.php:24–34`, `includes/SGCE_Archivos.php:625–637`). La descarga masiva requiere permiso y excluye docente (`DescargarPlaneacionesZip.php:6–9`). Los siete parciales de catálogos usan `api/admin/_partial.php:23–39`; opciones limita método y discrimina permisos por catálogo (`api/admin/opciones.php:9–36`). El progreso usa un identificador derivado de cookie y operación (`api/admin/progreso-operacion.php:14–21`, `includes/SGCE_Progreso.php:4–13`), no consulta posteriormente el estado de cuenta; la respuesta comprende etapa y porcentaje, con limpieza al terminar y caducidad operativa (`includes/SGCE_Progreso.php:28–34,44–48`). Revisar el requisito de revocación del progreso cuando se roten sesiones.

Subidas: planeación exige archivo cargado, extensión/mime/firma y hasta 25 MiB (`includes/SGCE_Archivos.php:195–218`); OOXML limita recuento, expansión y entradas (`includes/SGCE_Archivos.php:135–182`). Los documentos aceptados se entregan como adjuntos en flujo autenticado; valorar política institucional de formatos antiguos y análisis documental antes de distribuir. En Excel se limita la carga a 2 MiB y se rechazan fórmulas en la importación de captura (`includes/SGCE_CapturaExcel.php:103–118`), además de límites de expansión en `includes/importacion/SGCE_ImportacionXlsx.php:25–67`. El riesgo de exposición física depende de SEG-07.

Restauración: recorre claves físicas de `information_schema.KEY_COLUMN_USAGE` y comprueba referencias compuestas antes del commit (`modules/RestaurarBD.php:126–156,403–411`). Esta cobertura de FK declaradas no comprueba relaciones que existan solo por reglas de negocio. En el DDL histórico de HEAD se enumeran las 34 tablas de `SgceTablasRespaldoSoloDatos()` más `UsuariosTokensSeguridad` descartada de forma intencional. Verificar el esquema desplegado con una copia limpia y muestreos de borrado/archivo/restauración. El ZIP completo y el SQL de solo datos son formatos operativos diferentes. El flujo SQL estructural independiente de `reports/RespaldoBD.php:29–90` no usa el snapshot consistente que ya usa `SgceCrearRespaldoSql` (`includes/SGCE_Archivos.php:277–294`). Unificar implementaciones para evitar copias inconsistentes con escrituras concurrentes; probar en copia durante captura.

Actualizador 1.0.253: se observaron permiso y POST CSRF en `ActualizarSGCE.php:13–22,40–44`, comparación previa y lock en `ActualizarSGCE.php:85–120`, verificación SHA-256 de paquete y entradas y validación de rutas en `install/actualizador-web-1.0.253/motor.php:280–350`, escritura atómica y recuperación en `motor.php:102–200,370–404`. Requiere PHP con capacidad de escribir sobre código desplegado (`motor.php:353–360`). Para 1.0.254 preferir migración CLI/paquete con cuenta de despliegue y código de solo lectura para el proceso web de uso normal. Mantener una copia técnica del mecanismo fuera del vhost si debe retirarse. Confirmar recuperación ante interrupción en copia aislada y permisos efectivos antes del despliegue.

Dependencias: `composer.json:6–20` declara PHP y extensiones, sin paquetes Composer de terceros. No se encontró composer.lock ni package.json/package-lock.json. Hay Bootstrap 5.3.3, Font Awesome 6.5.2, Poppins 5.0.8 y jQuery 3.7.1 vendorizados. No encontré carga de jQuery en fuentes activas mediante búsqueda de ruta/nombre; antes de excluirlo revisar el empaquetador y la navegación. Probar actualización compatible de Bootstrap porque las versiones posteriores ajustaron comportamiento de componentes. El repositorio oficial de Bootstrap no publica avisos en su panel; esta consulta no reemplaza auditar transitivas ni lista de materiales. [Versiones de Bootstrap](https://github.com/twbs/bootstrap/releases), [avisos del proyecto Bootstrap](https://github.com/twbs/bootstrap/security/advisories), [versiones de jQuery](https://blog.jquery.com/2026/11/17/jquery-4-1-0-and-3-8-0-released-passing-the-torch/).

Sinks DOM: `assets/js/admin/AdminServerFilters.js:152–155` monta HTML devuelto por parciales de la misma aplicación. El control debe probarse en cada contexto desde el dato hasta la plantilla y el navegador. Las opciones remotas se insertan con DOM y `textContent` en `assets/js/admin/AdminSearchableSelects.js`. No hay una afirmación de ausencia de XSS o SQLi para archivos no trazados completamente.

Paquetes ya presentes: inspección de nombres en el directorio central de ZIP detectó 411 archivos históricos de 1.0.250, 7 de la actualización web y 402 en su ZIP incrustado. La búsqueda por rutas sensibles no encontró entradas candidatas. Esto verifica nombres, sin certificar que los contenidos estén libres de secretos ni que se trate de una instalación limpia actual.

## 14. Base de datos, capturas y paginación

### Hallazgos de integridad y rendimiento

| ID | Severidad | Evidencia y efecto | Corrección propuesta y esfuerzo | Riesgo, ventana y pruebas |
|---|---|---|---|---|
| BD-01 | Crítico | `tools/preparar-produccion.py:86–93` exige `Instalar.php`, `install/SGCE.sql` e `install/20261130-indice-historial-conducta.php`. Los tres están eliminados en el árbol. El ZIP interno 1.0.253 contiene solo el migrador CLI y cero SQL. No puede producirse hoy una instalación nueva por el flujo versionado. | Restituir un instalador limpio en la copia de lanzamiento y reemplazar los obligatorios del empaquetador por la lista permitida del paquete limpio. Generar `install.sql` verificado, semillas idempotentes y administrador inicial de un solo uso. Alto. | Ventana solo para migrar un entorno en uso. Probar instalación vacía, primera sesión, permisos, cierre del instalador y validación del manifiesto. |
| BD-02 | Alto | `includes/SGCE_Mantenimiento.php:6–13` hace `INSERT IGNORE` del archivo de bitácora y después un `DELETE` por fecha recalculada, sin transacción ni cotejo de la copia. Una colisión de ID o una fila que cruza el corte entre sentencias permite borrar del origen un evento que no quedó copiado. El cron diario llama esta ruta en `includes/SGCE_Mantenimiento.php:188`. | Usar límite fijo, ordenar y bloquear por PK en lotes dentro de una transacción. Borrar solo por JOIN contra el registro archivado cotejado columna por columna con igualdad segura para nulos; conservar y alertar ante colisiones. Medio. | Ventana para probar el cron y supervisar impacto en locks. Probar copia preexistente idéntica, colisión distinta, error intermedio y persistencia de conteos. |
| BD-03 | Alto | `includes/SGCE_Mantenimiento.php:74,89–102` mueve asistencias de ciclos con `Activo=0`. `includes/SGCE_Academico.php:31–36` y `services/admin/ConfiguracionAdminService.php:238–249` permiten reactivar el ciclo. `repositories/AsistenciaRepository.php:50–61` y `services/AsistenciaService.php:82–103` consultan y escriben solo `Asistencias` durante la captura. Un registro archivado no se propone al reactivar y una recaptura puede eclipsarlo en lectura consolidada, que excluye la copia archivada por clave natural (`includes/SGCE_Mantenimiento.php:21–26`). | Definir una fuente de edición única para ciclo reactivado. Rehidratar en transacción con conciliación previa e impedir el ciclo activo mientras existan conflictos, o usar una edición que reconcilie activa/archivo bajo el mismo lock. Alto. | Requiere cuidado y ventana de cambio de política/conciliación. Probar archivo de ciclo, reactivación, edición de una falta previa y nuevo archivado. |
| BD-04 | Alto | Calificaciones y asistencia comprueban docente antes de transacción (`modules/Calificar.php:14`, `modules/Asistencia.php:51`). El `FOR UPDATE` posterior contiene ID/ciclo/grupo/activo o ID/ciclo/activo, omite `MaestroId` (`services/CalificacionService.php:33–35`, `services/AsistenciaService.php:77–80`). Una reasignación entre ambas fases puede admitir una actualización obsoleta. El flujo Excel sí revalida `MaestroId` (`includes/SGCE_CapturaExcel.php:70–78`). | Pasar el contexto autorizado y validar dentro del lock `WHERE Id = ? AND CicloId = ? AND GrupoId = ? AND MaestroId = ? AND Activo = 1 FOR UPDATE` para docente; mantener una política explícita para administrador y comprobar que ciclo, periodo y grupo siguen válidos. Medio. | Desplegar con pruebas de cambio de titular, administrador y archivo; capturas fallidas deben conservar el borrador de pantalla. |
| BD-05 | Alto | `services/AsistenciaService.php:19–25,69–75` rechaza faltantes pero convierte un estado enviado que no reconoce a `A` presente; el flujo Excel rechaza estados inválidos (`includes/SGCE_CapturaExcel.php:109–114`). Además `services/AsistenciaService.php:105–106` y `services/CalificacionService.php:92–93` ejecutan borrados de duplicados durante el guardado normal, incluso si el duplicado pertenece a otro alumno de la misma fecha o periodo. | Hacer estricta la validación de estado entrante; separar la normalización de lectura antigua del rechazo de escritura. Quitar la conciliación automática cuando el preflight certifique los UNIQUE; si faltan, informar y conservar registros. Medio. | El cambio de validación se prueba con estados configurados y clientes antiguos. La conciliación, si se autoriza, requiere ventana y exportar las filas en disputa. |
| BD-06 | Alto | Guardado del navegador sigue el patrón último guardado gana. `modules/{Asistencia.php:55–70,Calificar.php:30–39}` pasa la captura del grupo sin versión de lectura; los servicios escriben lotes sobre filas actuales. Reenviar una pestaña obsoleta puede sobreescribir cambios recientes, incluso después de importar un Excel válido. Excel valida firma y padrón al confirmar (`includes/SGCE_CapturaExcel.php:62–79`). | Adoptar control optimista en ambas UIs con versión o hash de padrón/valores iniciales, comparado dentro del lock, y guardar solo los cambios devueltos por el usuario. Preservar errores y valores recuperables sin descartar el borrador. Medio/alto. | Probar dos pestañas y Excel/navegador con cambios sobre el mismo y sobre distintos alumnos. Capturar 60 filas y verificar recuperación tras expiración sin exponer datos escolares en almacenamiento persistente del navegador. |
| BD-07 | Alto | `reports/RespaldoBD.php:34,45–90` recorre selección de cada tabla sin snapshot común y no comprueba el resultado de `fwrite`. Puede firmar una exportación incompleta o combinar tablas de instantes diferentes. `includes/SGCE_Archivos.php:273–293` ya dispone de escritura comprobada y snapshot; `reports/ExportarDatosBD.php:61,134–140` sí los usa. | Reutilizar `SgceCrearRespaldoSql` o sus helpers, limitar el ámbito al esquema autorizado y centralizar snapshot, escritura, validación y limpieza en `finally`. Medio. | Probar escrituras concurrentes y falta de espacio en la copia. Restaurar a BD vacía y comparar PK/FK/conteos/adjuntos con manifiesto. |
| BD-08 | Alto | `modules/admin/AdminAcciones.php:231–244` decide identidad por nombre y grupo. Esquema histórico `HEAD:install/SGCE.sql:197–198` hace único `(NombreCompleto,GrupoId)`, y `services/importacion/ImportarAlumnosService.php:64–68` usa ese par para buscar. Dos homónimos legítimos no se pueden representar mediante esa alta; una coincidencia equivocada puede vincular el expediente. | Identidad por matrícula estable. Mostrar una opción de vinculación explícita cuando no haya matrícula. La unicidad por nombre se retira solo tras validar rutas y autorización de DDL. Medio/alto. | Requiere cuidado. Simular altas/importación de homónimos, matrícula duplicada, ñ/acentos, baja, transferencia y reactivación. Mantener exportes y vínculos existentes sin auto-fusión. |
| BD-09 | Medio | `includes/SGCE_PublicConsultas.php:357–362` limita conducta a 100 filas y reporta `count($Detalle)` como total. Falla cuando el rango tiene más de 100 registros. La asistencia pública `:269–291` sí hace agregación independiente, pero el detalle está truncado y carece de enlace a páginas siguientes. | Consulta de agregados separada y detalle por cursor con PK de desempate; conservar criterios de visibilidad y minimizar columnas. Medio. | Probar 0, 100 y 101 registros, empates de fecha, resultado de resumen y permisos de tutor. |
| BD-10 | Medio | `services/ReporteService.php:25–48` fija umbral de riesgo en 7 en todas las escalas, filtra calificaciones por oferta activa y no aplica ese filtro al padrón ni a faltas. `includes/SGCE_Configuracion.php:139–149` admite 0–100 con aprobatoria configurable. Riesgo de cifras y etiquetas incoherentes en Inicio con varias ofertas o escalas distintas. | Decidir si riesgo y aprobatoria son umbrales distintos. Leer umbral configurado y filtrar todas las ramas por oferta cuando así se titule el panel. Añadir PK al desempate en `:49`. Medio. | Verificar ofertas paralelas, escala 0–100, escala 5–10, notas con decimales y empate al final de top 10. |
| BD-11 | Medio, estimado | `modules/Calificar.php:23–27` llama el calendario por cada periodo. `includes/SGCE_CalificacionesCalendario.php:41–47,83–84` ejecuta una consulta y decodifica JSON por llamada, sin memoización. El bloque hace 1+P lecturas de calendario, además de consultas del resto del flujo. `includes/SGCE_CapturaExcel.php:70–75` vuelve a exigir el calendario y el servicio repite la comprobación al guardar. | Leer configuración una vez para toda la vista y extraer cálculo puro por periodo. Conservar lectura bloqueante en el guardado único para evitar cachear una regla modificada. Bajo/medio. | Probar calendario activo/inactivo, cambio de fechas a media captura, 3 y 12 periodos; instrumentar número de consultas. |
| BD-12 | Medio, estimado | Actividad `services/admin/ActividadAdminService.php:128–153` envía solo una página, pero antes calcula `DISTINCT`, totales y `ROW_NUMBER()` de todos los docentes elegibles; `:142` exporta todo. `repositories/ReportesCatalogosRepository.php:38,61` aplica `CONCAT_WS… LIKE` de contenido sobre datos unidos; la paginación SQL limita filas devueltas, pero la búsqueda puede leer muchos candidatos. | Medir primero. Separar selección de IDs de la agregación cuando se ordene por campos base; índices para filtros selectivos probados. Con métricas calculadas, materializar resumen solo si medición lo justifica. Optimizar prefijo de matrícula/nombre como ruta adicional manteniendo búsqueda por contenido cuando se solicite. Medio/alto. | Comparar totales, filtros, orden y resultados con acentos y puntuación. Cualquier índice se aplica con ventana si no se certifica DDL en línea. |
| BD-13 | Medio, estimado | Exportaciones generales `reports/ExportarListado.php:23–55`, `reports/ExportarCalificaciones.php:35–50,68–78`, `includes/SGCE_PlaneacionesExport.php:55` y `reports/ExportarCargaAcademica.php:9–18` materializan colecciones y filas de salida. `reports/ExportarDatosBD.php:93–95` confirma PDO en búfer para el respaldo de datos. La bitácora ya usa generador/lotes de 500 (`reports/ExportarListado.php:66–77`). | Para salidas grandes reutilizar generadores sobre lotes por PK o consultas no almacenadas en búfer, resumen separado y límite de PDF/impresión; ofrecer XLSX/CSV completo con progreso. No paginar la interfaz de exportación como si fuera un listado. Medio/alto. | Comparar listas exportadas, totales y orden, comportamiento con 100k y contenido visible solo para el rol. Validar que ninguna consulta compita en la misma conexión cuando haya resultados sin búfer. |
| BD-14 | Medio | La bitácora activa se mueve a archivo (`includes/SGCE_Mantenimiento.php:4–14`) mientras la lista, conteo y exporte administrativos buscan únicamente en `BitacoraMovimientos` (`repositories/BitacoraRepository.php:64,82`, `repositories/ReportesCatalogosRepository.php:124`). La política de conservación de pantalla no queda expresada y rangos antiguos pueden devolver vacío con registros archivados. | Si la pantalla promete histórico, habilitar consulta separada o UNION explícito con deduplicación/cursor, preservando permisos y retención. Si el producto opta por solo eventos vigentes, indicar el periodo consultable y ofrecer recuperación administrativa controlada. Medio. | Probar borde de retención, mismo sello de tiempo, copia concurrente y exportación total. |

### Inventario de colecciones y paginación efectiva

| Pantalla, endpoint o salida | Estado comprobado en código | Acción |
|---|---|---|
| Panel administrativo Maestros, Grupos, Alumnos, Materias, Asignaciones, Expedientes | `modules/admin/AdminDatos.php:76–122` ejecuta conteos y pasa LIMIT/OFFSET a `services/{MaestroService.php:40,GrupoService.php:95}` y `repositories/{AlumnosRepository.php:53,MateriasRepository.php:55,AsignacionesRepository.php:66}`. El AJAX de cada tab reutiliza el flujo desde `api/admin/_partial.php:19–86`. | SQL real. Mantener desempate por ID, migrar contrato URL/estado gradualmente y medir joins por listado. Verificar catálogos completos anexados al HTML en `AdminDatos.php:70–74,88`. |
| Bitácora e historial de expediente (asistencias, conducta) | `modules/admin/AdminDatos.php:140–157`, `modules/HistorialAlumno.php:113–144`, `repositories/{BitacoraRepository.php:69–87,AsistenciaRepository.php:66–114,ConductaRepository.php:72–91}`. Cursor secuencial y OFFSET para saltos/recuperación; se conserva conteo exacto. | SQL real. Mantener cursor por fecha/id y filtros; medir COUNT a alto volumen. |
| Conducta administrativa, Avisos, Usuarios, Planeaciones administrativas | `modules/ConductaAdmin.php:99–112`, `repositories/ConductaRepository.php:111–138`; `services/admin/AvisosAdminService.php:109–126`, `services/admin/UsuariosAdminService.php:181–216`, `modules/PlaneacionesAdmin.php:201–249`. | SQL real. Conducta ya combina cursor y offset. Avisos, usuarios y planeaciones usan LIMIT/OFFSET. |
| Ciclos, periodos y calendario de evaluación | `modules/PeriodosAdmin.php:133,153–171` muestra tabla paginada por SQL y carga también catálogos/calendario completos por separado. | Acotar el calendario a ciclo/oferta en servidor y no duplicar listas precargadas si se vuelve costoso. Mantener formularios y enlaces directos. |
| Autocompletado de reportes, conducta, docentes, bitácora y asignaciones | `api/admin/opciones.php:38–74` página fija de 25 + 1 fila para señal de continuidad, offsets hasta la página 1000. Otros selectores locales aún toman `slice` de la colección ya emitida, `assets/js/admin/AdminSearchableSelects.js:248`. | SQL real para los siete catálogos enumerados en `:17–19`; paginación visual para selectores sin endpoint. Unificar solo los de cardinalidad alta y evitar total exacto en autocompletar. |
| Actividad y su exporte | `services/admin/ActividadAdminService.php:128–154`; página en SQL por ventana `ROW_NUMBER()`, exporte completo. | Devuelve página real. Agregación/orden global estimados costosos, medir antes de rediseñar. |
| Inicio administrativo | `modules/admin/AdminDatos.php:126–137` muestra totales y top 10, `services/ReporteService.php:31–50` agrega hasta un ciclo. | Resumen, sin interfaz de páginas. |
| Tomar asistencia y calificar | `repositories/AsistenciaRepository.php:38–47`, `repositories/CalificacionRepository.php:18–34` cargan todos los inscritos activos de un grupo/ciclo, orden por nombre/ID. Guardado con transacción y lotes de 250 en ambos servicios. | Conservar captura completa. Incorporar filtro visual por nombre y resúmenes sin desmontar el estado, tamaños táctiles, control optimista y recuperación. Prueba con 60 alumnos. |
| Portal docente, planeaciones docentes y avisos públicos/docentes | `modules/Maestro.php:18–64`, `modules/Planeaciones.php:149–170`, `public/{ConsultaPadre.php:18–19,ConsultaCalificaciones.php:16–17}`. Clases y planeaciones se materializan solo para el docente; avisos limitados a 3. | Medir clases y planeaciones con docentes de alta carga; usar paginación servidor o consolidación por materia si supera volumen tolerable. Avisos recientes son un resumen. |
| Historial de calificaciones, boleta pública y conducta familiar | `modules/HistorialAlumno.php:97–111`, `includes/SGCE_PublicConsultas.php:269–291,351–409`. Calificaciones se limitan semánticamente a un alumno/ciclo; asistencia limitada a detalle configurable; conducta fija máximo 100 con total derivado. | Conservar matriz escolar acotada; paginar detalle familiar si la consulta promete acceso completo, separando total y paginación. |
| Pantalla de reportes y migración académica | `reports/ReportesAdmin.php:13–44` trae ciclos/docentes/grupos/periodos al preparar formularios; sus autocompletados grandes citados arriba son remotos. `modules/MigracionAdmin.php:104` trae grupos por ciclo y `services/migracion/MigracionService.php:145–264` agrega diagnóstico. | Opciones pequeñas se pueden mantener; limitar por ciclo/oferta o AJAX según volumen. Diagnóstico carga totales y hallazgos, debe completar todas las verificaciones. |
| Exportes general de alumnos, docentes, grupos, materias, asignaciones, usuarios, bitácora | `reports/ExportarListado.php:21–81`. Los primeros seis materializan; bitácora usa cursor PK y 500 por lote con snapshot. | Extender generación por lotes a los grandes, manteniendo documento completo. |
| Exportes de calificaciones general/grupo/asignación/kardex; asistencia grupo/asignación/individual; avance docente; carga académica; planeaciones y ZIP | `reports/ExportarCalificaciones.php:34–174`, `reports/ExportarAsistencia.php:44–76`, `reports/ExportarAsistenciaIndividual.php:32–53`, `reports/Avance{Calificaciones,Asistencia}Docente.php:23–54`, `reports/ExportarCargaAcademica.php:6–22`, `includes/SGCE_PlaneacionesExport.php:18–55`, `ExportarPlaneaciones.php`, `DescargarPlaneacionesZip.php`. Colecciones materializadas o recorridas como cursor de PDO almacenado en búfer. | Priorizar general, rango amplio y ZIP. Las salidas acotadas a un alumno/grupo siguen el alcance del documento. |
| Boletas académicas, historial/kardex, conductas y consulta familiar exportada | `reports/{ExportarAlumno.php:31–68,ExportarBoletaPublica.php,ExportarHistorialAlumno.php:22–111,ExportarKardexAlumno.php:16–25,ExportarConductaAlumno.php,ExportarConsultaAsistencia.php:68–71}` construyen filas del alumno o devuelven tope declarado. `reports/ExportarConducta.php:22–43` obtiene lotes SQL de 100 y acumula la salida; `reports/ExportarActividad.php` exporta métricas/docentes. | Iterables y límites de impresión para conjuntos grandes. Conservar exporte íntegro cuando el alcance lo exige. |
| Copias SQL/ZIP y exporte de errores de importación | `reports/{RespaldoBD.php:45–90,ExportarDatosBD.php:75–140,RespaldoCompleto.php}`, `modules/ExportarErroresImportacion.php`. Operaciones de producción de archivo, no listados. | Flujo progresivo, snapshot, integridad, retención y límites. Verificar el archivo final y todo el volumen en staging. |

### Contrato y mediciones pendientes

Para listados interactivos, adoptar `page` entero mayor o igual a 1, `per_page` con valor predeterminado 25 y máximo 100 (máximo menor en tablas densas), `q` acotado y normalizado, filtros explícitos, `sort` en mapa de claves nominales, `dir` en `asc|desc`. Contestar `{data,total,page,per_page,pages,next_cursor,prev_cursor}`. Declarar si el servidor redirige/acota páginas fuera de rango o devuelve 400 para parámetros inválidos; mantener la misma semántica en HTML y JSON. En volumen alto y orden fijo usar cursor, vinculado al conjunto de filtros, con desempate por PK. En autocompletar usar `items` más `next_cursor` y omitir el total. Conservar filtros y orden en la URL y restaurar foco/estado tras volver o recargar. Los controles necesitan tamaño táctil y nombre accesible.

Para alumnos, docentes, grupos, materias y asignaciones/expedientes conservar la consulta existente con limitación MySQL y lista blanca de expresión de orden por módulo. Un ejemplo para bitácora es `WHERE FechaRegistro >= ? AND FechaRegistro < ? AND (FechaRegistro < ? OR (FechaRegistro = ? AND Id < ?)) ORDER BY FechaRegistro DESC, Id DESC LIMIT ?`. Usar el límite exclusivo hasta la medianoche siguiente, con zona horaria coherente. En la primera página se omite el filtro de cursor. El índice histórico `(FechaRegistro,Id)` ya cubre ese orden (`HEAD:install/SGCE.sql:645`); para filtros por usuario/acción comprobar los índices existentes antes de crear otro.

La copia aislada 1.0.253 no estuvo disponible. El sandbox rechazó el socket de prueba y la inicialización desechable en /tmp se interrumpió antes de ejecutar consultas de auditoría o aplicación. No se generaron datos sintéticos ni se estableció conexión a una base existente. No se midieron planes MySQL, cardinalidades, filas examinadas, tiempos ni consultas por petición. MySQL instalado `8.4.13` se verificó por el binario, sin conectarse. Las cifras 1.000/10.000/100.000 se deben medir con la copia anonimizada y datos sintéticos en esa copia. Para cada escala capturar filas enviadas, tiempo SQL p50/p95, memoria PHP, bytes sin compresión, bytes transferidos y tiempos HTTP con caché fría/caliente. Ejecutar `EXPLAIN FORMAT=JSON` para acceso/lista de índices y, en lectura aislada, `EXPLAIN ANALYZE` en motores que lo soporten para filas/tiempos reales. Los diez candidatos, sin orden de lentitud observado, son login por Username (`public/index.php:55`); top riesgo (`services/ReporteService.php:19`); conteo y página de alumnos (`repositories/AlumnosRepository.php:42,53`); búsqueda de asignaciones en selector (`repositories/ReportesCatalogosRepository.php:55–76`); calificaciones del grupo (`repositories/CalificacionRepository.php:19`); asistencias históricas (`repositories/AsistenciaRepository.php:66`); asistencia de grupo exportada (`reports/ExportarAsistencia.php:48`); CTE de actividad (`services/admin/ActividadAdminService.php:127`); bitácora (`repositories/BitacoraRepository.php:82`); reporte anual de calificaciones (`reports/ExportarCalificaciones.php:35`). Agregar recuento de sentencias en entorno desechable y verificar que el flujo de carga/refresco parcial no consulta módulos que no se muestran.

| Antes observado | Después estimado por estructura | Dependencia |
|---|---|---|
| Calendario de calificaciones consulta 1+P veces en GET | 1 lectura y 1 parseo de JSON por GET del calendario, con lectura bajo lock al guardar | Unificar helper sin compartir estado mutable entre peticiones |
| Exportes generales construyen dos colecciones completas | Memoria de filas acotada al lote; el generador PDF/XLSX y la salida también requieren su propia medición | Pruebas de equivalencia de filas, formatos y cierre de conexión |
| Captura de 60 alumnos consulta el padrón completo | Se conserva una consulta de padrón por flujo y DML por lote; se eliminan barridos de duplicados cuando constraints certificados | Preflight de unicidad y versión optimista |
| Archivo de bitácora opera sobre todo lo anterior a un corte móvil | Trabajo y locks acotados por lote e instantánea fija | Verificar rango/índice con volumen y recuperación de fallos |
| Actividad cuenta/agrega/ordena todos los docentes del rango | Menos cálculo global solo si se prueba selección previa o resumen materializado; bytes de página similares | EXPLAIN y pruebas con orden por métricas derivadas |

### Esquema, preflight y normalización

El DDL candidato `git show HEAD:install/SGCE.sql` tiene 680 líneas y 35 tablas, todas InnoDB, utf8mb4/utf8mb4_unicode_ci por creación directa o heredado en `BitacoraMovimientosArchivo LIKE`. El ZIP limpio 1.0.250 y `install/SGCE.sql.pre-fase3b.bak` tienen la misma huella SHA-256 `6fdd3d26d95baaa4d7853961b2a68862cd602b9507f39000216b39ce76d88f0c`. El DDL de HEAD `63a5408de8540e979b72c5e839d2d6b3f024206768c3517d2aad3cd102ab0d63` añade únicamente `idx_conducta_historial_incidente (AlumnoId,CicloId,FechaIncidente,Id)`. El actualizador 1.0.253 comprueba tablas InnoDB e índices de asistencia/conducta y solo modifica `ConfiguracionSistema.VersionSistema` (`install/actualizar-1.0.253.php:37–85` y `install/actualizador-web-1.0.253/esquema.php:12–64`). La definición desplegada y la presencia efectiva de los UNIQUE/FK siguen sin verificar.

- **SEGURO.** Conservar UNIQUE de inscripción `(AlumnoId,CicloId)`, calificaciones `(AlumnoId,AsignacionId,PeriodoId)` y asistencia `(CicloId,AsignacionId,AlumnoId,FechaDia)` donde estén verificados. `FechaDia` es generada e indexada y debe mantenerse. Hacer cotejo de datos previo a cualquier cambio.
- **REQUIERE CUIDADO.** `Alumnos.GrupoId` refleja el grupo actual mientras `AlumnoInscripciones.GrupoId` registra el grupo por ciclo. `modules/admin/AdminAcciones.php:275–278` escribe ambos y el alta histórica usa el primer campo. Mantener ambas columnas en 1.0.254; declarar `AlumnoInscripciones` fuente de verdad por ciclo, medir discrepancias y retirar lecturas redundantes en iteración posterior. `Grupos`, `AlumnoInscripciones`, `MateriasGrupo` y `Asignaciones` repiten claves de ciclo y parte del contexto escolar; las FK individuales prueban existencia, pero no prueban que el conjunto corresponda al mismo grupo/ciclo/oferta. Revisar coherencia antes de considerar FK compuestas o constraints.
- **REQUIERE CUIDADO.** Considerar `CREATE INDEX idx_conducta_ciclo_incidente_id ON ConductaRegistros (CicloId, FechaIncidente, Id)` para la ventana administrativa si EXPLAIN demuestra que abarata el filtro/cursor general. Confirmar que el índice de historial por alumno existe. Para ausencia de un índice recién certificado, aplicar idempotencia por columnas en `information_schema.statistics`, no por nombre solamente. Evitar sugerir un índice nuevo para bitácora fecha/id y consultas de asistencia por ciclo/asignación/fecha o ciclo/alumno/fecha si el esquema real contiene los ya declarados (`HEAD:install/SGCE.sql:375–378,645`). El candidato `idx_bitacora_fecha` puede solaparse con `idx_bitacora_fecha_id`; no retirar sin revisar EXPLAIN y cargas.
- **NO RECOMENDADO PARA ESTA VERSIÓN.** Separar snapshots del kárdex y nombres históricos de materia de sus registros actuales, reconvertir calendarios JSON y datos de configuración a tablas nuevas, particionar asistencia/bitácora o comprimir tablas sin ganancia medida. Los snapshots preservan la evidencia de un ciclo anterior. JSON de ventanas sí origina locks y costes revisables, pero puede reducirse la repetición sin cambio de esquema.
- El DDL candidato bloquea con RESTRICT el borrado de alumnos con inscripción/calificación/asistencia y de grupos o ciclos referenciados. Varios metadatos de configuración/actividad usan CASCADE o SET NULL. Los archivos de asistencia no declaran FK; no asumir que restaurar devuelve consistencia. Comparar activos e históricos por clave natural y contenido después de restaurar.

Preflight ilustrativo de solo lectura para ejecutar en la copia verificada. Devolver claves y conteos a un reporte privado, no eliminar filas automáticamente.

```sql
SELECT AlumnoId, AsignacionId, PeriodoId, COUNT(*) AS N
FROM Calificaciones GROUP BY AlumnoId, AsignacionId, PeriodoId HAVING N > 1;

SELECT CicloId, AsignacionId, AlumnoId, FechaDia, COUNT(*) AS N
FROM Asistencias GROUP BY CicloId, AsignacionId, AlumnoId, FechaDia HAVING N > 1;

SELECT Asi.Id
FROM Asistencias Asi LEFT JOIN Asignaciones A
  ON A.Id = Asi.AsignacionId AND A.CicloId = Asi.CicloId
LEFT JOIN Alumnos Al ON Al.Id = Asi.AlumnoId
WHERE A.Id IS NULL OR Al.Id IS NULL LIMIT 100;

SELECT AI.Id
FROM AlumnoInscripciones AI LEFT JOIN Grupos G
  ON G.Id = AI.GrupoId AND G.CicloId = AI.CicloId AND G.OfertaId = AI.OfertaId
  AND G.ProgramaId = AI.ProgramaId AND G.EtapaId = AI.EtapaId
WHERE G.Id IS NULL LIMIT 100;

SELECT C.Id
FROM Calificaciones C JOIN Asignaciones A ON A.Id = C.AsignacionId
JOIN Grupos G ON G.Id = A.GrupoId
JOIN PeriodosEvaluacion P ON P.Id = C.PeriodoId
LEFT JOIN AlumnoInscripciones AI
  ON AI.AlumnoId = C.AlumnoId AND AI.CicloId = A.CicloId AND AI.GrupoId = A.GrupoId
WHERE P.CicloId <> A.CicloId OR P.OfertaId <> G.OfertaId OR AI.Id IS NULL
LIMIT 100;

SELECT V.Id AS VivoId, H.Id AS ArchivoId
FROM Asistencias V JOIN AsistenciasArchivo H
  ON H.CicloId = V.CicloId AND H.AsignacionId = V.AsignacionId
  AND H.AlumnoId = V.AlumnoId AND H.FechaDia = V.FechaDia
WHERE NOT (H.Estado <=> V.Estado) OR NOT (H.Fecha <=> V.Fecha)
LIMIT 100;
```

Para borrar alumno/grupo/ciclo, probar baja lógica primero y confirmar que capturas quedan accesibles con el contexto histórico permitido. Para aplicar un UNIQUE ausente, detectar duplicados, detenerse, recordar decisión de conciliación y validar conteos antes y después del DDL. Para tamaños, usar `information_schema.TABLES`, tablas de consultas del motor y RSS del proceso. `innodb_buffer_pool_size` se decide con RAM disponible, conjunto activo y cohabitación PHP. Activar temporalmente `slow_query_log` en staging y calibrar `long_query_time` con objetivo de servicio, disco y datos sensibles. Tomar crecimiento de bitácora/asistencias/tokens antes de elegir retención. Comprimir los dumps externos con `gzip`, verificar con `gzip -t` y restaurar en copia; medir tamaño/tiempo antes de prometer ahorro.

### Referencia de la versión y migración

- Código de referencia verificable. El ZIP exterior `SGCE_1.0.253_ACTUALIZACION_WEB.zip` contiene siete archivos. `install/actualizador-web-1.0.253/paquete.php` encapsula ZIP interno después de `__halt_compiler()`; ambos CRC pasaron. `VERSION.txt` interna = 1.0.253. Se compararon 402 archivos internos con el árbol local: 370 idénticos, 32 distintos incluido `CHECKSUMS.sha256`, 0 ausentes. Entre los 401 archivos de carga del manifiesto son 31 distintos. SHA-256 ZIP exterior `45e36798cd6c24f9fdbb425d45777680e291707ad6a97ca2fb0ba68953eb4039`.
- Cambios frente a esa referencia, por comparación de contenido. `api/admin/opciones.php`; `assets/css/sgce-release.css`; `assets/js/{Asistencia.js,admin/AdminSearchableSelects.js,admin/AdminTableLayout.js,shared/confirm-modal.js}`; `includes/{SGCE_Configuracion.php,SGCE_Xlsx.php,importacion/SGCE_ImportacionXlsx.php}`; `modules/{Asistencia,Calificar,Maestro,Planeaciones}.php`; `reports/{ExportarCargaAcademica,ReportesAdmin}.php`; `repositories/{AlumnosRepository,AsistenciaRepository,CalificacionRepository,ReportesCatalogosRepository}.php`; `services/{CalificacionService,admin/ActividadAdminService}.php`; `views/admin/{expedientes.php,inicio.php,partials/expedientes_pager.php}`; `views/asistencia/{PaseLista.php,partials/Header.php,partials/Resumen.php}`; `views/calificaciones/{CalificarGrupo.php,partials/Header.php,partials/Resumen.php}`; `views/cuenta/MiCuenta.php`. Entre archivos propios adicionales del árbol actual a evaluar para el paquete están `includes/SGCE_CapturaExcel.php`, `views/shared/CapturaExcel.php` y `assets/css/captura-excel.css`. `git show HEAD:VERSION.txt` declara 1.0.250 y no hay tags, por lo que HEAD sirve de historia documentada, no como sustituto del ZIP 1.0.253.
- Esquema de referencia sin certificar. El script de actualización es evidencia de prerrequisitos, no reconstruye campos e índices completos, ni los cambios locales de la instancia. Solicitar copia local anonimizada de 1.0.253 con el DDL `SHOW CREATE TABLE`/volúmenes o dump de esquema y datos representativos. Comparar por tabla/campos/tipo/default, collation, índices, FK, datos de control, versión y motores. Para datos privados no mostrar filas sensibles.
- La instalación limpia parte de ese DDL validado, incluye roles `admin`, `administrativo`, `maestro` según su representación real en Usuarios, configuración base, catálogos estrictamente requeridos y usuario inicial generado en despliegue con cambio de contraseña requerido. Se excluyen respaldos, fotos/importes reales, configuración local, credenciales, cron logs, archivos subidos, dependencias de desarrollo y recursos de diagnóstico. Validar PHP CLI y web, extensiones, MySQL/MariaDB certificado, permisos separados del usuario de migración, ubicación de storage/config y primer acceso. Nunca incluir datos reales de alumnos en el paquete.
- La migración 1.0.253→1.0.254 debe aplicar solo DDL aditivo que demuestre necesidad. Mantener el orden respaldo/ventana/preflight/bloqueo/verificar esquema/DDL/checksums/versión/verificaciones. Cada paso confirma estado exacto y permite repetir antes de pasar al siguiente. El rollback preferente vuelve a los archivos y configuración compatibles y conserva índices aditivos inocuos, con reversión específica solo para cambios de la entrega aprobados. Tiempo de creación y bloqueo de índices no estimable sin tamaño y motor reales; ensayar la operación exacta y registrar tiempo, locks y plan de reversión. Pruebas documentadas con dos pasadas, reversión y cotejo de conteos y procesos.
- Respaldar a través de una cuenta de operación con fichero de credenciales de permisos cerrados, solo en entorno expresamente autorizado: `set -o pipefail` y luego `mysqldump --defaults-extra-file=/ruta/credenciales.cnf --single-transaction --quick --no-tablespaces --routines --triggers --events BASE_SGCE | gzip -c > respaldo-sgce.sql.gz`. Comprobar `gzip -t respaldo-sgce.sql.gz` y SHA-256; ensayar restauración/rollback en copia. DDL concurrente puede invalidar la consistencia del dump; programar ventana si se modifica esquema. Respaldar por separado archivos de planeaciones, configuración y clave de firma según política del usuario.

### Cobertura y temporales de base de datos

La búsqueda exhaustiva de candidatos SQL fue tokenizada sobre los 262 archivos PHP detectados (260 PHP propios sin archivo local y sin contenedor binario, 1 config local examinada únicamente por tokenización y sin mostrar su contenido, 1 contenedor PHP/ZIP examinado por integridad y estructura). Contiene 84 archivos y 1.038 líneas únicas candidatas. La revisión semántica se concentró en los sitios con evidencia de esta sección. Métricas reales, revisión semántica de todos los 1.038 sitios, cobertura de todas las funciones y comportamiento tras migración se consignan como NO REVISADOS cuando no existe prueba. No hubo conexión al servidor local en uso, a producción ni a una copia de datos.

Temporales de este frente: `/tmp/sgce-audit-datos.md`, `/tmp/sgce-audit-sql-inventory.php`, `/tmp/sgce-audit-sql-inventory.json`, `/tmp/sgce-audit-sql-inventory.md`, `/tmp/sgce-audit-esquema.md`, `/tmp/sgce-audit-socket-w2rq1k8z/` y `/tmp/sgce-audit-mysql-807csxuz/` (inicialización aislada interrumpida, sin consultas SGCE).

### Inventario completo del DDL candidato de referencia

Fuente reproducible `git show HEAD:install/SGCE.sql`. El inventario indica nombres y tipos declarados, claves, índices y reglas de referencia. El DDL desplegado en 1.0.253 necesita cotejo con el dump.

- **ConfiguracionSistema** · línea 1.
  - Columnas: `Clave VARCHAR(80) NOT NULL PRIMARY KEY`, `Valor TEXT NULL`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `INDEX idx_config_fecha (FechaActualizacion)`.
- **Usuarios** · línea 8.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `Username VARCHAR(80) NOT NULL`, `Password VARCHAR(255) NOT NULL`, `NombreCompleto VARCHAR(140) NOT NULL`, `NombreBusqueda VARCHAR(180) NOT NULL DEFAULT ''`, `Rol ENUM('admin', 'administrativo', 'maestro') NOT NULL DEFAULT 'maestro'`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `Correo VARCHAR(190) DEFAULT NULL`, `CorreoPendiente VARCHAR(190) DEFAULT NULL`, `CorreoVerificadoEn DATETIME DEFAULT NULL`, `DebeCompletarCuenta TINYINT(1) NOT NULL DEFAULT 1`, `PasswordCambiadaEn DATETIME DEFAULT NULL`, `SessionToken CHAR(64) DEFAULT NULL`, `SessionTokenExpira DATETIME DEFAULT NULL`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_username (Username)`, `INDEX idx_usuarios_session_token (SessionToken)`, `INDEX idx_usuarios_session_expira (SessionTokenExpira)`, `INDEX idx_usuarios_rol_activo_nombre (Rol, Activo, NombreCompleto)`, `INDEX idx_usuarios_nombre (NombreCompleto)`, `INDEX idx_usuarios_nombre_busqueda (NombreBusqueda)`, `FULLTEXT KEY ft_usuarios_busqueda (NombreBusqueda, NombreCompleto)`, `INDEX idx_usuarios_activo (Activo)`, `INDEX idx_usuarios_correo (Correo)`, `INDEX idx_usuarios_cuenta_pendiente (DebeCompletarCuenta, Activo)`.
- **UsuariosSesionesActividad** · línea 37.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `UsuarioId INT UNSIGNED NOT NULL`, `ClaveSesion CHAR(64) NOT NULL`, `Inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `UltimaActividad DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `Fin DATETIME DEFAULT NULL`, `Estado ENUM('ACTIVA','CERRADA','EXPIRADA','REEMPLAZADA') NOT NULL DEFAULT 'ACTIVA'`, `UltimaRuta VARCHAR(120) NOT NULL DEFAULT ''`, `IpHash CHAR(64) DEFAULT NULL`, `UserAgentHash CHAR(64) DEFAULT NULL`.
  - Claves e índices: `UNIQUE KEY unico_sesion_actividad (ClaveSesion)`, `INDEX idx_sesiones_actividad_usuario_inicio (UsuarioId, Inicio)`, `INDEX idx_sesiones_actividad_estado_ultima (Estado, UltimaActividad)`, `INDEX idx_sesiones_actividad_ultima (UltimaActividad)`.
  - Referencias: `FOREIGN KEY (UsuarioId) REFERENCES Usuarios(Id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **UsuariosActividadDiaria** · línea 55.
  - Columnas: `Fecha DATE NOT NULL`, `UsuarioId INT UNSIGNED NOT NULL`, `PrimerAcceso DATETIME NOT NULL`, `UltimaActividad DATETIME NOT NULL`, `SegundosActivos INT UNSIGNED NOT NULL DEFAULT 0`, `IniciosSesion INT UNSIGNED NOT NULL DEFAULT 0`, `Pulsos INT UNSIGNED NOT NULL DEFAULT 0`.
  - Claves e índices: `PRIMARY KEY (Fecha, UsuarioId)`, `INDEX idx_actividad_diaria_usuario_fecha (UsuarioId, Fecha)`, `INDEX idx_actividad_diaria_fecha_ultima (Fecha, UltimaActividad)`.
  - Referencias: `FOREIGN KEY (UsuarioId) REFERENCES Usuarios(Id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **MetricasSistema** · línea 69.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `FechaRegistro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `UsuariosEnLinea INT UNSIGNED NOT NULL DEFAULT 0`, `UsuariosInactivos INT UNSIGNED NOT NULL DEFAULT 0`, `CpuPorcentaje DECIMAL(5,2) DEFAULT NULL`, `Carga1 DECIMAL(8,2) DEFAULT NULL`, `Carga5 DECIMAL(8,2) DEFAULT NULL`, `Carga15 DECIMAL(8,2) DEFAULT NULL`, `MemoriaTotalBytes BIGINT UNSIGNED DEFAULT NULL`, `MemoriaUsadaBytes BIGINT UNSIGNED DEFAULT NULL`, `DiscoTotalBytes BIGINT UNSIGNED DEFAULT NULL`, `DiscoUsadoBytes BIGINT UNSIGNED DEFAULT NULL`, `ConexionesDb INT UNSIGNED DEFAULT NULL`.
  - Claves e índices: `INDEX idx_metricas_fecha (FechaRegistro)`, `INDEX idx_metricas_usuarios_fecha (UsuariosEnLinea, FechaRegistro)`.
- **CiclosEscolares** · línea 87.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `Nombre VARCHAR(40) NOT NULL`, `FechaInicio DATE NOT NULL`, `FechaFin DATE NOT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `ActivoUnico TINYINT GENERATED ALWAYS AS (CASE WHEN Activo = 1 THEN 1 ELSE NULL END) STORED`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_ciclo_nombre (Nombre)`, `UNIQUE KEY unico_ciclo_activo (ActivoUnico)`, `INDEX idx_ciclos_activo_fecha (Activo, FechaInicio, FechaFin)`.
- **OfertasEducativas** · línea 100.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `Nombre VARCHAR(140) NOT NULL`, `NivelEducativo ENUM('PRIMARIA','SECUNDARIA','BACHILLERATO','UNIVERSIDAD','MAESTRIA','DOCTORADO','CURSO') NOT NULL DEFAULT 'SECUNDARIA'`, `TipoPeriodizacion ENUM('ANUAL','SEMESTRAL','CUATRIMESTRAL','TRIMESTRAL','MODULAR') NOT NULL DEFAULT 'ANUAL'`, `TotalEtapas INT UNSIGNED NOT NULL DEFAULT 3`, `EtiquetaEtapa VARCHAR(40) NOT NULL DEFAULT 'GRADO'`, `UsaProgramas TINYINT(1) NOT NULL DEFAULT 0`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_oferta_nombre (Nombre)`, `INDEX idx_oferta_activa (Activo, NivelEducativo, TipoPeriodizacion)`, `INDEX idx_oferta_nivel_periodizacion (NivelEducativo, TipoPeriodizacion, Activo)`.
- **ConfiguracionesAcademicas** · línea 116.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `OfertaId INT UNSIGNED NOT NULL`, `CantidadPeriodosEvaluacion INT UNSIGNED NOT NULL DEFAULT 3`, `NombreBasePeriodo VARCHAR(60) NOT NULL DEFAULT 'PARCIAL'`, `ModoPeriodos ENUM('AUTOMATICO','PERSONALIZADO') NOT NULL DEFAULT 'AUTOMATICO'`, `PeriodosPersonalizados TEXT DEFAULT NULL`, `UsaPlaneaciones TINYINT(1) NOT NULL DEFAULT 1`, `TipoPlaneacion ENUM('CICLO','PERIODO','UNIDAD','SEMANA') NOT NULL DEFAULT 'CICLO'`, `PlaneacionesCantidad INT UNSIGNED NOT NULL DEFAULT 1`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_config_academica_oferta (OfertaId)`, `INDEX idx_config_academica_activa (Activo, OfertaId)`.
  - Referencias: `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **ProgramasEducativos** · línea 134.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `OfertaId INT UNSIGNED NOT NULL`, `Nombre VARCHAR(160) NOT NULL`, `Clave VARCHAR(30) DEFAULT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_programa_oferta_nombre (OfertaId, Nombre)`, `INDEX idx_programas_activo_nombre (Activo, Nombre)`, `INDEX idx_programas_oferta_activo (OfertaId, Activo, Nombre)`.
  - Referencias: `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **EtapasAcademicas** · línea 148.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `OfertaId INT UNSIGNED NOT NULL`, `Nombre VARCHAR(40) NOT NULL`, `Orden INT UNSIGNED NOT NULL`, `EsTerminal TINYINT(1) NOT NULL DEFAULT 0`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_etapa_oferta_orden (OfertaId, Orden)`, `UNIQUE KEY unico_etapa_oferta_nombre (OfertaId, Nombre)`, `INDEX idx_etapas_oferta_activa_orden (OfertaId, Activo, Orden)`.
  - Referencias: `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **Grupos** · línea 163.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `ProgramaId INT UNSIGNED NOT NULL`, `EtapaId INT UNSIGNED NOT NULL`, `Grado VARCHAR(40) NOT NULL`, `Grupo VARCHAR(10) NOT NULL`, `Turno VARCHAR(40) NOT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_grupo_estructura (CicloId, OfertaId, ProgramaId, EtapaId, Grupo, Turno)`, `INDEX idx_grupos_busqueda_publica (CicloId, Grado, Grupo, Turno, Activo)`, `INDEX idx_grupos_orden (CicloId, Activo, Turno, Grado, Grupo, Id)`, `INDEX idx_grupos_ciclo (CicloId, Activo)`, `INDEX idx_grupos_estructura (CicloId, OfertaId, ProgramaId, EtapaId, Turno, Grupo, Activo)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (ProgramaId) REFERENCES ProgramasEducativos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (EtapaId) REFERENCES EtapasAcademicas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **Alumnos** · línea 186.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `NombreCompleto VARCHAR(160) NOT NULL`, `NombreBusqueda VARCHAR(200) NOT NULL DEFAULT ''`, `Matricula VARCHAR(40) DEFAULT NULL`, `AnioIngreso SMALLINT UNSIGNED DEFAULT NULL`, `GrupoId INT UNSIGNED DEFAULT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_alumno_grupo (NombreCompleto, GrupoId)`, `UNIQUE KEY unico_alumno_matricula (Matricula)`, `INDEX idx_alumnos_grupo_nombre_id (GrupoId, NombreCompleto, Id)`, `INDEX idx_alumnos_busqueda_publica (GrupoId, NombreCompleto, Activo)`, `INDEX idx_alumnos_nombre (NombreCompleto)`, `INDEX idx_alumnos_nombre_busqueda (NombreBusqueda)`, `FULLTEXT KEY ft_alumnos_busqueda (NombreBusqueda, NombreCompleto)`, `INDEX idx_alumnos_activo_grupo_nombre (Activo, GrupoId, NombreCompleto, Id)`, `INDEX idx_alumnos_activo (Activo)`.
  - Referencias: `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **AlumnoInscripciones** · línea 208.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `AlumnoId INT UNSIGNED NOT NULL`, `CicloId INT UNSIGNED NOT NULL`, `GrupoId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `ProgramaId INT UNSIGNED NOT NULL`, `EtapaId INT UNSIGNED NOT NULL`, `Estado ENUM('INSCRITO','PROMOVIDO','EGRESADO','BAJA') NOT NULL DEFAULT 'INSCRITO'`, `FechaInscripcion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_alumno_ciclo (AlumnoId, CicloId)`, `INDEX idx_inscripciones_ciclo_grupo_estado (CicloId, GrupoId, Estado, AlumnoId)`, `INDEX idx_inscripciones_alumno_ciclo (AlumnoId, CicloId)`, `INDEX idx_inscripciones_grupo_estado (GrupoId, Estado)`, `INDEX idx_inscripciones_estructura (CicloId, OfertaId, ProgramaId, EtapaId, Estado, GrupoId, AlumnoId)`.
  - Referencias: `FOREIGN KEY (AlumnoId) REFERENCES Alumnos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (ProgramaId) REFERENCES ProgramasEducativos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (EtapaId) REFERENCES EtapasAcademicas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **MateriasCatalogo** · línea 232.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `Nombre VARCHAR(140) NOT NULL`, `NombreBusqueda VARCHAR(180) NOT NULL DEFAULT ''`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_materia_nombre (Nombre)`, `INDEX idx_materias_activo_nombre (Activo, Nombre)`, `INDEX idx_materias_nombre_busqueda (NombreBusqueda)`, `FULLTEXT KEY ft_materias_catalogo_busqueda (NombreBusqueda, Nombre)`.
- **MateriasGrupo** · línea 245.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `ProgramaId INT UNSIGNED NOT NULL`, `EtapaId INT UNSIGNED NOT NULL`, `GrupoId INT UNSIGNED NOT NULL`, `MateriaId INT UNSIGNED NOT NULL`, `MateriaNombre VARCHAR(140) NOT NULL`, `MateriaBusqueda VARCHAR(180) NOT NULL DEFAULT ''`, `HorasSemana TINYINT UNSIGNED NOT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_materia_por_grupo (CicloId, GrupoId, MateriaId)`, `INDEX idx_materias_grupo_ciclo_grupo (CicloId, GrupoId, Activo, MateriaNombre)`, `INDEX idx_materias_grupo_estructura (CicloId, OfertaId, ProgramaId, EtapaId, GrupoId, Activo)`, `INDEX idx_materias_grupo_catalogo (MateriaId, Activo)`, `INDEX idx_materias_grupo_busqueda (CicloId, Activo, MateriaBusqueda, GrupoId)`, `FULLTEXT KEY ft_materiasgrupo_busqueda (MateriaBusqueda, MateriaNombre)`, `INDEX idx_materias_grupo_horas (CicloId, GrupoId, HorasSemana)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (ProgramaId) REFERENCES ProgramasEducativos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (EtapaId) REFERENCES EtapasAcademicas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (MateriaId) REFERENCES MateriasCatalogo(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
  - Validación: `CHECK (HorasSemana >= 1 AND HorasSemana <= 40)`.
- **Asignaciones** · línea 275.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `MaestroId INT UNSIGNED NOT NULL`, `GrupoId INT UNSIGNED NOT NULL`, `MateriaGrupoId INT UNSIGNED NOT NULL`, `MateriaId INT UNSIGNED NOT NULL`, `MateriaNombre VARCHAR(140) NOT NULL`, `MateriaBusqueda VARCHAR(180) NOT NULL DEFAULT ''`, `HorasSemana TINYINT UNSIGNED NOT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unica_asignacion_materia_grupo (MateriaGrupoId)`, `UNIQUE KEY unica_materia_grupo_ciclo (CicloId, GrupoId, MateriaId)`, `INDEX idx_asignaciones_maestro (CicloId, MaestroId, Activo)`, `INDEX idx_asignaciones_grupo (CicloId, GrupoId, Activo)`, `INDEX idx_asignaciones_grupo_id (GrupoId, Id, Activo)`, `INDEX idx_asignaciones_grupo_materia (CicloId, GrupoId, MateriaId, MaestroId)`, `INDEX idx_asignaciones_activo_maestro_grupo_materia (CicloId, Activo, MaestroId, GrupoId, MateriaNombre, Id)`, `INDEX idx_asignaciones_materia_busqueda (CicloId, Activo, MateriaBusqueda)`, `FULLTEXT KEY ft_asignaciones_busqueda (MateriaBusqueda, MateriaNombre)`, `INDEX idx_asignaciones_materia_id (MateriaId)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (MaestroId) REFERENCES Usuarios(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (MateriaGrupoId) REFERENCES MateriasGrupo(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (MateriaId) REFERENCES MateriasCatalogo(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
  - Validación: `CHECK (HorasSemana >= 1 AND HorasSemana <= 40)`.
- **PeriodosEvaluacion** · línea 306.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `Nombre VARCHAR(80) NOT NULL`, `Orden INT UNSIGNED NOT NULL DEFAULT 1`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_periodo_ciclo_oferta_nombre (CicloId, OfertaId, Nombre)`, `UNIQUE KEY unico_periodo_ciclo_oferta_orden (CicloId, OfertaId, Orden)`, `INDEX idx_periodos_ciclo_oferta_orden (CicloId, OfertaId, Activo, Orden)`, `INDEX idx_periodos_ciclo_orden (CicloId, Activo, Orden)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **Calificaciones** · línea 322.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `AlumnoId INT UNSIGNED NOT NULL`, `AsignacionId INT UNSIGNED NOT NULL`, `PeriodoId INT UNSIGNED NOT NULL`, `Calificacion DECIMAL(5,2) NOT NULL`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_alumno_asignacion_periodo (AlumnoId, AsignacionId, PeriodoId)`, `INDEX idx_calificaciones_asignacion (AsignacionId, AlumnoId)`, `INDEX idx_calificaciones_periodo_asignacion_alumno_valor (PeriodoId, AsignacionId, AlumnoId, Calificacion)`, `INDEX idx_calificaciones_alumno_periodo (AlumnoId, PeriodoId, AsignacionId)`.
  - Referencias: `FOREIGN KEY (AlumnoId) REFERENCES Alumnos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (AsignacionId) REFERENCES Asignaciones(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (PeriodoId) REFERENCES PeriodosEvaluacion(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
  - Validación: `CHECK (Calificacion >= 0 AND Calificacion <= 100)`.
- **CumplimientoCalificaciones** · línea 339.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `PeriodoId INT UNSIGNED NOT NULL`, `AsignacionId INT UNSIGNED NOT NULL`, `MaestroId INT UNSIGNED NOT NULL`, `TotalEsperados INT UNSIGNED NOT NULL DEFAULT 0`, `TotalCapturados INT UNSIGNED NOT NULL DEFAULT 0`, `PrimeraCompletadaEn DATETIME DEFAULT NULL`, `UltimaEvaluacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `Estado ENUM('PENDIENTE','COMPLETA') NOT NULL DEFAULT 'PENDIENTE'`, `Estimado TINYINT(1) NOT NULL DEFAULT 0`.
  - Claves e índices: `UNIQUE KEY unico_cumplimiento_calificacion (AsignacionId, PeriodoId)`, `INDEX idx_cumplimiento_cal_maestro_periodo (MaestroId, PeriodoId, Estado)`, `INDEX idx_cumplimiento_cal_ciclo_oferta (CicloId, OfertaId, PeriodoId, Estado)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (PeriodoId) REFERENCES PeriodosEvaluacion(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (AsignacionId) REFERENCES Asignaciones(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (MaestroId) REFERENCES Usuarios(Id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **Asistencias** · línea 362.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `AsignacionId INT UNSIGNED NOT NULL`, `AlumnoId INT UNSIGNED NOT NULL`, `Fecha DATETIME NOT NULL`, `FechaDia DATE GENERATED ALWAYS AS (DATE(Fecha)) STORED`, `Estado ENUM('A', 'F', 'R', 'J') NOT NULL`, `FechaRegistro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_pase_lista (CicloId, AsignacionId, AlumnoId, FechaDia)`, `INDEX idx_asistencias_asignacion_fecha_alumno (CicloId, AsignacionId, FechaDia, AlumnoId)`, `INDEX idx_asistencias_alumno_fecha_asignacion (CicloId, AlumnoId, FechaDia, AsignacionId)`, `INDEX idx_asistencias_fecha_estado (CicloId, FechaDia, Estado)`, `INDEX idx_asistencias_rango_reporte (CicloId, FechaDia, AsignacionId, Estado, AlumnoId)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (AsignacionId) REFERENCES Asignaciones(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (AlumnoId) REFERENCES Alumnos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`.
- **AsistenciasArchivo** · línea 381.
  - Columnas: `Id BIGINT UNSIGNED NOT NULL PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `AsignacionId INT UNSIGNED NOT NULL`, `AlumnoId INT UNSIGNED NOT NULL`, `Fecha DATETIME NOT NULL`, `FechaDia DATE GENERATED ALWAYS AS (DATE(Fecha)) STORED`, `Estado ENUM('A', 'F', 'R', 'J') NOT NULL`, `FechaRegistro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_pase_lista_archivo (CicloId, AsignacionId, AlumnoId, FechaDia)`, `INDEX idx_asistencias_archivo_asignacion_fecha_alumno (CicloId, AsignacionId, FechaDia, AlumnoId)`, `INDEX idx_asistencias_archivo_alumno_fecha_asignacion (CicloId, AlumnoId, FechaDia, AsignacionId)`, `INDEX idx_asistencias_archivo_fecha_estado (CicloId, FechaDia, Estado)`, `INDEX idx_asistencias_archivo_rango_reporte (CicloId, FechaDia, AsignacionId, Estado, AlumnoId)`.
- **ConductaRegistros** · línea 397.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `AlumnoId INT UNSIGNED NOT NULL`, `GrupoId INT UNSIGNED NOT NULL`, `AsignacionId INT UNSIGNED DEFAULT NULL`, `ReportaUsuarioId INT UNSIGNED DEFAULT NULL`, `RevisaUsuarioId INT UNSIGNED DEFAULT NULL`, `FechaIncidente DATETIME NOT NULL`, `FechaDia DATE GENERATED ALWAYS AS (DATE(FechaIncidente)) STORED`, `Origen ENUM('PASE_LISTA','DOCENTE','PREFECTURA','ADMINISTRATIVO','EXPEDIENTE') NOT NULL DEFAULT 'DOCENTE'`, `Tipo ENUM('OBSERVACION','REPORTE','REPORTE_GRAVE','RECONOCIMIENTO','SEGUIMIENTO') NOT NULL DEFAULT 'REPORTE'`, `Categoria VARCHAR(80) DEFAULT NULL`, `Severidad ENUM('LEVE','MEDIA','GRAVE') NOT NULL DEFAULT 'LEVE'`, `MotivoCorto VARCHAR(180) NOT NULL`, `Detalle TEXT DEFAULT NULL`, `AccionTomada TEXT DEFAULT NULL`, `Estado ENUM('PENDIENTE','VALIDADO','EN_SEGUIMIENTO','CERRADO','CANCELADO') NOT NULL DEFAULT 'PENDIENTE'`, `VisiblePadre TINYINT(1) NOT NULL DEFAULT 0`, `PaseListaKey VARCHAR(160) DEFAULT NULL`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_conducta_pase_lista (PaseListaKey)`, `INDEX idx_conducta_alumno_ciclo_fecha (AlumnoId, CicloId, FechaDia)`, `INDEX idx_conducta_historial_incidente (AlumnoId, CicloId, FechaIncidente, Id)`, `INDEX idx_conducta_grupo_fecha (CicloId, GrupoId, FechaDia)`, `INDEX idx_conducta_asignacion_fecha (CicloId, AsignacionId, FechaDia)`, `INDEX idx_conducta_estado_severidad (CicloId, Estado, Severidad, FechaDia)`, `INDEX idx_conducta_reporta (ReportaUsuarioId, CicloId, FechaDia)`, `INDEX idx_conducta_padres (CicloId, AlumnoId, VisiblePadre, Estado, FechaDia)`, `INDEX idx_conducta_tipo_fecha (CicloId, Tipo, FechaDia)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (AlumnoId) REFERENCES Alumnos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (AsignacionId) REFERENCES Asignaciones(Id) ON DELETE SET NULL ON UPDATE CASCADE`, `FOREIGN KEY (ReportaUsuarioId) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`, `FOREIGN KEY (RevisaUsuarioId) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **AsignacionDocenteHistorial** · línea 436.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `AsignacionId INT UNSIGNED NOT NULL`, `MaestroId INT UNSIGNED NOT NULL`, `FechaInicio DATETIME NULL`, `FechaFin DATETIME NULL`, `TipoMovimiento ENUM('TITULAR','INTERINATO','RELEVO') NOT NULL DEFAULT 'TITULAR'`, `Motivo VARCHAR(255) DEFAULT NULL`, `RegistradoPor INT UNSIGNED DEFAULT NULL`, `FechaRegistro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `INDEX idx_hist_asignacion_fechas (AsignacionId, FechaInicio, FechaFin)`, `INDEX idx_hist_maestro (MaestroId, FechaInicio, FechaFin)`, `INDEX idx_hist_activo (AsignacionId, FechaFin)`.
  - Referencias: `FOREIGN KEY (AsignacionId) REFERENCES Asignaciones(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (MaestroId) REFERENCES Usuarios(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (RegistradoPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **KardexAlumno** · línea 454.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `AlumnoId INT UNSIGNED NOT NULL`, `CicloId INT UNSIGNED NOT NULL`, `GrupoId INT UNSIGNED NOT NULL`, `CicloNombreSnapshot VARCHAR(40) NOT NULL`, `GradoSnapshot VARCHAR(40) NOT NULL`, `GrupoSnapshot VARCHAR(10) NOT NULL`, `TurnoSnapshot VARCHAR(40) NOT NULL`, `OfertaNombreSnapshot VARCHAR(140) DEFAULT NULL`, `ProgramaNombreSnapshot VARCHAR(160) DEFAULT NULL`, `EtapaNombreSnapshot VARCHAR(40) DEFAULT NULL`, `EstadoFinal ENUM('INSCRITO','PROMOVIDO','EGRESADO','BAJA') NOT NULL DEFAULT 'INSCRITO'`, `PromedioFinal DECIMAL(5,2) DEFAULT NULL`, `GeneradoPor INT UNSIGNED DEFAULT NULL`, `FechaGeneracion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_kardex_alumno_ciclo (AlumnoId, CicloId)`, `INDEX idx_kardex_alumno_ciclo (AlumnoId, CicloId)`, `INDEX idx_kardex_ciclo_grupo (CicloId, GrupoId)`, `INDEX idx_kardex_ciclo_alumno_estado (CicloId, AlumnoId, EstadoFinal)`.
  - Referencias: `FOREIGN KEY (AlumnoId) REFERENCES Alumnos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GrupoId) REFERENCES Grupos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (GeneradoPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **KardexDetalle** · línea 480.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `KardexId BIGINT UNSIGNED NOT NULL`, `MateriaNombreSnapshot VARCHAR(140) NOT NULL`, `MaestroNombreSnapshot VARCHAR(140) DEFAULT NULL`, `CalificacionesJson TEXT NOT NULL`, `Promedio DECIMAL(5,2) DEFAULT NULL`, `Orden INT UNSIGNED NOT NULL DEFAULT 1`.
  - Claves e índices: `INDEX idx_kardex_detalle_kardex_orden (KardexId, Orden)`.
  - Referencias: `FOREIGN KEY (KardexId) REFERENCES KardexAlumno(Id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **MigracionesCiclo** · línea 492.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `TipoMigracion ENUM('GRUPO','CICLO') NOT NULL DEFAULT 'CICLO'`, `CicloOrigenId INT UNSIGNED NOT NULL`, `CicloDestinoId INT UNSIGNED NOT NULL`, `GrupoOrigenId INT UNSIGNED NOT NULL DEFAULT 0`, `UsuarioId INT UNSIGNED DEFAULT NULL`, `Estado ENUM('EN_PROCESO','COMPLETADA','ERROR','SIMULADA') NOT NULL DEFAULT 'EN_PROCESO'`, `Confirmacion VARCHAR(140) DEFAULT NULL`, `RespaldoRuta VARCHAR(255) DEFAULT NULL`, `HuellaCompletada VARCHAR(160) DEFAULT NULL`, `GruposProcesados INT UNSIGNED NOT NULL DEFAULT 0`, `GruposCreados INT UNSIGNED NOT NULL DEFAULT 0`, `AlumnosPromovidos INT UNSIGNED NOT NULL DEFAULT 0`, `AlumnosEgresados INT UNSIGNED NOT NULL DEFAULT 0`, `AlumnosOmitidos INT UNSIGNED NOT NULL DEFAULT 0`, `Conflictos INT UNSIGNED NOT NULL DEFAULT 0`, `KardexCongelados INT UNSIGNED NOT NULL DEFAULT 0`, `AsignacionesCopiadas INT UNSIGNED NOT NULL DEFAULT 0`, `AsignacionesOmitidas INT UNSIGNED NOT NULL DEFAULT 0`, `ResumenJson LONGTEXT DEFAULT NULL`, `Mensaje TEXT DEFAULT NULL`, `FechaInicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaFin DATETIME DEFAULT NULL`.
  - Claves e índices: `INDEX idx_migraciones_estado_fecha (Estado, FechaInicio)`, `INDEX idx_migraciones_origen_destino (CicloOrigenId, CicloDestinoId, TipoMigracion, GrupoOrigenId, Estado)`, `UNIQUE KEY uk_migraciones_completadas (HuellaCompletada)`, `INDEX idx_migraciones_usuario_fecha (UsuarioId, FechaInicio)`.
  - Referencias: `FOREIGN KEY (CicloOrigenId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (CicloDestinoId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (UsuarioId) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **Avisos** · línea 526.
  - Columnas: `Id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `Titulo VARCHAR(160) NOT NULL`, `Mensaje TEXT NOT NULL`, `Publico ENUM('TODOS', 'MAESTROS', 'PADRES') NOT NULL DEFAULT 'TODOS'`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `INDEX idx_avisos_activo_fecha (Activo, FechaCreacion)`, `INDEX idx_avisos_publico_activo_fecha (Publico, Activo, FechaCreacion)`.
- **Planeaciones** · línea 537.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `PeriodoId INT UNSIGNED DEFAULT NULL`, `ProgramaId INT UNSIGNED NOT NULL`, `MaestroId INT UNSIGNED NOT NULL`, `MateriaNombre VARCHAR(140) NOT NULL`, `Numero INT UNSIGNED NOT NULL`, `TipoPlaneacion ENUM('CICLO','PERIODO','UNIDAD','SEMANA') NOT NULL DEFAULT 'CICLO'`, `VersionArchivo INT UNSIGNED NOT NULL DEFAULT 1`, `Titulo VARCHAR(180) DEFAULT NULL`, `ArchivoOriginal VARCHAR(255) NOT NULL`, `ArchivoGuardado VARCHAR(500) NOT NULL`, `MimeType VARCHAR(120) DEFAULT NULL`, `TamanoBytes BIGINT UNSIGNED NOT NULL DEFAULT 0`, `Estado ENUM('SUBIDA','APROBADA','DEVUELTA') NOT NULL DEFAULT 'SUBIDA'`, `NotaRevision TEXT DEFAULT NULL`, `RevisadoPor INT UNSIGNED DEFAULT NULL`, `FechaRevision DATETIME DEFAULT NULL`, `FechaSubida TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_planeacion_docente_materia_numero (CicloId, OfertaId, ProgramaId, MaestroId, MateriaNombre, Numero)`, `INDEX idx_planeaciones_maestro_ciclo (MaestroId, CicloId, ProgramaId, MateriaNombre, Numero)`, `INDEX idx_planeaciones_estado (Estado, FechaActualizacion)`, `INDEX idx_planeaciones_numero (Numero)`, `INDEX idx_planeaciones_modelo_academico (CicloId, OfertaId, ProgramaId, PeriodoId, TipoPlaneacion)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (ProgramaId) REFERENCES ProgramasEducativos(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (PeriodoId) REFERENCES PeriodosEvaluacion(Id) ON DELETE SET NULL ON UPDATE CASCADE`, `FOREIGN KEY (MaestroId) REFERENCES Usuarios(Id) ON DELETE RESTRICT ON UPDATE CASCADE`, `FOREIGN KEY (RevisadoPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
  - Validación: `CHECK (Numero BETWEEN 1 AND 12)`, `CHECK (VersionArchivo >= 1)`.
- **PlaneacionesVentanas** · línea 574.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `CicloId INT UNSIGNED NOT NULL`, `OfertaId INT UNSIGNED NOT NULL`, `Numero INT UNSIGNED NOT NULL`, `FechaApertura DATE NOT NULL`, `FechaCierre DATE NOT NULL`, `ConfiguradoPor INT UNSIGNED DEFAULT NULL`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_planeacion_ventana (CicloId, OfertaId, Numero)`, `INDEX idx_planeacion_ventana_fecha (CicloId, OfertaId, FechaApertura, FechaCierre)`.
  - Referencias: `FOREIGN KEY (CicloId) REFERENCES CiclosEscolares(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (OfertaId) REFERENCES OfertasEducativas(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (ConfiguradoPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
  - Validación: `CHECK (Numero BETWEEN 1 AND 12)`, `CHECK (FechaApertura <= FechaCierre)`.
- **PlaneacionesVersiones** · línea 593.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `PlaneacionId BIGINT UNSIGNED NOT NULL`, `VersionArchivo INT UNSIGNED NOT NULL`, `Titulo VARCHAR(180) DEFAULT NULL`, `ArchivoOriginal VARCHAR(255) NOT NULL`, `ArchivoGuardado VARCHAR(500) NOT NULL`, `MimeType VARCHAR(120) DEFAULT NULL`, `TamanoBytes BIGINT UNSIGNED NOT NULL DEFAULT 0`, `Estado ENUM('SUBIDA','APROBADA','DEVUELTA') NOT NULL DEFAULT 'SUBIDA'`, `NotaRevision TEXT DEFAULT NULL`, `RevisadoPor INT UNSIGNED DEFAULT NULL`, `FechaRevision DATETIME DEFAULT NULL`, `FechaSubida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_planeacion_version (PlaneacionId, VersionArchivo)`, `INDEX idx_planeacion_version_fecha (PlaneacionId, FechaSubida)`, `INDEX idx_planeacion_version_estado (Estado, FechaSubida)`.
  - Referencias: `FOREIGN KEY (PlaneacionId) REFERENCES Planeaciones(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (RevisadoPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
  - Validación: `CHECK (VersionArchivo >= 1)`.
- **PlaneacionesProrrogas** · línea 615.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `PlaneacionId BIGINT UNSIGNED NOT NULL`, `FechaLimite DATETIME NOT NULL`, `ConcedidaPor INT UNSIGNED DEFAULT NULL`, `Motivo VARCHAR(500) DEFAULT NULL`, `Activo TINYINT(1) NOT NULL DEFAULT 1`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`, `FechaActualizacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_planeacion_prorroga (PlaneacionId)`, `INDEX idx_planeacion_prorroga_fecha (Activo, FechaLimite)`.
  - Referencias: `FOREIGN KEY (PlaneacionId) REFERENCES Planeaciones(Id) ON DELETE CASCADE ON UPDATE CASCADE`, `FOREIGN KEY (ConcedidaPor) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **BitacoraMovimientos** · línea 630.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `UsuarioId INT UNSIGNED DEFAULT NULL`, `Rol VARCHAR(30) DEFAULT NULL`, `Accion VARCHAR(80) NOT NULL`, `TablaAfectada VARCHAR(80) DEFAULT NULL`, `RegistroId BIGINT UNSIGNED DEFAULT NULL`, `Detalle TEXT DEFAULT NULL`, `BusquedaTexto VARCHAR(500) NOT NULL DEFAULT ''`, `Ip VARCHAR(45) DEFAULT NULL`, `FechaRegistro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `INDEX idx_bitacora_fecha (FechaRegistro)`, `INDEX idx_bitacora_usuario_fecha (UsuarioId, FechaRegistro)`, `INDEX idx_bitacora_accion_fecha (Accion, FechaRegistro)`, `INDEX idx_bitacora_fecha_id (FechaRegistro, Id)`, `INDEX idx_bitacora_busqueda (FechaRegistro, Accion, UsuarioId)`, `INDEX idx_bitacora_tabla_registro (TablaAfectada, RegistroId)`, `FULLTEXT KEY ft_bitacora_busqueda (BusquedaTexto, Accion, TablaAfectada, Detalle)`.
  - Referencias: `FOREIGN KEY (UsuarioId) REFERENCES Usuarios(Id) ON DELETE SET NULL ON UPDATE CASCADE`.
- **BitacoraMovimientosArchivo** · línea 651.
  - Heredado por `CREATE TABLE BitacoraMovimientosArchivo LIKE BitacoraMovimientos`. Comprobar expresamente las FK en el motor de destino.
- **UsuariosTokensSeguridad** · línea 653.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `UsuarioId INT UNSIGNED NOT NULL`, `Tipo ENUM('ACTIVACION','RECUPERAR_PASSWORD','CAMBIAR_PASSWORD','CAMBIAR_CORREO') NOT NULL`, `TokenHash CHAR(64) NOT NULL`, `CorreoDestino VARCHAR(190) NOT NULL`, `ExpiraEn DATETIME NOT NULL`, `UsadoEn DATETIME DEFAULT NULL`, `IpSolicitud VARCHAR(45) DEFAULT NULL`, `FechaCreacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_token_seguridad (TokenHash)`, `INDEX idx_token_usuario_tipo (UsuarioId, Tipo, UsadoEn, ExpiraEn)`, `INDEX idx_token_expira (ExpiraEn)`, `INDEX idx_token_correo (CorreoDestino)`.
  - Referencias: `FOREIGN KEY (UsuarioId) REFERENCES Usuarios(Id) ON DELETE CASCADE ON UPDATE CASCADE`.
- **IntentosSeguridad** · línea 670.
  - Columnas: `Id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY`, `ClaveHash CHAR(64) NOT NULL`, `Contexto VARCHAR(40) NOT NULL`, `Intentos INT UNSIGNED NOT NULL DEFAULT 0`, `BloqueadoHasta DATETIME DEFAULT NULL`, `UltimoIntento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`.
  - Claves e índices: `UNIQUE KEY unico_contexto_clave (Contexto, ClaveHash)`, `INDEX idx_intentos_bloqueado (Contexto, BloqueadoHasta)`, `INDEX idx_intentos_ultimo (UltimoIntento)`.

### Índice estático de ubicaciones SQL

Se tokenizaron 262 archivos PHP propios (31,547 líneas físicas). 1038 líneas candidatas en 84 archivos contienen un inicio de sentencia SQL o una llamada a `prepare`, `query`, `exec` o `execute`. Una consulta puede aparecer más de una vez. Las líneas señalan los sitios de llamada y los literales detectados, incluidos algunos fragmentos de SQL. Este índice no mide ejecuciones y las consultas ensambladas exclusivamente con fragmentos deben leerse en el sitio de llamada.

- `ActualizarSGCE.php` — 98, 100, 101, 136
- `cron/recordatorios_academicos.php` — 35, 49
- `includes/SGCE_Academico.php` — 5, 13, 14, 18, 19, 33, 35, 45, 53, 54, 80, 81, 91, 102, 103, 109, 110, 117, 118, 128, 129, 135, 136, 146, 147, 150, 153, 169, 171, 172, 175, 178, 182, 183, 184, 185, 189, 191, 192, 210, 211, 216, 217, 223, 234, 238, 246, 251, 261, 272, 273, 281, 282, 286, 287, 292, 293, 301, 302, 303, 304, 308, 312, 313, 327, 328, 341, 347
- `includes/SGCE_AcademicoAsignaciones.php` — 9, 17, 24, 25, 26, 27, 28, 31, 38, 39, 45, 46, 54, 55, 59, 60, 68, 73, 79, 80, 88, 89, 90, 91, 103, 104, 107, 108, 114, 115, 132, 133, 139, 140, 162, 163, 165, 166, 168, 169, 170
- `includes/SGCE_AcademicoKardex.php` — 6, 7, 13, 24, 30, 38, 77, 78, 81, 82, 83, 85, 86, 89, 93, 125, 126, 133, 139, 163, 164, 165, 186, 187, 188, 200, 201
- `includes/SGCE_AcademicoMaterias.php` — 12, 13, 16, 19, 20, 31, 34, 35, 41, 47, 53, 54, 60, 61, 78, 79, 89, 90, 101, 103, 109, 110, 131, 142, 145, 160, 161, 171, 172, 186, 187
- `includes/SGCE_Actividad.php` — 41, 42, 43, 44, 49, 50, 64, 65, 67, 68, 74, 75, 86, 87, 94, 96, 106, 107
- `includes/SGCE_Archivos.php` — 262, 279, 280, 294, 295, 307, 308, 309, 318, 329, 334
- `includes/SGCE_BaseDatos.php` — 9, 13, 23, 24, 40, 41
- `includes/SGCE_Bitacora.php` — 8, 9
- `includes/SGCE_CalificacionesCalendario.php` — 42, 44, 103, 104, 121, 133, 142
- `includes/SGCE_CapturaExcel.php` — 70, 73, 74
- `includes/SGCE_Configuracion.php` — 64, 80, 83, 182, 183, 190, 191, 200, 201, 209, 210, 301, 302, 313, 316, 323, 324, 325, 326, 327, 330, 332, 333, 335
- `includes/SGCE_Cuentas.php` — 64, 68, 82, 89, 96, 98, 99, 106, 112, 116, 117, 124, 125, 163, 164, 173, 174, 183, 185, 191, 192, 199, 200, 220, 221, 230, 231, 236, 258, 259, 271, 272, 331, 369, 370, 377, 378, 384, 409, 410, 412, 413, 462, 463, 468
- `includes/SGCE_Cumplimiento.php` — 7, 8, 11, 12, 14, 15, 21, 23, 24, 25, 31
- `includes/SGCE_Mantenimiento.php` — 6, 7, 9, 11, 13, 18, 23, 53, 57, 70, 72, 76, 83, 89, 91, 92, 113, 114, 120, 122, 129, 131, 136, 137, 165, 166
- `includes/SGCE_MetricasSistema.php` — 46, 61, 73, 74, 77, 79
- `includes/SGCE_PlaneacionesExport.php` — 26, 42, 53, 54
- `includes/SGCE_PlaneacionesHelper.php` — 31, 39, 56, 57, 96, 97, 127, 128, 136, 137, 154, 155, 166, 167
- `includes/SGCE_PublicConsultas.php` — 60, 61, 65, 66, 69, 70, 173, 174, 181, 182, 193, 251, 252, 269, 270, 278, 279, 285, 357, 358, 378, 379, 385, 386, 389, 390, 396, 405, 406, 407
- `includes/SGCE_RecordatoriosAcademicos.php` — 35, 36, 37, 40, 41, 50, 51, 55, 56, 58, 59, 96, 114, 115, 120, 136, 137, 220, 230
- `includes/SGCE_Reportes.php` — 17, 18
- `includes/SGCE_SearchHelpers.php` — 29, 37, 38, 61, 64
- `includes/SGCE_Seguridad.php` — 446, 447, 476, 477, 489, 490, 496, 497, 501, 502, 510, 511
- `includes/SGCE_UI.php` — 233
- `includes/importacion/SGCE_ImportacionAsignaciones.php` — 123, 124, 141, 142, 153, 154, 169, 170
- `includes/importacion/SGCE_ImportacionDocentes.php` — 11, 12
- `install/actualizador-web-1.0.253/esquema.php` — 12, 28, 34, 41, 42, 61, 62
- `install/actualizador-web-1.0.253/motor.php` — 205
- `install/actualizar-1.0.251.php` — 26, 27, 28, 33, 49, 54, 60, 67, 68
- `install/actualizar-1.0.253.php` — 30, 31, 32, 37, 53, 59, 66, 67, 81, 82
- `modules/ActividadAdmin.php` — 22
- `modules/ConductaAdmin.php` — 89, 116, 117
- `modules/DescargarPlaneacion.php` — 13, 21, 24, 25
- `modules/HistorialAlumno.php` — 78, 79, 87, 88, 96, 97, 105, 109, 110
- `modules/Maestro.php` — 17, 18, 29, 41, 49, 50, 56, 63
- `modules/PeriodosAdmin.php` — 42, 43, 47, 48, 50, 51, 92, 93, 105, 106, 113, 114, 116, 117, 133, 141, 142, 145, 146, 151, 154, 155, 160, 163, 164, 170
- `modules/Planeaciones.php` — 29, 30, 73, 74, 77, 78, 113, 114, 117, 118, 122, 123, 149, 150
- `modules/PlaneacionesAdmin.php` — 44, 45, 62, 63, 90, 91, 111, 112, 114, 117, 118, 120, 145, 146, 152, 153, 156, 157, 167, 176, 177, 185, 199, 208, 241, 246
- `modules/RecuperarPassword.php` — 21, 22
- `modules/RestaurarBD.php` — 62, 76, 80, 83, 88, 100, 101, 104, 110, 114, 121, 122, 127, 128, 147, 150, 312, 339, 340, 403, 406, 407, 410, 419
- `modules/admin/AdminAcciones.php` — 22, 38, 53, 54, 79, 101, 102, 121, 122, 128, 134, 150, 215, 216, 231, 232, 237, 238, 242, 244, 265, 266, 275, 277
- `public/ConsultaCalificaciones.php` — 16
- `public/ConsultaPadre.php` — 18
- `public/Logout.php` — 22, 28
- `public/index.php` — 55, 56, 66, 67, 78, 84
- `reports/AvanceAsistenciaDocente.php` — 16, 17, 19, 20, 24, 29
- `reports/AvanceCalificacionesDocente.php` — 16, 17, 19, 20, 23, 34
- `reports/ExportarAlumno.php` — 17, 18, 26, 27, 31, 32, 38, 39
- `reports/ExportarAsistencia.php` — 19, 20, 44, 48, 52, 58, 62, 63
- `reports/ExportarAsistenciaIndividual.php` — 21, 27, 32, 38
- `reports/ExportarCalificaciones.php` — 20, 21, 35, 48, 49, 61, 62, 66, 67, 70, 71, 76, 77, 106, 107, 117, 118, 122, 123, 130, 131, 166, 167
- `reports/ExportarConductaAlumno.php` — 18, 19
- `reports/ExportarDatosBD.php` — 17, 40, 48, 72, 73, 93, 106, 134
- `reports/ExportarHistorialAlumno.php` — 15, 16, 22, 36, 74, 90
- `reports/ExportarListado.php` — 60, 62, 63
- `reports/ReportesAdmin.php` — 13, 38, 39, 42, 43
- `reports/RespaldoBD.php` — 16, 42, 43, 45, 52, 54, 55, 68, 83, 88
- `repositories/AlumnosRepository.php` — 45, 46, 53, 56
- `repositories/AsignacionesRepository.php` — 58, 59, 66, 69
- `repositories/AsistenciaRepository.php` — 6, 7, 15, 23, 24, 33, 39, 40, 46, 51, 52, 58, 59, 93, 108, 112
- `repositories/BitacoraRepository.php` — 64, 65, 82, 85
- `repositories/CalificacionRepository.php` — 5, 6, 13, 19, 20, 24, 33
- `repositories/ConductaRepository.php` — 24, 31, 34, 41, 42, 50, 51, 59, 60, 82, 83, 126, 127, 132, 141, 142, 148, 149
- `repositories/MateriasRepository.php` — 47, 48, 55, 58
- `repositories/ReportesAcademicosRepository.php` — 11, 12, 18, 19, 24, 25
- `repositories/ReportesCatalogosRepository.php` — 8, 16, 23, 24, 25, 26, 29, 41, 48, 51, 65, 72, 75, 81, 85, 90, 98, 103, 107, 117, 118, 124, 125
- `services/AsistenciaService.php` — 9, 10, 78, 79, 82, 83, 91, 94, 102, 103, 105, 106
- `services/CalificacionService.php` — 9, 10, 19, 33, 34, 37, 38, 40, 41, 71, 73, 81, 83, 89, 90, 92, 93
- `services/ConductaService.php` — 122, 123, 126, 127, 128, 139, 155, 158, 171, 172, 186, 188, 211, 212
- `services/GrupoService.php` — 8, 9, 17, 25, 32, 39, 80, 81, 89, 98, 104, 112
- `services/MaestroService.php` — 5, 9, 13, 14, 31, 32, 39, 43
- `services/ReporteService.php` — 32, 39, 52, 61
- `services/admin/ActividadAdminService.php` — 22, 27, 31, 34, 39, 42, 46, 55, 60, 84, 130, 138, 142, 145, 147, 152, 153, 181, 189, 199, 204, 217
- `services/admin/ActividadPresentacion.php` — 29, 30, 36, 37
- `services/admin/AvisosAdminService.php` — 32, 33, 56, 57, 60, 61, 90, 91, 110, 117, 118, 125
- `services/admin/ConfiguracionAdminService.php` — 148, 149, 231, 232, 235, 236, 240, 241, 246, 247, 284, 285
- `services/admin/UsuariosAdminService.php` — 36, 37, 48, 49, 55, 62, 68, 69, 90, 91, 104, 105, 111, 112, 122, 123, 148, 149, 156, 157, 167, 168, 197, 198, 204, 211, 214, 215, 219, 220, 225
- `services/importacion/ImportarAlumnosService.php` — 54, 55, 62, 66, 69, 71, 72, 128, 137, 152, 157, 159
- `services/importacion/ImportarAsignacionesService.php` — 105, 106, 130, 131, 135, 136, 137, 138
- `services/importacion/ImportarDocentesService.php` — 72, 73, 91, 103
- `services/importacion/ImportarMateriasService.php` — 97, 98
- `services/migracion/MigracionService.php` — 9, 46, 48, 50, 52, 66, 67, 76, 81, 82, 88, 92, 93, 107, 108, 109, 119, 121, 122, 131, 132, 137, 140, 141, 200, 201, 292, 293, 313, 314, 335, 336, 342, 343, 352, 353, 406, 411, 414, 422, 491, 492, 493, 494, 528, 529, 532, 534, 553, 554, 562, 564
- `tools/production-healthcheck.php` — 34, 36, 66, 68, 80, 88, 94, 96, 98, 100, 102, 107, 108, 144, 165, 166, 184, 185, 186, 187, 188, 189, 190, 191, 192, 194, 196, 199, 203, 204

## 15. Interfaz, accesibilidad, captura docente y rendimiento estático

**Dictamen móvil:** Evaluar grupo y Pase de lista tienen maquetación móvil y controles de 44 px bajo 768 px. **Ninguno cumple el requisito de usabilidad móvil total.** La pérdida de trabajo, los pasos de captura y la accesibilidad incompleta se observan en el código. Chrome se detuvo en Crashpad por `setsockopt: Operation not permitted`. Los lanzadores Snap de Chromium y Firefox fallaron por restricciones del entorno, y el binario Chromium directo se detuvo en la operación `shutdown`. Se intentó solo una página de datos sintética. Todas las inferencias por ancho son **ESTIMADAS POR ANÁLISIS ESTÁTICO**. Faltan geometría real, contraste calculado, zoom, teclado virtual y lectores de pantalla. No se usó ninguna base ni cuentas.

### Hallazgos UI y de captura

| ID | Severidad | Archivo y evidencia | Impacto y corrección defensiva | Riesgo, producción y regresión |
|---|---|---|---|---|
| UI-01 | ALTO | `views/asistencia/partials/Formulario.php:61–77,172` envía un estado y ocho campos de conducta por alumno, y el marcador `guardar` al final. `modules/Asistencia.php:55` requiere ese marcador para procesar. `.user.ini:12–17` no fija `max_input_vars`. | Con PHP CLI 8.5.4 y límite 1000, `parse_str` sintético conservó `guardar` con 60 (544 campos) y 110 (994), lo perdió con 111 (1003) y perdió además un estado con 112 (1012). El POST truncado puede verse como una recarga, con pérdida total de captura. Mover una intención fija al inicio del formulario, comprobar padrón y completitud y reducir conducta a cambios explícitos o un cuerpo JSON acotado. | Medio. Aplicar mediante despliegue de código coordinado. Verificar umbral del SAPI real, 60/110/111/112 alumnos sintéticos, JS deshabilitado y mensaje ante truncamiento. |
| UI-02 | ALTO | `services/ConductaService.php:128,131–142` toma `$ConductaPost[$AlumnoId] ?? []` y cancela reportes pendientes si `registrar` falta. `modules/Asistencia.php:59–60` también convierte cargas de tipo incorrecto en un arreglo vacío. | Se confunden conservar, cancelar explícitamente y falta de información. Validar la estructura antes de guardar, considerar la omisión como conservar y reconocer solo una cancelación explícita con contexto válido. | Medio. Cambio de código antes de liberar. Regresión: reporte pendiente intacto si se toca solamente asistencia, cancelar explícito, respetar reporte revisado. |
| UI-03 | ALTO | `assets/js/Calificar.js:103–109` cambia `window.location.href` de inmediato al elegir periodo. `views/calificaciones/partials/Formulario.php:47` produce `data-original` sin consumidor en el flujo. `views/asistencia/partials/FiltroFecha.php:2` navega con formulario GET. `modules/Calificar.php:7–8,40–45` y `modules/Asistencia.php:10–11,73–76` redirigen sin reconstruir la captura. | Cambio de contexto, sesión vencida, error o salida accidental pueden perder el lote. Comparar cambios, anunciar borrador, bloquear navegación involuntaria y conservar la vista cargada ante error. Si se aprueba borrador, limitarlo a una sesión y contexto verificado, sin guardar nombres de alumnado en almacenamiento persistente del navegador. | Medio/alto. Despliegue con pruebas de regreso, recarga, red inestable y reautenticación. Evitar revivir una captura de otra cuenta, otra fecha o periodo. |
| UI-04 | ALTO | `views/calificaciones/partials/Formulario.php:47` solo declara `type="number"`, min/max/step y placeholder. No hay etiqueta individual ni `inputmode`. El grupo entero se serializa. `assets/js/Calificar.js:45–90` valida rango y color, sin estado de guardado ni navegación siguiente/anterior. | Un lector de pantalla no recibe la identidad del alumno en el control. En móvil no se solicita mediante `inputmode` un teclado acorde con la precisión. Dar etiqueta vinculada por alumno, instrucción del efecto de vaciar, foco siguiente verificable y error junto al campo con cuadro de resumen. | Bajo/medio. Código sin cambio de BD; probar teclado de iOS/Android, lector de pantalla, alternativa sin JavaScript y nombres largos. |
| UI-05 | ALTO | `views/admin/configuracion/Index.php:187–189` admite límites fraccionarios. `views/calificaciones/partials/Formulario.php:47` usa `step="1"` si desactiva decimales, tomando como base un mínimo que puede ser fraccionario. `includes/SGCE_Configuracion.php:152–159` valida antes de redondear; una escala con máximo 9.50 y modo entero permite llegar a 10 tras el redondeo. `includes/SGCE_CapturaExcel.php:109–111` reutiliza ese normalizador. | Las reglas HTML, Excel y PHP difieren y pueden almacenar fuera de escala. Validar configuración por precisión e imponer la misma aritmética fija en servicio, vista y Excel. Si la decisión es rechazar precisión sobrante, el servicio debe rechazarla en vez de redondear. | Medio. Revisar configuraciones existentes sin modificar notas. Pruebas de fracciones, límites, vacío, importación y edición. |
| UI-06 | ALTO | `views/asistencia/partials/Formulario.php:39,53–67` preselecciona asistencia para filas sin registro y usa un desplegable. `assets/js/admin/AdminSearchableSelects.js:357–376` abre un panel y enfoca la búsqueda cuando es visible. `services/AsistenciaService.php:19–25,64–75` normaliza incluso una entrada inválida a `A`. | Dos gestos por cambio, teclado virtual innecesario para cuatro opciones y posible asistencia incorrecta al normalizar un valor inválido. Mantener edición por alumno en el móvil con grupo de botones nativos, acción masiva explícita, indicador de predeterminados y validación estricta de valores al guardar. Mostrar matrícula corta solo si hace falta para homónimos, sin publicar datos fuera del rol. | Medio. Probar cuatro estados, fecha de solo lectura por rol, acción masiva reversible y pegados accidentales. |
| UI-07 | ALTO | `views/asistencia/partials/Formulario.php:172`, `views/calificaciones/partials/Formulario.php:52` y `views/shared/CapturaExcel.php:20–42,47–64` no se enlazan al bloqueo de envío. `assets/js/shared/operacion.js:235–257` cubre importación de asignaciones y algunos reportes. `assets/js/Calificar.js:4–14` y `assets/js/Asistencia.js:2–12` retiran el éxito a los tres segundos, más la transición. | El envío repetido, desconexión y estado ambiguo quedan sin una recuperación de interfaz. Agregar estado “Guardando”, desactivar la acción tras validar preservando su nombre, reactivar ante error y usar el identificador de operación en el servicio para evitar doble registro. Mantener mensaje de resultado accesible y no confundir progreso de subir con confirmación de guardar. | Medio. Probar doble clic, retroceso, pérdida de red antes/después y sesión expirada. |
| UI-08 | MEDIO | `views/admin/usuarios/Index.php:113` muestra tabla interactiva. `assets/css/sgce-release.css:4299` impone `min-width: 1060px !important`; el selector de tarjetas en `assets/js/shared/responsive-tables.js:4` no cubre Usuarios. | A 1024 px o menos, la tabla necesariamente excede la anchura disponible. La técnica de scroll del contenedor todavía requiere prueba real. Alinear con filas colapsables con formularios accesibles o panel de edición por fila. | Medio. Evitar mover formularios fuera de su contexto, probar estados y roles en teclado/pantalla táctil. |
| UI-09 | MEDIO | `assets/js/shared/responsive-tables.js:214–225,254–270` añade click, pointerup y touchend en captura y por botón. Si el evento no tiene como destino el botón, lo busca por coordenadas sin verificar el elemento superior. `assets/js/shared/responsive-tables.js:190–192,278–289` rescanea tablas globalmente. | **POSIBLE** intercepción de un toque sobre elementos superpuestos y coste extra de layout en tablas largas. Usar un click delegado sobre el botón real con semántica nativa; refrescar solo el fragmento cambiado. | Medio. Probar iOS/Android con modal sobre la tabla, teclado, filtros AJAX y refoco al expandir. Depurar antes de eliminar el fallback. |
| UI-10 | MEDIO | `assets/js/Asistencia.js:254–255` programa foco fijo 180 ms después de abrir modal; `assets/js/shared/bootstrap-modals.js:25–36` asigna otro foco al evento `shown`. `views/asistencia/partials/Formulario.php:99–109` sí declara labels y diálogo. | **POSIBLE** cambio de foco y teclado adoptando dos destinos o alterando el scroll cuando se abre la incidencia. Un solo foco inicial por política, elegir por intención y evitar enfocar automáticamente un campo de texto en móvil sin evidencia de beneficio. | Bajo. Verificar foco/esc/lector, regresión consulta de solo lectura, teclado virtual. |
| UI-11 | MEDIO | `views/admin/configuracion/Index.php:90–97` tiene etiquetas de texto que son hermanas de inputs sin `for` ni identificador. `views/asistencia/partials/FiltroFecha.php:2` usa el mismo patrón. | Algunos campos no reciben su nombre visible por tecnología de asistencia. Usar `id` y `for`, mantener `aria-describedby` para ayuda y errores. | Bajo. Seguro en despliegue ordinario tras confirmar unicidad de IDs y selectores. |
| UI-12 | MEDIO | `views/calificaciones/partials/Formulario.php:21–39` fija indicadores 5–10 aun con escala configurable y `assets/css/sgce-release.css:4821–4827` asigna colores por posición. `views/shared/CapturaExcel.php:35` conserva celdas vacías mientras `services/CalificacionService.php:53–55` borra la nota por vacío manual. | El recuento resalta cifras irrelevantes en escalas distintas. Los dos sentidos de vacío son válidos como acciones separadas, pero requieren un aviso permanente en el flujo manual. Generar resumen según escala institucional y explicar/hacer explícito el borrado. | Medio. Verificar escalas 0–100 y 5–10, borrado manual explícito y plantilla en blanco. |
| UI-13 | MEDIO | `includes/SGCE_Layout.php:185–191` carga en el head siete hojas base explícitas, incluyendo globales. `assets/css/sgce-release.css` pesa 363433 B (50155 gzip local) y contiene 3749 usos literales de `!important`; `sgce-bundle.min.css` otros 281367 B y 3270. `includes/SGCE_UI.php:29–37` deja hojas bloqueantes y difiere JS. | Costo estático medido; impacto sobre FCP/CLS/TBT **ESTIMADO**, ya que falta navegador. Mantener cascada y fuentes originales; medir cobertura real, separar CSS por ruta solo tras identificar selectores dinámicos y generar minificados a partir de fuentes reconstruibles. | Medio/alto. No tocar minificados directamente. Pruebas de captura, inicio, cada diálogo, consultas, impresión, zoom y cambios de tema. |
| UI-14 | BAJO | `assets/js/Asistencia.js:223` registra `console.warn` si el modal no existe y abandona la acción. | Es un diagnóstico defensivo, pero la persona no ve un mensaje. Encauzar por el componente de notificación cuando ocurra. | Bajo. Simular deshabilitación de Bootstrap/control ausente en un fixture y verificar fallback. |
| UI-15 | MEDIO | `includes/SGCE_CapturaExcel.php:63–67,103,120–124` mantiene una sola vista previa por sesión. | La segunda pestaña o la segunda revisión sustituye la anterior, incluso si la carga nueva falla. La respuesta de vencimiento mitiga sobrescritura pero obliga a repetir. Almacenar previas por token/usuario/contexto con límite, caducidad y borrado tras uso, o advertir claramente de una única previa activa. | Medio. Probar dos pestañas del mismo usuario, dos grupos, previsualización inválida y reenvío del token consumido. |

| UI-16 | ALTO | `assets/js/admin/AdminSearchableSelects.js:189–195,478–485` guarda nodos y cierres en un arreglo global y añade listeners por select en `document`, `window` y `visualViewport`. `assets/js/admin/AdminServerFilters.js:119–123,147–158` reemplaza modales y vuelve a inicializar. | Las referencias a selects nuevos y retirados se acumulan en listados con filtros AJAX y modales dinámicos. Se confirma la retención por análisis de referencias; MB, tiempos y umbral **ESTIMADOS**. Usar listeners compartidos delegados o abortables por instancia, y desmontar antes de reemplazar la región. | Medio. Aplicar antes de liberar y medir 30 filtros/páginas en Grupos, Alumnos y Asignaciones, heap de nodos retirados y scroll/teclado/apertura. |
| UI-17 | ALTO | `assets/js/shared/bootstrap-modals.js:3–11` mueve toda modal al body al mostrar. `assets/js/admin/AdminServerFilters.js:147–158` reemplaza solo el contenedor original de las modales. La restauración de `bootstrap-modals.js:39–47` devuelve foco, sin reubicar el nodo. | Si un registro ya abierto vuelve en un filtro/página AJAX, queda la instancia trasladada y se inserta otra con el mismo ID. Puede abrirse una versión obsoleta de un formulario o quedar DOM retenido. Registrar el punto original, reinsertar al cerrar o usar una sola modal reutilizable y limpiar/dispose al reemplazar. | Medio. Probar abrir/cerrar, aplicar distintos filtros conservando el mismo registro, contar el ID en DOM y comprobar que edición/envío toma los valores actuales. |

### Captura de grupos completos

Conservar la pantalla completa para un grupo nominal de 60, una consulta de padrón y guardado transaccional en lotes. Ambos servicios agrupan escrituras en lotes de hasta 250 (`services/CalificacionService.php:69–90`, `services/AsistenciaService.php:85–103`). El formulario de notas contiene una captura por alumno y periodo, por lo que “60 × varios criterios” no corresponde al modelo actual. Probar 60 alumnos y una sucesión de periodos, y grupos atípicos de 110/111/112 por el límite real del formulario de asistencia. Evitar enviar conducta completa de cada alumno a cada guardado. La vista previa Excel se firma con contexto y padrón, verifica vencimiento y vuelve a validar el padrón al confirmar en transacción (`includes/SGCE_CapturaExcel.php:7–19,59–85,120–124`). Conservar esas garantías y llevar control optimista equivalente a captura manual, que puede sobrescribir cambios de otra pestaña.

En notas, mantener acciones de aspa/enter coherentes con la validación nativa, prueba solo teclado y Safari móvil con teclado decimal y entero, corregir nombre accesible y aviso de cambios. En asistencia, el resumen A/F/R/J se recalcula por cada cambio (`assets/js/Asistencia.js:45–69`), el nombre está visible y la etiqueta del selector está asociada. Completar un gesto, acción masiva explícita, aviso accesible y reintento. El padre/tutor consulta con flujos independientes y la edición histórica se condiciona al permiso (`modules/Asistencia.php:13–18`), lo cual debe conservarse.

### Matriz estática de pantallas

**ESTIMADO POR ANÁLISIS ESTÁTICO**. A indica presentación adaptativa declarada, D tarjetas/filas desplegables con dependencia JS, H tabla con mínimo mayor a la vista o scroll del contenedor estimado, T patrón tabular sin garantía de ajuste, F falla de flujo presente a cualquier ancho, X pantalla inexistente en árbol vigente y P documento/impresión con reglas propias. Una letra no equivale a prueba superada. Cada ancho de móvil y tablet se debe medir tanto en vertical como en horizontal, así como con teclado abierto. Para una validación repetible usar 320×568, 360×800, 375×812, 390×844, 414×896 y 768×1024, y sus orientaciones invertidas; escritorio 1024×768, 1366×768 y 1920×1080.

| Pantalla | 320 | 360 | 375 | 390 | 414 | 768 | 1024 | 1366 | 1920 | Evidencia o prueba específica |
|---|---|---|---|---|---|---|---|---|---|---|
| Inicio de sesión | A | A | A | A | A | A | A | A | A | `views/public/login.php:7,42–61`; `assets/css/sgce-release.css:4956–4957`. Probar los estados de autenticación realmente implementados. |
| Inicio administrador | A | A | A | A | A | A | T | T | T | `views/admin/inicio.php:198–199`; revisar tabla de riesgo y accesos; preservar los dos paneles fijados por el usuario. |
| Docentes | A | A | A | A | A | A | T | T | T | `views/admin/maestros.php:96–98`; `sgce-responsive-bundle.min.css:2,9–10`; probar edición/importación. |
| Grupos | D | D | D | D | D | D | T | T | T | `views/admin/grupos.php:153–154`, `responsive-tables.js:4`; respetar acciones Excel/PDF. |
| Materias | D | D | D | D | D | D | T | T | T | `views/admin/materias.php` usa `#TableMaterias`; `responsive-tables.js:4`. |
| Alumnos | A | A | A | A | A | A | T | T | T | `views/admin/alumnos.php:138–139`; `sgce-responsive-bundle.min.css:9–10`. |
| Asignaciones | D | D | D | D | D | D | T | T | T | `views/admin/asignaciones.php:279–316`; `responsive-tables.js:4`. |
| Expedientes listados | A | A | A | A | A | A | T | T | T | `views/admin/expedientes.php:82–83`; verificar el encaje con botones de historial. |
| Expediente e historiales | D | D | D | D | D | D | T | T | T | `modules/HistorialAlumno.php:162,373`, `responsive-tables.js:4` para `.ExpedienteAlumnoTable`. |
| Bitácora | D | D | D | D | D | D | T | T | T | `views/admin/bitacora.php:71–72`; `responsive-tables.js:4`. |
| Avisos | A | A | A | A | A | A | T | T | T | `views/admin/avisos/Index.php:76–77,125,175`; probar acciones táctiles y contraste. |
| Actividad y cumplimiento | A | A | A | A | A | A | T | T | T | `views/admin/actividad/Index.php:67,73–78`, `sgce-release.css:3462–3482`; gráfica, series y tabla. |
| Usuarios y roles | H | H | H | H | H | H | H | T | T | `views/admin/usuarios/Index.php:113`; CSS `sgce-release.css:4299`; mínimo 1060. |
| Configuración | A | A | A | A | A | A | A | A | A | `views/admin/configuracion/Index.php:80–97`; `sgce-release.css:4452,4994,5029`. |
| Ciclos y periodos | D | D | D | D | D | D | T | T | T | `modules/PeriodosAdmin.php:339,392`; `responsive-tables.js:4`. |
| Conducta administración | A | A | A | A | A | A | T | T | T | `modules/ConductaAdmin.php:245–249,296`; tarjetas y modal de revisión. |
| Planeaciones administración | D | D | D | D | D | D | T | T | T | `modules/PlaneacionesAdmin.php:388,469,525`; `responsive-tables.js:4` para seguimiento. |
| Migración | A | A | A | A | A | A | A | A | A | `modules/MigracionAdmin.php:264,290`; `sgce-release.css:4412,4991`; comprobar tablas de simulación. |
| Respaldos/restauración | A | A | A | A | A | A | A | A | A | `modules/RestaurarBD.php:458–480`; `sgce-release.css:4365,5213`; nombre de archivo largo y errores. |
| Reportes administración | A | A | A | A | A | A | A | A | A | `reports/ReportesAdmin.php:53,297`; comprobar filtros, menú de salida y todos los estados del componente. |
| Portal docente | A | A | A | A | A | A | A | A | A | `modules/Maestro.php:70–95,337`; `sgce-release.css:4686`; probar con muchas asignaciones. |
| Evaluar grupo | A/F | A/F | A/F | A/F | A/F | A/F | T/F | T/F | T/F | `sgce-responsive-bundle.min.css:1`, `sgce-release.css:4809–4814`; cambiar periodo, teclado, persistencia y nombre largo. |
| Pase de lista | A/F | A/F | A/F | A/F | A/F | A/F | T/F | T/F | T/F | `sgce-responsive-bundle.min.css:1`, `sgce-release.css:4852–4856,4879,4895`; registro y corrección, no solo carga. |
| Excel docente (notas y asistencia) | A/F | A/F | A/F | A/F | A/F | A/F | A/F | A/F | A/F | `views/shared/CapturaExcel.php:20–64`; `captura-excel.css:132–140`; pantalla de carga y confirmación. |
| Planeaciones docente | A | A | A | A | A | A | A | A | A | `modules/Planeaciones.php:183–185,284–286`; `sgce-release.css:4930,4935`. |
| Mi cuenta | A | A | A | A | A | A | A | A | A | `views/cuenta/MiCuenta.php:5,22,39`; `sgce-release.css:4511–4512`; mensajes y seguridad de cuenta. |
| Activar cuenta | A | A | A | A | A | A | A | A | A | `views/cuenta/Activar.php:3,18–19`; comprobar estado bloqueado y salida. |
| Confirmar correo | A | A | A | A | A | A | A | A | A | `views/cuenta/ConfirmarCorreo.php:2–6`; token caducado y éxito. |
| Recuperar contraseña | A | A | A | A | A | A | A | A | A | `views/cuenta/RecuperarPassword.php:2–10`; `sgce-release.css:4633`. |
| Nueva contraseña | A | A | A | A | A | A | A | A | A | `views/cuenta/RestablecerPassword.php:2–14`; longitud y mensajes. |
| Consulta familiar de asistencia y conducta | T | T | T | T | T | T | T | T | T | `public/ConsultaPadre.php:299,321`; CSS `sgce-release.css:4551,4613–4614`. |
| Consulta familiar de calificaciones | T | T | T | T | T | T | T | T | T | `public/ConsultaCalificaciones.php:242,280`; CSS `sgce-release.css:4575`. |
| Avance docente de asistencia | P | P | P | P | P | P | P | P | P | `reports/AvanceAsistenciaDocente.php:42`; HTML de reporte, estilos propios. |
| Avance docente de calificaciones | P | P | P | P | P | P | P | P | P | `reports/AvanceCalificacionesDocente.php:58`; tablillas y formatos de impresión. |
| Descargas Excel/PDF/ZIP | P | P | P | P | P | P | P | P | P | Verificar archivo recibido en el visor/navegador correspondiente. |
| Actualizador web | A | A | A | A | A | A | A | A | A | `install/actualizador-web-1.0.253/vista.php:23,235–239,312`. Solo inspección estática. |
| Instalación limpia vigente | X | X | X | X | X | X | X | X | X | `Instalar.php` eliminado en árbol local y ruta bloqueada en `.htaccess:3`; no usar material histórico como verificación actual. |

### Modales y guía de homologación

| Diálogo o variante | Ubicación | Comportamiento verificable en código y validación restante |
|---|---|---|
| Confirmación global (salir, baja/desactivar, importación, migrar, restaurar y borrar datos, reiniciar acceso, retirar calendario, cancelar reporte) | `assets/js/shared/confirm-modal.js:37–49,125–177,272–327`. Disparadores `modules/admin/AdminVista.php:38`, `modules/Maestro.php:95`, `views/cuenta/{Activar,MiCuenta}.php:18,22`, `views/admin/partials/{maestros,grupos,materias,alumnos,asignaciones}_tbody.php:15,44,24,21,43`, `views/admin/{alumnos,maestros,materias,grupos,asignaciones}.php:59,57,54,85,141`, `views/admin/usuarios/Index.php:176,187`, `modules/{MigracionAdmin,RestaurarBD,PlaneacionesAdmin,ConductaAdmin}.php:264,458,408,273`. | Bootstrap con fondo estático y Escape, más fallback propio con trampa de foco/retorno; confirmar bloquea acción. Probar coexistencia con otro modal, teclado y envío real. |
| Editar docente, grupo, materia, alumno y asignación | `views/admin/partials/{maestros,grupos,materias,alumnos,asignaciones}_modals.php:5`. Los HTML iniciales duplican marcas en `views/admin/{alumnos,materias,asignaciones}.php:205,187,316`. | `assets/js/admin/AdminEditModals.js:3–25,114–122,154–159` adapta atributos visuales y foco. Reducir a un solo parcial por entidad que sirva HTML inicial y respuesta paginada. Medir DOM/IDs al paginar y validar Tab/Escape/retorno/errores. |
| Aviso edición / eliminación | `views/admin/avisos/Index.php:125,175`. | Bootstrap, títulos vinculados; clases propias `AvisoModal*` sobre base `SgceModal`; verificar cancelación, restauración del foco y texto largo. |
| Conducta en pase de lista | `views/asistencia/partials/Formulario.php:99–165`. | Tiene diálogo rotulado, botón de cierre y scroll; una instancia resuelve todas las filas, usa `textContent` para nombre y contexto (`assets/js/Asistencia.js:239–240`); ver UI-10. |
| Revisar conducta administración | `modules/ConductaAdmin.php:296`, `assets/js/ConductaAdmin.js:27`. | Modal compartida con instancia JS; probar cambios, alta/baja de permisos, foco y bloqueo de fondo. |
| Historial docente de entrega | `modules/Planeaciones.php:284–286`. | Bootstrap por entrega y título variable. Verificar historial vacío y largo, navegación y descarga. |
| Calendario, revisión e historial de planeaciones (admin) | `modules/PlaneacionesAdmin.php:388,469,525`; `sgce-release.css:3632,3648,3737,3755`. | Usan Bootstrap/estilos específicos. Probar apertura, Escape, cierre exterior cuando procede y acción que abre la confirmación global. |
| Operación/archivo y estados | `assets/js/shared/operacion.js:87–141`. | Usa `dialog.showModal()` para un caso y el modal existente para otros. Validar error transitorio, progreso, permiso y restauración del foco al finalizar. |
| Vista previa Excel | `views/shared/CapturaExcel.php:47–66`. | Paso inline con tabla y formularios, sin modal. Mantenerlo visible y navegable en la página. Probar error, sesión vencida y duplicación de pestaña. |

Estándar recomendado: adoptar estructura `SgceModal`, `SgceModalDialog`, `SgceModalBody` y `SgceModalFooter` (`sgce-release.css:3679–3708,3795–3839`) y una política única de foco y cierre. Preservar estilos aprobados de Avisos y panel principal. Acciones de fila: icono más texto, bordes y separación del estándar de Avisos, mínimo táctil 44 px y foco visible. Usar el mismo componente de campo/etiqueta/error, tabla paginable, selector de estado y alerta de operación. Mostrar fechas editoriales como dd/mm/aaaa, conservar ISO en formularios y traspaso de datos; usar precisión institucional en calificaciones. Homologar mensajes de guardado, motivos de error, vacío y espera. Las variantes aisladas de botones tienen cascada distinta en `sgce-design-system.css:1617–1634`. Las reglas dinámicas protegidas por `UI-ESTADO.md` se conservan hasta contar con cobertura real.

Prueba de cada modal en 320/390/768/1366: apertura por teclado y puntero, nombre anunciado, orden de foco, cierre con botón, Escape y exterior según intención, retorno, scroll interior y bloqueo de fondo, teclado virtual, 200 % de zoom, dos aperturas rápidas y contenido extenso. No se midieron estos escenarios ni z-index efectivo, memoria o contraste de pantallas autenticadas.

### Mediciones estáticas de activos y límites de rendimiento

Los tamaños y bytes gzip se midieron con Python, gzip nivel 6 por archivo y suma por página. No representan cabeceras, negociación HTTP, HTML, latencia, caché caliente, fuentes, imágenes o peticiones AJAX. Las cifras por página provienen de los enlaces en las plantillas y el mapa de consolidación de `includes/SGCE_Layout.php:56–127,175–226`. El mapa por pantalla es una estimación estática del conjunto de recursos. Se asumieron marcadores CSRF y actividad en pantallas autenticadas cuando el layout los solicita; cada marcador puede quitar un recurso según la sesión.

| Pantalla | CSS (n · B · gzip B) | JS (n · B · gzip B) |
|---|---:|---:|
| Login | 8 · 1,127,242 · 167,368 | 1 · 1,135 · 421 |
| Inicio administrador | 9 · 1,403,431 · 204,378 | 7 · 127,628 · 36,351 |
| Docentes | 9 · 1,403,431 · 204,378 | 14 · 169,522 · 47,652 |
| Grupos, Alumnos y Asignaciones | 9 · 1,403,431 · 204,378 | 16 · 199,844 · 54,214 |
| Materias | 9 · 1,403,431 · 204,378 | 15 · 197,474 · 53,428 |
| Expedientes (listado) | 9 · 1,403,431 · 204,378 | 13 · 175,109 · 47,566 |
| Expediente (historial) | 8 · 1,381,905 · 200,649 | 10 · 162,031 · 44,521 |
| Bitácora | 9 · 1,403,431 · 204,378 | 14 · 179,360 · 49,063 |
| Avisos | 8 · 1,381,905 · 200,649 | 10 · 156,946 · 42,819 |
| Actividad | 10 · 1,410,957 · 206,491 | 9 · 158,604 · 43,439 |
| Configuración | 9 · 1,386,844 · 202,089 | 10 · 169,435 · 45,172 |
| Usuarios | 10 · 1,407,094 · 205,715 | 8 · 155,580 · 42,127 |
| Periodos | 10 · 1,387,642 · 202,546 | 7 · 127,628 · 36,351 |
| Conducta | 8 · 1,381,905 · 200,649 | 11 · 165,299 · 45,300 |
| Planeaciones administración | 8 · 1,381,905 · 200,649 | 9 · 164,430 · 44,477 |
| Respaldos | 8 · 1,381,905 · 200,649 | 10 · 159,939 · 43,653 |
| Migración | 8 · 1,381,905 · 200,649 | 9 · 155,788 · 42,296 |
| Reportes administración | 8 · 1,381,905 · 200,649 | 10 · 157,110 · 42,827 |
| Portal docente | 8 · 1,127,859 · 167,287 | 8 · 128,308 · 36,713 |
| Evaluar grupo | 11 · 1,194,228 · 178,689 | 10 · 135,976 · 39,092 |
| Pase de lista | 10 · 1,189,813 · 177,372 | 11 · 176,069 · 47,111 |
| Planeaciones docente | 9 · 1,187,375 · 176,596 | 8 · 131,237 · 37,492 |
| Consulta familiar de calificaciones y asistencia | 8 · 1,134,139 · 167,899 | 4 · 43,915 · 10,337 |
| Mi cuenta | 9 · 1,131,522 · 168,624 | 7 · 127,628 · 36,351 |
| Activar | 8 · 1,127,242 · 167,368 | 7 · 127,329 · 36,199 |
| Recuperar / Confirmar correo | 8 · 1,127,242 · 167,368 | 0 · 0 · 0 |
| Nueva contraseña | 8 · 1,127,242 · 167,368 | 1 · 888 · 459 |
| Avances docentes (estilos inline) | 0 · 0 · 0 | 0 · 0 · 0 |
| Actualizador web (estilos inline) | 0 · 0 · 0 | 0 · 0 · 0 |

El preload de Font Awesome sólido suma 156400 B y Poppins normal latino 7884 B. Poppins declara `font-display: swap` (`assets/vendor/poppins/5.0.8/poppins-local.css:5`). Los favicons observados pesan 33425 B (ICO) y 6574 B (PNG, enlace Apple). El preload es sin condición y cada fuente adicional depende de unicode-range y uso efectivo. No se observó un CDN en el layout principal. El precargado usa la URL del `@font-face` (`includes/SGCE_Layout.php:11–22`); JS compartido sale con `defer` (`includes/SGCE_UI.php:35–37`). CSS/JS locales reciben versión y tiempo de modificación (`src/Foundation/Version.php:24–35`). Los recursos sin URL versionada del mismo modo pueden permanecer con `immutable` 180 días según `.htaccess:66–67`.

| Activo propio | B | gzip B | `!important` literal |
|---|---:|---:|---:|
| `assets/css/calendario-academico.css` | 4415 | 1317 | 0 |
| `assets/css/captura-excel.css` | 2438 | 776 | 0 |
| `assets/css/cuenta-seguridad.css` | 3663 | 1337 | 2 |
| `assets/css/modules/actividad-admin.css` | 7526 | 2113 | 2 |
| `assets/css/modules/area-docente.css` | 4280 | 1256 | 17 |
| `assets/css/modules/cron-status.css` | 4939 | 1440 | 0 |
| `assets/css/periodos-acciones.css` | 1322 | 580 | 0 |
| `assets/css/sgce-admin-bundle.min.css` | 258326 | 34618 | 3561 |
| `assets/css/sgce-bundle.min.css` | 281367 | 41178 | 3270 |
| `assets/css/sgce-design-system.css` | 89407 | 13532 | 1196 |
| `assets/css/sgce-docente-bundle.min.css` | 59516 | 9309 | 693 |
| `assets/css/sgce-installer-release.css` | 7165 | 1776 | 25 |
| `assets/css/sgce-installer.min.css` | 4078 | 1272 | 0 |
| `assets/css/sgce-public-bundle.min.css` | 10560 | 1868 | 68 |
| `assets/css/sgce-release.css` | 363433 | 50155 | 3749 |
| `assets/css/sgce-report-print.css` | 5591 | 1786 | 3 |
| `assets/css/sgce-reporting-ui.css` | 21526 | 3729 | 274 |
| `assets/css/sgce-responsive-bundle.min.css` | 49811 | 7194 | 834 |
| `assets/js/Asistencia.js` | 16130 | 3458 | 0 |
| `assets/js/AvisosAdmin.js` | 616 | 307 | 0 |
| `assets/js/Calificar.js` | 3989 | 1215 | 0 |
| `assets/js/ConductaAdmin.js` | 4718 | 1291 | 0 |
| `assets/js/ConfiguracionAdmin.js` | 11907 | 2360 | 0 |
| `assets/js/ConsultaPadre.js` | 1621 | 647 | 0 |
| `assets/js/Instalar.js` | 27359 | 5621 | 0 |
| `assets/js/PlaneacionesAdmin.js` | 8850 | 2350 | 0 |
| `assets/js/ReportesAdmin.js` | 1322 | 531 | 0 |
| `assets/js/admin/AdminCore.js` | 440 | 228 | 0 |
| `assets/js/admin/AdminEditModals.js` | 16875 | 4010 | 0 |
| `assets/js/admin/AdminInputs.js` | 2645 | 778 | 0 |
| `assets/js/admin/AdminReportExports.js` | 4251 | 1497 | 0 |
| `assets/js/admin/AdminSearchableSelects.js` | 27952 | 5776 | 0 |
| `assets/js/admin/AdminServerFilters.js` | 13324 | 3262 | 0 |
| `assets/js/admin/AdminTableLayout.js` | 2370 | 786 | 0 |
| `assets/js/admin/HistorialPaginacion.js` | 2200 | 897 | 0 |
| `assets/js/cuenta-seguridad.js` | 888 | 459 | 0 |
| `assets/js/index.js` | 1135 | 421 | 0 |
| `assets/js/modules/actividad-admin.js` | 3024 | 1312 | 0 |
| `assets/js/shared/actividad.js` | 1187 | 611 | 0 |
| `assets/js/shared/autosubmit.js` | 208 | 169 | 0 |
| `assets/js/shared/bootstrap-modals.js` | 2510 | 799 | 0 |
| `assets/js/shared/confirm-modal.js` | 17176 | 3873 | 0 |
| `assets/js/shared/csrf.js` | 750 | 385 | 0 |
| `assets/js/shared/file-picker.js` | 3609 | 1141 | 0 |
| `assets/js/shared/maestro-empty-state.js` | 680 | 362 | 0 |
| `assets/js/shared/notifications.js` | 3528 | 992 | 0 |
| `assets/js/shared/operacion.js` | 11741 | 3393 | 0 |
| `assets/js/shared/responsive-tables.js` | 10814 | 2922 | 0 |
| `assets/js/shared/sgce-report-print.js` | 857 | 389 | 0 |
| `assets/js/shared/theme.js` | 1948 | 685 | 0 |

### Optimizaciones y comprobación de rendimiento pendiente

| Orden | Cambio | Antes medido o evidencia | Después esperado | Producción y prueba |
|---|---|---|---|---|
| 1 | Comprobar compresión y caché efectivas en servidor de pruebas | Bytes en las tablas. Apache declara módulos opcionales en `.htaccess:51–57,66–81`; el fragmento Nginx `docs/nginx/sgce-production.conf:1–45` no configura compresión. | Si un servidor transmite sin compresión, el gzip local ilustra magnitud. Para `sgce-release.css`, 363433 → 50155 B (~86 % en la simulación). Cabeceras efectivas y Brotli **NO MEDIDOS**. | Cuidado en ventana breve de recarga y verificación de la capa real. Revisar `Content-Encoding`, `Vary: Accept-Encoding`, `Cache-Control`, `ETag` y evitar compresión doble en el proxy/origen. |
| 2 | Eliminar escaneos y referencias repetidos por AJAX, mantener estado de filtros | `assets/js/admin/AdminServerFilters.js:125–134` invoca tres veces tanto el refresco directo como el evento; `responsive-tables.js:190–192,278` consume ambos. Véanse UI-09 y UI-16. | Un refresco de la región cambiada por respuesta y número estable de handlers. Tiempo/heap **ESTIMADOS**. | Cambio de código, prueba de 30 filtros, teclado y despliegue reversible. |
| 3 | Reducir conjuntos CSS y fuente sólida, medir cobertura | CSS en la tabla. El layout precarga 156400 B de FA sólido en todas las páginas con head base. | **ESTIMADO**. El ahorro máximo de no incluir esa fuente sería 156400 B en una pantalla sin iconos; una pantalla con iconos seguiría solicitándola si no se crea subconjunto. Separar por rutas requiere medir cobertura y comprobar iconos dinámicos. | Esfuerzo medio/alto, mantener iconos/estados de emergencia y reglas de terceros. No retirar selectores protegidos basándose solo en búsqueda literal. |
| 4 | Reducir esperas con la sesión PHP abierta en procesos largos | `includes/SGCE_Seguridad.php:48`, `modules/Asistencia.php:8`, no se encontró `session_write_close` en los módulos PHP vigentes de la búsqueda. | Con handler por archivos **POSIBLE** que se serialicen acciones de la misma sesión; cerrar la sesión cuando se terminaron escrituras reduce contención. | Cuidado. Operaciones que escriben previa Excel, flash o CSRF necesitan sesión. Usar streaming con la sesión cerrada solo después del último cambio o guardar temporal/navegar tras liberar. Medir dos tabs en el mismo usuario. |

Apache ya declara `AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript text/javascript application/json image/svg+xml` y su equivalente Brotli condicional. En Nginx usar `gzip on;`, `gzip_vary on;`, `gzip_min_length 1024;` y `gzip_types text/plain text/css application/javascript text/javascript application/json image/svg+xml;` en el bloque que realmente sirve SGCE, tras validar el vhost y confirmar qué capa comprime. Para caché prolongada preferir assets con URL versionada por contenido. Para HTML autenticado preservar `no-store`. En PHP OPcache confirmar primero SAPI y estado real, y solo fijar despliegue con invalidación documentada. No hay TTFB, LCP, CLS, memoria PHP, transferencia HTTP, consultas por ruta ni tiempos de login/logout medidos en esta revisión. El logout confirma con modal y sí elimina token y sesión en `public/Logout.php:21–32,38–55`; la secuencia ya pasa por verificación de usuario y actualizaciones SQL. No retirar trazabilidad solo para reducir tiempo.

### Cobertura UI y temporales

Se cotejaron por completo las dos plantillas principales y formularios de captura, `views/shared/CapturaExcel.php`, `assets/js/Calificar.js`, las secciones funcionales de `assets/js/Asistencia.js`, el layout `includes/SGCE_Layout.php`, los controladores de captura y las ramas de persistencia relacionadas. Las 18 hojas CSS propias y 32 JS propios listados arriba recibieron inventario por bytes, y los JS pasaron `node --check`. Los demás archivos de vistas y módulos usados en la matriz recibieron inspección de marcado, enlaces de recursos, clases y diálogos citados. Los bundles se recorrieron por selectores y breakpoints relevantes. **NO REVISADO línea por línea en esta parte**: reglas no relacionadas de los bundles minificados, todos los cuerpos de JS que no forman parte de los flujos citados, restantes ramas condicionales de cada plantilla, JS/CSS de terceros, HTML generado para perfiles/datos concretos y layout calculado. Los assets de instalador `assets/js/Instalar.js`, `assets/css/sgce-installer.min.css` y `assets/css/sgce-installer-release.css` están en disco, sin referencia literal en un entrypoint operativo actual tras eliminarse `Instalar.php`; confirmar con el empaquetado histórico/limpio antes de excluirlos de cualquier instalación futura.

Temporales de esta revisión: `/tmp/sgce-audit-ui.md`, `/tmp/sgce-audit-ui-chrome/` y `/tmp/sgce-audit-ui-chromium/` (perfiles de intentos de navegador, sin cuentas). `/tmp/sgce-audit-ui-probe.png` no llegó a crearse.

## 16. Inventario de rutas y cobertura

Inventario base con 405 archivos de texto, 40.606 líneas barridas, 452 respaldos o resultados derivados, 22 entradas privadas y 5 binarios. Uno de los binarios es el contenedor PHP que sí pasó lint. También se enumeran las rutas de terceros.

- `SGCE_1.0.250_INSTALACION_LIMPIA.zip` · SHA-256 `61e8f4707928718124473d6d89c171aa97c924fd482448e2aa9f0b23da5efd22` · 1,656,484 bytes.
- `SGCE_1.0.253_ACTUALIZACION_WEB.zip` · SHA-256 `45e36798cd6c24f9fdbb425d45777680e291707ad6a97ca2fb0ba68953eb4039` · 1,658,242 bytes.

### Manifiesto local desfasado

Archivo distinto (51): `.htaccess`, `DescargarPlaneacionesZip.php`, `README.md`, `VERSION.txt`, `api/admin/opciones.php`, `assets/css/sgce-release.css`, `assets/js/Asistencia.js`, `assets/js/Instalar.js`, `assets/js/admin/AdminSearchableSelects.js`, `assets/js/admin/AdminTableLayout.js`, `assets/js/shared/confirm-modal.js`, `docs/ACTUALIZACION.md`, `docs/INSTALACION.md`, `docs/VALIDACION.md`, `docs/nginx/sgce-production.conf`, `includes/SGCE_Archivos.php`, `includes/SGCE_Configuracion.php`, `includes/SGCE_ErrorHandler.php`, `includes/SGCE_PublicConsultas.php`, `includes/SGCE_Xlsx.php`, `includes/importacion/SGCE_ImportacionXlsx.php`, `modules/Asistencia.php`, `modules/Calificar.php`, `modules/Maestro.php`, `modules/Planeaciones.php`, `modules/PlaneacionesAdmin.php`, `modules/RestaurarBD.php`, `public/ConsultaCalificaciones.php`, `public/ConsultaPadre.php`, `reports/ExportarCargaAcademica.php`, `reports/ExportarDatosBD.php`, `reports/ReportesAdmin.php`, `repositories/AlumnosRepository.php`, `repositories/AsistenciaRepository.php`, `repositories/CalificacionRepository.php`, `repositories/ReportesCatalogosRepository.php`, `services/CalificacionService.php`, `services/admin/ActividadAdminService.php`, `services/importacion/ImportarAlumnosService.php`, `src/Foundation/Version.php`, `tools/production-healthcheck.php`, `views/admin/expedientes.php`, `views/admin/inicio.php`, `views/admin/partials/expedientes_pager.php`, `views/asistencia/PaseLista.php`, `views/asistencia/partials/Header.php`, `views/asistencia/partials/Resumen.php`, `views/calificaciones/CalificarGrupo.php`, `views/calificaciones/partials/Header.php`, `views/calificaciones/partials/Resumen.php`, `views/cuenta/MiCuenta.php`.

Archivo ausente (44): `assets/vendor/bootstrap/5.3.3/LICENSE`, `assets/vendor/bootstrap/5.3.3/css/bootstrap.min.css`, `assets/vendor/bootstrap/5.3.3/js/bootstrap.bundle.min.js`, `assets/vendor/fontawesome/6.5.2/LICENSE.txt`, `assets/vendor/fontawesome/6.5.2/css/all.min.css`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-brands-400.ttf`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-brands-400.woff2`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-regular-400.ttf`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-regular-400.woff2`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.ttf`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.woff2`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-v4compatibility.ttf`, `assets/vendor/fontawesome/6.5.2/webfonts/fa-v4compatibility.woff2`, `assets/vendor/jquery/jquery.min.js`, `assets/vendor/poppins/5.0.8/LICENSE`, `assets/vendor/poppins/5.0.8/files/poppins-latin-300-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-300-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-400-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-400-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-500-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-500-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-600-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-600-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-700-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-700-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-800-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-800-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-900-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-900-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-300-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-300-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-400-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-400-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-500-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-500-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-600-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-600-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-700-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-700-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-800-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-800-normal.woff2`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-900-normal.woff`, `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-900-normal.woff2`, `assets/vendor/poppins/5.0.8/poppins-local.css`.

### Rastros y comentarios

- `includes/SGCE_Archivos.php` — 434 ERROR_LOG(.
- `includes/importacion/SGCE_ImportacionArchivos.php` — 43 ERROR_LOG(.
- `modules/RestaurarBD.php` — 46 ERROR_LOG(.
- `public/index.php` — 44 ERROR_LOG(, 121 ERROR_LOG(.
- `services/importacion/ImportarAlumnosService.php` — 15 ERROR_LOG(, 177 ERROR_LOG(.
- `services/importacion/ImportarAsignacionesService.php` — 57 ERROR_LOG(, 173 ERROR_LOG(.
- `services/importacion/ImportarDocentesService.php` — 13 ERROR_LOG(, 120 ERROR_LOG(.
- `services/importacion/ImportarGruposService.php` — 13 ERROR_LOG(, 107 ERROR_LOG(.
- `services/importacion/ImportarMateriasService.php` — 13 ERROR_LOG(, 116 ERROR_LOG(.
- `tools/auditar_css.js` — 149 CONSOLE.LOG(.
- `tools/proteger_reglas.js` — 42 CONSOLE.LOG(.
- `includes/SGCE_Cuentas.php` — 87 TEMPORAL.

El listado incluye logging operativo candidato a conservar con controles de privacidad. El barrido de marcadores se restringe a comentarios con patrones reconocibles.

### Rutas por directorio

Claves **A** barrido de texto, **L** sintaxis comprobada, **I** inventario y metadatos, **P** privado, **B** respaldo o derivado, **E** excluido. Las líneas indican tamaño del archivo. El método no implica revisión semántica íntegra.

#### Raíz

- `.git/` — E, 0 B
- `.gitignore` — A, 452 B, 25 líneas
- `.htaccess` — A, 3,144 B, 82 líneas
- `.user.ini` — A, 366 B, 17 líneas
- `AGENTS.md` — A, 2,723 B, 20 líneas
- `AGENTS.md.pre-inicio-mixto.bak` — B, 2,592 B
- `AGENTS.md.pre-restaurar-panel.bak` — B, 2,160 B
- `AUDITORIA_INTEGRAL_SGCE.md` — A, 73,338 B, 430 líneas
- `ActivarCuenta.php` — AL, 80 B, 3 líneas
- `ActividadAdmin.php` — AL, 81 B, 3 líneas
- `ActividadPing.php` — AL, 80 B, 3 líneas
- `ActualizarSGCE.php` — AL, 6,257 B, 141 líneas
- `Admin.php` — AL, 72 B, 3 líneas
- `Asistencia.php` — AL, 77 B, 3 líneas
- `AvanceAsistenciaDocente.php` — AL, 90 B, 3 líneas
- `AvanceCalificacionesDocente.php` — AL, 94 B, 3 líneas
- `AvisosAdmin.php` — AL, 78 B, 3 líneas
- `CHECKSUMS.sha256` — A, 39,545 B, 400 líneas
- `CSS-AUDITORIA.md` — A, 12,526 B, 99 líneas
- `CSS-AUDITORIA.md.pre-protegidos.bak` — B, 9,853 B
- `Calificar.php` — AL, 76 B, 3 líneas
- `ConductaAdmin.php` — AL, 80 B, 3 líneas
- `ConfiguracionAdmin.php` — AL, 85 B, 3 líneas
- `ConfirmarCorreo.php` — AL, 82 B, 3 líneas
- `ConsultaCalificaciones.php` — AL, 88 B, 3 líneas
- `ConsultaPadre.php` — AL, 79 B, 3 líneas
- `DescargarPlaneacion.php` — AL, 86 B, 3 líneas
- `DescargarPlaneacionesZip.php` — AL, 5,251 B, 59 líneas
- `ExportarActividad.php` — AL, 82 B, 3 líneas
- `ExportarAlumno.php` — AL, 81 B, 3 líneas
- `ExportarAsistencia.php` — AL, 85 B, 3 líneas
- `ExportarAsistenciaIndividual.php` — AL, 95 B, 3 líneas
- `ExportarBoletaPublica.php` — AL, 88 B, 3 líneas
- `ExportarCalificaciones.php` — AL, 89 B, 3 líneas
- `ExportarCargaAcademica.php` — AL, 89 B, 3 líneas
- `ExportarConducta.php` — AL, 83 B, 3 líneas
- `ExportarConductaAlumno.php` — AL, 89 B, 3 líneas
- `ExportarConsultaAsistencia.php` — AL, 93 B, 3 líneas
- `ExportarDatosBD.php` — AL, 82 B, 3 líneas
- `ExportarErroresImportacion.php` — AL, 93 B, 3 líneas
- `ExportarHistorialAlumno.php` — AL, 90 B, 3 líneas
- `ExportarKardexAlumno.php` — AL, 87 B, 3 líneas
- `ExportarListado.php` — AL, 82 B, 3 líneas
- `ExportarPlaneaciones.php` — AL, 3,019 B, 47 líneas
- `ExportarPlaneaciones.php.pre-fase4.bak` — B, 3,178 B
- `HistorialAlumno.php` — AL, 82 B, 3 líneas
- `Importar.php` — AL, 75 B, 3 líneas
- `Instalar.php.pre-fase1.bak` — B, 56,468 B
- `LEEME_ACTUALIZACION_WEB.txt` — A, 2,216 B, 37 líneas
- `Logout.php` — AL, 72 B, 3 líneas
- `Maestro.php` — AL, 74 B, 3 líneas
- `MiCuenta.php` — AL, 75 B, 3 líneas
- `MigracionAdmin.php` — AL, 81 B, 3 líneas
- `PeriodosAdmin.php` — AL, 80 B, 3 líneas
- `Planeaciones.php` — AL, 79 B, 3 líneas
- `PlaneacionesAdmin.php` — AL, 84 B, 3 líneas
- `README.md` — A, 452 B, 8 líneas
- `REVISION-FINAL.md` — A, 7,156 B, 72 líneas
- `RecuperarPassword.php` — AL, 84 B, 3 líneas
- `ReportesAdmin.php` — AL, 80 B, 3 líneas
- `RespaldoBD.php` — AL, 77 B, 3 líneas
- `RespaldoCompleto.php` — AL, 83 B, 3 líneas
- `RestablecerPassword.php` — AL, 86 B, 3 líneas
- `RestaurarBD.php` — AL, 78 B, 3 líneas
- `SGCE_1.0.250_INSTALACION_LIMPIA.zip` — I, 1,656,484 B
- `SGCE_1.0.253_ACTUALIZACION_WEB.zip` — I, 1,658,242 B
- `UI-ANALISIS.md` — A, 39,808 B, 259 líneas
- `UI-ESTADO.md` — A, 8,988 B, 64 líneas
- `UI-LAYOUT.md` — A, 10,540 B, 82 líneas
- `UI-LAYOUT.md.pre-alinear-columnas.bak` — B, 7,512 B
- `UI-LAYOUT.md.pre-alturas.bak` — B, 3,885 B
- `UI-LAYOUT.md.pre-corregir-alturas.bak` — B, 7,296 B
- `UI-LAYOUT.md.pre-fase7.bak` — B, 13,510 B
- `UI-MODALES.md` — A, 9,467 B, 52 líneas
- `UsuariosAdmin.php` — AL, 80 B, 3 líneas
- `VERSION.txt` — A, 8 B, 1 líneas
- `composer.json` — AL, 993 B, 36 líneas
- `index.php` — AL, 71 B, 3 líneas

#### `api/`

- `.htaccess` — A, 75 B, 4 líneas
- `index.html` — A, 14 B, 1 líneas

#### `api/admin/`

- `_partial.php` — AL, 3,199 B, 76 líneas
- `_partial.php.pre-fase2.bak` — B, 2,627 B
- `_partial.php.pre-fase7.bak` — B, 3,221 B
- `alumnos.php` — AL, 101 B, 4 líneas
- `alumnos.php.pre-fase7.bak` — B, 116 B
- `asignaciones.php` — AL, 106 B, 4 líneas
- `asignaciones.php.pre-fase7.bak` — B, 126 B
- `bitacora.php` — AL, 102 B, 4 líneas
- `bitacora.php.pre-fase7.bak` — B, 118 B
- `expedientes.php` — AL, 105 B, 4 líneas
- `expedientes.php.pre-fase7.bak` — B, 124 B
- `grupos.php` — AL, 100 B, 4 líneas
- `grupos.php.pre-fase7.bak` — B, 114 B
- `index.html` — A, 14 B, 1 líneas
- `maestros.php` — AL, 102 B, 4 líneas
- `maestros.php.pre-fase7.bak` — B, 118 B
- `materias.php` — AL, 102 B, 4 líneas
- `materias.php.pre-fase7.bak` — B, 118 B
- `opciones.php` — AL, 4,147 B, 74 líneas
- `progreso-operacion.php` — AL, 694 B, 22 líneas

#### `app/`

- `.htaccess` — A, 442 B, 17 líneas
- `autoload.php` — AL, 1,189 B, 33 líneas
- `bootstrap.php` — AL, 588 B, 16 líneas
- `index.html` — A, 121 B, 1 líneas

#### `assets/`

- `vendor/` — E, 0 B

#### `assets/css/`

- `calendario-academico.css` — A, 4,415 B, 8 líneas
- `captura-excel.css` — A, 2,438 B, 140 líneas
- `cuenta-seguridad.css` — A, 3,663 B, 6 líneas
- `periodos-acciones.css` — A, 1,322 B, 33 líneas
- `sgce-admin-bundle.min.css` — A, 258,326 B, 15 líneas
- `sgce-bundle.min.css` — A, 281,367 B, 3 líneas
- `sgce-design-system.css` — A, 89,407 B, 1719 líneas
- `sgce-docente-bundle.min.css` — A, 59,516 B, 5 líneas
- `sgce-installer-release.css` — A, 7,165 B, 332 líneas
- `sgce-installer.min.css` — A, 4,078 B, 1 líneas
- `sgce-public-bundle.min.css` — A, 10,560 B, 1 líneas
- `sgce-release.css` — A, 363,433 B, 5332 líneas
- `sgce-release.css.actividad-redisenada.bak` — B, 167,992 B
- `sgce-release.css.ajuste-boton-conducta.bak` — B, 161,639 B
- `sgce-release.css.ajuste-select-asistencia.bak` — B, 324,117 B
- `sgce-release.css.alineacion-conducta.bak` — B, 160,154 B
- `sgce-release.css.alineacion-contenedores.bak` — B, 161,561 B
- `sgce-release.css.antes-alinear-cabeceras.bak` — B, 196,934 B
- `sgce-release.css.antes-alinear-menu.bak` — B, 184,442 B
- `sgce-release.css.antes-botones-revision.bak` — B, 190,075 B
- `sgce-release.css.antes-color-historial.bak` — B, 192,630 B
- `sgce-release.css.antes-diseno-compacto-planeaciones.bak` — B, 326,787 B
- `sgce-release.css.antes-etiquetas-planeaciones.bak` — B, 184,646 B
- `sgce-release.css.antes-historial-tarjetas.bak` — B, 190,269 B
- `sgce-release.css.antes-homologar-botones.bak` — B, 184,525 B
- `sgce-release.css.antes-modales-planeaciones.bak` — B, 185,986 B
- `sgce-release.css.antes-opciones-azules.bak` — B, 185,826 B
- `sgce-release.css.antes-unificar-modales.bak` — B, 192,630 B
- `sgce-release.css.asignaciones-compacto.bak` — B, 123,813 B
- `sgce-release.css.asignaciones-separador.bak` — B, 125,178 B
- `sgce-release.css.asistencia-compacta.bak` — B, 315,445 B
- `sgce-release.css.bak` — B, 233,049 B
- `sgce-release.css.botones-alineados-reportes.bak` — B, 167,307 B
- `sgce-release.css.botones-filtros-actividad.bak` — B, 174,404 B
- `sgce-release.css.botones-reportes.bak` — B, 163,534 B
- `sgce-release.css.calificaciones-compactas.bak` — B, 310,532 B
- `sgce-release.css.calificaciones-nombres.bak` — B, 314,045 B
- `sgce-release.css.campos-conducta.bak` — B, 161,595 B
- `sgce-release.css.ciclo-reportes-borde.bak` — B, 167,493 B
- `sgce-release.css.cierre-sesion-rojo.bak` — B, 309,541 B
- `sgce-release.css.colores-actividad.bak` — B, 171,707 B
- `sgce-release.css.conducta-botones-modales.bak` — B, 144,123 B
- `sgce-release.css.conducta-colores-final.bak` — B, 149,516 B
- `sgce-release.css.conducta-compacta.bak` — B, 148,302 B
- `sgce-release.css.conducta-espacios.bak` — B, 159,810 B
- `sgce-release.css.conducta-franja.bak` — B, 159,049 B
- `sgce-release.css.conducta-homologacion.bak` — B, 136,609 B
- `sgce-release.css.conducta-modal-alineacion.bak` — B, 153,270 B
- `sgce-release.css.conducta-modal-compacta.bak` — B, 150,360 B
- `sgce-release.css.conducta-paginador.bak` — B, 143,302 B
- `sgce-release.css.conducta-tabla.bak` — B, 139,849 B
- `sgce-release.css.configuracion-compacta.bak` — B, 344,689 B
- `sgce-release.css.configuracion-tarjetas-alineadas.bak` — B, 341,838 B
- `sgce-release.css.cron-tarjetas-simetricas.bak` — B, 343,254 B
- `sgce-release.css.cuatro-reportes.bak` — B, 175,016 B
- `sgce-release.css.distribucion-reportes.bak` — B, 166,800 B
- `sgce-release.css.ejemplo-restaurado.bak` — B, 159,432 B
- `sgce-release.css.estado-calendario.bak` — B, 159,398 B
- `sgce-release.css.estados-ancho.bak` — B, 136,156 B
- `sgce-release.css.expediente-tipografia.bak` — B, 134,715 B
- `sgce-release.css.expedientes-altura.bak` — B, 128,766 B
- `sgce-release.css.expedientes-paginacion.bak` — B, 129,660 B
- `sgce-release.css.expedientes.bak` — B, 125,206 B
- `sgce-release.css.filtrar-conducta.bak` — B, 161,833 B
- `sgce-release.css.filtro-ambar.bak` — B, 161,938 B
- `sgce-release.css.filtro-azul.bak` — B, 163,074 B
- `sgce-release.css.filtros-docentes-compactos.bak` — B, 173,162 B
- `sgce-release.css.filtros-fila.bak` — B, 184,337 B
- `sgce-release.css.formato-una-linea.bak` — B, 159,427 B
- `sgce-release.css.franja-reportes.bak` — B, 163,074 B
- `sgce-release.css.historial-alumno.bak` — B, 129,972 B
- `sgce-release.css.historial-simetria.bak` — B, 133,464 B
- `sgce-release.css.homologacion-controles-cuenta-migracion.bak` — B, 338,141 B
- `sgce-release.css.hover-reportes-condicion.bak` — B, 168,062 B
- `sgce-release.css.hover-reportes-corregido.bak` — B, 167,482 B
- `sgce-release.css.iconos-modales.bak` — B, 156,097 B
- `sgce-release.css.importar.bak` — B, 157,142 B
- `sgce-release.css.kpis-actividad-compactos.bak` — B, 170,481 B
- `sgce-release.css.lectura-unificada.bak` — B, 170,792 B
- `sgce-release.css.login-color-institucional.bak` — B, 336,853 B
- `sgce-release.css.login-redisenado.bak` — B, 333,661 B
- `sgce-release.css.menu-flotante-planeaciones.bak` — B, 182,077 B
- `sgce-release.css.movimiento-reportes.bak` — B, 167,308 B
- `sgce-release.css.opciones-planeaciones.bak` — B, 179,021 B
- `sgce-release.css.panel-compacto.bak` — B, 123,276 B
- `sgce-release.css.panel-hover.bak` — B, 123,767 B
- `sgce-release.css.panel-inicio.bak` — B, 117,171 B
- `sgce-release.css.panel-mas-compacto.bak` — B, 123,451 B
- `sgce-release.css.planeaciones-botones-iguales.bak` — B, 332,780 B
- `sgce-release.css.pre-ajuste-inicio.bak` — B, 360,142 B
- `sgce-release.css.pre-ajustes-final.bak` — B, 357,466 B
- `sgce-release.css.pre-alinear-columnas.bak` — B, 93,762 B
- `sgce-release.css.pre-altura-avisos.bak` — B, 96,047 B
- `sgce-release.css.pre-alturas.bak` — B, 92,175 B
- `sgce-release.css.pre-anchos-materias.bak` — B, 90,199 B
- `sgce-release.css.pre-busqueda-amplia.bak` — B, 91,938 B
- `sgce-release.css.pre-busqueda-select.bak` — B, 103,663 B
- `sgce-release.css.pre-color-horas.bak` — B, 91,938 B
- `sgce-release.css.pre-corregir-alturas.bak` — B, 93,731 B
- `sgce-release.css.pre-estados-modales.bak` — B, 100,617 B
- `sgce-release.css.pre-fase25.bak` — B, 346,823 B
- `sgce-release.css.pre-fase5-revision.bak` — B, 355,654 B
- `sgce-release.css.pre-fase5.bak` — B, 350,768 B
- `sgce-release.css.pre-fase7.bak` — B, 357,651 B
- `sgce-release.css.pre-filtros-materias.bak` — B, 89,959 B
- `sgce-release.css.pre-franja-calendario.bak` — B, 96,464 B
- `sgce-release.css.pre-franjas.bak` — B, 95,276 B
- `sgce-release.css.pre-homologacion.bak` — B, 72,932 B
- `sgce-release.css.pre-homologar-acciones-alumnos.bak` — B, 96,922 B
- `sgce-release.css.pre-homologar-asignaciones.bak` — B, 104,119 B
- `sgce-release.css.pre-homologar-materias.bak` — B, 84,265 B
- `sgce-release.css.pre-importar-grupos.bak` — B, 94,537 B
- `sgce-release.css.pre-inicio-mixto.bak` — B, 359,066 B
- `sgce-release.css.pre-layout.bak` — B, 88,701 B
- `sgce-release.css.pre-menu-modales.bak` — B, 81,611 B
- `sgce-release.css.pre-modal-salida.bak` — B, 359,284 B
- `sgce-release.css.pre-quitar-filtro-estado.bak` — B, 90,078 B
- `sgce-release.css.pre-restaurar-panel.bak` — B, 360,440 B
- `sgce-release.css.pre-revision-visual.bak` — B, 350,747 B
- `sgce-release.css.pre-select-ambar.bak` — B, 72,066 B
- `sgce-release.css.pre-select-neutral.bak` — B, 77,484 B
- `sgce-release.css.pre-tabla-asignaciones.bak` — B, 112,223 B
- `sgce-release.css.pre-tamano-modales.bak` — B, 114,129 B
- `sgce-release.css.rediseno-planeaciones.bak` — B, 175,108 B
- `sgce-release.css.rediseno-reportes.bak` — B, 164,538 B
- `sgce-release.css.reporte-azul.bak` — B, 323,374 B
- `sgce-release.css.restaurar-iconos-asistencia.bak` — B, 326,314 B
- `sgce-release.css.resumen-calificaciones.bak` — B, 314,073 B
- `sgce-release.css.resumen-colores.bak` — B, 314,698 B
- `sgce-release.css.resumen-estados.bak` — B, 160,318 B
- `sgce-release.css.resumen-planeaciones.bak` — B, 180,815 B
- `sgce-release.css.select-resumen-asistencia.bak` — B, 319,516 B
- `sgce-release.css.selectores-tarjetas.bak` — B, 175,016 B
- `sgce-release.css.tabla-actividad-compacta.bak` — B, 169,809 B
- `sgce-release.css.tarjetas-reportes-hover.bak` — B, 166,800 B
- `sgce-release.css.textarea-conducta.bak` — B, 161,807 B
- `sgce-release.css.tipografia-filtros-actividad.bak` — B, 173,991 B
- `sgce-release.css.usuarios-botones-contadores.bak` — B, 251,595 B
- `sgce-release.css.usuarios-premium.bak` — B, 245,933 B
- `sgce-report-print.css` — A, 5,591 B, 167 líneas
- `sgce-report-print.css.encabezado.bak` — B, 5,098 B
- `sgce-report-print.css.homologacion.bak` — B, 5,111 B
- `sgce-report-print.css.pre-fase4.bak` — B, 5,171 B
- `sgce-reporting-ui.css` — A, 21,526 B, 506 líneas
- `sgce-reporting-ui.css.pre-fase7.bak` — B, 21,602 B
- `sgce-responsive-bundle.min.css` — A, 49,811 B, 17 líneas

#### `assets/css/modules/`

- `actividad-admin.css` — A, 7,526 B, 53 líneas
- `area-docente.css` — A, 4,280 B, 189 líneas
- `cron-status.css` — A, 4,939 B, 10 líneas

#### `assets/js/`

- `Asistencia.js` — AL, 16,130 B, 347 líneas
- `Asistencia.js.select-resumen-asistencia.bak` — B, 16,224 B
- `AvisosAdmin.js` — AL, 616 B, 18 líneas
- `Calificar.js` — AL, 3,989 B, 112 líneas
- `ConductaAdmin.js` — AL, 4,718 B, 83 líneas
- `ConductaAdmin.js.conducta-homologacion.bak` — B, 3,839 B
- `ConfiguracionAdmin.js` — AL, 11,907 B, 190 líneas
- `ConsultaPadre.js` — AL, 1,621 B, 35 líneas
- `Instalar.js` — AL, 27,359 B, 468 líneas
- `PlaneacionesAdmin.js` — AL, 8,850 B, 165 líneas
- `PlaneacionesAdmin.js.antes-alinear-menu.bak` — B, 7,373 B
- `PlaneacionesAdmin.js.menu-flotante-planeaciones.bak` — B, 5,777 B
- `PlaneacionesAdmin.js.pre-fase25.bak` — B, 8,146 B
- `ReportesAdmin.js` — AL, 1,322 B, 30 líneas
- `ReportesAdmin.js.pre-ajustes-final.bak` — B, 1,371 B
- `ReportesAdmin.js.pre-fase25.bak` — B, 620 B
- `cuenta-seguridad.js` — AL, 888 B, 25 líneas
- `index.js` — AL, 1,135 B, 25 líneas
- `index.js.login-redisenado.bak` — B, 1,134 B
- `index.js.pre-fase1.bak` — B, 1,583 B

#### `assets/js/admin/`

- `AdminClientPagination.js.pre-fase7.bak` — B, 11,098 B
- `AdminCore.js` — AL, 440 B, 9 líneas
- `AdminEditModals.js` — AL, 16,875 B, 326 líneas
- `AdminInputs.js` — AL, 2,645 B, 13 líneas
- `AdminReportExports.js` — AL, 4,251 B, 110 líneas
- `AdminReportExports.js.conducta-portal.bak` — B, 4,231 B
- `AdminReportExports.js.expediente-portal.bak` — B, 4,208 B
- `AdminSearchableSelects.js` — AL, 27,952 B, 523 líneas
- `AdminSearchableSelects.js.pre-asignaciones.bak` — B, 21,876 B
- `AdminSearchableSelects.js.pre-busqueda-flexible.bak` — B, 22,012 B
- `AdminSearchableSelects.js.pre-busqueda.bak` — B, 20,673 B
- `AdminSearchableSelects.js.pre-fase2.bak` — B, 22,577 B
- `AdminSearchableSelects.js.pre-fase25.bak` — B, 27,518 B
- `AdminSearchableSelects.js.pre-select-neutral.bak` — B, 18,499 B
- `AdminServerFilters.js` — AL, 13,324 B, 312 líneas
- `AdminServerFilters.js.pre-fase2.bak` — B, 12,969 B
- `AdminTableLayout.js` — AL, 2,370 B, 72 líneas
- `AdminUtils.js.pre-fase7.bak` — B, 2,778 B
- `HistorialPaginacion.js` — AL, 2,200 B, 37 líneas
- `HistorialPaginacion.js.portal.bak` — B, 2,133 B
- `index.html` — A, 122 B, 2 líneas

#### `assets/js/modules/`

- `actividad-admin.js` — AL, 3,024 B, 47 líneas
- `actividad-admin.js.pre-fase1.bak` — B, 2,494 B

#### `assets/js/shared/`

- `actividad.js` — AL, 1,187 B, 26 líneas
- `autosubmit.js` — AL, 208 B, 5 líneas
- `bootstrap-modals.js` — AL, 2,510 B, 48 líneas
- `confirm-modal.js` — AL, 17,176 B, 350 líneas
- `confirm-modal.js.pre-ajustes-final.bak` — B, 16,386 B
- `confirm-modal.js.pre-fase25.bak` — B, 15,828 B
- `confirm-modal.js.pre-modal-salida.bak` — B, 16,671 B
- `csrf.js` — AL, 750 B, 16 líneas
- `file-picker.js` — AL, 3,609 B, 93 líneas
- `maestro-empty-state.js` — AL, 680 B, 15 líneas
- `notifications.js` — AL, 3,528 B, 106 líneas
- `operacion.js` — AL, 11,741 B, 259 líneas
- `operacion.js.pre-progreso-servidor.bak` — B, 9,550 B
- `responsive-tables.js` — AL, 10,814 B, 291 líneas
- `sgce-report-print.js` — AL, 857 B, 30 líneas
- `theme.js` — AL, 1,948 B, 37 líneas

#### `assets/media/img/`

- `.htaccess` — A, 363 B, 13 líneas
- `favicon.ico` — I, 33,425 B
- `favicon.png` — I, 6,574 B
- `index.html` — A, 57 B, 1 líneas

#### `config/`

- `.htaccess` — A, 442 B, 17 líneas
- `Conexion.php` — AL, 3,896 B, 78 líneas
- `database.local.example.php` — AL, 792 B, 20 líneas
- `database.local.php` — P, 695 B
- `database.php` — AL, 2,057 B, 45 líneas
- `index.html` — A, 57 B, 1 líneas

#### `cron/`

- `.htaccess` — A, 442 B, 17 líneas
- `archivar_asistencias.php` — AL, 1,374 B, 36 líneas
- `archivar_bitacora.php` — AL, 1,346 B, 36 líneas
- `backup_diario.php` — AL, 1,685 B, 40 líneas
- `backup_semanal.php` — AL, 1,693 B, 40 líneas
- `index.html` — A, 57 B, 1 líneas
- `mantenimiento_diario.php` — AL, 2,297 B, 60 líneas
- `metricas_sistema.php` — AL, 1,443 B, 25 líneas
- `recordatorios_academicos.php` — AL, 2,968 B, 53 líneas

#### `docs/`

- `ACTUALIZACION.md` — A, 2,551 B, 14 líneas
- `AUDITORIA.md` — A, 1,351 B, 16 líneas
- `CAMBIOS-1.0.253.md` — A, 1,406 B, 9 líneas
- `INSTALACION.md` — A, 2,911 B, 36 líneas
- `INSTALACION.md.pre-fase6.bak` — B, 1,510 B
- `VALIDACION.md` — A, 2,113 B, 33 líneas

#### `docs/nginx/`

- `sgce-production.conf` — A, 1,903 B, 45 líneas
- `sgce-storage-deny.conf.pre-fase7.bak` — B, 1,731 B

#### `includes/`

- `.htaccess` — A, 442 B, 17 líneas
- `SGCE_Academico.php` — AL, 20,114 B, 350 líneas
- `SGCE_Academico.php.calificaciones.bak` — B, 20,209 B
- `SGCE_Academico.php.pre-fase7.bak` — B, 20,221 B
- `SGCE_AcademicoAsignaciones.php` — AL, 11,135 B, 173 líneas
- `SGCE_AcademicoKardex.php` — AL, 14,513 B, 251 líneas
- `SGCE_AcademicoKardex.php.calificaciones.bak` — B, 14,549 B
- `SGCE_AcademicoKardex.php.pre-fase7.bak` — B, 14,561 B
- `SGCE_AcademicoMaterias.php` — AL, 11,949 B, 195 líneas
- `SGCE_AcademicoMaterias.php.pre-fase2.bak` — B, 12,471 B
- `SGCE_AcademicoMaterias.php.pre-fase7.bak` — B, 13,185 B
- `SGCE_AcademicoMigracion.php` — AL, 205 B, 4 líneas
- `SGCE_Actividad.php` — AL, 6,889 B, 115 líneas
- `SGCE_AdminViewContext.php` — AL, 4,060 B, 76 líneas
- `SGCE_AdminViewContext.php.pre-fase2.bak` — B, 3,956 B
- `SGCE_Archivos.php` — AL, 28,487 B, 637 líneas
- `SGCE_Archivos.php.pre-fase25.bak` — B, 23,020 B
- `SGCE_Archivos.php.pre-fase4.bak` — B, 25,739 B
- `SGCE_Archivos.php.pre-progreso-firma.bak` — B, 24,177 B
- `SGCE_Archivos.php.pre-progreso-servidor.bak` — B, 23,280 B
- `SGCE_BaseDatos.php` — AL, 2,094 B, 48 líneas
- `SGCE_Bitacora.php` — AL, 1,115 B, 21 líneas
- `SGCE_CalificacionesCalendario.php` — AL, 8,775 B, 143 líneas
- `SGCE_CalificacionesCalendario.php.pre-fase7.bak` — B, 12,672 B
- `SGCE_CapturaExcel.php` — AL, 8,206 B, 139 líneas
- `SGCE_Componentes.php` — AL, 967 B, 13 líneas
- `SGCE_Configuracion.php` — AL, 15,899 B, 336 líneas
- `SGCE_Correo.php` — AL, 10,034 B, 205 líneas
- `SGCE_CronEstado.php` — AL, 5,457 B, 117 líneas
- `SGCE_Cuentas.php` — AL, 29,565 B, 477 líneas
- `SGCE_Cumplimiento.php` — AL, 3,658 B, 34 líneas
- `SGCE_ErrorHandler.php` — AL, 5,205 B, 92 líneas
- `SGCE_Helpers.php` — AL, 915 B, 29 líneas
- `SGCE_Importacion.php` — AL, 625 B, 14 líneas
- `SGCE_ImportacionReportes.php` — AL, 1,806 B, 41 líneas
- `SGCE_Layout.php` — AL, 12,961 B, 259 líneas
- `SGCE_Layout.php.pre-fase1.bak` — B, 12,138 B
- `SGCE_Layout.php.pre-fase2.bak` — B, 13,183 B
- `SGCE_Layout.php.pre-fase25.bak` — B, 12,920 B
- `SGCE_Mantenimiento.php` — AL, 9,697 B, 200 líneas
- `SGCE_Mantenimiento.php.pre-fase3a.bak` — B, 7,650 B
- `SGCE_Mantenimiento.php.pre-fase3b.bak` — B, 9,537 B
- `SGCE_MetricasSistema.php` — AL, 4,893 B, 82 líneas
- `SGCE_Pdf.php` — AL, 23,240 B, 460 líneas
- `SGCE_Pdf.php.pre-fase4.bak` — B, 20,790 B
- `SGCE_Pdf.php.pre-fase7.bak` — B, 23,382 B
- `SGCE_PlaneacionesExport.php` — AL, 4,449 B, 70 líneas
- `SGCE_PlaneacionesHelper.php` — AL, 9,982 B, 178 líneas
- `SGCE_Progreso.php` — AL, 2,616 B, 55 líneas
- `SGCE_Progreso.php.pre-progreso-temporal.bak` — B, 2,675 B
- `SGCE_PublicConsultas.php` — AL, 22,663 B, 507 líneas
- `SGCE_PublicConsultas.php.pre-fase1.bak` — B, 21,775 B
- `SGCE_PublicConsultas.php.pre-fase3a.bak` — B, 21,839 B
- `SGCE_RecordatoriosAcademicos.php` — AL, 16,642 B, 249 líneas
- `SGCE_Reportes.php` — AL, 11,326 B, 189 líneas
- `SGCE_Reportes.php.impresion.bak` — B, 8,658 B
- `SGCE_Reportes.php.pre-fase1.bak` — B, 8,747 B
- `SGCE_Reportes.php.pre-fase4.bak` — B, 8,755 B
- `SGCE_SearchHelpers.php` — AL, 3,229 B, 66 líneas
- `SGCE_SearchHelpers.php.pre-fase2.bak` — B, 2,300 B
- `SGCE_SearchHelpers.php.pre-fase7.bak` — B, 3,502 B
- `SGCE_Seguridad.php` — AL, 23,099 B, 513 líneas
- `SGCE_Texto.php` — AL, 1,813 B, 36 líneas
- `SGCE_UI.php` — AL, 13,671 B, 315 líneas
- `SGCE_UI.php.cache-activos-asistencia.bak` — B, 11,574 B
- `SGCE_UI.php.conducta-homologacion.bak` — B, 11,332 B
- `SGCE_UI.php.impresion-version.bak` — B, 11,296 B
- `SGCE_UI.php.menu-planeaciones-cache.bak` — B, 11,362 B
- `SGCE_UI.php.portal-version.bak` — B, 11,213 B
- `SGCE_UI.php.pre-cache-select.bak` — B, 10,918 B
- `SGCE_UI.php.pre-fase1.bak` — B, 11,662 B
- `SGCE_UI.php.pre-fase2.bak` — B, 10,873 B
- `SGCE_UI.php.pre-fase25.bak` — B, 11,088 B
- `SGCE_UI.php.pre-fase3b.bak` — B, 11,454 B
- `SGCE_Xlsx.php` — AL, 18,836 B, 283 líneas
- `SGCE_Xlsx.php.pre-fase4.bak` — B, 12,748 B
- `index.html` — A, 57 B, 1 líneas

#### `includes/importacion/`

- `SGCE_ImportacionArchivos.php` — AL, 4,850 B, 114 líneas
- `SGCE_ImportacionAsignaciones.php` — AL, 13,755 B, 280 líneas
- `SGCE_ImportacionAsignaciones.php.pre-fase7-formato.bak` — B, 13,756 B
- `SGCE_ImportacionAsignaciones.php.pre-fase7.bak` — B, 15,209 B
- `SGCE_ImportacionAsignaciones.php.pre-progreso-servidor.bak` — B, 15,043 B
- `SGCE_ImportacionCsv.php` — AL, 1,781 B, 49 líneas
- `SGCE_ImportacionCsv.php.pre-fase4.bak` — B, 940 B
- `SGCE_ImportacionDocentes.php` — AL, 1,165 B, 32 líneas
- `SGCE_ImportacionPrevia.php` — AL, 4,112 B, 63 líneas
- `SGCE_ImportacionReportesFinales.php` — AL, 263 B, 7 líneas
- `SGCE_ImportacionValidadores.php` — AL, 5,614 B, 124 líneas
- `SGCE_ImportacionXlsx.php` — AL, 13,523 B, 334 líneas
- `SGCE_ImportacionXlsx.php.pre-fase4.bak` — B, 12,405 B

#### `install/`

- `.htaccess` — A, 439 B, 17 líneas
- `SGCE.sql.pre-fase3b.bak` — B, 40,775 B
- `actualizar-1.0.251.php` — AL, 4,017 B, 80 líneas
- `actualizar-1.0.253.php` — AL, 4,939 B, 94 líneas
- `index.html` — A, 57 B, 1 líneas

#### `install/actualizador-web-1.0.253/`

- `.htaccess` — A, 63 B, 3 líneas
- `esquema.php` — AL, 3,700 B, 67 líneas
- `motor.php` — AL, 19,544 B, 426 líneas
- `paquete.php` — IL, 1,691,484 B
- `vista.php` — AL, 16,067 B, 350 líneas

#### `modules/`

- `.htaccess` — A, 442 B, 17 líneas
- `ActivarCuenta.php` — AL, 2,832 B, 46 líneas
- `ActividadAdmin.php` — AL, 2,173 B, 35 líneas
- `ActividadAdmin.php.actividad-redisenada.bak` — B, 1,432 B
- `ActividadAdmin.php.lectura-unificada.bak` — B, 2,116 B
- `ActividadAdmin.php.pre-fase2.bak` — B, 2,490 B
- `ActividadPing.php` — AL, 656 B, 11 líneas
- `Admin.php` — AL, 1,408 B, 33 líneas
- `Admin.php.pre-fase1.bak` — B, 1,246 B
- `Asistencia.php` — AL, 7,018 B, 105 líneas
- `Asistencia.php.pre-fase3a.bak` — B, 5,761 B
- `AvisosAdmin.php` — AL, 629 B, 23 líneas
- `Calificar.php` — AL, 4,350 B, 68 líneas
- `Calificar.php.pre-fase3a.bak` — B, 3,446 B
- `ConductaAdmin.php` — AL, 32,517 B, 360 líneas
- `ConductaAdmin.php.cancelar-subtitulo.bak` — B, 29,761 B
- `ConductaAdmin.php.colores-semanticos.bak` — B, 29,703 B
- `ConductaAdmin.php.conducta-homologacion.bak` — B, 25,255 B
- `ConductaAdmin.php.pre-fase2.bak` — B, 31,377 B
- `ConductaAdmin.php.pre-fase25.bak` — B, 31,763 B
- `ConductaAdmin.php.pre-fase3b.bak` — B, 31,828 B
- `ConductaAdmin.php.resumen-estados.bak` — B, 29,861 B
- `ConductaAdmin.php.tabla-resumen.bak` — B, 30,038 B
- `ConfiguracionAdmin.php` — AL, 628 B, 12 líneas
- `ConfirmarCorreo.php` — AL, 2,438 B, 52 líneas
- `DescargarPlaneacion.php` — AL, 2,619 B, 46 líneas
- `ExportarErroresImportacion.php` — AL, 2,764 B, 61 líneas
- `HistorialAlumno.php` — AL, 23,408 B, 375 líneas
- `HistorialAlumno.php.bak` — B, 22,427 B
- `HistorialAlumno.php.botones-cabecera.bak` — B, 22,016 B
- `HistorialAlumno.php.conducta-paginacion.bak` — B, 21,019 B
- `HistorialAlumno.php.etiqueta-exportar.bak` — B, 22,101 B
- `HistorialAlumno.php.formatos.bak` — B, 21,383 B
- `HistorialAlumno.php.paginacion.bak` — B, 18,851 B
- `HistorialAlumno.php.paginador-comun.bak` — B, 23,866 B
- `HistorialAlumno.php.pre-fase25.bak` — B, 22,427 B
- `HistorialAlumno.php.pre-fase3a.bak` — B, 22,446 B
- `HistorialAlumno.php.pre-fase3b.bak` — B, 22,183 B
- `HistorialAlumno.php.pre-revision-filtro.bak` — B, 23,408 B
- `HistorialAlumno.php.pre-revision-visual.bak` — B, 23,403 B
- `Importar.php` — AL, 2,599 B, 73 líneas
- `Importar.php.pre-fase25.bak` — B, 2,478 B
- `Importar.php.pre-progreso-servidor.bak` — B, 2,474 B
- `Maestro.php` — AL, 15,737 B, 339 líneas
- `Maestro.php.pre-fase1.bak` — B, 13,667 B
- `MiCuenta.php` — AL, 3,981 B, 51 líneas
- `MigracionAdmin.php` — AL, 26,077 B, 301 líneas
- `MigracionAdmin.php.pre-fase1.bak` — B, 25,976 B
- `MigracionAdmin.php.pre-fase25.bak` — B, 26,010 B
- `PeriodosAdmin.php` — AL, 26,126 B, 394 líneas
- `PeriodosAdmin.php.pre-fase2.bak` — B, 25,954 B
- `PeriodosAdmin.php.pre-layout.bak` — B, 25,899 B
- `Planeaciones.php` — AL, 25,805 B, 328 líneas
- `Planeaciones.php.antes-diseno-compacto-planeaciones.bak` — B, 26,122 B
- `Planeaciones.php.pre-fase1.bak` — B, 26,814 B
- `Planeaciones.php.pre-fase3a.bak` — B, 26,849 B
- `PlaneacionesAdmin.php` — AL, 52,150 B, 559 líneas
- `PlaneacionesAdmin.php.antes-alinear-menu.bak` — B, 48,917 B
- `PlaneacionesAdmin.php.antes-historial-tarjetas.bak` — B, 49,218 B
- `PlaneacionesAdmin.php.antes-iconos-resumen.bak` — B, 48,912 B
- `PlaneacionesAdmin.php.antes-unificar-modales.bak` — B, 49,740 B
- `PlaneacionesAdmin.php.filtros-fila.bak` — B, 48,941 B
- `PlaneacionesAdmin.php.menu-flotante-planeaciones.bak` — B, 48,814 B
- `PlaneacionesAdmin.php.opciones-planeaciones.bak` — B, 47,546 B
- `PlaneacionesAdmin.php.pre-fase2.bak` — B, 51,749 B
- `PlaneacionesAdmin.php.pre-fase25.bak` — B, 52,063 B
- `PlaneacionesAdmin.php.rediseno-planeaciones.bak` — B, 47,260 B
- `PlaneacionesAdmin.php.resumen-planeaciones.bak` — B, 47,604 B
- `RecuperarPassword.php` — AL, 1,974 B, 36 líneas
- `RestablecerPassword.php` — AL, 6,246 B, 121 líneas
- `RestaurarBD.php` — AL, 27,907 B, 496 líneas
- `RestaurarBD.php.pre-fase1.bak` — B, 24,639 B
- `RestaurarBD.php.pre-fase25.bak` — B, 24,674 B
- `RestaurarBD.php.pre-progreso-servidor.bak` — B, 24,708 B
- `UsuariosAdmin.php` — AL, 575 B, 11 líneas
- `index.html` — A, 57 B, 1 líneas

#### `modules/admin/`

- `.htaccess` — A, 160 B, 8 líneas
- `AdminAcciones.php` — AL, 30,644 B, 398 líneas
- `AdminDatos.php` — AL, 8,831 B, 171 líneas
- `AdminDatos.php.evitar-consulta-grupos-duplicada.bak` — B, 6,522 B
- `AdminDatos.php.pre-fase1.bak` — B, 6,597 B
- `AdminDatos.php.pre-fase2.bak` — B, 6,696 B
- `AdminVista.php` — AL, 4,909 B, 90 líneas
- `AdminVista.php.pre-fase1.bak` — B, 4,913 B
- `AdminVista.php.pre-layout.bak` — B, 4,981 B
- `index.html` — A, 57 B, 1 líneas

#### `public/`

- `.htaccess` — A, 442 B, 17 líneas
- `ConsultaCalificaciones.php` — AL, 17,878 B, 287 líneas
- `ConsultaCalificaciones.php.pre-fase1.bak` — B, 17,689 B
- `ConsultaPadre.php` — AL, 23,237 B, 360 líneas
- `ConsultaPadre.php.pre-fase1.bak` — B, 22,904 B
- `Logout.php` — AL, 1,262 B, 59 líneas
- `index.html` — A, 57 B, 1 líneas
- `index.php` — AL, 5,452 B, 133 líneas

#### `reports/`

- `.htaccess` — A, 442 B, 17 líneas
- `AvanceAsistenciaDocente.php` — AL, 5,317 B, 42 líneas
- `AvanceAsistenciaDocente.php.pre-fase3a.bak` — B, 5,288 B
- `AvanceCalificacionesDocente.php` — AL, 5,917 B, 58 líneas
- `ExportarActividad.php` — AL, 8,754 B, 74 líneas
- `ExportarActividad.php.pre-fase2.bak` — B, 8,761 B
- `ExportarAlumno.php` — AL, 5,168 B, 70 líneas
- `ExportarAlumno.php.formatos.bak` — B, 4,572 B
- `ExportarAlumno.php.pre-fase3a.bak` — B, 5,099 B
- `ExportarAsistencia.php` — AL, 6,784 B, 79 líneas
- `ExportarAsistencia.php.pre-fase3a.bak` — B, 11,919 B
- `ExportarAsistencia.php.pre-fase4.bak` — B, 12,157 B
- `ExportarAsistenciaIndividual.php` — AL, 3,761 B, 54 líneas
- `ExportarAsistenciaIndividual.php.formatos.bak` — B, 4,487 B
- `ExportarAsistenciaIndividual.php.pre-fase3a.bak` — B, 5,162 B
- `ExportarAsistenciaIndividual.php.pre-fase4.bak` — B, 5,221 B
- `ExportarBoletaPublica.php` — AL, 3,373 B, 73 líneas
- `ExportarCalificaciones.php` — AL, 11,736 B, 174 líneas
- `ExportarCalificaciones.php.pre-fase4.bak` — B, 22,279 B
- `ExportarCargaAcademica.php` — AL, 4,841 B, 22 líneas
- `ExportarConducta.php` — AL, 2,204 B, 45 líneas
- `ExportarConducta.php.conducta-homologacion.bak` — B, 1,842 B
- `ExportarConducta.php.pre-fase2.bak` — B, 2,587 B
- `ExportarConducta.php.pre-fase4.bak` — B, 2,636 B
- `ExportarConductaAlumno.php` — AL, 2,406 B, 48 líneas
- `ExportarConductaAlumno.php.formatos.bak` — B, 1,960 B
- `ExportarConductaAlumno.php.pre-fase4.bak` — B, 2,716 B
- `ExportarConsultaAsistencia.php` — AL, 4,127 B, 71 líneas
- `ExportarDatosBD.php` — AL, 6,741 B, 146 líneas
- `ExportarDatosBD.php.pre-fase4.bak` — B, 6,460 B
- `ExportarDatosBD.php.pre-progreso-servidor.bak` — B, 5,832 B
- `ExportarHistorialAlumno.php` — AL, 5,912 B, 113 líneas
- `ExportarHistorialAlumno.php.formatos.bak` — B, 5,357 B
- `ExportarKardexAlumno.php` — AL, 1,244 B, 27 líneas
- `ExportarKardexAlumno.php.pre-fase4.bak` — B, 1,987 B
- `ExportarListado.php` — AL, 9,263 B, 86 líneas
- `ExportarListado.php.pre-fase4.bak` — B, 8,472 B
- `ReportesAdmin.php` — AL, 37,401 B, 299 líneas
- `ReportesAdmin.php.avance-asistencia.bak` — B, 31,300 B
- `ReportesAdmin.php.avance-docente.bak` — B, 29,505 B
- `ReportesAdmin.php.distribucion-reportes.bak` — B, 29,606 B
- `ReportesAdmin.php.formatos-directos.bak` — B, 33,958 B
- `ReportesAdmin.php.orden-avance-asistencia.bak` — B, 33,957 B
- `ReportesAdmin.php.pre-ajustes-final.bak` — B, 35,827 B
- `ReportesAdmin.php.pre-fase1.bak` — B, 34,866 B
- `ReportesAdmin.php.pre-fase25.bak` — B, 34,900 B
- `ReportesAdmin.php.pre-fase4.bak` — B, 36,034 B
- `ReportesAdmin.php.pre-fase5.bak` — B, 36,202 B
- `ReportesAdmin.php.rediseno-reportes.bak` — B, 27,852 B
- `ReportesAdmin.php.selectores-tarjetas.bak` — B, 33,120 B
- `RespaldoBD.php` — AL, 4,224 B, 92 líneas
- `RespaldoCompleto.php` — AL, 6,311 B, 113 líneas
- `RespaldoCompleto.php.pre-progreso-servidor.bak` — B, 5,709 B
- `index.html` — A, 57 B, 1 líneas

#### `repositories/`

- `.htaccess` — A, 442 B, 17 líneas
- `AlumnosRepository.php` — AL, 3,832 B, 58 líneas
- `AlumnosRepository.php.pre-fase2.bak` — B, 4,935 B
- `AlumnosRepository.php.pre-fase7-formato.bak` — B, 3,745 B
- `AlumnosRepository.php.pre-fase7.bak` — B, 4,969 B
- `AsignacionesRepository.php` — AL, 5,241 B, 71 líneas
- `AsignacionesRepository.php.pre-fase2.bak` — B, 5,115 B
- `AsistenciaRepository.php` — AL, 5,500 B, 115 líneas
- `AsistenciaRepository.php.existe-fecha.bak` — B, 2,867 B
- `AsistenciaRepository.php.pre-fase3b.bak` — B, 2,869 B
- `BitacoraRepository.php` — AL, 4,425 B, 89 líneas
- `BitacoraRepository.php.pre-fase4.bak` — B, 3,716 B
- `CalificacionRepository.php` — AL, 1,621 B, 35 líneas
- `ConductaRepository.php` — AL, 11,301 B, 152 líneas
- `ConductaRepository.php.paginacion.bak` — B, 9,432 B
- `ConductaRepository.php.pre-fase2.bak` — B, 9,529 B
- `ConductaRepository.php.pre-fase3b.bak` — B, 10,388 B
- `MateriasRepository.php` — AL, 4,221 B, 60 líneas
- `MateriasRepository.php.pre-fase2.bak` — B, 4,214 B
- `ReportesAcademicosRepository.php` — AL, 3,563 B, 26 líneas
- `ReportesCatalogosRepository.php` — AL, 8,591 B, 126 líneas
- `ReportesCatalogosRepository.php.pre-fase2.bak` — B, 6,924 B
- `ReportesCatalogosRepository.php.pre-fase4.bak` — B, 6,044 B
- `ReportesRepository.php` — AL, 358 B, 9 líneas
- `SGCE_RepositoryLoader.php` — AL, 730 B, 19 líneas
- `index.html` — A, 57 B, 1 líneas

#### `services/`

- `.htaccess` — A, 442 B, 17 líneas
- `AlumnoService.php` — AL, 574 B, 9 líneas
- `AlumnoService.php.pre-fase7-formato.bak` — B, 575 B
- `AlumnoService.php.pre-fase7.bak` — B, 707 B
- `AsistenciaService.php` — AL, 6,837 B, 123 líneas
- `AsistenciaService.php.pre-fase3a.bak` — B, 6,024 B
- `AsistenciaService.php.rendimiento-pase.bak` — B, 6,032 B
- `CalificacionService.php` — AL, 6,888 B, 118 líneas
- `CalificacionService.php.pre-fase3a.bak` — B, 5,679 B
- `CalificacionService.php.promedio-panel.bak` — B, 5,622 B
- `CalificacionService.php.rendimiento-captura.bak` — B, 5,436 B
- `ConductaService.php` — AL, 13,602 B, 224 líneas
- `ConductaService.php.conducta-homologacion.bak` — B, 12,768 B
- `ConductaService.php.paginacion.bak` — B, 12,726 B
- `ConductaService.php.pre-fase3a.bak` — B, 13,451 B
- `ConductaService.php.pre-fase3b.bak` — B, 13,730 B
- `ConductaService.php.pre-fase7.bak` — B, 13,794 B
- `GrupoService.php` — AL, 5,371 B, 114 líneas
- `GrupoService.php.pre-fase2.bak` — B, 1,972 B
- `MaestroService.php` — AL, 1,983 B, 45 líneas
- `MaestroService.php.pre-fase2.bak` — B, 756 B
- `ReporteService.php` — AL, 4,796 B, 68 líneas
- `SGCE_ServiceLoader.php` — AL, 916 B, 25 líneas
- `index.html` — A, 57 B, 1 líneas

#### `services/admin/`

- `.htaccess` — A, 14 B, 1 líneas
- `ActividadAdminService.php` — AL, 14,496 B, 222 líneas
- `ActividadAdminService.php.pre-fase1.bak` — B, 8,359 B
- `ActividadAdminService.php.pre-fase2.bak` — B, 7,925 B
- `ActividadPresentacion.php` — AL, 4,561 B, 50 líneas
- `ActividadPresentacion.php.paginacion-actividad.bak` — B, 7,499 B
- `ActividadPresentacion.php.pre-fase2.bak` — B, 7,502 B
- `AvisosAdminService.php` — AL, 5,617 B, 129 líneas
- `ConfiguracionAdminService.php` — AL, 25,278 B, 306 líneas
- `UsuariosAdminService.php` — AL, 13,878 B, 232 líneas
- `UsuariosAdminService.php.pre-fase2.bak` — B, 13,800 B
- `index.html` — A, 122 B, 2 líneas

#### `services/importacion/`

- `.htaccess` — A, 75 B, 4 líneas
- `ImportarAlumnosService.php` — AL, 10,613 B, 209 líneas
- `ImportarAlumnosService.php.pre-progreso-servidor.bak` — B, 9,000 B
- `ImportarAsignacionesService.php` — AL, 10,769 B, 188 líneas
- `ImportarAsignacionesService.php.pre-fase25.bak` — B, 10,331 B
- `ImportarAsignacionesService.php.pre-progreso-servidor.bak` — B, 10,323 B
- `ImportarDocentesService.php` — AL, 6,427 B, 146 líneas
- `ImportarDocentesService.php.pre-progreso-servidor.bak` — B, 5,979 B
- `ImportarGruposService.php` — AL, 6,616 B, 132 líneas
- `ImportarGruposService.php.pre-progreso-servidor.bak` — B, 6,317 B
- `ImportarMateriasService.php` — AL, 8,140 B, 156 líneas
- `ImportarMateriasService.php.pre-progreso-servidor.bak` — B, 7,839 B
- `index.html` — A, 14 B, 1 líneas

#### `services/migracion/`

- `.htaccess` — A, 19 B, 1 líneas
- `MigracionService.php` — AL, 42,742 B, 693 líneas
- `index.html` — A, 91 B, 1 líneas

#### `src/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 121 B, 1 líneas

#### `src/Foundation/`

- `Path.php` — AL, 961 B, 37 líneas
- `Version.php` — AL, 1,286 B, 42 líneas
- `Version.php.pre-fase1.bak` — B, 364 B
- `index.html` — A, 121 B, 1 líneas

#### `src/Support/`

- `AcademicCalculator.php` — AL, 1,179 B, 35 líneas
- `AcademicCalculator.php.pre-fase7.bak` — B, 1,735 B
- `Search.php` — AL, 1,089 B, 35 líneas
- `Text.php` — AL, 4,008 B, 108 líneas
- `index.html` — A, 121 B, 1 líneas

#### `storage/`

- `.htaccess` — A, 442 B, 17 líneas
- `.sgce_directorios_protegidos_1.0.250.ok` — P, 54 B
- `.sgce_directorios_protegidos_1.0.251.ok` — P, 54 B
- `.sgce_directorios_protegidos_1.0.253.ok` — P, 54 B
- `index.html` — A, 57 B, 1 líneas
- `install.lock` — P, 36 B

#### `storage/backups/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 122 B, 2 líneas

#### `storage/locks/`

- `.htaccess` — A, 442 B, 17 líneas
- `directorios_seguros.lock` — P, 0 B
- `index.html` — A, 57 B, 1 líneas
- `installer_csrf_3c8222bbae093a48b3aa4d9c0d76c4350fc6e43152d64ac536b4d8e94b54bc50.token` — P, 105 B
- `installer_csrf_6b9718643192a1deb5d619f3cd444fc520751425974550f0ee6872cfea22d0f0.token` — P, 105 B
- `installer_csrf_6d049d9f5f28ab8ab68d7bad0a07d2ab3d5f012913827507278a83e7c031c0df.token` — P, 105 B
- `installer_csrf_7c4d2e5d4fa9ba645cfd7b4f298f7aa275eb48cc3f603346ce56793f40b4c373.token` — P, 105 B
- `installer_csrf_97c6517b68a320b667db1f3747376c559c97cb6a51834eca01ef12c0cdd2ef6e.token` — P, 105 B
- `installer_csrf_980a4facb84d9bd6600e346c206e2f7f705a44488a7f09be63dbecf90054f37c.token` — P, 105 B
- `installer_csrf_acc6d1716b465f38314dc4d6d7a5374c76d11c1f6c834d07070d40af3cfedf98.token` — P, 105 B
- `installer_csrf_b61b75be6e393d9207b7aabe771ce6e93b6287df8a7d45343f12510cc6cf4118.token` — P, 105 B
- `installer_csrf_cc5b69d5502c42917bccc0fed36b55ec80c0155d087c98c28143134b181310fb.token` — P, 105 B
- `installer_csrf_e673ffbf4cc59393a5fc951e7fac9d70235671d203587113bd44ea16f6a8ddf0.token` — P, 105 B
- `installer_csrf_ec81e4cc8498ae2e7ae8b666b7bf7b41c3e11eaa487aec7c340bddfea01cfded.token` — P, 105 B
- `installer_csrf_ef3b14d0512f1fbd90ed1f080d9adada2c24addf8137d5719d0a1c2ef5f855df.token` — P, 105 B

#### `storage/logs/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 122 B, 2 líneas
- `sgce-2026-11-27.log` — P, 3,170 B
- `sgce-2026-11-28.log` — P, 1,612 B
- `sgce-2026-11-29.log` — P, 1,229 B
- `sgce-2026-11-30.log` — P, 11,963 B

#### `storage/planeaciones/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 57 B, 1 líneas

#### `storage/tmp_uploads/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 57 B, 1 líneas

#### `storage/tmp_uploads/import_assignments/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 122 B, 2 líneas

#### `storage/tmp_uploads/import_reports/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 122 B, 2 líneas

#### `tools/`

- `.htaccess` — A, 442 B, 17 líneas
- `auditar_css.js` — AL, 11,523 B, 150 líneas
- `index.html` — A, 57 B, 1 líneas
- `medir-shell.js` — AL, 436 B, 9 líneas
- `preparar-produccion.py` — AL, 6,005 B, 125 líneas
- `preparar-produccion.py.pre-fase7.bak` — B, 6,042 B
- `production-healthcheck.php` — AL, 19,239 B, 296 líneas
- `proteger_reglas.js` — AL, 2,439 B, 43 líneas
- `proteger_selectores.py` — AL, 2,143 B, 49 líneas

#### `tools/reportes/`

- `archivos-no-leidos.tsv` — B, 47 B
- `base-antes.txt` — B, 10,778 B
- `comentarios-revisar.tsv` — B, 679 B
- `errores-parser.tsv` — B, 14 B
- `inventario-css.tsv` — B, 1,735 B
- `mapa-consolidacion.tsv` — B, 4,315 B
- `media-repetidas.tsv` — B, 11,116 B
- `posibles-conflictos-estandar.tsv` — B, 22,380 B
- `prefijos-dinamicos.tsv` — B, 2,658 B
- `propiedades-conflictivas.tsv` — B, 179,117 B
- `referencias-carga.tsv` — B, 11,511 B
- `reglas-con-id.tsv` — B, 126,740 B
- `reglas-dudosas-protegidas.tsv` — B, 61,282 B
- `resumen-por-archivo.tsv` — B, 693 B
- `resumen.json` — B, 6,305 B
- `revision-archivos-candidatos.tsv` — B, 15,866 B
- `revision-complementaria-archivos.tsv` — B, 24,950 B
- `revision-complementaria-css.tsv` — B, 190,357 B
- `revision-complementaria-hallazgos-html.tsv` — B, 7,170 B
- `revision-complementaria-matriz.tsv` — B, 95,312 B
- `revision-complementaria-resumen.md` — B, 2,618 B
- `selectores-clases-ids.tsv` — B, 368,212 B
- `selectores-dinamicos.tsv` — B, 70 B
- `selectores-dudosos-protegidos.tsv` — B, 20,438 B
- `selectores-duplicados.tsv` — B, 254,869 B
- `selectores-sin-uso-probable.tsv` — B, 25,082 B
- `selectores-sin-uso-revisado.tsv` — B, 22,669 B
- `selectores-usados.tsv` — B, 343,200 B

#### `views/`

- `.htaccess` — A, 442 B, 17 líneas
- `index.html` — A, 57 B, 1 líneas

#### `views/admin/`

- `alumnos.php` — AL, 18,439 B, 258 líneas
- `alumnos.php.ejemplo-restaurado.bak` — B, 18,487 B
- `alumnos.php.formato-una-linea.bak` — B, 18,545 B
- `alumnos.php.importar.bak` — B, 18,313 B
- `alumnos.php.pre-homologar-acciones-alumnos.bak` — B, 17,871 B
- `alumnos.php.pre-select-neutral.bak` — B, 17,709 B
- `asignaciones.php` — AL, 29,570 B, 354 líneas
- `asignaciones.php.pre-fase2.bak` — B, 30,308 B
- `asignaciones.php.pre-homologar-asignaciones.bak` — B, 31,341 B
- `asignaciones.php.pre-select-neutral.bak` — B, 31,152 B
- `bitacora.php` — AL, 11,756 B, 144 líneas
- `bitacora.php.pre-fase2.bak` — B, 11,607 B
- `bitacora.php.pre-fase25.bak` — B, 11,652 B
- `expedientes.php` — AL, 6,612 B, 105 líneas
- `expedientes.php.homologacion.bak` — B, 7,555 B
- `expedientes.php.pre-fase2.bak` — B, 7,629 B
- `grupos.php` — AL, 13,336 B, 184 líneas
- `grupos.php.bak` — B, 23,982 B
- `grupos.php.ejemplo-restaurado.bak` — B, 22,712 B
- `grupos.php.formato-una-linea.bak` — B, 22,829 B
- `grupos.php.importar.bak` — B, 23,003 B
- `grupos.php.pre-fase2.bak` — B, 22,888 B
- `grupos.php.pre-select-neutral.bak` — B, 22,760 B
- `inicio.php` — AL, 17,554 B, 265 líneas
- `inicio.php.pre-ajuste-inicio.bak` — B, 16,048 B
- `inicio.php.pre-ajustes-final.bak` — B, 16,417 B
- `inicio.php.pre-fase5.bak` — B, 16,529 B
- `inicio.php.pre-inicio-mixto.bak` — B, 17,615 B
- `inicio.php.pre-restaurar-panel.bak` — B, 15,855 B
- `maestros.php` — AL, 8,517 B, 130 líneas
- `maestros.php.ejemplo-restaurado.bak` — B, 12,869 B
- `maestros.php.formato-una-linea.bak` — B, 12,929 B
- `maestros.php.importar.bak` — B, 12,981 B
- `maestros.php.pre-fase2.bak` — B, 13,023 B
- `materias.php` — AL, 19,730 B, 228 líneas
- `materias.php.ejemplo-restaurado.bak` — B, 19,571 B
- `materias.php.formato-una-linea.bak` — B, 19,630 B
- `materias.php.iconos-modales.bak` — B, 19,796 B
- `materias.php.importar.bak` — B, 19,804 B
- `materias.php.pre-homologar-materias.bak` — B, 19,924 B
- `materias.php.pre-quitar-filtro-estado.bak` — B, 20,381 B
- `materias.php.pre-select-neutral.bak` — B, 19,735 B

#### `views/admin/actividad/`

- `Index.php` — AL, 17,452 B, 78 líneas
- `Index.php.actividad-redisenada.bak` — B, 15,301 B
- `Index.php.boton-cron.bak` — B, 17,298 B
- `Index.php.buscar-primero.bak` — B, 17,463 B
- `Index.php.colores-actividad.bak` — B, 17,298 B
- `Index.php.cron-lectura-separada.bak` — B, 16,219 B
- `Index.php.lectura-unificada.bak` — B, 16,760 B
- `Index.php.orden-resumen-actividad.bak` — B, 17,463 B
- `Index.php.paginacion-actividad.bak` — B, 17,039 B
- `Index.php.pre-fase2.bak` — B, 17,478 B
- `Index.php.sin-alertas-redundantes.bak` — B, 17,058 B

#### `views/admin/avisos/`

- `.htaccess` — A, 14 B, 1 líneas
- `Index.php` — AL, 12,686 B, 212 líneas
- `Index.php.pre-fase25.bak` — B, 12,749 B
- `Index.php.pre-layout.bak` — B, 11,316 B
- `Index.php.pre-texto-guardar.bak` — B, 11,331 B
- `index.html` — A, 122 B, 2 líneas

#### `views/admin/configuracion/`

- `.htaccess` — A, 14 B, 1 líneas
- `Index.php` — AL, 25,243 B, 239 líneas
- `Index.php.pre-fase1.bak` — B, 25,214 B
- `index.html` — A, 122 B, 2 líneas

#### `views/admin/partials/`

- `alumnos_modals.php` — AL, 2,384 B, 38 líneas
- `alumnos_modals.php.pre-homologar-acciones-alumnos.bak` — B, 2,018 B
- `alumnos_modals.php.pre-select-neutral.bak` — B, 1,991 B
- `alumnos_pager.php` — AL, 208 B, 3 líneas
- `alumnos_tbody.php` — AL, 2,675 B, 31 líneas
- `alumnos_tbody.php.pre-homologar-acciones-alumnos.bak` — B, 2,513 B
- `asignaciones_modals.php` — AL, 2,302 B, 32 líneas
- `asignaciones_modals.php.pre-fase2.bak` — B, 2,377 B
- `asignaciones_modals.php.pre-homologar-asignaciones.bak` — B, 2,027 B
- `asignaciones_modals.php.pre-select-neutral.bak` — B, 2,000 B
- `asignaciones_pager.php` — AL, 217 B, 3 líneas
- `asignaciones_tbody.php` — AL, 4,311 B, 53 líneas
- `asignaciones_tbody.php.pre-homologar-asignaciones.bak` — B, 4,948 B
- `bitacora_count.php` — AL, 254 B, 4 líneas
- `bitacora_pager.php` — AL, 275 B, 3 líneas
- `bitacora_tbody.php` — AL, 2,616 B, 38 líneas
- `expedientes_pager.php` — AL, 592 B, 11 líneas
- `expedientes_tbody.php` — AL, 1,814 B, 25 líneas
- `grupos_modals.php` — AL, 4,874 B, 65 líneas
- `grupos_pager.php` — AL, 207 B, 4 líneas
- `grupos_tbody.php` — AL, 5,983 B, 58 líneas
- `maestros_modals.php` — AL, 3,100 B, 50 líneas
- `maestros_pager.php` — AL, 217 B, 4 líneas
- `maestros_tbody.php` — AL, 2,688 B, 30 líneas
- `materias_modals.php` — AL, 2,466 B, 35 líneas
- `materias_modals.php.pre-homologar-materias.bak` — B, 2,054 B
- `materias_modals.php.pre-select-neutral.bak` — B, 2,027 B
- `materias_pager.php` — AL, 213 B, 3 líneas
- `materias_tbody.php` — AL, 3,337 B, 34 líneas
- `materias_tbody.php.iconos-modales.bak` — B, 3,229 B
- `materias_tbody.php.pre-homologar-materias.bak` — B, 3,150 B

#### `views/admin/usuarios/`

- `.htaccess` — A, 14 B, 1 líneas
- `Index.php` — AL, 17,026 B, 213 líneas
- `Index.php.bak` — B, 14,569 B
- `index.html` — A, 122 B, 2 líneas

#### `views/asistencia/`

- `PaseLista.php` — AL, 913 B, 15 líneas
- `PaseLista.php.select-resumen-asistencia.bak` — B, 690 B

#### `views/asistencia/partials/`

- `AvisoExistente.php` — AL, 303 B, 2 líneas
- `FiltroFecha.php` — AL, 694 B, 2 líneas
- `Formulario.php` — AL, 15,857 B, 179 líneas
- `Formulario.php.ajuste-select-asistencia.bak` — B, 15,822 B
- `Formulario.php.restaurar-iconos-asistencia.bak` — B, 15,840 B
- `Formulario.php.select-resumen-asistencia.bak` — B, 14,832 B
- `Header.php` — AL, 508 B, 8 líneas
- `Resumen.php` — AL, 716 B, 11 líneas

#### `views/calificaciones/`

- `CalificarGrupo.php` — AL, 824 B, 11 líneas

#### `views/calificaciones/partials/`

- `Alertas.php` — AL, 819 B, 5 líneas
- `Formulario.php` — AL, 5,159 B, 57 líneas
- `Formulario.php.resumen-calificaciones.bak` — B, 3,899 B
- `Header.php` — AL, 341 B, 7 líneas
- `Resumen.php` — AL, 470 B, 10 líneas

#### `views/configuracion/partials/`

- `index.html` — A, 122 B, 2 líneas

#### `views/cuenta/`

- `.htaccess` — A, 160 B, 8 líneas
- `Activar.php` — AL, 3,500 B, 19 líneas
- `Activar.php.confirmacion-sesion.bak` — B, 3,056 B
- `ConfirmarCorreo.php` — AL, 1,735 B, 6 líneas
- `ConfirmarCorreo.php.pre-fase1.bak` — B, 1,715 B
- `MiCuenta.php` — AL, 5,241 B, 41 líneas
- `MiCuenta.php.confirmacion-sesion.bak` — B, 4,484 B
- `RecuperarPassword.php` — AL, 1,747 B, 10 líneas
- `RecuperarPassword.php.pre-fase1.bak` — B, 1,727 B
- `RestablecerPassword.php` — AL, 2,631 B, 14 líneas
- `RestablecerPassword.php.pre-fase1.bak` — B, 2,613 B
- `index.html` — A, 71 B, 1 líneas

#### `views/public/`

- `login.php` — AL, 6,211 B, 76 líneas
- `login.php.login-redisenado.bak` — B, 5,831 B
- `login.php.pre-fase1.bak` — B, 6,243 B

#### `views/shared/`

- `CapturaExcel.php` — AL, 4,863 B, 69 líneas
- `EncabezadoDocente.php` — AL, 646 B, 13 líneas
- `ResumenDocente.php` — AL, 659 B, 12 líneas

#### Terceros y directorio inaccesible

- `assets/vendor/bootstrap/5.3.3/LICENSE` — I, 1,093 B.
- `assets/vendor/bootstrap/5.3.3/css/bootstrap.min.css` — I, 232,757 B.
- `assets/vendor/bootstrap/5.3.3/js/bootstrap.bundle.min.js` — I, 80,672 B.
- `assets/vendor/fontawesome/6.5.2/LICENSE.txt` — I, 7,427 B.
- `assets/vendor/fontawesome/6.5.2/css/all.min.css` — I, 103,009 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-brands-400.ttf` — I, 209,128 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-brands-400.woff2` — I, 117,852 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-regular-400.ttf` — I, 67,860 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-regular-400.woff2` — I, 25,392 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.ttf` — I, 420,332 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-solid-900.woff2` — I, 156,400 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-v4compatibility.ttf` — I, 10,832 B.
- `assets/vendor/fontawesome/6.5.2/webfonts/fa-v4compatibility.woff2` — I, 4,792 B.
- `assets/vendor/jquery/jquery.min.js` — I, 86,512 B.
- `assets/vendor/poppins/5.0.8/LICENSE` — I, 4,384 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-300-normal.woff` — I, 10,496 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-300-normal.woff2` — I, 7,840 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-400-normal.woff` — I, 10,528 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-400-normal.woff2` — I, 7,884 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-500-normal.woff` — I, 10,372 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-500-normal.woff2` — I, 7,748 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-600-normal.woff` — I, 10,604 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-600-normal.woff2` — I, 8,000 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-700-normal.woff` — I, 10,432 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-700-normal.woff2` — I, 7,816 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-800-normal.woff` — I, 10,432 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-800-normal.woff2` — I, 7,824 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-900-normal.woff` — I, 10,180 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-900-normal.woff2` — I, 7,632 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-300-normal.woff` — I, 7,308 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-300-normal.woff2` — I, 5,428 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-400-normal.woff` — I, 7,376 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-400-normal.woff2` — I, 5,544 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-500-normal.woff` — I, 7,276 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-500-normal.woff2` — I, 5,452 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-600-normal.woff` — I, 7,352 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-600-normal.woff2` — I, 5,512 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-700-normal.woff` — I, 7,232 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-700-normal.woff2` — I, 5,384 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-800-normal.woff` — I, 7,280 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-800-normal.woff2` — I, 5,476 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-900-normal.woff` — I, 7,084 B.
- `assets/vendor/poppins/5.0.8/files/poppins-latin-ext-900-normal.woff2` — I, 5,248 B.
- `assets/vendor/poppins/5.0.8/poppins-local.css` — I, 3,795 B.

- `storage/locks/sgce-actualizador-04042e92fa9ebd2e7a5d66db/` — E, sin permiso de listar.
- `.git/` — E para inventario interno. Lectura focalizada de metadatos, diferencias, versiones y credenciales históricas.

### Activos propios medidos de forma individual

Gzip a nivel 9 por archivo en este anexo. El capítulo de interfaz usa nivel 6. Ninguna cifra equivale a transferencia observada en HTTP.

| Archivo | Bytes | Bytes gzip 9 | Apariciones de `!important` |
| --- | ---: | ---: | ---: |
| `assets/css/calendario-academico.css` | 4,415 | 1,313 | 0 |
| `assets/css/captura-excel.css` | 2,438 | 773 | 0 |
| `assets/css/cuenta-seguridad.css` | 3,663 | 1,335 | 2 |
| `assets/css/modules/actividad-admin.css` | 7,526 | 2,110 | 2 |
| `assets/css/modules/area-docente.css` | 4,280 | 1,257 | 17 |
| `assets/css/modules/cron-status.css` | 4,939 | 1,435 | 0 |
| `assets/css/periodos-acciones.css` | 1,322 | 579 | 0 |
| `assets/css/sgce-admin-bundle.min.css` | 258,326 | 33,897 | 3,561 |
| `assets/css/sgce-bundle.min.css` | 281,367 | 40,506 | 3,270 |
| `assets/css/sgce-design-system.css` | 89,407 | 13,279 | 1,196 |
| `assets/css/sgce-docente-bundle.min.css` | 59,516 | 9,186 | 693 |
| `assets/css/sgce-installer-release.css` | 7,165 | 1,766 | 25 |
| `assets/css/sgce-installer.min.css` | 4,078 | 1,268 | 0 |
| `assets/css/sgce-public-bundle.min.css` | 10,560 | 1,856 | 68 |
| `assets/css/sgce-release.css` | 363,433 | 49,426 | 3,749 |
| `assets/css/sgce-report-print.css` | 5,591 | 1,785 | 3 |
| `assets/css/sgce-reporting-ui.css` | 21,526 | 3,688 | 274 |
| `assets/css/sgce-responsive-bundle.min.css` | 49,811 | 7,085 | 834 |
| `assets/js/Asistencia.js` | 16,130 | 3,447 | 0 |
| `assets/js/AvisosAdmin.js` | 616 | 307 | 0 |
| `assets/js/Calificar.js` | 3,989 | 1,211 | 0 |
| `assets/js/ConductaAdmin.js` | 4,718 | 1,289 | 0 |
| `assets/js/ConfiguracionAdmin.js` | 11,907 | 2,338 | 0 |
| `assets/js/ConsultaPadre.js` | 1,621 | 647 | 0 |
| `assets/js/Instalar.js` | 27,359 | 5,583 | 0 |
| `assets/js/PlaneacionesAdmin.js` | 8,850 | 2,347 | 0 |
| `assets/js/ReportesAdmin.js` | 1,322 | 531 | 0 |
| `assets/js/admin/AdminCore.js` | 440 | 228 | 0 |
| `assets/js/admin/AdminEditModals.js` | 16,875 | 3,977 | 0 |
| `assets/js/admin/AdminInputs.js` | 2,645 | 775 | 0 |
| `assets/js/admin/AdminReportExports.js` | 4,251 | 1,497 | 0 |
| `assets/js/admin/AdminSearchableSelects.js` | 27,952 | 5,701 | 0 |
| `assets/js/admin/AdminServerFilters.js` | 13,324 | 3,257 | 0 |
| `assets/js/admin/AdminTableLayout.js` | 2,370 | 786 | 0 |
| `assets/js/admin/HistorialPaginacion.js` | 2,200 | 896 | 0 |
| `assets/js/cuenta-seguridad.js` | 888 | 459 | 0 |
| `assets/js/index.js` | 1,135 | 421 | 0 |
| `assets/js/modules/actividad-admin.js` | 3,024 | 1,313 | 0 |
| `assets/js/shared/actividad.js` | 1,187 | 611 | 0 |
| `assets/js/shared/autosubmit.js` | 208 | 169 | 0 |
| `assets/js/shared/bootstrap-modals.js` | 2,510 | 799 | 0 |
| `assets/js/shared/confirm-modal.js` | 17,176 | 3,865 | 0 |
| `assets/js/shared/csrf.js` | 750 | 385 | 0 |
| `assets/js/shared/file-picker.js` | 3,609 | 1,136 | 0 |
| `assets/js/shared/maestro-empty-state.js` | 680 | 362 | 0 |
| `assets/js/shared/notifications.js` | 3,528 | 993 | 0 |
| `assets/js/shared/operacion.js` | 11,741 | 3,386 | 0 |
| `assets/js/shared/responsive-tables.js` | 10,814 | 2,918 | 0 |
| `assets/js/shared/sgce-report-print.js` | 857 | 389 | 0 |
| `assets/js/shared/theme.js` | 1,948 | 685 | 0 |

## 17. Temporales de auditoría

Se dejaron en /tmp para trazabilidad. Pueden limpiarse tras conservar el reporte.

- `/tmp/sgce-audit-datos.md`
- `/tmp/sgce-audit-esquema.md`
- `/tmp/sgce-audit-mysql-807csxuz/`
- `/tmp/sgce-audit-seguridad.md`
- `/tmp/sgce-audit-socket-w2rq1k8z/`
- `/tmp/sgce-audit-sql-inventory.json`
- `/tmp/sgce-audit-sql-inventory.md`
- `/tmp/sgce-audit-sql-inventory.php`
- `/tmp/sgce-audit-ui-chrome/`
- `/tmp/sgce-audit-ui-chromium/`
- `/tmp/sgce-audit-ui.md`
- `/tmp/sgce-auditoria.NvrZBd/`
