# Informe final de SGCE 1.0.255

**Veredicto de publicación en producción — NO.** Los ZIP se entregan como candidatos ejecutados en laboratorio. La exposición pública de la consulta familiar conserva el hallazgo de verificación del vínculo por instrucción del propietario. También se confirmó que una escritura concurrente puede dejar un aviso pendiente al final de una restauración escolar. La prueba no observó envío durante la restauración ni demostró que el aviso nuevo tuviera contenido obsoleto. El servidor productivo permaneció fuera de los ensayos.

## Base y respaldo

La rama aislada `sgce-1.0.255` parte de la 1.0.254 Rev2 verificada, que incorpora los cambios del árbol de referencia `2a2dd99`. El parche se compara con el código 1.0.253 Rev2 reconstruido desde `archive.zip` y el paquete base 1.0.253. La huella del `archive.zip` revisado fue `6461d5d485b7d8d79fa8cdfbf72beacb7164231a3ce00b495a55f0e58b781ede`. La base del VPS registra `1.0.253` según la información aportada. Nunca se contactó al VPS para confirmar sus archivos ni su motor.

Antes de editar, se validó un respaldo ZIP del código con 450 archivos y un volcado local comprimido de 2.720.124 bytes, protegido por permisos 0600. El volcado local cubre el esquema y contenido de las tablas y se hizo con `--skip-triggers`. Se conservó en la carpeta privada de trabajo. Los ensayos del parche generan además un dump completo de laboratorio que incluye triggers, rutinas y eventos. La carpeta de entrega excluye credenciales, bases y respaldos.

## Matriz de aceptación

