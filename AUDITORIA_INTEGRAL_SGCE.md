# Auditoría técnica integral del SGCE

**30 de noviembre de 2026 · America/Mexico_City**  
**SGCE 1.0.250 · `main` · `a18f2779caeba634a7227b46452d9baea3899104`**  
**«Antes de Produccion» · 30/11/2026 09:26:13 −06:00**  
**Uso interno de desarrollo · instalación local en `/var/www/html/SGCE/`**

## Resumen ejecutivo

SGCE tiene una base modular aprovechable. Los cuatro listados administrativos con repositorios, paginación SQL y actualización parcial son una referencia interna para las demás pantallas. El acceso público respondió en una mediana de **7,73 ms de TTFB** en cinco lecturas locales secuenciales. Esa cifra corresponde al documento inicial y no caracteriza la capacidad de producción.

El dictamen para producción queda **pendiente de aprobación técnica**. La lectura del histórico de asistencias puede omitir filas durante el archivado por lotes. El respaldo SQL no establece una instantánea común de todas las tablas y el reemplazo de datos desactiva temporalmente la comprobación de referencias. El manifiesto distribuido discrepa en **76 de 410 entradas**. La base local es **MySQL 8.4.13**, con dos tablas que no figuran en el instalador. En rendimiento, importan primero las lecturas masivas en Actividad, los selectores de Conducta y Asignaciones y los informes materializados en memoria.

## Alcance, método y cobertura

- Inspección del árbol de trabajo directo, `main`, sin recuperar fases anteriores. Git comenzó limpio para archivos rastreados y no ignorados. Inventario y huella SHA-256 del conjunto de archivos existentes fuera de `.git`.
- Barrido de archivos rastreados, sintaxis PHP y JS, búsquedas de construcciones relevantes y seguimiento de referencias entre controladores, servicios, repositorios, vistas, parciales y activos. Lectura focalizada de ciclos, permisos, archivado, filtrado, captura, exportación, restauración e infraestructura. Las cifras léxicas son indicadores. La auditoría manual por función y consulta es parcial.
- MySQL local mediante `START TRANSACTION READ ONLY`, metadatos, tres conteos de integridad y cuatro `EXPLAIN` sin `ANALYZE`. El primer intento de autorización expiró. El segundo obtuvo versión, tablas, columnas e índices y terminó en un error en la consulta de claves. La siguiente lectura recuperó claves, planes y conteos.
- HTTP local anónimo y observación del DOM y árbol de accesibilidad del acceso público. Se omitieron inicios de sesión, envíos de formularios, consultas con identificadores personales, ejecución de cron, importaciones, migraciones, restauraciones y generación de reportes.
- **Estático confirmado** indica un comportamiento que se desprende del código o de un artefacto verificable. **Observado** identifica mediciones y resultados locales. **Condicional** indica dependencia de datos, concurrencia, volumen o configuración. **NE** significa **No evaluado** en ejecución o con profundidad suficiente. No se reprodujeron vulnerabilidades mediante explotación.

## Mapa de arquitectura

| Capa | Implementación y dependencias |
|---|---|
| Entradas | Archivos PHP de raíz preservan URL y delegan a `public/`, `modules/` y `reports/`. `Instalar.php` orquesta el instalador y `install/installer/` concentra sus piezas. Las integraciones futuras deben conservar raíz/subdirectorio y capitalización de las rutas. |
| Inicialización | `config/Conexion.php` → `app/bootstrap.php` → `app/autoload.php`/`src/` → configuración y PDO → helpers, directorios, sesión y cabeceras. Este arranque incluye trabajo compartido incluso en algunas rutas sencillas. |
| Identidad | `public/index.php`, `includes/SGCE_Seguridad.php` y `includes/SGCE_Cuentas.php` resuelven login, sesión, autorización, CSRF y tokens de cuenta. Los perfiles administrativos, docentes y los flujos familiares tienen entradas separadas. |
| Administración | `modules/Admin.php` → `modules/admin/AdminAcciones.php`, `AdminDatos.php` y `AdminVista.php` → servicios/repositorios → `views/admin/`. Los paneles especializados usan controladores propios. `api/admin/_partial.php` reutiliza datos y parciales con un segundo control de permisos. |
| Docencia | `modules/Maestro.php` → Asistencia, Calificar y Planeaciones → servicios o helpers → repositorios, vistas y recursos JS. Asignaciones, oferta, inscripción y ciclo dan contexto a las capturas. |
| Familias | `public/ConsultaPadre.php` y `public/ConsultaCalificaciones.php` → `includes/SGCE_PublicConsultas.php` → consultas académicas. Las boletas reutilizan lógica de consulta desde reportes. |
| Operaciones | `reports/` genera CSV, XLSX, PDF, impresión y respaldos. `services/importacion/` atiende catálogos. `services/migracion/MigracionService.php` administra diagnóstico y cambios de ciclo. `includes/SGCE_Archivos.php` protege documentos y firma respaldos. `cron/` ejecuta mantenimiento, métricas, recordatorios, archivo y respaldos. |
| Interfaz | `includes/SGCE_Layout.php` y `SGCE_UI.php` arman activos, tema y paginador. Las vistas entregan clases, IDs y atributos de datos que consumen JS por módulo. AJAX intercambia JSON con fragmentos HTML. |
| Datos | La instalación limpia se define en `install/SGCE.sql`. Las entidades académicas tienen claves por ciclo, oferta, grupo e inscripción. El almacenamiento local contiene configuración privada y artefactos operativos y de desarrollo. |

## Inventario cuantitativo

| Conjunto | Archivos | Bytes | Desglose |
|---|---:|---:|---|
| Árbol local, excluida la infraestructura Git | 724 | 30 875 990 | 459 rastreados y 265 locales |
| Propio rastreado fuera de herramientas y bundles | 374 | 2 457 276 | 243 PHP, 33 JS, 9 CSS editables y 1 SQL. Incluye documentación y archivos de protección |
| Bundles CSS propios | 6 | 663 658 | 42 líneas físicas. Contienen buena parte de la cascada histórica |
| Terceros locales | 44 | 1 748 977 | Dos JS, tres CSS, fuentes y archivos auxiliares. Bootstrap, Font Awesome y Poppins |
| Herramientas y reportes de análisis | 35 | 1 842 688 | 25 TSV y scripts PHP, JavaScript y Python |
| Locales | 265 | 24 163 391 | 244 `.bak` de 22 494 813 bytes, un ZIP de 1 656 484 bytes y 20 artefactos de configuración/operación |
| Código web propio estricto | 291 | 2 880 645 | PHP, JS, CSS editable y bundles, sin herramientas, proveedores, SQL, HTML ni medios. Aproximación, no un manifiesto de despliegue |
| Medios propios rastreados | 2 | 40 999 | Favicons ICO y PNG |

| Lenguaje propio | Archivos fuera de herramientas | Bytes | Líneas físicas |
|---|---:|---:|---:|
| PHP | 243 | 1 531 721 | 23 807 |
| JavaScript | 33 | 200 398 | 4 118 |
| CSS editable | 9 | 484 868 | 7 329 |
| CSS generado/distribuido | 6 | 663 658 | 42 |
| SQL | 1 | 40 775 | 679 |

Conteo por extensión del inventario rastreado y de archivos locales. La clasificación toma `assets/vendor/` como terceros y separa los seis bundles propios y `tools/`. Las líneas físicas incluyen comentarios y blancos. Se detectaron **818 declaraciones PHP nombradas** y **162 JS nombradas** por expresión regular. No incluye de forma exhaustiva closures, métodos JS ni funciones flecha. Se detectaron **13 562** coincidencias literales de `!important`, de las cuales **3 659** están en `sgce-release.css`. El detector conservador de estilos inline encontró **18** coincidencias en código PHP/HTML, concentradas en correo y exportación. Las expresiones y atributos que genera PHP requieren además medición en DOM.

Se encontraron **15** literales SELECT repetidos entre archivos con normalización de espacios mediante un detector heurístico, y un par de archivos de configuración idénticos por SHA-256. Se confirmó **una implementación funcionalmente duplicada** en los escritores de salida SQL y dos nombres de función JS compartidos entre ámbitos distintos. Los candidatos de retiro y los comentarios obsoletos se enumeran por evidencia. El número de funciones muertas, selectores muertos, selectores repetidos depurados y código comentado quedó **no determinado** por los límites de resolución dinámica y del análisis léxico.

## LO QUE ESTÁ BIEN Y DEBEMOS CONSERVAR

