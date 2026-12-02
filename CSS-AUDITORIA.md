# Auditoría CSS de SGCE

Auditoría estática del árbol de trabajo actual. No se usó navegador ni se alteraron los archivos originales. El inventario excluye vendor, node_modules, storage, respaldos, logs y copias .bak. La hoja de referencias incluye PHP, JavaScript, HTML y plantillas reconocibles, incluidos reports e includes. Las fuentes vendor de Bootstrap, Font Awesome y Poppins quedan fuera del inventario por la exclusión solicitada, aunque se cargan en las páginas.

## Cifras principales

- 15 archivos CSS propios, 298 archivos de código y plantillas leídos y 1 no legible.
- 1,434 nombres únicos de clase o ID. 1,167 usados literalmente, 0 con prefijo dinámico detectado y 267 sin uso probable. Los totales por archivo no se suman, pues un nombre puede aparecer en varios CSS.
- 8,243 apariciones de selectores completos, 1,483 selectores completos repetidos y 836 grupos de propiedades con valores diferentes en el mismo selector y contexto. Son candidatos de cascada, no fallos confirmados.
- 296 bloques @media, 29 condiciones literales repetidas, 1,080 apariciones de reglas con posible ID y 10,980 declaraciones !important.
- 54 rutas del mapa de consolidación apuntan a bundles. Ninguna de esas 54 rutas de entrada existe como archivo físico en el árbol auditado.

El archivo config/database.local.php dio EACCES y no pudo revisarse. No se infiere su contenido. El informe puede tener falsos positivos o negativos por esa omisión, interpolaciones no reconocidas, plantillas externas y HTML producido en tiempo de ejecución.

## Carga y fuentes

El head común sigue el orden de includes/SGCE_Layout.php:174-190. Proveedores locales, bundle base, tema institucional inline, extras de la vista normalizados por el mapa de líneas 55-111, responsive, design-system y release. El instalador, impresión y acceso denegado tienen cargas manuales. El mapa completo y los lugares que solicitan cada ruta están en tools/reportes/mapa-consolidacion.tsv y tools/reportes/referencias-carga.tsv.

Los seis archivos .min.css propios son la única copia física localizada con su nombre base. Ninguna ruta fuente histórica del mapa existe en el árbol. Esto no prueba que todo su contenido sea irreconstruible: hay reglas relacionadas en design-system y release, pero no se encontró una fuente completa equivalente ni una receta de generación que permita reconstruir esos bundles con certeza.

| Archivo | Bytes | Líneas | !important | Clase/ID usado | Dinámico posible | Sin uso probable | Carga o responsabilidad |
|---|---:|---:|---:|---:|---:|---:|---|
| assets/css/calendario-academico.css | 4,415 | 8 | 0 | 24 | 0 | 2 | Calendario de evaluación y calificaciones, Periodos y Calificar |
| assets/css/cuenta-seguridad.css | 3,663 | 6 | 2 | 28 | 0 | 0 | Cuenta, acceso y Usuarios |
| assets/css/modules/actividad-admin.css | 7,526 | 53 | 2 | 28 | 0 | 9 | Actividad administrativa |
| assets/css/modules/cron-status.css | 4,939 | 10 | 0 | 15 | 0 | 6 | Configuración y estado de cron |
| assets/css/periodos-acciones.css | 1,322 | 33 | 0 | 12 | 0 | 0 | Acciones de Periodos |
| assets/css/sgce-admin-bundle.min.css | 258,326 | 15 | 3,561 | 590 | 0 | 70 | Bundle administrativo, directo o por alias |
| assets/css/sgce-bundle.min.css | 281,367 | 3 | 3,270 | 538 | 0 | 129 | Base global del layout, instalador y acceso denegado |
| assets/css/sgce-design-system.css | 89,722 | 1723 | 1,205 | 168 | 0 | 11 | Sistema de diseño global, antes de release |
| assets/css/sgce-docente-bundle.min.css | 59,516 | 5 | 693 | 129 | 0 | 2 | Asistencia, Calificar y Planeaciones docentes, por alias |
| assets/css/sgce-installer.min.css | 4,078 | 1 | 0 | 27 | 0 | 0 | Instalador, carga manual |
| assets/css/sgce-public-bundle.min.css | 10,560 | 1 | 68 | 19 | 0 | 1 | Consultas públicas y estilos de acceso por alias |
| assets/css/sgce-release.css | 103,663 | 2344 | 1,068 | 224 | 0 | 18 | Ajustes finales globales del layout |
| assets/css/sgce-report-print.css | 5,111 | 158 | 3 | 17 | 0 | 0 | Reportes de impresión, carga manual |
| assets/css/sgce-reporting-ui.css | 21,602 | 507 | 274 | 43 | 0 | 5 | Reportes y barras administrativas |
| assets/css/sgce-responsive-bundle.min.css | 49,811 | 17 | 834 | 222 | 0 | 78 | Responsive global, instalador y acceso denegado |