| Prueba | Comando de reproducción | Resultado observado | Evidencia |
| --- | --- | --- | --- |
| Sintaxis del árbol 1.0.255 | `python3 suite-estatica.py DIRECCION_FUENTE salida.json` | PASS, 271 PHP, 33 JS, 5 Python | [Salida](evidencia/06-estatica.json) |
| ESLint 10.16 | `eslint --config eslint.config.mjs assets/js` | PASS, reglas de JavaScript propio sin hallazgos | [Salida](evidencia/resumen-calidad-estatica.json) |
| Stylelint 18.1 | `stylelint --config stylelint.config.mjs "assets/css/**/*.css"` | FAIL, 2 bloques vacíos en bundles heredados. PASS en CSS editable | [Salida](evidencia/stylelint-bundles.log) |
| PHPStan 2.3.7 nivel 1 | `phpstan analyse --level=1 --error-format=json app public modules services repositories includes views reports src api cron install` | FAIL, 1229 → 1230 hallazgos, en su mayoría alcance de variables en includes | [Salida](evidencia/resumen-calidad-estatica.json) |
| PHP_CodeSniffer 4.0.4 | `phpcs --standard=PSR12 --report=json --extensions=php app public modules services repositories includes views reports src api cron install` | FAIL, 11076 errores de convención y 2951 avisos | [Salida](evidencia/resumen-calidad-estatica.json) |
| Dependencias | `composer audit --locked --format=json` y `npm audit --json` con el inventario distribuido | PASS npm con 0 avisos. Composer sin paquetes de terceros | [Salida](evidencia/03-npm-audit.json) |
| Proxies confiables | `php proxy-cidr.php` | PASS, 24 casos IPv4, IPv6 y configuración inválida | [Salida](evidencia/03-proxy-cidr.log) |
| Acceso HTTP | `python3 comprobar-controles-http.py acceso.json resultado.json` | PASS, 19 condiciones en las rutas incluidas | [Salida](evidencia/controles-http.json) |
| Estados de exportación | `node pruebas-operaciones.cjs` | PASS, nueve flujos de tiempo de espera, cancelación y recuperación | [Salida](evidencia/06-operaciones.log) |
| Inventario y huellas definitivas | `python3 inspeccionar-paquetes-255.py RAIZ_ZIP` | PASS, 443 archivos del instalador y 146 del parche. CRC e inventarios válidos | [Salida](evidencia/06-manifiestos.log) |
| Integridad y DDL finales | `sha256sum -c MANIFIESTO-SHA256.txt`, `unzip -t` y `python3 ddl-sin-advertencias.py ZIP SOCKET` | PASS, 36 tablas InnoDB utf8mb4, 72 FK, 219 índices, cero advertencias de DDL | [Salida](evidencia/06-ddl.log) |
| Instalación y parche 10.6 | `bash ensayar-zip-final.sh RAIZ_ZIP 106 corto` | PASS, instalación limpia, rechazo de código extra, simulación, reanudación y reversión | [Salida](evidencia/06-final-106.log) |
| Instalación y parche 10.11 | `bash ensayar-zip-final.sh RAIZ_ZIP 1011 amplio` | PASS, 5.001 alumnos, 1 millón de asistencias, 120.000 notas y huellas de datos conservadas | [Salida](evidencia/06-final-1011-amplio.log) |
| Apache y PHP-FPM | `python3 ensayar-apache-fpm-255.py` más `apache2 -t` y `php-fpm8.5 -t -y FPM_QA.conf` | PASS, instalación, login, cinco vistas y ocho rutas bloqueadas. ZIP autenticado íntegro | [Salida](evidencia/final-definitivo-255-apache-php-fpm-106.log) |
| Equivalencia limpia y actualizada | `python3 contrastar-esquemas-255.py TEMP RAIZ_ZIP DDL_253 SOCKET` | PASS en ambos motores, 36 tablas, 372 columnas, 219 índices, 72 FK y 8 CHECK | [Salida](evidencia/final-255-equivalencia-esquema-1011.log) |
| Cron desde ambos ZIP instalados | `python3 prueba-cron-final.py SITIO SOCKET` | PASS, 5 tareas en cada motor con correo aislado | [Salida](evidencia/06-cron-1011.log) |
| Grupo con comprobación SQL fallida | `php grupos-uso.php SOCKET ESQUEMA_DESECHABLE` | PASS, cinco estados y rechazo ante error SQL en ambos motores | [Salida](evidencia/02-grupos-uso.log) |
| Diagnóstico de la instalación | `php tools/production-healthcheck.php` | 0 errores y 5 advertencias de configuración de la instancia sintética, salida 1 | [Salida](evidencia/06-healthcheck-106.log) |
| Concurrencia académica | `php probar-concurrencia.php FUENTE SOCKET ESQUEMA` | PASS, contención de relevo, asignación de matrículas, doble migración y lectura durante archivado | [Salida](evidencia/concurrencia-1011.json) |
| Cola de avisos y restauración | `python3 ensayo-cola-http.py` en ambos motores, detalles en evidencia | PASS para restauraciones y rollback. FAIL para el aislamiento del productor concurrente | [Salida](evidencia/EVIDENCIA_RESTAURACION_COLA.md) |
| Chromium final | `node navegar.mjs matrix chromium` configurado sobre ZIP extraído | PASS, 27 pantallas en 6 anchos, 162 capturas, sin error HTTP ni JavaScript | [Salida](evidencia/final-chromium-matrix.txt) |
| Modales y exportación desde el ZIP | `node probar-modales.mjs` | PASS a 360×800, 844×390 y 1366×768 con Escape, foco, PDF y XLSX | [Salida](evidencia/final-modales-y-descargas.json) |
| Orientación horizontal del ZIP | `QA_VIEWPORTS=844x390 node navegar.mjs matrix chromium` | PASS, 27 pantallas en horizontal | [Salida](evidencia/final-horizontal.txt) |
| Matriz del paquete por rol | `python3 ensayo-permisos.py` en una instalación del ZIP definitivo | PASS en accesos esperados y titularidad de captura del fixture | [Salida](evidencia/roles-final-106.log) |
| Firefox final | `node navegar.mjs smoke firefox` | PASS, dos anchos y nueve vistas por ancho | [Salida](evidencia/final-firefox-smoke.txt) |
| WebKit final | `node navegar.mjs smoke webkit` | PASS, dos anchos y nueve vistas por ancho | [Salida](evidencia/final-webkit-smoke.txt) |