- **Paginación administrativa parcial.** Alumnos, Materias, Asignaciones y Bitácora tienen límite en PDO, recuento separado, filtros compartidos y orden con ID donde lo muestran los repositorios. La API devuelve la región necesaria y revalida el módulo autorizado. El cliente administrativo aborta solicitudes obsoletas. Conservar contratos, URLs y parciales. [Repositorio de Alumnos](repositories/AlumnosRepository.php#L40) · [API](api/admin/_partial.php#L19) · [Filtros](assets/js/admin/AdminServerFilters.js#L208)
- **Integridad proporcional al negocio.** Hay claves únicas de inscripción, pase por día y calificación por periodo. Fecha académica generada y claves de asistencia por asignación o alumno permiten consultas dirigidas. [Instalación SQL](install/SGCE.sql#L208)
- **Controles de identidad.** Preparaciones nativas de PDO, comparación de CSRF en tiempo constante, renovación de sesión, hash de contraseña, atributos protectores de cookies y respuestas genéricas al recuperar acceso. Conservar la consulta familiar y su acotación, y verificar controles de identidad de manera independiente. [Conexión](config/Conexion.php#L44) · [Seguridad](includes/SGCE_Seguridad.php#L236) · [Login](public/index.php#L30)
- **Archivos y operaciones.** Planeaciones comprueba extensión, MIME y formato interno. Restauración valida firma y sentencias y usa transacción de datos. Cron ya tiene ejecución CLI y candados locales y recordatorios incorpora candado de base. Los tokens de recuperación se excluyen de respaldos. [Archivos](includes/SGCE_Archivos.php#L135) · [Restauración](modules/RestaurarBD.php#L196) · [Recordatorios](cron/recordatorios_academicos.php#L31)
- **Diseño.** Conservar la orientación visual de Avisos, los actos etiquetados con texto e icono, botones Excel/PDF de Grupos y separación entre impresión e interfaz. El acceso público distingue con claridad la entrada de personal y los dos flujos familiares. [Vista de Avisos](views/admin/avisos/Index.php) · [Grupos](views/admin/grupos.php) · [Acceso](views/public/login.php)

## LO QUE ESTÁ MAL Y NECESITA CORRECCIÓN

Orden de atención. **BUG-001**, lectura histórica incompleta durante archivo; **DATA-002**, respaldo sin instantánea global; **DATA-003**, integridad al restaurar; **CLEAN-001**, manifiesto desactualizado; **DB-001**, deriva del esquema y motor; **PAG-001** y **PAG-002**, listas y selectores que recuperan más filas de las visibles. El detalle de evidencia, impacto, corrección y riesgo está en la matriz general.

## LO QUE FUNCIONA, PERO PUEDE MEJORARSE

Llevar el modelo de filtros del servidor a búsquedas de catálogos de cardinalidad alta. Aplicar cursores cuando exista una necesidad medida de navegar a profundidad. Acotar trabajos de actividad y reportes antes de introducir infraestructura adicional. Replicar patrones visuales compartidos por componente y conservar los contratos de CSS/JS heredados mientras se valida la migración. El plan priorizado incluye pruebas, aceptación y reversión.

## PHP, comentarios y arquitectura

- `config/Conexion.php:16–71` acopla creación de PDO, carga de helpers, preparación de directorios, sesión y cabeceras. Conviene diferir responsabilidades según ruta y disponer de una conexión enumerada y sin sesión para tareas CLI. Medir primero el tiempo de cada fase. `modules/PlaneacionesAdmin.php` concentra POST, consultas agregadas, selección, paginación y HTML. Extraer por responsabilidad datos de lectura y acciones de revisión, preservando planes y filtros. `MigracionService.php` tiene 693 líneas y mezcla diagnóstico, equivalencias y escritura. Su división depende de pruebas de invariantes y fallos.
- `services/AsistenciaService.php:64–89` y `services/CalificacionService.php:30–68` precargan existentes y escriben por fila. Las sentencias se preparan fuera del bucle. El costo restante crece con el tamaño del grupo. La limpieza de duplicados merece revisión frente a los índices únicos y frente al esquema histórico antes de cambiarla. Evaluar dos capturas concurrentes con los mismos y con diferentes alumnos.
- `reports/ExportarDatosBD.php` y `reports/RespaldoBD.php` declaran `EscribirSqlExport` para escribir a un manejador global. Conviene unificarlo con un escritor de respaldo solo después de contrastar ámbito, datos omitidos y firma. Los métodos `normalize` de clases diferentes y las funciones homónimas JS pertenecen a distintos contextos.
- PHP CLI **8.5.4**, extensiones de base y ZIP presentes, y **244 PHP rastreados** sintácticamente correctos, incluidos 243 de aplicación y uno de herramientas. El manifiesto Composer exige PHP 8.1 o superior. El árbol no ofrece aquí binarios CLI separados de 8.3 y 8.4 para probarlos. La sintaxis CLI 8.5 no certifica emisión de avisos en ejecución, compatibilidad de extensiones, ni el SAPI web. Se hizo búsqueda focalizada sin coincidencias para `utf8_encode`, `utf8_decode`, `strftime` y `FILTER_SANITIZE_STRING`. Falta ejecutar los flujos bajo 8.3, 8.4 y 8.5 y revisar firmas obsoletas, tipos implícitos y dependencias por contexto.
- **Comentarios útiles y necesarios.** `includes/SGCE_Archivos.php:278` documenta la exclusión de tokens. `services/admin/ActividadPresentacion.php:61` explica el objetivo de agregar series conservando picos. Mantener ambos junto al código. Añadir invariantes de archivo durante transición, copia coherente y política de permisos por acción.
- **Desactualizados.** `UI-ESTADO.md:61` aproximadamente registra 1 650 apariciones de `!important` en release frente a 3 659 actuales. La plantilla Nginx conserva una nota de **80 MB** para restauración. El límite declarado por la aplicación es **512 MiB** y `.user.ini` propone **96M** de subida. El nombre `SgceLayoutCdnCssTags` quedó ambiguo al cargar proveedores locales.
- **Redundantes o candidatos.** Las dos guías Nginx son bit a bit idénticas. El barrido de marcadores a inicio de comentario no encontró TODO/FIXME/HACK inequívocos en código propio. Las coincidencias léxicas de «todo» en textos funcionales y documentación no representan tareas. Revisión de bloques deshabilitados, avisos de variables indefinidas y funciones de baja frecuencia pendiente de confirmación por referencias indirectas y cobertura.
- **Depuración de archivos.** Excluir del artefacto de producción los 244 respaldos de edición, el ZIP de instalación anterior y el directorio `tools/` completo. Conservarlos fuera del paquete según su valor histórico. La configuración local, los tokens, logs y datos operativos son clases funcionales privadas. Los dos favicons tienen formatos distintos, por lo que la existencia de ambos no justifica retirarlos. El archivo `CHECKSUMS.sha256` requiere reconstrucción desde un paquete reproducible y validado.

## JavaScript

`node --check` pasó en los **36 scripts propios rastreados** analizados, incluidos tres de herramientas. `AdminServerFilters.js` y `HistorialPaginacion.js` usan `AbortController`. `AdminClientPagination.js:2–35,198–260` toma todas las filas de la tabla, extrae texto, normaliza, filtra y corta para mostrar. La salida temprana protege las cuatro tablas del servidor. Convertir primero Maestros, Grupos o Expedientes según tasas de uso y crecimiento y conservar búsqueda con teclado, filtros y exportaciones. Los controles cuyos catálogos siguen completos necesitan búsqueda remota propia con opción inicial y elemento seleccionado persistentes.

Hay **cinco** coincidencias con `MutationObserver` y **dos** con `AbortController`. Revisar el ciclo de vida al reemplazar regiones AJAX, en particular observación por selector y subárbol de tablas, y medir registro de listeners, mutaciones y foco. No se confirmó fuga de memoria ni duplicación de peticiones en ejecución. Los scripts compartidos se acumulan en `includes/SGCE_Layout.php:198–237`. Medir cobertura por página antes de mover cargas y validar pestañas privadas, reportes, modales, formularios, impresión y captura docente. No existe aquí matriz probada para Safari, Firefox y Chrome.

## CSS, interfaz y homologación

En `includes/SGCE_Layout.php:174–190` la cabecera general reúne proveedores, CSS base, tema inline, extras del módulo, responsive, design-system y release. El orden comparte responsabilidad con especificidad y `!important`. Los bundles minificados reducen peticiones, pero el repositorio no ofrece aquí una cadena reproducible de compilación completa demostrada. Aislar primero una familia de componentes, comparar estilo calculado en estados reales y comprobar impresión. Mantener clases protegidas y prefijos dinámicos documentados en `UI-ESTADO.md`; no hay selectores muertos confirmados por esta auditoría.

| Pantalla o familia | Cabecera, tarjetas y regreso | Acciones y formularios | Tabla, filtros, paginador, exportación | Homologación observada |
|---|---|---|---|---|
| Panel principal | Shell y tarjetas propias | Accesos por módulo | KPI y panel de riesgo | Estática parcial |
| Avisos | Referencia institucional | Acciones semánticas y clases `BtnAviso*`, modal propio | Pager servidor y etiquetas de público | Referencia a preservar |
| Maestros | Shell compartido | `MaestroBoton` y modal propio | Acciones de fila compartidas, filtrado local | Estática parcial |
| Grupos | Shell compartido | Guardar/importar con clases históricas | Pager en cliente, Excel y PDF por fila | Estática parcial |
| Materias y Alumnos | Shell compartido | `ActionBtn`, formularios y modales propios | Tabla parcial, filtros y pager de servidor | Estática parcial |
| Asignaciones | Shell compartido | Mezcla de acciones de fila y `ActionBtn` | AJAX y catálogo de materias disponibles | Estática parcial |
| Expedientes | Shell compartido | Acción de carga propia | Selección de grupo, pager cliente y vínculos de historial | Estática parcial |
| Bitácora | Shell compartido | Limpiar y controles de reporte | AJAX y exportación | Estática parcial |
| Actividad | Regreso y estilos del módulo | Selectores de estado y cuenta | Siete filas por defecto y gráfica | Estática parcial |
| Usuarios, Configuración y Periodos | Shell/retorno con estilos específicos | Convivencia de variantes semánticas e históricas | Pagers en Usuarios, ciclos y periodos | Estática parcial |
| Conducta y Planeaciones | Cabeceras y variantes propias | Acciones, filtros y estados específicos | Tablas en servidor y exportación | Estática parcial |
| Reportes, Respaldos, Migración | Estilos de cada flujo con utilidades comunes | Operaciones de alto impacto y formatos diversos | PDF, Excel, CSV e impresión según ruta | Estática parcial |
| Docencia | Layout docente | Captura por grupo y modales propios | Estados de captura, listados acotados por docente | NE visual |
| Cuenta y recuperación | Hojas específicas | Campos y flujos propios | Sin paginador general | NE visual salvo enlace de recuperación en acceso |
| Acceso y familias | Tema público, dos enlaces familiares visibles | Campos etiquetados en acceso | Detalles acotados según consulta | Acceso observado, resultados familiares NE |
| Instalador | CSS separado | Pasos propios | Comprobaciones técnicas | NE visual |

Las guías favorecen Poppins, Font Awesome, colores institucionales, foco visible y acciones con texto e icono. Falta comparar estilos calculados y operación por teclado de guardar, cancelar, editar, eliminar, activar, desactivar, buscar, limpiar, exportar, imprimir, volver y cerrar en estados reales. No se recomienda rediseñar las pautas útiles.

### Responsive y accesibilidad

Ancho medido del documento frente a ancho de scroll en el acceso. Los valores que cambiaron tarde durante la automatización se excluyeron del dictamen. El lote posterior perdió sincronización con el navegador y se restableció el viewport al terminar.

| Ancho solicitado | Resultado válido |
|---:|---|
| 360 | Cliente y scroll 345 px, diferencia 0 |
| 390 | Cliente y scroll 375 px, diferencia 0 |
| 768 | Cambio de viewport no confirmado |
| 1024 | Cliente y scroll 1024 px, diferencia 0 |
| 1366 | Cambio de viewport no confirmado |
| 1440 | Cambio de viewport no confirmado |
| 1920 | Cliente y scroll 1920 px, diferencia 0 |

En acceso se observaron cero IDs repetidos y cero campos visibles sin etiqueta. El enlace de recuperación tiene caja de **17 px** de alto. Verificar área efectiva y separación táctil, especialmente a 360 y 390 px. Los demás controles medidos tuvieron **44–48 px**. Quedan pendientes zoom, contraste calculado, secuencia de foco, foco al cerrar modal, tablas vacías o extensas, filtros, nombres largos y pantallas autenticadas. La ausencia de desbordamiento global no certifica componentes internos.

## SQL e integridad

La instalación define **35 tablas**. El servidor local observado es **MySQL 8.4.13-0ubuntu0.26.04.2**, no MariaDB. El identificador de tablas distingue mayúsculas y minúsculas y `ONLY_FULL_GROUP_BY` está activo. Se detectaron **37 tablas InnoDB**, **376 columnas**, **466 filas de metadatos de índices** (una por columna indexada) y **76 filas de referencias de claves foráneas**. Las 35 tablas esperadas existen. Las dos adicionales son `TutoresFamilia` y `TutorAlumnoVinculos`. La comparación por nombre de las 34 definiciones explícitas no evidenció ausencia de columnas, índices declarados ni claves foráneas declaradas. Los índices implícitos de apoyo a FKs explican familias adicionales. La comparación no certifica equivalencia de valores por defecto, colaciones, expresión generada, nulabilidad, restricciones completas ni historial de procedencia. Es posible que las tablas adicionales procedan de trabajo previo. Su procedencia no quedó establecida y su eliminación requiere investigación independiente.

| Tabla | Filas estimadas por InnoDB |
|---|---:|
| Alumnos / AlumnoInscripciones | 917 / 917 |
| Grupos / Asignaciones | 27 / 289 |
| Asistencias / AsistenciasArchivo | 54 910 / 0 |
| Calificaciones / ConductaRegistros | 7 473 / 267 |
| BitacoraMovimientos / BitacoraMovimientosArchivo | 7 049 / 0 |
| MetricasSistema | 114 426 |
| Planeaciones / PlaneacionesVersiones | 273 / 376 |
| TutoresFamilia / TutorAlumnoVinculos | 0 / 0 |

Tres conteos exactos devolvieron cero: inscripciones cuyo ciclo difiere del grupo asociado, IDs de asistencia en ambas tablas y ciclos presentes en ambas tablas de asistencia. El último resultado demuestra ausencia de ese estado al medir. El riesgo de transición se deduce del código. Falta ampliar integridad a asignaciones, calificaciones, documentos y archivos y auditar datos duplicados, huérfanos y fecha efectiva sin devolver registros personales. Los identificadores de tablas de eventos son mayoritariamente `BIGINT UNSIGNED`. El alcance y semántica de unicidad, especialmente con columnas anulables y versiones históricas, merecen revisión por regla.

| EXPLAIN de lectura local | Acceso y estimación | Decisión |
|---|---|---|
| Asistencia por ciclo, asignación y fecha | `ref` por `idx_asistencias_asignacion_fecha_alumno`, 1 fila estimada e índice de cobertura | Conservar la estrategia. Probar consulta real y rango real |
| Bitácora, 10 filas desde offset 1000 | Recorrido inverso por `idx_bitacora_fecha`, 1 010 entradas estimadas | Confirma costo de saltar resultados en ese plan. Comparar cursor por fecha e ID; revisar solapamientos antes de añadir índices |
| Inscripciones por ciclo, grupo, estado | `ref` por `idx_inscripciones_ciclo_grupo_estado`, 35 filas estimadas y cobertura | Adecuado en la consulta reducida. El listado completo añade JOIN y orden |
| Conducta por ciclo y rango de fecha | `ref` por `idx_conducta_tipo_fecha`, 267 filas estimadas y `Using filesort` | Medir filtro real de mayor frecuencia. Un índice por ciclo, día e ID podría ayudar si selectividad y costo de escritura lo justifican |

Los planes se obtuvieron sobre consultas reducidas que conservan los predicados principales o el orden. No se extrapolan a planes de todos los JOIN. Prioridad de medición: agregados y subconsultas correlacionadas de Actividad, matriz docente–materia–número de Planeaciones, listados con `COUNT` y `MATCH OR LIKE`, sumarios de todas las filas de Conducta, informes sin límite y trabajos de archivo. Los listados proyectan columnas concretas en numerosos repositorios. Los `SELECT * FROM` literales encontrados fueron tres. Inclúyase el caso `SELECT alias.*` en la revisión futura. Para columnas usadas en `ORDER BY CAST/COALESCE`, comparar costo real del orden y estabilidad, sin alterar el orden académico. Fije una referencia para índices duplicados lógicos, incluyendo que InnoDB puede incorporar la clave primaria a los índices secundarios.

## Inventario de paginación

«Recuperados» expresa el límite o la forma del código. Las cifras del padrón real no se usaron como si fueran filas transferidas.

| Módulo | Tipo de paginación | Registros recuperados | Registros mostrados | Problema | Solución propuesta | Prioridad |
|---|---|---|---|---|---|---|
| Alumnos | SQL OFFSET + AJAX | 7 por defecto, hasta 100 y COUNT | Página | Saltos profundos y página fuera de rango | Conservar parciales y normalizar página. Cursor si se justifica | Alta |
| Materias | SQL OFFSET + AJAX | 7 por defecto, hasta 100 y COUNT | Página | Conteo, búsqueda y orden. Rama de compatibilidad completa | Medir consulta real y verificar si la ruta alternativa es alcanzable | Media |
| Asignaciones | SQL OFFSET + AJAX | 11 por defecto, hasta 100 y COUNT, más catálogo | Página | Selector completo de materias disponibles | Búsqueda remota con selección persistente | Alta |
| Bitácora | SQL OFFSET + AJAX | 10 por defecto, hasta 100 y COUNT, más filtros | Página | Profundidad y alcance de datos archivados | Cursor estable si se justifica. Aclarar alcance histórico | Alta |
| Maestros | Cliente | Lista de docentes activos | 9 | Filtrado tras renderizar toda la tabla | Repositorio con límite y búsqueda semántica equivalente | Media |
| Grupos | Cliente | Grupos activos del contexto | 7 | Patrón global tolerable para pocos grupos | Mantener hasta medir crecimiento. Migrar sin tocar chips PDF/Excel | Media |
| Expedientes | Carga por grupo, luego cliente | Hasta 1 000 por grupo | 7 | Límite fijo y filtro local. Si se excede, filas inaccesibles | Paginación real por grupo y señal de conteo | Media |
| Actividad | Filtro y paginación PHP | Todos los docentes elegibles y agregados | 7 por defecto, hasta 250 | Filtro y orden después de materializar | Filtrar antes y separar resumen/serie de detalle sin alterar semántica | Alta |
| Avisos | SQL OFFSET | 8 y COUNT | Hasta 8 | Techo de página ya ajustado. Profundidad futura | Conservar patrón compacto | Baja |
| Usuarios | SQL OFFSET | 7 y COUNT, más estadísticas | Hasta 7 | Control de página fuera de rango pendiente | Normalizar con el total, preservar filtros | Media |
| Ciclos y periodos | SQL OFFSET + calendarios y selectores | 4 ciclos y 3 periodos por página, además de catálogos | Página y calendario | Historial y calendario habilitan recorridos adicionales | Acotar por oferta o ciclo si crece | Baja |
| Conducta | SQL OFFSET | 5 por defecto, hasta 50, más alumnos activos, maestros y grupos | Página y controles | Selector completo, sumario aparte y página fuera de rango | Buscar alumno por contexto y desacoplar conteos de la tabla | Alta |
| Planeaciones administración | SQL OFFSET | 6 y COUNT, más catálogos | Página | Generación de filas esperadas y filtros completos | Medir JOIN y paginación sobre universo esperado | Alta |
| Planeaciones docente | Acotado a asignaciones y ventanas | Conjunto propio | Conjunto contextual | Costo por cartera docente | Mantener el contexto, cotar histórico si crece | Media |
| Historial alumno | SQL OFFSET + AJAX en secciones, calificaciones sin paginar | 10 asistencias y 10 conductas, calificaciones del contexto | Dos páginas y notas | Historial mixto durante archivado | Corregir fuente de datos y conservar estado por sección | Alta |
| Asistencia y Calificar | Conjunto de captura por grupo/asignación | Plantilla contextual | Grupo | La captura integral requiere vista de conjunto. Escrituras por fila | Optimizar carga y guardado sin cambiar la unidad de captura | Alta |
| Docente, clases | Conjunto de asignaciones propias | Todas sus clases | Conjunto contextual | Filtrar por ciclo y rol ya acota | Medir en docentes con cartera alta | Baja |
| Familia, asistencias | Límite y señal de truncado | Límite configurado más una fila, más agregados | Detalle acotado | Resumen y detalle requieren misma semántica | Probar tamaños, recuentos y aviso de corte | Media |
| Familia, calificaciones y boletas | Carga acotada por alumno/contexto | Periodos, asignaciones y notas del contexto | Conjunto académico | Identidad y paridad con PDF pendientes | Prueba por ciclo, periodo y homónimos | Alta |
| Reportes, avances y exportaciones | Por filtros del reporte | Depende del formato y ruta. Varias salidas traen el conjunto | Depende del formato | Memoria y demora en volúmenes altos | Topes, streaming o cola con filtros idénticos | Alta |
| Configuración, cuenta, importación, migración, respaldo, instalador | Formularios, catálogos o previsualización | Depende del flujo | No aplica a pantalla principal | Límites de previa, listas internas y errores pendientes de medición | Media |

No se identificó paginación por cursor en las rutas anteriores. AJAX cambia el mecanismo de entrega y convive con OFFSET. Conservar recuento, orden total, filtros, parámetros y rutas de descarga. Validar el navegador con primera, última y página ya inexistente tras un filtro. Para cursor, ensayar inserciones entre lecturas, empates de fecha, retroceso y exportación independiente del cursor.

## Rendimiento y producción

| Medición | Resultado | Alcance |
|---|---|---|
| Acceso GET, cinco lecturas secuenciales con compresión solicitada | HTTP 200 en las cinco. TTFB 6,57–8,36 ms, mediana 7,73 ms. Total 6,71–8,52 ms, mediana 7,93 ms. 2 317–2 321 bytes transferidos según el contador de curl | Local, anónimo, sin muestra de usuarios concurrentes |
| Primer GET sin compresión solicitada | HTTP 200, TTFB 8,08 ms, total 8,26 ms, 8 611 bytes | Medición única |
| HEAD a rutas públicas | Inicio, Asistencias familiares, Calificaciones familiares y Recuperar contraseña dieron 200, TTFB 7,83–13,47 ms | Comprueba disponibilidad HTTP. El flujo posterior queda pendiente |
| HEAD anónimo a rutas privadas | Admin y Maestro dieron 302 | Comprueba respuesta inicial al visitante sin sesión |
| Estáticos y documentación | `sgce-release.css` devolvió 200 y `README.md`, 403 | Configuración local, por ruta |
| OPcache, CPU, RAM y consultas | Extensión OPcache presente en CLI. Sin trazas por petición ni tasas de acierto del SAPI web | Pendiente de medición |
| Renderizado y navegación | Navegador abrió acceso y permitió una observación DOM inicial. No se capturó serie fiable de LCP, renderizado, waterfall, peticiones o volumen total | Pendiente de medición |

Hay una diferencia consistente de bytes transferidos entre el GET inicial y los GET que solicitan compresión. La medición original en lote no conservó todas las cabeceras, así que el algoritmo y el comportamiento por MIME requieren una lectura específica. Apache declara compresión condicional y caché immutable 180 días. `includes/SGCE_UI.php:10–22` agrega `filemtime` a una lista cerrada y los demás activos se apoyan en la versión. El riesgo es servir URL invariables con contenido distinto durante publicaciones parciales. Elaborar manifiesto por contenido y despliegue coherente de activos y PHP. Medir caché fría y caliente antes de modificar carga.

Comprobar en producción Apache, Nginx o HestiaCP con la configuración activa de cada capa, HTTPS, proxies autorizados, permisos, subdirectorio con mayúsculas y límite de cuerpo en proxy, PHP-FPM y código. Los archivos de ejemplo Nginx requieren ajustar prefijo. El SAPI web y sus límites efectivos quedaron pendientes. No se certifica compatibilidad MariaDB por el hecho de que PDO use el driver MySQL. Probar instalación limpia y actualización bajo el motor y las versiones admitidas, con especial atención a DDL generado, FULLTEXT, colación, agregaciones y modos estrictos.

## Seguridad y privacidad

| Superficie | Evidencia defensiva y comprobación pendiente |
|---|---|
| Inyección SQL | Preparaciones nativas y parámetros de filtro en repositorios inspeccionados. Hay interpolación de tablas y fragmentos construidos. Revisar listas cerradas, rutas de importación/restauración y consultas restantes por procedencia de valores. Cero explotación ejecutada. |
| XSS y CSRF | Escape por helpers, token CSRF y política de cabeceras en la capa común. Verificar todos los contextos HTML/HTML de AJAX/URL/JS y cada método de mutación. El análisis estático no equivale a cobertura de todas las rutas. |
| Roles, IDOR y descargas | La API verifica sesión y pestaña. La descarga de planeación compara propietario o permiso gestor. Falta verificar autorización por objeto y ciclo en las exportaciones y accesos autenticados. |
| Sesión, contraseña y recuperación | Hash nativo, renovación, tokens de cuenta y cookies con atributos protectores declarados en PHP. Auditar caducidad y revocación efectiva, carreras de contador, comportamiento tras cambios de rol, HTTPS en producción y cierre de sesión. |
| Consulta familiar | `SgcePublicoBuscarAlumno` valida coincidencia escolar y `SgcePublicConsultas.php:93–102` aplica límite por contexto e IP. La exactitud de datos de identificación no equivale a prueba de vínculo. Reducir exposición conservando acceso familiar mediante verificación de relación y minimización de salida. |
| Subidas y privados | Planeaciones verifica contenido esperado. Proteger directorios fuera del alcance HTTP y comprobar control de descargas y uso de archivos temporales. `.htaccess` declara denegación para Markdown y respaldos en Apache; Nginx depende de su vhost efectivo. |
| Dependencias | Inventario de proveedores locales y requisitos Composer. No se determinó estado de avisos externos ni hay certificación de dependencias. Requiere revisión sobre versiones empaquetadas y fuentes autorizadas. |
| Datos personales y telemetría | Catalogar retención de actividad, huella de IP, bitácora y documentos, y el uso de esos datos por rol. Auditar permisos y acceso a datos históricos sin extraer información personal. |

La comprobación de seguridad se limita a auditoría defensiva estática y solicitudes ordinarias. No se incluyen cargas de prueba, instrucciones de explotación ni accesos a información personal.

## Exportaciones, importaciones y recuperación

**Exportaciones.** `repositories/ReportesCatalogosRepository.php:4–88` y `includes/SGCE_PlaneacionesExport.php:18–55` materializan resultados. `includes/SGCE_Xlsx.php:45,171` construye la hoja en memoria y la pasa como cadena a ZIP. Reducir memoria combinando consulta por bloques y generación incremental cuando el formato lo permita. Para PDF e impresión, fijar límites por documento y conservar el diseño. Auditar identidad de filtros, ciclo, orden y totales entre pantalla, CSV, Excel, PDF e impresión, sobre todo en Planeaciones, Conducta y los avances. La validación de esa paridad requiere datos controlados y exportaciones que no se ejecutaron.

**Importaciones.** `services/importacion/` separa alumnos, docentes, grupos, materias y asignaciones. En `includes/importacion/SGCE_ImportacionXlsx.php:25–64` hay revisión del ZIP y límites estructurales. El uso posterior de `getFromName` y colecciones materializadas requiere presupuesto de memoria y límites por hoja. Verificar columnas, codificación, fechas, homónimos, cambios de ciclo, repeticiones de importación, vista previa caducada y rollback por lote. Migración tiene diagnóstico, confirmación, respaldo previo, registro y candado. Las transacciones de grupo/ciclo requieren pruebas de interrupción y reintento, en especial antes de extraer etapas o elevar volumen.

**Respaldo y restauración.** `SgceCrearRespaldoSql` escribe filas por tabla y firma el resultado. El PDO de bootstrap conserva el modo de resultados bufferizados por defecto, no hay instantánea explícita y la firma emite directamente al destino. Verificar escrituras cortas, espacio, archivo truncado y consistencia entre documentos y base. El ZIP completo añade un manifiesto y documentos. La restauración de datos valida la firma, acota sentencias y puede fusionar o reemplazar. El flujo puede desactivar verificaciones de FK durante la importación y reactivarlas sin un control integral previo a confirmar. La evidencia no certifica la recuperación operativa del ZIP o de un SQL. Definir y medir RPO y RTO, incluida recuperación de la clave de firma y restauración en un entorno expresamente autorizado para una etapa posterior.

## Cron

| Entrada CLI | Frecuencia documentada | Evidencia y costo |
|---|---|---|
| `metricas_sistema.php` | Cada minuto | Candado de archivo. MySQL informa ~114 mil filas en métricas. Revisar serie, política de retención y duración |
| `recordatorios_academicos.php` | Cada hora, minuto 10 | Candado de archivo y `GET_LOCK`. Medir reintentos, envíos duplicados y rendimiento del cálculo |
| `backup_diario.php` | 01:00 diario | Candado dedicado y retención por frecuencia. Costos de lectura/disco y consistencia por comprobar |
| `mantenimiento_diario.php` | 02:00 diario | Candado de archivo y conjunto de tareas que incluye ambos archivados. Medir éxito parcial y filas por ejecución |
| `backup_semanal.php` | Domingos a las 03:00 | Candado distinto del diario. Asegurar que trabajos largos y restauración no compitan por datos o disco |
| `archivar_bitacora.php` | Sin frecuencia en la guía revisada | Candado dedicado. El servicio resultante también se invoca desde mantenimiento |
| `archivar_asistencias.php` | Sin frecuencia en la guía revisada | Candado dedicado distinto. Lote por defecto 5 000. Comparar con el servicio invocado desde mantenimiento |

La lectura de cron del usuario y búsqueda en ubicaciones del sistema accesibles no confirmaron el calendario efectivo de SGCE. Revisar cuenta de servicio, logs, rotación, tiempos, solapamiento entre entradas, capacidad de reintento y alertas de fallo. La lectura local no ejecutó tareas ni demuestra su frecuencia real.

## Escalabilidad de 10 a 20 años

| Escenario | Comportamiento esperado según diseño | Decisión condicionada a medición |
|---|---|---|
| 1 000 alumnos | Orden cercano al padrón estimado actual. Una página SQL permanece acotada, aunque selectores completos crecen | Medir p95 de operaciones frecuentes, consultas/solicitud y rendimiento por rol |
| 5 000 alumnos | En Conducta puede crecer el catálogo HTML; Actividad y exportaciones dominan según distribución docente | Selectores remotos, filtros del servidor, presupuestos de respuesta |
| 10 000 alumnos | Aumenta la latencia de reportes por ciclo, índices y concurrencia de captura | Optimizar por planes reales, datos por lote e instrumentación |
| 50 000 alumnos | Los conjuntos administrativos o ZIP por escuela pueden superar presupuestos de tiempo/memoria | Separar trabajos pesados de PHP interactivo, medir colas y partición por unidad operativa solo si el dominio lo requiere |
| 100 000 eventos | Es un orden ya representado por métricas, aunque no por todas las tablas. OFFSET, conteos y joins pueden crecer | Retención de métricas y medir profundidad de navegación |
| 1 y 5 millones de eventos | Historial escolar, bitácora, conducta, calificaciones y asistencias elevan el costo de agregados y respaldos | Cursores donde se navega profundo, historial coherente, índices dirigidos y resúmenes verificables |
| 10 y 25 millones de eventos | Exportaciones y restauraciones se vuelven sensibles a lectura, disco, crecimiento de índices y ventana operativa | Procesamiento en segundo plano, retención por política, observabilidad y recuperación ensayada |
| 50 millones históricos | Archivo, búsqueda a través de ciclos, consistencia de restauración y documentos pasan a ser requisitos principales | Definir RPO/RTO, costo de almacenamiento y capacidad por cohorte. Particionamiento solo tras comprobar planes y compatibilidad con FKs |

Escenarios arquitectónicos, sin mediciones de capacidad a escala ni estimaciones de porcentaje de mejora. Dimensionar docentes, grupos, asignaciones, días lectivos y llamadas de actividad por unidad de tiempo. El tamaño de documentos crece independientemente de filas. Empezar por resúmenes SQL e invalidación por ciclo cuando haya reutilización medida. Redis solo se justifica si el perfil demuestra costo repetido de caché o coordinación compartida, y una cola solo si los trabajos superan el presupuesto interactivo. Preservar el contrato por ciclo e inscripción al archivar y garantizar reconciliación tras fallos.

## Bugs y verificación

- **BUG-001, confirmado por lógica estática.** En una prueba de aceptación posterior con datos autorizados, comparar el total por ciclo antes de archivar, durante una transición y después. Historial, asistencia individual, reportes y avance docente deben mostrar las mismas filas y conteos válidos durante los tres estados. El conteo local de ciclos presentes en ambas tablas fue cero. No se ejecutó el archivo.
- **PAG-003, confirmado por lógica estática.** En validación posterior, seleccionar una página alta y reducir el conjunto con un filtro hasta que esa página deje de existir. Verificar una única página coherente entre consulta, resumen, URL y controles. No se reprodujo navegando módulos autenticados.
- **CLEAN-001, reproducido por verificación de archivos.** `sha256sum -c --quiet CHECKSUMS.sha256` informó 76 sumas divergentes. La huella del conjunto auditado se verifica independientemente al cierre. El manifiesto no distingue aquí archivos legítimamente actualizados de una discrepancia accidental.
- Los riesgos de concurrencia en seguridad, cron y respaldo se califican como condicionales y se acompañan de pruebas de aceptación propuestas. No se observó un incidente de seguridad ni pérdida de datos.

## Matriz de módulos y conservación funcional

NE significa No evaluado. Se da cobertura estática donde el controlador, servicio, repositorio o vista demuestran existencia o comportamiento. «Alta atención» y «Media» de escalabilidad se refieren al costo o cantidad de trabajo que el flujo requiere, sin expresar capacidad medida. No se asignan notas de 0 a 10 ante la cobertura desigual. P1 bloquea la aprobación de producción o compromete integridad, seguridad o escala en un camino central. P2 se programa después de P1. P3 corresponde a correcciones acotadas. Un riesgo transversal puede aparecer en varios módulos, pero se cuenta una sola vez en la matriz general.

| Módulo | Funcionalidad | Rendimiento | SQL | Paginación | Seguridad | Diseño | Responsive | Bugs | Mantenibilidad | Escalabilidad | Prioridad |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Acceso admin/docente | Acceso y formulario observados; credenciales NE | GET medido | PDO, login | N/A | Controles estáticos; SEC-002 | Acceso observado | 4 anchos | NE | Compartido | Media | P1 |
| Cierre de sesión | Existe, ejecución NE | NE | Revocación | N/A | SEC-004 | NE | NE | SEC-004 | Compartido | NE | P3 |
| Activación, recuperación y cuenta | Vistas y controladores presentes; envíos NE | HEAD recuperación | Tokens de cuenta | N/A | Controles estáticos | NE | NE | NE | Segmentada | NE | P2 |
| Panel principal | Existe; autenticación NE | KPI sin perfil | Agregados | N/A | Rol en controlador | Parcial estático | NE | NE | AdminDatos y vista | Media | P2 |
| Alumnos | Existe, CRUD NE | Limitada | Repositorio | SQL + AJAX | Rol/API en código | Parcial estático | NE | PAG-003 | Segmentada | Media | P1 |
| Maestros | Existe, CRUD NE | Carga total | Servicio | Cliente 9 | NE | Parcial estático | NE | PAG-001 | Compartida | Media | P2 |
| Grupos | Existe, CRUD NE | Carga por contexto | Servicio | Cliente 7 | NE | Referencias y chips | NE | PAG-001 | Compartida | Media | P2 |
| Materias | Existe, CRUD NE | Limitada | Repositorio | SQL + AJAX | Rol/API en código | Parcial estático | NE | NE | Segmentada | Media | P2 |
| Asignaciones | Existe, CRUD NE | Catálogos completos | Repositorio | SQL + AJAX | Rol/API en código | Parcial estático | NE | PAG-002 | Segmentada | Media | P1 |
| Ciclos y periodos | Existe, cambios NE | Catálogos y tabla | SQL en módulo | SQL | NE | Parcial estático | NE | NE | Mixta | Media | P2 |
| Asistencia docente | Captura existe, escritura NE | SQL por fila | Servicio/repositorio | Por grupo | Asignación y rol en código | NE | NE | SQL-003 | Segmentada | Media | P1 |
| Calificar | Captura existe, escritura NE | SQL por fila | Servicio/repositorio | Por grupo | Asignación y rol en código | NE | NE | SQL-003 | Segmentada | Media | P1 |
| Docente, inicio y clases | Existe; acceso autenticado NE | Acotado a docente | SQL contextual | Carga contextual | Rol en código | NE | NE | NE | Mixta | Media | P2 |
| Asistencias familiares | HEAD 200; resultado NE | HEAD medido | Acotado | Límite SQL | SEC-001/002 | NE | NE | NE | Helper común | Media | P1 |
| Calificaciones familiares y boletas | HEAD 200; resultado/PDF NE | HEAD medido | Contextual | N/A | SEC-001/002 | NE | NE | NE | Helper común | Media | P1 |
| Conducta e incidencias | Existe; registro NE | Selector de ciclo | Repositorio + resumen | SQL, 5–50 | Rol en código, matriz NE | Parcial estático | NE | PAG-002/003 | Segmentada | Media | P1 |
| Expedientes | Existe, apertura NE | Hasta 1 000/grupo | Repositorio | Cliente 7 | NE | Parcial estático | NE | PAG-001 | Mixta | Media | P2 |
| Historial y kárdex | Existe, informe NE | Por sección | Archivo y eventos | SQL + AJAX parcial | NE | Parcial estático | NE | BUG-001 en historial | Mixta | Alta atención | P1 |
| Planeaciones docente | Existe, entrega NE | Acotado a asignación | SQL en módulo | Por docente | Propietario en descarga | NE | NE | NE | Mixta | Media | P2 |
| Planeaciones administración | Existe, revisión NE | Agrega filas esperadas | JOIN y COUNT | SQL 6 | Gestor en descarga | Parcial estático | NE | NE | Mixta | Alta atención | P2 |
| Avances docente de asistencia/calificaciones | Existen; informes NE | NE | Rangos y acumulados | Por reporte | NE | NE | NE | BUG-001 en lectura de asistencia | Mixta | Alta atención | P1 |
| Reportes de asistencia, conducta y administrativos | Existen, resultados NE | Materialización parcial | Repositorios y consultas por ruta | Por reporte | NE | Parcial estático | NE | BUG-001 en consumidores del selector | Mixta | Alta atención | P1 |
| PDF, Excel, CSV e impresión | Implementaciones presentes, salida NE | PERF-001 | Por reporte | Por formato | NE | NE | NE | Paridad NE | Compartida | Alta atención | P1 |
| Importaciones | Cinco servicios, carga NE | Tamaño de previa NE | Transacciones por flujo NE | Previa | Validación estática | NE | NE | NE | Segmentada | Alta atención | P2 |
| Migración escolar | Existe, ejecución NE | Sin perfil | Transacción | N/A | Confirmación/candado en código | Parcial estático | NE | NE | Mixta | Alta atención | P2 |
| Respaldos | Existe, generación NE | PERF/DATA | Lectura por tabla | N/A | Firma en código | Parcial estático | NE | DATA-002 | Compartida | Alta atención | P1 |
| Restauración | Existe, ejecución NE | NE | Transacción | N/A | Firma y validación en código | NE | NE | DATA-003 | Concentrada | Alta atención | P1 |
| Usuarios | Existe, cambios NE | Página y sumarios | SQL filtrado | SQL 7 | NE | Parcial estático | NE | PAG-003 | Segmentada | Media | P2 |
| Configuración | Existe, cambios NE | NE | Servicio | N/A | NE | Parcial estático | NE | NE | Mixta | NE | P2 |
| Avisos | Existe, publicación NE | Lista acotada | SQL y COUNT | SQL 8 | NE | Referencia de clases | NE | NE | Segmentada | Media | P3 |
| Bitácora | Existe, detalle NE | EXPLAIN reducido | Repositorio/FULLTEXT | SQL + AJAX | Rol/API en código | Parcial estático | NE | PAG-004/CRON-001 | Segmentada | Alta atención | P1 |
| Actividad | Existe, detalle NE | Carga y sumarios | Agregados | PHP 7–250 | NE | Parcial estático | NE | PAG-002 | Servicios separados | Alta atención | P1 |
| Cron, métricas y recordatorios | Siete entradas; ejecución NE | Duración NE | Por tarea | Por lote/retención | CLI y candados | N/A | N/A | CRON-001/002 | Compartida | Alta atención | P1 |
| Instalador | Existe, instalación NE | NE | DDL y utilidades | N/A | NE | NE | NE | Paridad DB-001 | Segmentada | NE | P2 |

## Matriz general de hallazgos

**27 hallazgos**. Los resultados condicionales describen riesgos de código o configuración. La prioridad representa la urgencia de corregir o cerrar la comprobación.

| Categoría | Hallazgos |
| --- | --- |
| Historias | 1 |
| Recuperación | 2 |
| Seguridad | 4 |
| Empaquetado | 2 |
| SQL | 3 |
| Paginación | 4 |
| Rendimiento | 2 |
| PHP | 1 |
| Arquitectura | 1 |
| JavaScript | 1 |
| CSS | 1 |
| Interfaz | 1 |
| Documentación | 1 |
| Cron | 2 |
| Escalabilidad | 1 |

| Gravedad | Hallazgos |
| --- | --- |
| Crítica | 0 |
| Alta | 9 |
| Media | 15 |
| Baja | 3 |
| Informativa | 0 |

| ID | Categoría | Gravedad | Módulo | Archivo y función | Problema | Evidencia | Impacto | Solución propuesta | Riesgo | Prioridad |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BUG-001 | Historias | Alta | Asistencia | `includes/SGCE_Mantenimiento.php:21,39` · `modules/HistorialAlumno.php:85` | Histórico incompleto mientras el archivo es parcial | Selector elige una tabla si existe una fila archivada. El traslado opera por lotes de 5 000 por defecto | El historial y algunos reportes omiten registros del ciclo | Leer ambos conjuntos con deduplicación o publicar el archivo solo tras reconciliar el ciclo | Alto, impacto en reportes | P1 |
| DATA-002 | Recuperación | Alta | Respaldos | `includes/SGCE_Archivos.php:261–303,443–461` | Captura sin instantánea común y salida final no atómica | SELECT por tabla sin instantánea explícita. Firma abre destino y no verifica todos los fwrite | Posible inconsistencia entre tablas y reutilización de un archivo parcial no vacío | Instantánea coherente, comprobar escrituras y firma, publicar con rename atómico y validar al reutilizar | Medio, espacio temporal | P1 |
| DATA-003 | Recuperación | Alta | Restauración | `modules/RestaurarBD.php:326–346` | Control referencial insuficiente previo al commit | El flujo importa con FOREIGN_KEY_CHECKS=0 y después lo reactiva. No se ve reconciliación integral | Un conjunto firmado de otra época o esquema podría dejar inconsistencias | Comprobar esquema, referencias y conteos previos al commit. Hacer mantenimiento coordinado | Alto, modos históricos | P1 |
| SEC-001 | Seguridad | Alta | Consulta familiar | `includes/SGCE_PublicConsultas.php:93–109` · `public/ConsultaCalificaciones.php:45` | La identificación escolar no acredita relación con el alumno | La resolución del alumno usa datos de coincidencia escolar y control de intentos | Riesgo de acceso a información académica sin vínculo familiar verificado | Verificar relación y preservar un mecanismo accesible de consulta y boleta | Alto, acceso legítimo | P1 |
| SEC-002 | Seguridad | Media | Login y familias | `includes/SGCE_Seguridad.php:474–505` | Contador no atómico y modo familiar tolerante a fallo | El contador lee y luego escribe un valor calculado. El modo no estricto concede disponibilidad ante fallo | Bloqueo menos fiable durante concurrencia o fallo de almacenamiento | Hacer transiciones atómicas y devolver indisponibilidad controlada con observabilidad | Medio, familias detrás de IP compartida | P1 |
| SEC-003 | Seguridad | Media | Despliegue | `config/database.php:7` · `.htaccess:28` · `docs/nginx/sgce-production.conf` | Protección de privados depende de reglas efectivas | Archivos locales bajo raíz servida. Apache local negó README. Nginx requiere prefijos y reglas de vhost | Una configuración distinta puede permitir exposición de artefactos privados | Excluir artefactos del paquete y mover secretos y documentos privados fuera de la raíz HTTP según configuración | Medio, rutas de almacenamiento | P1 |
| SEC-004 | Seguridad | Baja | Cuenta | `public/Logout.php:9–54` | Cierre de sesión tiene efectos sin comprobación explícita de método | La ruta revoca token y cierra sesión sin validar POST o CSRF en este controlador | Salida no solicitada bajo contextos de navegación que envíen la cookie. SameSite reduce superficie | Cambiar cierre a POST con CSRF preservando acceso por teclado y redirección | Bajo | P3 |
| CLEAN-001 | Empaquetado | Alta | Distribución | `CHECKSUMS.sha256` · `árbol de trabajo` | Manifiesto de integridad desalineado | 76 entradas de 410 no coinciden en un árbol Git inicialmente limpio | No sirve como evidencia de integridad del paquete auditado | Generar manifiesto desde artefacto de producción y verificarlo en CI | Bajo | P1 |
| CLEAN-002 | Empaquetado | Media | Distribución | `Árbol local` · `tools/` · `.gitignore` | Artefactos innecesarios para producción en la raíz del proyecto | 244 .bak, ZIP histórico y 35 archivos rastreados de herramientas | Copia innecesaria de archivos y mayor dependencia de reglas de servidor | Lista explícita de inclusión y traslado de recursos de desarrollo en la publicación | Bajo para exclusión | P2 |
| DB-001 | SQL | Alta | Esquema | `install/SGCE.sql` · `information_schema` | Motor y dos tablas adicionales difieren del objetivo declarado | MySQL 8.4.13 y 37 tablas. Instalador 35. TutoresFamilia y TutorAlumnoVinculos ausentes del DDL | No se puede certificar paridad de despliegue o atribuir deriva a un cambio concreto | Matriz instalación/actualización y huella reproducible de esquema. Inventariar procedencia sin eliminar tablas | Medio | P1 |
| SQL-002 | SQL | Media | Actividad y reportes | `services/admin/ActividadAdminService.php:17–57` · `services/admin/ActividadPresentacion.php:59–72` | Agregados y series repetidos o materializados | Subconsultas por docente, lectura completa de docentes, serie base y serie agregada | CPU/latencia bajo crecimiento y consultas redundantes | Agrupar actividad en una lectura y verificar qué consumidor usa cada serie antes de simplificar | Medio, semántica de KPI | P2 |
| SQL-003 | SQL | Media | Captura | `services/AsistenciaService.php:64` · `services/CalificacionService.php:30` | Persistencia por fila y limpieza de duplicados | Precarga y sentencias preparadas, luego execute por alumno y borrado adicional | Aumenta duración y contención en capturas concurrentes | Probar escrituras en lote y conservar claves y transacción, con reglas para borrado de nota | Alto, integridad de captura | P2 |
| PAG-001 | Paginación | Media | Maestros/Grupos/Expedientes | `modules/admin/AdminDatos.php:76–112` · `assets/js/admin/AdminClientPagination.js:254–260` | Render de la carga completa del contexto | Consulta de activos y corte a 9/7/7 en cliente. Expedientes tiene tope interno de 1 000 | Costo al crecer y omisión si un contexto de expediente supera su tope | Paginar en servidor por contexto, con búsqueda y conteo | Medio, filtros y exportación | P2 |
| PAG-002 | Paginación | Alta | Actividad/Conducta/Asignaciones | `services/admin/ActividadPresentacion.php:24–55` · `modules/ConductaAdmin.php:88–101` · `modules/admin/AdminDatos.php:102` | La tabla queda acotada y sus dependencias no | Actividad ordena en PHP. Conducta carga alumnos del ciclo. Asignaciones carga materias disponibles | Respuesta y memoria crecen a pesar del paginador | Mover filtros selectivos a SQL y buscar catálogos bajo demanda | Medio | P1 |
| PAG-003 | Paginación | Media | Alumnos/Conducta/Usuarios | `includes/SGCE_UI.php:61–85` · `modules/admin/AdminDatos.php:87–90` · `modules/ConductaAdmin.php:96–101` · `services/admin/UsuariosAdminService.php:181` | Página fuera del rango y resumen contradictorio | La lectura usa el offset solicitado. RenderPager y el resumen acotan después | Tabla vacía o contador de una página distinta tras un filtro | Normalizar antes de listar y aplicar desempate estable | Bajo, con pruebas de estados vacíos | P2 |
| PAG-004 | Paginación | Media | Bitácora y listas profundas | `repositories/BitacoraRepository.php:67–74` · `EXPLAIN local` | Costo de desplazamiento y recuento | Plan reducido local recorre 1 010 posiciones para offset 1 000 y 10 resultados | Más lectura por página y movimientos entre páginas bajo escritura concurrente | Medir profundidad real. Añadir cursor estable por fecha e ID donde preserve experiencia | Medio, navegación y enlaces | P2 |
| PERF-001 | Rendimiento | Alta | Excel, PDF y CSV | `includes/SGCE_Xlsx.php:45,171` · `repositories/ReportesCatalogosRepository.php:4–88` | Conjuntos y hoja en memoria | Varios repositorios usan fetchAll. XLSX construye XML completo antes de adjuntar al ZIP | Memoria crece con filas y celdas. Puede bloquear un trabajador web | Iteración acotada, límites, streaming cuando aplique, cola posterior si se mide necesidad | Medio, formato y filtros | P1 |
| PERF-002 | Rendimiento | Media | Activos | `includes/SGCE_UI.php:10–22` · `.htaccess:51–62` | Versionado selectivo con caché immutable larga | Solo una lista recibe filemtime. Otros recursos dependen de versión | Despliegues parciales pueden conservar activos anteriores | Publicación atómica y manifestación de nombres con huella | Medio, caché al revertir | P2 |
| PHP-001 | PHP | Baja | Reportes SQL | `reports/ExportarDatosBD.php` · `reports/RespaldoBD.php:34` | Escritores SQL con la misma responsabilidad | EscribirSqlExport global escribe a un manejador en las dos rutas | Cambios dobles y pruebas de bordes dispersas | Comparar contrato y centralizar escritor y verificación de escrituras | Bajo si se preservan diferencias funcionales | P3 |
| ARCH-001 | Arquitectura | Media | Bootstrap, Planeaciones y Migración | `config/Conexion.php:16–71` · `modules/PlaneacionesAdmin.php` · `services/migracion/MigracionService.php` | Acoplamiento de arranque y responsabilidades mixtas | Una entrada prepara config, directorios y sesión. Módulos mezclan consulta y presentación o escritura | Cualquier cambio pequeño demanda pruebas de múltiples rutas | Extraer por responsabilidad cuando existan mediciones y pruebas de contrato | Medio | P2 |
| JS-001 | JavaScript | Media | Administración y componentes | `assets/js/admin/AdminClientPagination.js:13–35` · `AdminSearchableSelects.js:372` · `shared/responsive-tables.js:281` | Lecturas DOM repetidas y observación distribuida | Paginador filtra filas completas. Hay observadores en selectores y tablas | Costo de hidratación y reconfiguración en regiones reemplazadas | Paginar primero en servidor. Medir eventos y desconectar observadores al desmontar | Medio, estados dinámicos | P2 |
| CSS-001 | CSS | Media | Tema y bundles | `includes/SGCE_Layout.php:174–190` · `assets/css/sgce-release.css` | Cascada difícil de predecir y regenerar | Seis paquetes propios y 13 562 coincidencias de !important en CSS propio | Los ajustes locales pueden cambiar otros módulos y estados | Manifestar fuentes y consolidar componentes con regresión visual | Alto si se limpia masivamente | P2 |
| UI-001 | Interfaz | Baja | Acceso | `views/public/login.php` · `DOM local` | Enlace de recuperación con caja de 17 px de alto | Se midió frente a controles principales de 44–48 px | Menor facilidad táctil, dependiendo de separación y región efectiva | Ampliar área interactiva manteniendo jerarquía y foco visible | Bajo | P3 |
| DOC-001 | Documentación | Media | Operación y estilos | `UI-ESTADO.md` · `docs/nginx/sgce-production.conf` · `docs/nginx/sgce-storage-deny.conf` · `.user.ini` | Cifras antiguas, plantillas duplicadas y límites dispares | Registro histórico CSS, dos archivos idénticos. Nota 80 MB, proxy 100m, PHP 96M y validación 512 MiB | Diagnóstico incorrecto de subidas y fuentes | Una plantilla canónica, referencias comprobadas y alineación del límite efectivo | Bajo para documentación, medio para política | P2 |
| CRON-001 | Cron | Alta | Archivo histórico | `includes/SGCE_Mantenimiento.php:4–13,39–61,137–143` · `cron/archivar_*.php` | Coordinación incompleta y borrado de bitácora independiente de la copia | En bitácora se copia y borra por fecha sin transacción ni verificación fila a fila. Las entradas usan candados distintos del mantenimiento | Riesgo condicional de pérdida, estados parciales y solapamiento | Ejecutar por lotes con candado común, corte estable, transacción y comprobación de contenido | Alto, integridad histórica | P1 |
| CRON-002 | Cron | Media | Métricas | `cron/metricas_sistema.php` · `services/admin/ActividadPresentacion.php:59–72` | Crecimiento de tabla de métricas sin retención validada | 114 426 filas estimadas y cadencia documentada por minuto | Degradación de búsquedas, disco y respaldo a largo plazo | Definir retención, agregación y alerta por retraso o crecimiento | Medio, histórico operativo | P2 |
| SCALE-001 | Escalabilidad | Media | Operaciones masivas | `services/migracion/MigracionService.php:644–693` · `reports/RespaldoCompleto.php:35–99` | Trabajo pesado ligado a transacción y petición | Migración de ciclo y respaldo documental concentran IO y tiempo | Ventanas de bloqueo y recuperación se amplían al crecer | Medir etapas, externalizar tareas solo con presión comprobada y conservar atomicidad de negocio | Alto, reintentos y permisos | P2 |

## Plan técnico priorizado

Estimaciones en jornadas de ingeniería, condicionadas a acceso para verificación y calidad de datos. Cada bloque es independiente cuando sus dependencias están cubiertas. Conservar una copia verificable de código y evaluar rollback de datos antes de aplicar cualquier cambio futuro.

| Orden | Bloque, alcance e IDs | Beneficio y regresión posible | Aceptación y reversión | Esfuerzo |
|---:|---|---|---|---|
| 1 | Corregir lectura y archivo histórico. BUG-001, CRON-001. `includes/SGCE_Mantenimiento.php`, consumidores de histórico y scripts cron | Evita omitir registros y mejora recuperación. Riesgo de doble conteo y cambio de reportes | Conciliar conteos antes/durante/después y simular interrupción y reintento en prueba autorizada. Revertir lectura por configuración solo tras reconciliar ambos almacenes | 4–7 |
| 2 | Paquete verificable y privados. CLEAN-001/002, SEC-003, DOC-001. Manifiesto generado, reglas de empaquetado y docs Nginx | Reduce artefactos y permite certificar integridad. Riesgo de omitir dependencia legítima | Sumas al 100 %, instalar y cargar activos del paquete, verificar denegación HTTP. Reponer artefacto versionado anterior | 2–4 |
| 3 | Recuperación verificable. DATA-002/003. Helpers de archivo, respaldos y restauración | Instantánea coherente y publicación atómica. Riesgo de mayor espacio temporal y rechazo de respaldos históricos | HMAC, control de escrituras cortas, fallo por falta de espacio, reconciliación y restauración de modos en entorno autorizado. Mantener lectura del formato anterior durante transición | 5–10 |
| 4 | Identidad familiar y límite de intentos. SEC-001/002. Helpers de seguridad, cuenta y consulta familiar | Menor riesgo de exposición y mejor coherencia concurrente. Riesgo de frustrar acceso de familias legítimas | Verificación de vínculo, pruebas de homónimos y red compartida, continuidad de boletas y asistencia. Despliegue gradual con vuelta a última modalidad validada | 5–10 |
| 5 | Contrato de esquema. DB-001. Instalador, documentación y verificación versionada de metadatos | Reproducibilidad local y productiva. Riesgo si se confunde deriva con datos innecesarios | Comparar instalación y actualización en motores admitidos y registrar las dos tablas sin eliminarlas. Revertir validación sin modificar datos | 3–6 |
| 6 | Catálogos de alto impacto. PAG-001/002, SQL-002, JS-001. Datos Admin, Conducta, Actividad y selectores | Menos filas y HTML, mejor con más volumen. Riesgo en filtros y acceso con teclado | Misma lista y resultados, selección conservada y HTML acotado. Mantener ruta de consulta previa durante transición controlada | 5–10 |
| 7 | Páginas coherentes y profundidad. PAG-003/004. Helpers y repositorios | Corrige páginas vacías y reduce navegación profunda cuando sea medible. Riesgo de romper enlaces o filtros | Orden por desempate, páginas de borde, inserciones entre páginas y exportaciones. Paso inicial de normalización reversible; cursor detrás de versión de URL | 3–6 |
| 8 | Reportes e importaciones de volumen. PERF-001, SCALE-001, SQL-003. Repositorios, escritores y servicios | Menor memoria y bloqueo. Riesgo de diferencias de totales o formatos | Comparación de filas/celdas/PDF e invariantes de captura. Comparar p95, RSS y consultas. Mantener escritores previos hasta certificar el nuevo formato | 6–12 |
| 9 | Cron, métricas y activos. CRON-002, PERF-002. Jobs, activos de contenido y plantilla operativa | Reduce crecimiento sin control y problemas por caché. Riesgo de perder granularidad histórica | Validar retención, latencia y estado de jobs con monitoreo. Mantener retención anterior hasta verificar resúmenes; revertir el manifiesto junto con PHP | 3–6 |
| 10 | Calidad incremental. PHP-001, ARCH-001, CSS-001, UI-001, SEC-004. Escritores, bootstrap, componentes y UX | Simplifica cambios futuros y mejora interacción. Riesgo visual transversal si se agrupan demasiados cambios | Un componente por entrega y pruebas de rutas, teclado, cálculo de CSS, impresión y cierre por POST; revertir unidad, no un módulo completo | 5–10 |

**Cambios a evitar.** Eliminar la consulta familiar, alterar orden académico para facilitar un índice, quitar los chips de Grupos, retirar clases protegidas por coincidencia literal, imponer cursor en formularios de captura, borrar tablas adicionales o incorporar Redis/particionado antes de medir. Los cambios pequeños de menor riesgo son verificar el empaquetado, corregir documentación, meter el cálculo de página en el mismo contrato que la consulta y ampliar el enlace de recuperación.

## Dictamen técnico

1. **Calidad general.** Núcleo aprovechable y útil. La salida a producción requiere cerrar la brecha de recuperación, privacidad y despliegue.
2. **Velocidad.** Acceso local de 7,73 ms TTFB mediano. Rendimiento autenticado y concurrente pendiente.
3. **Seguridad.** Controles defensivos visibles. Identidad familiar, limitador concurrente, reglas efectivas de publicación y revisión por objeto requieren validación.
4. **Mantenimiento.** Favorable en repositorios y parciales. Concentración en bootstrap, Planeaciones, Migración y cascada CSS.
5. **Segmentación.** Parcial y apta para una evolución incremental.
6. **Homologación.** Base compartida y variantes históricas. La paridad de CSS calculado queda pendiente.
7. **Mejores referencias.** Paginación parcial de Alumnos, Materias, Asignaciones y Bitácora, acotación de Avisos y consultas de asistencia indexadas.
8. **Mayor atención.** Historial de asistencia, respaldo/restauración, consultas familiares, Actividad y reportes.
9. **Bugs principales.** Lectura histórica incompleta durante archivo y desajuste entre lista y resumen en páginas fuera de rango.
10. **Riesgos de seguridad principales.** Identidad familiar, límites no atómicos, despliegue de privados y auditoría de roles sobre objetos.
11. **Consultas SQL más costosas por diseño.** Agregados de Actividad, matriz de Planeaciones, bitácora profunda y exportaciones completas.
12. **Paginación deficiente.** Maestros, Grupos y Expedientes por carga local. Actividad, Conducta y Asignaciones por dependencias sin acotar.
13. **Código innecesario.** Redundancia confirmada del escritor de exportación SQL. Candidatos adicionales requieren trazabilidad.
14. **Comentarios obsoletos.** Conteo release histórico y anotación inconsistente de límites de restauración.
15. **Archivos candidatos.** 244 respaldos de edición, ZIP histórico, artefactos de análisis en el paquete y una copia de plantilla Nginx.
16. **Centralización.** Escritor SQL, configuración de paginadores, contratos de filtros y rutas de captura compartidas donde acepte el dominio.
17. **CSS.** Consolidar variantes semánticas y publicar bundles reproducibles, con pruebas por estado.
18. **JavaScript.** Migrar búsquedas masivas del DOM y medir el ciclo de vida de observadores y eventos.
19. **UX.** Objetivos táctiles, consistencia de acciones, foco de modales y lectura de estados.
20. **Preservar.** Consultas familiares, captura por contexto, integridad por ciclo, parciales, controles defensivos y patrones visuales documentados.
21. **Millones de filas.** Mayor costo de offset, agregados, informes, archivo y restauración. La capacidad efectiva no se midió.
22. **Mayor velocidad esperada.** Limitar datasets antes del DOM y de la exportación, y evitar agregados repetidos.
23. **Menor riesgo.** Empaquetado, actualización documental, objetivo táctil e instrumentación pasiva.
24. **Mayor impacto de regresión.** Archivado, respaldo/restauración, permisos, capturas, migración y consolidación masiva de CSS.
25. **Aprobación.** Resolver P1, verificar la recuperación, documentar motor/esquema admitidos y aprobar casos funcionales, visuales y de carga sobre el perfil de producción.

## Pruebas realizadas, limitaciones y pendientes

| Área | Realizado | Pendiente y motivo |
|---|---|---|
| Repositorio y sintaxis | Estado inicial, rama y commit. Inventario. 244 PHP con PHP 8.5.4 y 36 JS con Node 26.13.1. Checksums | Análisis semántico exhaustivo, PHP 8.3/8.4, pruebas E2E y validación de tantos contextos como SAPI de producción |
| SQL | Metadatos, comparación de nombres, conteos y cuatro planes | Pruebas de rendimiento de SQL completo, diferencias semánticas de DDL, huérfanos en todas las relaciones y MariaDB |
| Interfaz | Acceso público, árbol accesible, DOM y cuatro anchos válidos. HTTP de restantes entradas públicas principales | Revalidar anchos fallidos y los estados complejos. No había sesión autorizada en navegador. El login genera actividad, y los roles y consultas privadas quedaron fuera de ejecución |
| Seguridad | Código defensivo, respuestas públicas y redirecciones de paneles | Matriz completa de permisos por objeto y dominio de producción. Las verificaciones invasivas y los formularios con datos sensibles quedaron fuera del alcance |
| Entrada/salida y cron | Análisis de código y guías de los flujos | Duración, memoria, consumo de espacio, integridad de archivos reales, envíos, reintentos y fallos simulados. Las acciones respectivas producen efectos y requieren una etapa autorizada |
| Carga | Cinco GET y muestra HEAD local | Concurrencia, configuraciones PHP-FPM y OPcache web, respuesta por rol, trazas SQL, tiempos de renderizado y recursos por módulo |
| Cobertura | Inventario de 459 rastreados y 265 locales, sintaxis de código propio y rutas críticas | La revisión semántica no cubre todas las funciones o consultas, dependencias minificadas, todos los estados visuales ni cada SAPI objetivo |

## Confirmación de integridad y privacidad del informe

Se verificó el commit `a18f2779caeba634a7227b46452d9baea3899104` y el árbol Git sin cambios antes de redactar el archivo. La huella inicial de los **724 archivos existentes** fuera de `.git`, calculada sobre ruta relativa, separador NUL, SHA-256 del contenido y salto de línea, fue `0274869c443451af8668462ca1f3426e26e44b869fc3b9b5110d36e31b7b1a9e`. Las solicitudes web coincidieron con una ampliación de **411 bytes** en un registro operativo de SGCE. Al tomar en memoria solo el prefijo previo de ese registro y combinarlo con los demás archivos actuales se recuperó exactamente la huella inicial. Con ello se separó ese efecto operativo de posibles cambios en código, configuración o archivos privados. La huella actual de los 724 archivos antes de escribir el informe fue `7e4104a9150d9bab864e509977e3b0e88860a763c40a7f93c61e48afbe26c29a`. Las consultas directas operaron en transacciones de solo lectura.

El informe es de uso privado. El procedimiento de entrega establece permisos `0600` y comprueba que la URL local exacta no entregue el archivo. Apache local denegó `README.md` y el repositorio declara una regla general de denegación para Markdown. En producción debe comprobarse el vhost efectivo antes de incluir cualquier documentación interna bajo una raíz publicada.
