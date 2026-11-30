# Contenedores administrativos

Diagnóstico estático anterior a la unificación. Los bundles minificados tienen las reglas en la línea 1. Los valores están expresados en píxeles CSS, con raíz de 16 px.

| Página | Origen y selector del wrapper | Ancho y máximo | Margen | Padding superior y lateral | Separación tras el hero |
|---|---|---|---|---|---|
| Panel principal | modules/admin/AdminVista.php:11, HTML directo, sin función. #contenido-principal.SgcePageWrap.SgceModuleWrap.container-fluid | min(1360px, calc(100% - 36px)), máximo 1360px, assets/css/sgce-bundle.min.css:1 | 24px auto 34px, bundle base:1 | 24px superior y lateral, utilidades .py-4 y .px-4 de assets/vendor/bootstrap/5.3.3/css/bootstrap.min.css:1 | 24px, .mb-4 de Bootstrap:1 |
| Maestros | Mismo wrapper de AdminVista.php:11, HTML directo | Igual al Panel | Igual al Panel | Igual al Panel | Igual al Panel |
| Avisos | views/admin/avisos/Index.php:9, HTML directo, sin función. .AvisosWrap.SgcePageWrap.SgceModuleWrap | min(100% - 34px,1360px), bundle base:1 | 0 auto, bundle base:1 | 26px arriba y 0 a los lados, bundle base:1 | 22px por html body.AvisosBody .AvisosHero, bundle base:1. El margen superior de .AvisosLayout es 0 según assets/css/sgce-admin-bundle.min.css:1 |
| Ciclos y Periodos | modules/PeriodosAdmin.php:177, HTML directo, sin función. #PanelPeriodos.SgceModuleWrap.SgcePeriodosWrap | min(1360px,calc(100% - 36px)), bundle base:1 | 24px auto 34px, bundle base:1 | 0, valor inicial del navegador | 22px por .SgcePeriodosHero, bundle base:1 |

La regla .AvisosWrap sustituye el margen superior y el padding lateral por sus propios valores. Periodos tiene margen superior, pero carece del padding de .SgcePageWrap y de las utilidades de Bootstrap. Administración suma 24px de margen y 24px de padding. Las reglas del encabezado agregan otra diferencia de 2px. La expresión de Avisos y los valores de la captura deben contrastarse con estilos computados en el navegador.

Bootstrap define .container-fluid con width:100%, padding lateral calc(var(--bs-gutter-x,1.5rem)/2) y márgenes automáticos. La clase .row usa gutter horizontal de 1.5rem y margen lateral negativo de medio gutter, en assets/vendor/bootstrap/5.3.3/css/bootstrap.min.css:1. La fila está dentro del contenido y no fija el ancho del wrapper.

A 992px o menos, assets/css/sgce-responsive-bundle.min.css:1 impone ancho y máximo de 100% y padding lateral de 16px. Ese archivo establece padding de 12px a 576px y 10px a 480px. El bundle base línea 1 cambia margin-top a 16px hasta 992px. En Administración .py-4 mantiene 24px arriba a 768px y la regla responsive posterior establece 10px a 375px. El gutter de .row pasa a 1rem a 992px.

## Otros wrappers, sin cambios

| Página | Wrapper y valores de partida |
|---|---|
| Usuarios | views/admin/usuarios/Index.php:8, .MainWrap.SgceModuleWrap.SgceUsersPage. Ancho min(1360px,calc(100% - 36px)), margen 24px auto 34px y sin padding de .SgcePageWrap, bundle base:1. |
| Configuración | views/admin/configuracion/Index.php:8, .SgcePageWrap.SgceModuleWrap.container-fluid.px-4.py-4. Ancho y margen del bundle base, padding 24px de Bootstrap. |
| Actividad | views/admin/actividad/Index.php:25, mismas clases anteriores más .SgceActivityPage. |
| Conducta | modules/ConductaAdmin.php:109, mismas clases anteriores más .ConductaAdminPage. El bundle admin:1 fija padding lateral de 1rem con !important. |
| Planeaciones | modules/PlaneacionesAdmin.php:299, .SgcePageWrap.SgceModuleWrap.container-fluid.px-4.py-4, misma base y utilidades. |

La comprobación responsive es estática. Tras la unificación, el wrapper tendrá 1244px a 1280px, con 24px laterales internos. A 768px y 375px tendrá ancho del viewport y 16px y 10px de padding lateral. Los grids y tablas interiores conservan sus propias reglas. Su desbordamiento completo requiere revisión visual.


## Alturas y paginación de las tablas administrativas

Diagnóstico estático previo a la homologación. Las alturas de las celdas son referencias CSS, no límites que deban recortar contenido. La cascada y el tamaño de la ventana pueden cambiar el resultado efectivo.