## Criterio de clasificación

Se extrajeron nodos de clase e ID de los selectores CSS mediante el analizador CSS incluido en Prettier. USADO indica una coincidencia literal del identificador como token en los archivos fuente. No demuestra que el selector completo coincida en una página ni que la regla sea visible. DINÁMICO POSIBLE requiere un prefijo de concatenación o interpolación detectado y ausencia de coincidencia literal. No se encontraron nombres que cumplan ambas condiciones. SIN USO PROBABLE significa ausencia de coincidencia y de prefijo detectado, no autoriza borrar código. El análisis de prefijos es heurístico y la lista también contiene cadenas dinámicas que pueden no ser clases.

La auditoría interpreta selectores anidados y atributos con el analizador disponible, pero no evalúa el DOM, pseudoclases, especificidad real, CSS inline generado, interpolaciones arbitrarias, carga condicional ni todos los posibles recursos externos. Por tanto, los archivos TSV son inventarios y señales de revisión. El análisis de propiedades compara declaraciones de un mismo selector textual y contexto de at-rules, no calcula la cascada real ni expande completamente listas de selectores anidados. El orden mostrado sigue el inventario de archivos y no constituye el orden de carga efectivo.

## Hallazgos de cascada y deuda

- Los bundles concentran reglas históricas con muchos !important. En sgce-admin-bundle.min.css hay 3,561 y en sgce-bundle.min.css hay 3,270. Release contiene 1,068.
- La tarjeta de Maestros tiene reglas de overflow y altura en varios bundles y en release. Algunas condiciones coinciden y otras dependen del viewport. Las declaraciones específicas se encuentran en propiedades-conflictivas.tsv.
- El estándar plano de .SgceClearFiltersBtn y .SgceSemanticBtn convive con reglas anteriores de degradado y sombra en sgce-admin-bundle.min.css y sgce-design-system.css. La lista posibles-conflictos-estandar.tsv señala 72 reglas candidatas, no garantiza contradicción efectiva ni que se carguen en la misma vista.
- Se encontraron 3 comentarios que contienen expresiones como «ya no» o «históricas». Su condición de obsoletos requiere revisión manual. No se detectaron comentarios con las cadenas exactas v227, v228, v229, TODO o FIXME en las hojas propias. Los alias v227–v229 sí permanecen en el mapa de consolidación.
- Los 1,080 selectores con posible ID y las repeticiones de @media deben revisarse por contexto. Una repetición entre breakpoints o pantallas puede ser intencional.

## Listas completas

- tools/reportes/inventario-css.tsv — tamaño, líneas, !important, reglas y referencias.
- tools/reportes/selectores-clases-ids.tsv — clasificación completa por nombre y archivo CSS, líneas y fuentes donde aparece.
- tools/reportes/selectores-usados.tsv, selectores-dinamicos.tsv y selectores-sin-uso-probable.tsv — las tres categorías en archivos separados.
- tools/reportes/resumen-por-archivo.tsv — totales por categoría en cada archivo.
- tools/reportes/prefijos-dinamicos.tsv — todos los prefijos detectados y su origen.
- tools/reportes/selectores-duplicados.tsv y propiedades-conflictivas.tsv — repeticiones y diferencias de propiedades.
- tools/reportes/media-repetidas.tsv, reglas-con-id.tsv y posibles-conflictos-estandar.tsv — deuda y candidatos.
- tools/reportes/comentarios-revisar.tsv, archivos-no-leidos.tsv y errores-parser.tsv — comentarios candidatos, limitaciones y errores.
- tools/reportes/mapa-consolidacion.tsv, referencias-carga.tsv y resumen.json — mapa, referencias y cifras legibles por máquina.

Para reproducir el análisis desde la raíz se puede ejecutar node tools/auditar_css.js. El script usa Prettier del entorno local, sin instalación global. Genera de nuevo los reportes en tools/reportes; sus salidas solo se deben regenerar cuando se desee reemplazarlas.

## Propuesta de estructura final