## Rendimiento

### SQL e interfaz concurrente

| Escenario | Antes | Después | Evidencia |
| --- | ---: | ---: | --- |
| Inicio, SQL MariaDB 10.6 p50 | 6.565,637 ms | 330,698 ms | [Plan y medidas 10.6](evidencia/salida-sql-106.json) |
| Inicio, SQL MariaDB 10.6 p95 | 8.243,188 ms | 341,717 ms | [Plan y medidas 10.6](evidencia/salida-sql-106.json) |
| Inicio, SQL MariaDB 10.11 p50 | 6.191,311 ms | 379,400 ms | [Plan y medidas 10.11](evidencia/salida-sql-1011.json) |
| Inicio, SQL MariaDB 10.11 p95 | 6.502,373 ms | 470,830 ms | [Plan y medidas 10.11](evidencia/salida-sql-1011.json) |
| Conducta, segunda solicitud misma sesión con exportación esperando SQL | ≥550 ms | 13–26 ms | [Prueba HTTP y paridad XLSX](evidencia/EVIDENCIA_RESTAURACION_COLA.md) |

En MariaDB 10.11, `ANALYZE FORMAT=JSON` observó 78.645 búsquedas de asignación. El plan cambió de unas 400 filas examinadas por búsqueda mediante `idx_asignaciones_maestro` a una mediante `PRIMARY`. No se añadió un índice. Las diez filas del escenario conservan SHA-256 `08e9adfef9737f5f643d2a4081302f1341a3cdc68c20a72cd90a355d3069cb57`. Hubo paridad adicional en cinco variantes de fechas y ciclo. La bitácora profunda por OFFSET y Actividad siguen siendo las consultas grandes con más costo. La [matriz de 14 escenarios](evidencia/EVIDENCIA_SQL_SGCE_255.md) contiene magnitudes y alcance.

### Carga HTTP

Dataset aislado con 5.000 alumnos, 600.000 asistencias vigentes y 400.000 archivadas. Se usaron ocho trabajadores de PHP de prueba y OPcache de CLI. El escenario de entrada mide el GET público del formulario. La autenticación real se probó por separado. Alumnos, Reportes, Portal docente y formulario de asistencia usaron dos sesiones autenticadas de prueba. Cada combinación tuvo 180 solicitudes. La concurrencia representa solicitudes HTTP simultáneas de ese conjunto y la captura mide la apertura del formulario. El ensayo de concurrencia SQL cubre la escritura. Las métricas completas incluyen p50/p95/p99, TTFB, cuerpo transferido, solicitudes por segundo y errores. [Antes](evidencia/carga-http-antes.json), [después](evidencia/carga-http-despues.json).

| Ruta | p95 10 (ms) | p95 50 (ms) | p95 100 (ms) | Errores antes y después |
| --- | ---: | ---: | ---: | ---: |
| Entrada | 10,86 → 10,52 | 22,96 → 29,09 | 30,09 → 29,06 | 0 → 0 |
| Alumnos | 654,49 → 759,36 | 3.063,32 → 3.492,30 | 4.993,05 → 4.564,19 | 0 → 0 |
| Reportes | 116,92 → 102,89 | 513,02 → 584,86 | 1.051,56 → 1.764,11 | 0 → 0 |
| Portal docente | 172,51 → 118,37 | 661,85 → 557,60 | 1.177,30 → 1.091,44 | 0 → 0 |
| Formulario de asistencia | 112,34 → 92,98 | 631,12 → 466,08 | 999,76 → 1.325,94 | 0 → 0 |

Las variaciones de carga se muestran aunque empeoren. En particular, la latencia de Alumnos con 100 solicitudes y el p95 de Reportes y Captura siguen siendo trabajo pendiente. Estos ensayos en una sola máquina son comparaciones de laboratorio.