| Módulo | Registros por página y origen | Altura de fila | Alturas de tarjeta y área de tabla antes del cambio |
|---|---|---|---|
| Maestros | 9 por página en cliente, assets/js/admin/AdminClientPagination.js:254. AdminDatos.php:4 define 20, pero la lista completa se carga en modules/admin/AdminDatos.php:76 y se pagina en el navegador. | 56px en #TableMaestros tbody td, assets/css/sgce-bundle.min.css:1. | Tarjeta con height y min-height 76.5vh en assets/css/sgce-bundle.min.css:1, mediante selector específico #maestros. Existen reglas posteriores de 616px en assets/css/sgce-admin-bundle.min.css:6 y height:auto/min-height:0 en assets/css/sgce-release.css:55, cuya especificidad es menor que la regla de 76.5vh. Área de tabla con min-height:396px en bundle admin:6, y reglas de min-height:0 y max-height:none en bundle base:1 y release:59. |
| Grupos | 7 por página en cliente, assets/js/admin/AdminClientPagination.js:255. AdminDatos.php:4 define 20, pero modules/admin/AdminDatos.php:81 carga la lista completa. | 56px en #TableGrupos tbody td, assets/css/sgce-admin-bundle.min.css:1. | Tarjeta con min-height:560px en bundle admin:6 y height:100% en bundle admin:5. El área recibe min-height:452px y max-height:none en línea desde assets/js/admin/AdminTableLayout.js:6 y :34, con !important en escritorio. |
| Materias | 7 por defecto en servidor, configurable entre 7 y 100 por PageSizeMaterias, modules/admin/AdminDatos.php:6 y :17. La paginación cliente omite las tablas server-paged, assets/js/admin/AdminClientPagination.js:10. | 56px en html body .SgceModuleWrap #TableMaterias tbody td, bundle admin:1. | Hay min-height:635px para la tarjeta en bundle admin:5 y una regla más específica con min-height:0, height:auto y max-height:none en bundle admin:1. Área de tabla con min-height:0 y max-height:none en esa misma regla específica. |
| Alumnos | 7 por defecto en servidor, configurable entre 7 y 100 por PageSizeAlumnos, modules/admin/AdminDatos.php:5 y :17. La paginación cliente omite la tabla server-paged. | 56px en #TableAlumnos tbody td, bundle admin:1. | La tarjeta tiene una regla específica de height y min-height 710px en bundle admin:1, además de reglas posteriores de 653px en bundle admin:6 y auto/0 en assets/css/sgce-release.css:444. El área recibe min-height:452px y max-height:none en línea desde assets/js/admin/AdminTableLayout.js:7 y :34 en escritorio. |

Los cuatro módulos contienen reglas históricas adicionales con distintos mínimos y reglas responsive. Cuando la tabla está vacía, assets/css/sgce-design-system.css:1053 y :1442 define mínimos de tarjeta y área. En móvil las filas se adaptan al contenido según assets/css/sgce-responsive-bundle.min.css:8-9,15.

La homologación de escritorio conserva 56px como altura de referencia y usa 800px de altura mínima de tarjeta para permitir nueve filas, cabecera y paginación. La tarjeta crece si el contenido necesita más espacio, y el área de tabla no tiene máximo vertical. Los valores de paginación PHP y JavaScript permanecen iguales. En pantallas de hasta 992px se mantiene el diseño responsive existente.

En escritorio ambas columnas se estiran a la altura de la fila y la tarjeta de importación ocupa el espacio restante. La tarjeta de tabla tiene un mínimo de 800px y puede crecer para mostrar todo su contenido.


## Auditoría de las 18 pantallas — en curso

La referencia es `modules/admin/AdminVista.php:11`: `#contenido-principal.SgcePageWrap.SgceModuleWrap.SgceAdminShell.container-fluid.px-4.py-4`; el shell declarado en `assets/css/sgce-release.css` tiene máximo 1360px, ancho `min(1360px, 100% - 36px)`, margen `24px auto 34px`, padding superior y lateral 24px y separación inferior del encabezado de 24px. A 992px o menos declara ancho 100%, margen superior 16px y padding lateral 16px; a 576px baja a 12px y a 480px a 10px. Los valores son reglas estáticas, no estilos computados: hay bundles y estilos inline de tema por verificar.