Mantener un archivo editable de tokens y variables; una base de layout y tipografía; componentes compartidos para botones, formularios, tablas, selectores y modales; hojas por módulo administrativo, docente y público; una hoja responsive compartida; una hoja de impresión y la del instalador. Mantener separadas las dependencias de terceros. Un paso de compilación reproducible podría producir bundles a partir de esas fuentes y publicar un mapa de origen. El mapa de consolidación debe permanecer durante la migración mientras existan llamadas a rutas históricas.

## Orden de revisión y retiro propuesto

1. Revisar comentarios y candidatos sin uso sin eliminar nada automáticamente. Confirmar estados dinámicos, plantillas de correo y selectores construidos por JavaScript.
2. Consolidar reglas repetidas dentro de cada hoja editable, manteniendo orden, breakpoints y especificidad. Comparar cada pantalla y estado interactivo.
3. Migrar por módulo las reglas históricas duplicadas hacia componentes compartidos, empezando por componentes con menos dependencias. Ajustar llamadas y verificar búsqueda, modales, exportación, impresión y móvil.
4. Reconstruir los bundles desde fuentes verificadas y una compilación reproducible. Solo entonces retirar secciones redundantes o archivos minificados sustituidos.
5. Retirar alias del mapa únicamente cuando no queden referencias activas ni consumidores externos, y verificar instalación, consulta pública, reportes y datos heredados.

La propuesta requiere validación funcional y visual antes de cualquier eliminación. No se realizó ningún borrado en esta auditoría.

## Protección de selectores dinámicos

La clasificación inicial es histórica. Antes de eliminar un selector se debe volver a buscar literalmente en PHP, JavaScript, plantillas de correo y reports, además de comprobar la lista de protegidos y las construcciones dinámicas. La ausencia de resultados nunca basta para autorizar un borrado.

Se protegen los nombres que contienen SgceCronCard--, SgceInstallerCheck, SgceReportExport, SgceStats, DashboardStatusPill, DashboardKpiCard, DashboardRisk, SgceConductaFilaEstado o SgceCaptureStatus. También se protegen las clases de paginación y estados page-item, page-link, active, disabled y SgcePagerDots. Para Is se protegen los estados de cron identificados, sin tratar todas las palabras que incluyen esas letras como estados.

Valores revisados en el código:

- DashboardEstadoClase produce StatusNeutral, StatusWarning y StatusOk, views/admin/inicio.php:21-27.
- Kpi[3] produce KpiGold, KpiGreen, KpiCyan, KpiBlue, KpiAttendance y KpiSoftRed, views/admin/inicio.php:30-38.
- ClaseNivelRiesgo utiliza bg-warning, text-dark, bg-danger y bg-info, views/admin/inicio.php:231-234.
- ClaseEstadoConducta utiliza text-success, fw-bold y text-muted, views/asistencia/partials/Formulario.php:41.
- CronVisual produce CORRECTO, FALLO, EJECUTANDO, ATRASADO y SIN_EJECUCIONES, que forman las clases Is correspondientes, includes/SGCE_CronEstado.php:112-113 y views/admin/configuracion/Index.php:44-55. Los IDs del catálogo forman las variantes SgceCronCard--, includes/SGCE_CronEstado.php:4-46.
- PermisoCalificaciones.InfoVentana.Clase puede ser SgceCalendarUnset, SgceCalendarUpcoming, SgceCalendarOpen, SgceCalendarClosed o SgceCalendarDisabled, includes/SGCE_CalificacionesCalendario.php:69-98.
- El instalador construye SgceInstallerCheckOK, SgceInstallerCheckWARNING y SgceInstallerCheckERROR en assets/js/Instalar.js:76.

La revisión protege 71 nombres únicos, incluidos 18 que la clasificación inicial marcaba como sin uso probable. Quedan 249 nombres en esa categoría después de excluirlos. El archivo tools/reportes/selectores-dudosos-protegidos.tsv lista los nombres, su clasificación original, ubicación y motivo. tools/reportes/reglas-dudosas-protegidas.tsv reúne 297 reglas completas con al menos una coincidencia. tools/reportes/selectores-sin-uso-revisado.tsv conserva los candidatos restantes, todavía sujetos a comprobación literal y manual.

Se pueden regenerar las listas protegidas después de la auditoría con python3 -B tools/proteger_selectores.py y node tools/proteger_reglas.js. Las listas originales y el resumen JSON reflejan la clasificación inicial. No se eliminó ningún selector.