### Navegador, SQL por vista y transferencia

| Vista a 360 px | SQL base → final | TTFB local base → final (ms) | Solicitudes base → final | Transferencia base → final (B) |
| --- | ---: | ---: | ---: | ---: |
| login | 1 → 1 | 3,0 → 6,5 | 18 → 18 | 1.409.075 → 1.409.075 |
| inicio | 24 → 24 | 74,3 → 111,7 | 27 → 32 | 1.833.819 → 1.833.819 |
| alumnos | 19 → 19 | 10,6 → 21,6 | 35 → 35 | 1.945.469 → 1.945.469 |
| reportes | 19 → 19 | 9,6 → 19,5 | 28 → 28 | 1.851.605 → 1.851.940 |
| actividad | 26 → 26 | 92,1 → 155,4 | 28 → 28 | 1.885.819 → 1.885.819 |
| migracion | 21 → 21 | 10,7 → 23,6 | 30 → 28 | 1.837.302 → 1.826.159 |
| configuracion-cron | 24 → 24 | 10,5 → 25,8 | 28 → 28 | 1.854.677 → 1.854.689 |
| asistencia | 17 → 17 | 10,5 → 27,1 | 34 → 38 | 1.801.571 → 1.801.571 |

La base usa tres muestras por vista. La medición final de navegador toma una muestra de cada una de las ocho vistas a 360 y 1366 px. Los TTFB corresponden a ejecución local y la comparación de una sola muestra no atribuye cada diferencia al código. [Tabla base completa](evidencia/navegador-254.tsv), [tabla final](evidencia/ttfb-transferencia-255.tsv), [sentencias de 26 vistas de referencia](evidencia/sql-por-vista-254.json).
Chromium registró 36 cancelaciones de fuentes en Inicio y el Portal docente, con cero respuestas HTTP de error y cero excepciones de JavaScript.
Los conteos directos de la ejecución empaquetada se guardaron en [SQL de la 1.0.255](evidencia/final-sql-por-vista.json).

| Pantalla | Perfil | Rendimiento | Accesibilidad | Buenas prácticas | LCP s | CLS | TBT ms |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: |
| reportes | mobile | 56 → 52 | 98 → 100 | 100 → 100 | 9.6 → 9.57 | 0 → 0.063 | 97 → 198 |
| reportes | desktop | 84 → 85 | 98 → 100 | 100 → 100 | 1.62 → 1.71 | 0.1 → 0 | 0 → 13 |
| migracion | mobile | 56 → 56 | 96 → 100 | 100 → 100 | 9.36 → 9.6 | 0 → 0 | 5 → 70 |
| migracion | desktop | 88 → 87 | 96 → 100 | 100 → 100 | 1.58 → 1.59 | 0 → 0 | 0 → 0 |
| configuracion-cron | mobile | 56 → 56 | 98 → 100 | 100 → 100 | 9.52 → 9.55 | 0 → 0 | 7.5 → 57 |
| configuracion-cron | desktop | 87 → 87 | 98 → 100 | 100 → 100 | 1.61 → 1.6 | 0 → 0 | 0 → 0 |

Mediciones Lighthouse en perfil móvil y escritorio. La referencia sin gzip abarca 12 pantallas en 24 auditorías. El número de cada par corresponde al mismo perfil de prueba. Las mediciones que usaron la copia visual se identifican en el [método](evidencia/metodo-visual.md).
Se incluye la [medición directa del 1.0.255](evidencia/lighthouse-255.json).