| Pantalla | Archivo / wrapper | Estado de auditoría |
|---|---|---|
| Panel principal | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Referencia; encabezado dinámico |
| Maestros | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido |
| Grupos | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido |
| Materias | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido |
| Alumnos | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido |
| Expedientes | `modules/admin/AdminVista.php` y `views/admin/expedientes.php` | Igual por wrapper compartido; desbordamiento pendiente |
| Asignaciones | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido; desbordamiento pendiente |
| Bitácora | `modules/admin/AdminVista.php`, `.SgceAdminShell` | Igual por wrapper compartido; desbordamiento pendiente |
| Avisos | `views/admin/avisos/Index.php`, `.AvisosWrap.SgceAdminShell` | No comprobada: reglas específicas heredadas |
| Ciclos y periodos | `modules/PeriodosAdmin.php`, `#PanelPeriodos.SgceAdminShell` | No comprobada: encabezado `.SgcePeriodosHero` |
| Conducta | `modules/ConductaAdmin.php`, `.ConductaAdminPage.container-fluid` | Diferente: sin clase compartida y con padding heredado |
| Reportes | `reports/ReportesAdmin.php` | No comprobada: wrapper propio y directorio distinto |
| Actividad | `views/admin/actividad/Index.php`, `.SgceActivityPage.SgceAdminShell` | Clase compartida aplicada; cascada y encabezado pendientes de comprobar |
| Planeaciones | `modules/PlaneacionesAdmin.php`, `.SgcePageWrap.container-fluid` | Diferente: falta clase compartida; tablas con desbordamiento por revisar |
| Usuarios | `views/admin/usuarios/Index.php`, `.MainWrap.SgceUsersPage` | Diferente: wrapper y encabezado propios |
| Respaldos | `modules/RestaurarBD.php`, `.container.SgceRestoreWrap` | Diferente: Bootstrap container y encabezado propio |
| Migración | `modules/MigracionAdmin.php`, `.SgcePageWrap.container-fluid` | No comprobada: falta clase compartida |
| Configuración | `views/admin/configuracion/Index.php`, `.SgcePageWrap.container-fluid` | No comprobada: falta clase compartida |

Pendiente: auditar medidas efectivas y reglas del encabezado en cada página; centralizar la aplicación del shell en el layout; resolver anchos, padding, margen y tablas internas; comprobar los cuatro puntos de corte y documentar medición en 1920px. No se han validado medidas calculadas ni ausencia de scroll horizontal. No se modificaron vistas docentes, públicas, cuenta ni instalador. Actividad usa `.SgceActivityTableWrap` con `overflow-x:auto` en `assets/css/modules/actividad-admin.css:32`.


## Shell: Administración, Avisos, Periodos y Conducta

La referencia declarada en `assets/css/sgce-release.css`, bloque `.SgceAdminShell`, tiene `width:min(1360px, calc(100% - 36px))`, máximo 1360px, margen `24px auto 34px`, padding `24px` y separación inferior del hero 24px. El padding compartido usa `!important` porque Bootstrap `.px-4/.py-4` y el bundle de Conducta usan esa prioridad. El hero base en `assets/css/sgce-bundle.min.css:1` usa radio 24px, padding 26px 28px, título `clamp(1.55rem,2vw,2.35rem)` y subtítulo heredado; no establece altura mínima: su altura depende del texto y de los botones. El encabezado de Periodos usa ahora el mismo marcado `.SgceHero` y `.SgceHeroActions`; Avisos necesitó prioridad para contrarrestar su margen `22px !important`. No se cambiaron los bundles.

| Pantalla | Shell a viewport 1920px | Padding superior / lateral | Hero: alto |
|---|---|---|---|
| Administración | 1360px, centrado | 24px / 24px | Automático según contenido |
| Avisos | 1360px, centrado | 24px / 24px | Automático según contenido |
| Periodos | 1360px, centrado | 24px / 24px | Automático según contenido |
| Conducta | 1360px, centrado | 24px / 24px | Automático según contenido |

A 1920px se espera, con box-sizing de Bootstrap y sin otra regla dinámica, shell left 280px y top 24px; encabezado left 304px, top 48px y ancho 1312px. El alto no se puede deducir como cifra única: depende del texto, de los estilos y del ajuste de línea. A 1280px el shell declarado mide 1244px y el hero 1196px; a 992px y 768px shell 100%, padding lateral 16px; a 375px shell 100%, padding 10px. Estas son predicciones de la cascada, no mediciones ejecutadas; la ausencia de desbordamiento y el alto efectivo siguen pendientes de comprobación en cliente. `tools/medir-shell.js` permite comparar viewport, top, left, ancho y alto desde consola; es herramienta de desarrollo, no debe distribuirse en producción.


## Reportes, Usuarios, Respaldos y Migración

Las cuatro vistas usan ahora `.SgceAdminShell` y el encabezado `.SgceHero` de Administración. Reportes y Respaldos conservan sus clases funcionales, pero su máximo heredado se neutraliza en el shell; Migración ya no limita el contenido a 1180px. A viewport de 1920px se prevé shell de 1360px, borde izquierdo 280px y encabezado de 1312px con borde izquierdo 304px y superior 48px. Su altura continúa siendo automática según texto y dispositivo. Son valores previstos por CSS, pendientes de medición visual; `tools/medir-shell.js` permite verificarlos. El diseño de tablas y formularios no se modificó intencionalmente.