En una prueba fría sobre idéntico código 1.0.254 Rev2, gzip redujo `sgce-release.css` de 408.920 a 57.640 bytes. En móvil Lighthouse, Inicio de sesión pasó de 59 a 96 y de 7,20 a 2,10 s de LCP, Alumnos de 55 a 85 y de 9,90 a 2,55 s, y Reportes de 56 a 93 y de 9,60 a 2,40 s. Ese par aísla el efecto de la compresión del servidor. La regla de compresión ya existía en el proyecto. El valor real del VPS depende de su Apache, su proxy y sus cabeceras de caché. TBT se presenta como métrica de laboratorio y el INP de campo requiere tráfico real. [Transferencia de Apache](evidencia/apache-transferencia.tsv), [Lighthouse frío](evidencia/lighthouse-gzip-254.json).

## Alcance y pendientes por severidad

| Severidad | Hallazgo y decisión |
| --- | --- |
| Crítica si el acceso familiar es público | El informe previo identifica que debe comprobarse el vínculo también en las exportaciones. Se conservó el comportamiento solicitado. La auditoría 1.0.255 se limitó a navegar por las pantallas públicas con datos de prueba. |
| Alta durante una restauración con escrituras concurrentes | Una inserción nueva puede llegar a la cola entre la limpieza y el fin de la restauración. El consumidor respeta el candado y el rollback preservó la cola. La corrección estructural requeriría coordinar el comienzo y commit de los productores. Para ensayar restauraciones en una copia, se deben suspender nuevas escrituras, drenar solicitudes, pausar los crons y verificar la cola antes de reabrir. |
| Media | El p95 bajo carga de Alumnos y la cobertura del presupuesto móvil requieren mejoras. En una extracción previa del mismo código de Asistencia, el CLS de escritorio fue 0,476 frente a 0,490 de referencia. Aplicar el perfil real del VPS y revisar consultas/render por ruta antes de hacer cambios más amplios. |
| Media | Las hojas compiladas conservan dos bloques vacíos y la arquitectura de includes dificulta el análisis estático de PHP. Se mantuvo el informe íntegro de conteos sin silenciar advertencias. |
| Baja | El modo oscuro queda pendiente de una aplicación completa por módulos. La revisión de contraste y foco cubre los casos documentados. |

## NO VERIFICADO

- **VPS, tráfico, correo y dispositivos físicos.** Identificar el motor en la misma conexión de SGCE con `mariadb -h HOST -P PUERTO -u USUARIO -p -e 'SELECT VERSION();'` o `mariadb --socket=/ruta/real.sock -u USUARIO -p -e 'SELECT VERSION();'`. Ejecutar `php -v` y contrastar la versión PHP-FPM elegida en HestiaCP con el diagnóstico de esa instancia. Validar correo con un buzón de pruebas y los cinco crons programados. Probar Safari/iOS y Chrome/Android físicos en vertical y horizontal, además de tableta, teclado y zoom.
- **Revisión integral de seguridad y capacidad.** Las pruebas HTTP tienen el alcance de las rutas y roles enumerados. Quedan pendientes cobertura de todos los formularios y recursos entre planteles, límites efectivos de FPM/proxy para una restauración web de 512 MiB, descarga máxima en móviles físicos, simultaneidad de restauración con escritura académica real y medición INP con tráfico real. No se acreditó el mínimo histórico MariaDB 10.4 ni MySQL 8.0.16 para este candidato.
- **Ensayo en una réplica fiel del VPS.** Sigue [actualización y reversión](README-actualizacion-rollback.md). El orden de prueba es snapshot/dump → `--verificar` → `--simular` → `--aplicar` en la réplica → prueba de acceso, exportación y cron → `--revertir`. Si `--verificar` detecta diferencias conserva el respaldo y concilia la copia. El `archive.zip` verifica la revisión de origen esperada. La comprobación del sitio real seguirá pendiente hasta ejecutar ese comando en el VPS o en una copia fiel.

## Cambios y capturas

Consulta el [changelog](CHANGELOG-1.0.255.md), la [guía de instalación](README-instalacion.md) y el [índice comparativo de pantallas](capturas/Indice-capturas.html). Se dejó fuera el parche opcional de 1.0.254 a 1.0.255, puesto que la distribución ensayada usa 1.0.253 Rev2 como origen.
