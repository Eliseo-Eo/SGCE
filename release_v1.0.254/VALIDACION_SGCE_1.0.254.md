# Validación de SGCE 1.0.254 antes de producción

**Fecha** 1 de diciembre de 2026 · **Proyecto** `/var/www/html/SGCE`  
**Método** comparación entre los ZIP 1.0.254 de la primera entrega y el código 1.0.254 corregido. PHP 8.5.4, MySQL 8.4.13 local por socket privado, datos ficticios y navegador de prueba. MySQL se ejecutó con red deshabilitada. Los resultados no son estimaciones de producción ni una certificación de MariaDB.

## Paquetes y regresión de actualización

- En las dos ubicaciones, ambos ZIP y el manifiesto inicial eran idénticos y pasaron CRC y SHA-256. El análisis de entradas descartó configuración local, locks, respaldos, adjuntos, ficheros de prueba y otros artefactos de desarrollo. El DDL no incluye filas precargadas. Los únicos candidatos literales de credenciales en la inspección del ZIP limpio correspondieron a un valor de ejemplo y al código del formulario que serializa la contraseña elegida por el operador. Esa búsqueda y la inspección de rutas tienen alcance estático.
- El asistente anterior solo cotejaba los archivos cambiados y bloqueaba por carpeta de respaldo. Ahora coteja los archivos invariantes del manifiesto y toma un bloqueo por sitio, incluso si dos procesos eligen respaldos distintos. Sincroniza los archivos antes de sustituirlos, conserva el estado de la aplicación antes de cambiar código y publica la versión al final. No consume el almacenamiento operativo como fuente del parche.
- En copias desechables se alteró un archivo invariante, se simuló otra ejecución con respaldo distinto y se provocó una interrupción durante la tercera sustitución. Se comprobó el rechazo, la recuperación usando el mismo respaldo y dos reversiones con huellas originales válidas. El bloqueo es de proceso y no sustituye poner HTTP y crons en mantenimiento. Una variante local se debe integrar explícitamente.
- El migrador CLI valida el origen, requisitos InnoDB, índices y llaves únicas de captura antes de actualizar el marcador de versión. No se incorporaron operaciones DDL al parche. La reversión del marcador conserva capturas, configuración y adjuntos. Si se aplicó 1.0.254 previamente, este delta sigue dirigido al origen 1.0.253 del ZIP de referencia. Usar un plan explícito de integración para variantes.

## Correcciones de consistencia y escala

| Área | Qué cambió | Validación |
| --- | --- | --- |
| Asistencia histórica | Al reactivar un ciclo, la captura muestra el dato archivado cuando no existe una fila activa. El estado activo sigue teniendo prioridad. Revalida los límites del ciclo bajo bloqueo y escribe solo los estados que cambian o faltan. | Una fila archivada antes aparecía como ausente del registro y guardarla sin cambios creaba una fila activa. Después se leyó y se preservó su estado sin crear duplicado. Editarla creó un estado vigente y conservó el histórico. |
| Captura | Se conservaron la validación estricta, la huella de contexto, la marca final contra POST truncado y la prevención de doble envío. Se revisó el flujo web y Excel. Calificaciones ya reutilizaba una sola lectura del calendario para todos los periodos en la versión usada como “antes”. | Caso de asistencia sin cambios con 150 alumnos y guardados normales en navegador en el anexo. Los tiempos de SQL del guardado aislado no incluyen PHP web, red ni una escritura de 150 cambios. |
| Archivado de bitácora | Si el archivo existe, evita un `CREATE TABLE IF NOT EXISTS` repetido. Se limita a un lote de 5.000 y usa READ COMMITTED y confirmación de igualdad exacta antes de borrar. | Con usuario de solo lectura/escritura sin permiso DDL, el código previo fallaba con MySQL 1142. El nuevo movió dos filas y la segunda ejecución movió cero. Conservó una colisión que solo difería en mayúsculas y el evento reciente. |
| Exportación XLSX de padrón | Conserva filtros y orden y transforma las filas desde un cursor sin búfer, en lugar de acumular dos colecciones PHP. El recuento y la generación HTTP se hacen en la misma lectura consistente. | Hash de filas lógico idéntico para los tamaños en que ambos terminaron. El ZIP XLSX se verifica con CRC. El servidor devuelve 413 al rebasar el límite físico de Excel. Una hoja de este formato admite hasta 1.048.571 registros de una sola fila en la plantilla del padrón, y menos si hay celdas divididas en filas. |

## Benchmark de asistencia y padrón

| Caso | Antes | Después | Lectura |
| --- | ---:| ---: | --- |
| Guardar 150 asistencias ya registradas, sin cambios, p50 de 60 repeticiones | 3,666 ms | 0,700 ms | Servicio por socket en transacciones de prueba. El p95 fue 4,942 → 1,012 ms. |
| Padrón XLSX, 1.150 filas | 0,053 s · 4 MiB | 0,061 s · 4 MiB | Una corrida CLI por versión. |
| Padrón XLSX, 100.150 filas | 4,000 s · 136,01 MiB | 4,063 s · 4 MiB | Pico de PHP asignado. La mejora medida fue de memoria; el tiempo fue similar. |

## Comandos de preproducción

En el directorio que contiene ambos ZIP y el archivo SHA:

```bash
sha256sum -c SHA256SUMS.txt
unzip -tq SGCE_1.0.254_INSTALACION_LIMPIA.zip
unzip -tq SGCE_1.0.254_ACTUALIZACION_DESDE_1.0.253.zip
python3 --version
php -v
```

Desde el directorio extraído del parche, ejecutar primero contra una copia del sitio y su BD. Las dos rutas son ejemplos que debes sustituir. El respaldo debe quedar en un directorio privado fuera de la web.

```bash
sha256sum -c CHECKSUMS.sha256
python3 aplicar-archivos.py /srv/pruebas/SGCE /srv/privado/respaldo-254 --verificar
python3 aplicar-archivos.py /srv/pruebas/SGCE /srv/privado/respaldo-254
cd /srv/pruebas/SGCE
sha256sum -c CHECKSUMS.sha256
export SGCE_CONFIG_FILE=/srv/privado/sgce-pruebas/database.local.php
php install/actualizar-1.0.254.php --verificar
php install/actualizar-1.0.254.php
php install/actualizar-1.0.254.php
php tools/production-healthcheck.php
```

Para ensayar reversión, mantener PHP y cron en mantenimiento, ejecutar `php install/actualizar-1.0.254.php --revertir` con la conexión de prueba y luego ejecutar `python3 aplicar-archivos.py /srv/pruebas/SGCE /srv/privado/respaldo-254 --revertir` desde el parche extraído. Verificar con el manifiesto restaurado y revisar accesos y conteos.

Para instalar desde cero, entrar al directorio extraído, correr `sha256sum -c CHECKSUMS.sha256`, seguir `docs/INSTALACION.md` en una BD vacía y confirmar que `Instalar.php` devuelve 403 o 404 después de instalar. Ejecutar el diagnóstico desde PHP CLI con la misma configuración de BD del vhost. La contraseña inicial la elige el operador.

**Pendiente en el servidor real.** Verificar origen/schema desplegados, motor y versión reales, límites PHP-FPM, bloqueos del vhost, latencia de almacenamiento, capacidad y cadencia de respaldos, y concurrencia de docentes, importaciones y reportes con ese hardware. Un millón de filas locales no acredita 180 millones ni concurrencia de 5.000 usuarios. Medir también catálogos heterogéneos y búsquedas de texto con datos representativos. El diagnóstico incluye controles de operación que un entorno efímero sin cron y sin historial no puede acreditar.

## SQL, normalización y escalabilidad

### Esquema y compatibilidad

Se instaló `install/SGCE.sql` en el esquema aislado `sgce_aud_sql` de MySQL 8.4.13. `information_schema` confirmó 35 tablas InnoDB con `utf8mb4` y clave primaria, 32 restricciones únicas, 72 claves foráneas compatibles con el tipo y colación de su columna de destino y 8 controles CHECK. Es una verificación del instalador y del modelo declarado. La consistencia de las filas reales se valida al ensayar con una copia 1.0.253.

| Modelo revisado | Tablas cubiertas | Conclusión |
| --- | --- | --- |
| Identidad y plataforma | Usuarios, UsuariosTokensSeguridad, IntentosSeguridad, ConfiguracionSistema, UsuariosActividadDiaria, UsuariosSesionesActividad, MetricasSistema | Se separan identidad, tokens, sesiones y agregados diarios. El calendario se conserva serializado en ConfiguracionSistema por compatibilidad. La captura obtiene las ventanas con una lectura por vista en `modules/Calificar.php:24–29`. |
| Estructura y catálogo | CiclosEscolares, OfertasEducativas, ConfiguracionesAcademicas, ProgramasEducativos, EtapasAcademicas, Grupos, MateriasCatalogo, MateriasGrupo, Asignaciones, AsignacionDocenteHistorial, PeriodosEvaluacion | Catálogo y asignación son entidades separadas. Varios valores de estructura se repiten como predicados cubiertos o para presentación histórica. Las FK individuales comprueban existencia, pero no garantizan que un GrupoId pertenezca al mismo CicloId/OfertaId/ProgramaId/EtapaId duplicados en otra tabla. |
| Alumnos y seguimiento | Alumnos, AlumnoInscripciones, Calificaciones, CumplimientoCalificaciones, Asistencias, AsistenciasArchivo, ConductaRegistros, KardexAlumno, KardexDetalle, MigracionesCiclo | Alumnos separa identidad de la inscripción por ciclo. Alumnos.GrupoId y AlumnoInscripciones.GrupoId deben concordar en el ciclo activo según las reglas de inscripción. Los UNIQUE del pase y de calificaciones impiden duplicados de la clave de negocio. Asistencias.FechaDia generado evita aplicar DATE a cada fila histórica. El kárdex conserva snapshots deliberados, incluyendo los nombres y las calificaciones del ciclo previo. El archivo conserva claves e índice de lectura y permite retención independiente. |
| Operación y auditoría | Avisos, Planeaciones, PlaneacionesVentanas, PlaneacionesVersiones, PlaneacionesProrrogas, BitacoraMovimientos, BitacoraMovimientosArchivo | Se separan ventanas, versiones de archivos y prórrogas. El archivo de bitácora reutiliza la definición de índices por `CREATE TABLE ... LIKE`, que no copia las FK de la bitácora principal. Los folios y actores históricos no deberían forzarse a depender de cuentas activas. |

Hay dos índices BTREE no únicos con exactamente la misma secuencia de columnas que un UNIQUE existente. Son `AlumnoInscripciones.idx_inscripciones_alumno_ciclo` y `KardexAlumno.idx_kardex_alumno_ciclo`. El mayor costo de almacenamiento/escritura es plausible, pero no se aisló en una medición de esos dos conjuntos. Quedaron conservados para mantener compatibilidad y reversión. También hay varios índices con prefijos compartidos que atienden órdenes o proyecciones diferentes. La comparación por prefijo por sí sola no justifica retirarlos. Ninguna de las dos optimizaciones SQL de esta entrega requiere DDL.

Antes de certificar una base existente, comprobar con SELECT sobre su copia que inscripciones y materias de grupo concuerdan con `Grupos` en ciclo, oferta, programa y etapa. Comprobar también que las asignaciones concuerdan con `MateriasGrupo` y que `Calificaciones.PeriodoId` y su asignación comparten ciclo. Estas verificaciones buscan incoherencias que las FK individuales pueden aceptar. Para definir retención, medir crecimiento, tamaño de los índices y tiempo de archivado de `Asistencias`, `BitacoraMovimientos` y `UsuariosSesionesActividad` con el patrón de uso real. En el conjunto sintético de bitácora MySQL estimó 194.8 MB de datos y 683.6 MB de índices para un millón de filas. El texto sintético y sus índices de búsqueda influyen en el tamaño y no sirven para dimensionar directamente la asistencia.

### Cambio verificado en Bitácora

`repositories/BitacoraRepository.php:82–106` cambia los saltos de mil posiciones o más sin búsqueda de texto. La subconsulta pagina únicamente fecha e ID. Después se leen las filas completas y sus usuarios. El orden compuesto por fecha e ID, LIMIT, OFFSET y filtros se conservan. Las páginas normales, cursores y búsquedas en texto usan la misma consulta que antes. No se introdujeron índices nuevos. Se probaron 1.200 registros con la misma marca de tiempo, páginas a ambos lados del umbral, página vacía y cursores de ida y vuelta. La salida coincidió con el repositorio anterior.

| Consulta directa del repositorio, 25 filas | Antes, ms | Después, ms |
| --- | ---: | ---: |
| Primera página | 0.45 | 0.45 |
| OFFSET 85.000 sobre 86.399 coincidencias | 1544.23 | 90.55 |
| OFFSET 850.000 sobre 1.000.000 | 3815.90 | 1580.64 |
| Acción filtrada, OFFSET 170.000, tabla de 1.000.000 | 1691.97 | 217.47 |
| Usuario filtrado, OFFSET 8.000, tabla de 1.000.000 | 91.34 | 13.80 |
| Acción más usuario, OFFSET 1.000 | 40.81 | 34.08 |
| Texto, primera página, tabla de 1.000.000 | 2099.00 | 2102.24 |
| Cursor siguiente, tabla de 1.000.000 | 0.86 | 0.87 |
| Cursor anterior, tabla de 1.000.000 | 0.97 | 0.96 |

Misma base y misma conexión PDO con preparaciones nativas. Mediana de siete muestras alternadas por variante, tras un calentamiento por variante. Las filas completas de todos los escenarios produjeron el mismo SHA-256 de la serialización y los planes se obtuvieron con `EXPLAIN ANALYZE`. Instancia local con buffer pool de 128 MiB y pruebas aisladas en otros esquemas del mismo motor. Los tiempos son de la consulta del listado. No incluyen el PHP de la página, el conteo exacto previo ni la latencia HTTP.

En el salto de 850.000, el plan original examinó un millón de filas, ordenó y realizó 850.025 búsquedas de usuarios. El nuevo plan mantiene el trabajo de OFFSET y reduce las búsquedas de usuarios a 25. Para el filtro por acción, ejecuta un rango cubierto inverso en `idx_bitacora_accion_fecha` y evita ordenar toda la tabla. El costo de OFFSET aún aumenta con la profundidad. La navegación secuencial conserva el cursor por fecha e ID. La búsqueda de texto mediante FULLTEXT combinado con OR al nombre del usuario sigue costando alrededor de 2.1 s en el caso probado. Mejorarla requiere comparar un conjunto de IDs por rama y conservar el orden, las coincidencias duplicadas y el conteo exacto en escenarios donde el término aparece en muchas filas.

### Cambio verificado en Actividad

En `services/admin/ActividadAdminService.php:24–28,63–66`, las subconsultas de último inicio de sesión de bitácora activa y archivada toman el primer resultado de un recorrido inverso por usuario y fecha. La fecha máxima, el valor nulo para quien nunca inició sesión y el cruce con sesiones y archivo se conservan. Se comprobó paridad explícita para usuario sin accesos, usuario con solo un evento archivado, uno con solo acceso activo y empate entre las dos fuentes.

| Consulta con 1.000.000 de eventos y 100 docentes | Antes, ms | Después, ms |
| --- | ---: | ---: |
| Componente de último inicio, 100 docentes | 10755.07 | 20.60 |
| Servicio completo `SgceActividadAdminDatos`, primera página | 17113.11 | 36.56 |

El componente es la mediana de siete pares y el servicio completo la de cinco pares tras calentamiento. Se alternó el orden anterior/nuevo y la salida del servicio fue idéntica, incluidos totales y filas. No se midió el render HTTP en esta cifra. En `EXPLAIN ANALYZE`, la variante anterior visitó 10.000 filas de bitácora por docente y el recorrido inverso en `idx_bitacora_usuario_fecha` visitó 4.96 de promedio. La distribución sintética tenía inicios relativamente recientes para cada docente, algo que puede reducir el beneficio si los accesos son muy esporádicos. La prueba del servicio pobló bitácora y usuarios. No equivale a un volumen similar en asistencias, planeaciones o calificaciones.

### Otras consultas críticas revisadas

- Historial de asistencia aplica el filtro dentro de cada rama activa/archivada y usa índices por ciclo, alumno y fecha. El cursor mantiene la asignación e ID como desempate, pero un salto arbitrario por OFFSET aumenta el número de candidatos leído de ambas ramas.
- Captura de calificaciones lee la configuración del calendario una sola vez al renderizar y conserva una validación bajo bloqueo al escribir. Asistencia y calificaciones guardan por lotes en transacción. Los índices de unicidad corresponden a la semántica de una captura.
- Exportación de bitácora genera filas por lotes de 500 y mantiene una instantánea coherente. Una exportación grande prolonga esa lectura y puede mantener versiones antiguas durante escrituras simultáneas. En esta instancia no se estimó el número de versiones de InnoDB retenidas por una exportación concurrente.
- En Actividad, los agregados de asistencias, sesiones, planeaciones y calificaciones aún pueden materializar y ordenar conjuntos intermedios. En el inicio administrativo el indicador de riesgo agrega faltas/retardos y notas del ciclo, incluso si el resultado final solo muestra diez alumnos. Probar años y escuelas con distribuciones de carga diferentes antes de poner nuevos índices o resúmenes persistentes.

## Navegador, vistas y reportes

Probé el ZIP limpio 1.0.254 anterior y una copia con el nuevo `assets/js/admin/AdminSearchableSelects.js`. Usé Chrome 158 con Playwright, servidor PHP 8.5 en 127.0.0.1 y MySQL 8.4 por socket aislado. La base era sintética, de 150 alumnos, un grupo y datos de notas, asistencia y bitácora. Este ensayo mide navegación local del navegador y backend. Los recursos se sirvieron sin compresión de Apache y con caché del navegador desactivada para las muestras comparativas de administración. No representa el acceso por Internet.

### Cuello de botella de la captura docente

Cada selector buscable creaba todos sus botones de opciones y registraba sus propios eventos en documento y ventana. En un pase de lista de 150 alumnos se multiplicaba el trabajo durante la carga y cada interacción. El navegador agotó 15 s al abrir asistencia en 320, 375, 768 y 1920 px aunque PHP entregó el documento HTTP 200. En 1366 px, el navegador terminó la carga en 14.457 ms con un TTFB de 14,7 ms. El cambio materializa opciones solo al desplegar un selector y delega los eventos globales al único panel activo, con reposicionamiento agrupado por cuadro de renderizado. El selector conserva etiquetas, navegación de teclado, cambios programáticos, buscadores remotos y comportamiento dentro de modales. No cambia PHP, los valores de formulario ni la base.

| Ancho | Asistencia antes, carga | Asistencia después, carga | Después, TTFB |
| ---: | ---: | ---: | ---: |
| 320 | >15.000 ms | 558 ms | 20 ms |
| 375 | >15.000 ms | 460 ms | 14 ms |
| 768 | >15.000 ms | 839 ms | 22 ms |
| 1366 | 14.457 ms | 817 ms | 20 ms |
| 1920 | >15.000 ms | 886 ms | 21 ms |

Estas cifras por ancho corresponden a un recorrido por resolución. La comparación de administración usa la mediana de cinco navegaciones por vista, a 1366 px. TTFB mide desde la navegación hasta el primer byte. La carga incluye el evento `load` y los recursos relacionados. Las pruebas se ejecutaron en la misma máquina mientras corrían otros ensayos aislados.

| Vista | TTFB antes | TTFB después | Carga antes | Carga después |
| --- | ---: | ---: | ---: | ---: |
| Inicio | 27 ms | 31 ms | 124 ms | 143 ms |
| Alumnos | 22 ms | 27 ms | 303 ms | 225 ms |
| Grupos | 16 ms | 26 ms | 202 ms | 183 ms |
| Bitácora | 16 ms | 20 ms | 159 ms | 179 ms |
| Centro de reportes | 12 ms | 17 ms | 629 ms | 199 ms |
| Actividad | 27 ms | 30 ms | 184 ms | 162 ms |

Las mediciones de pantalla de inicio y bitácora no muestran una mejora en esta muestra. El cambio actúa principalmente sobre el navegador. Alumnos cargó 34 recursos y 1,82 MB sin compresión frente a 27 recursos y 1,75 MB en Centro de reportes. Las hojas CSS sumaron aproximadamente 1,40 MB y 1,38 MB respectivamente antes de comprimir. Falta medir caché tibia, compresión, tiempo de pintura y red en el servidor de producción.

### Cobertura de resolución y flujos

El candidato completó 130 de 130 navegaciones con documento dentro del ancho y sin excepciones JavaScript en Chrome. Dimensiones ensayadas 320 × 640, 375 × 812, 768 × 1024, 1366 × 768 y 1920 × 1080. Las 26 rutas fueron entrada, consulta familiar, Inicio, Grupos, Alumnos, Maestros, Materias, Asignaciones, Expedientes, Bitácora, Historial, Centro de reportes, Actividad, Usuarios, Cuenta, Avisos, Restauración, Periodos, Planeaciones de administración, Conducta, Migración, Configuración, Portal docente, Calificar, Asistencia y Planeaciones del docente. El ancho se verificó con `documentElement.clientWidth` y `scrollWidth`. La prueba confirma que la página no se desplaza horizontalmente entera. No certifica contraste, lectores de pantalla ni el contenido de todos los menús desplegados. Hay tablas anchas con desplazamiento interno previsto. La variante inicial del recorrido usó un parámetro de Historial incorrecto y no se contabiliza ese 400 como fallo del producto.

A 375 y 1366 px se completaron en navegador la edición de nota y estado de asistencia, el aviso de cambios pendientes y la persistencia tras guardar. No hubo que bajar el grupo de 150 para que cargara la pantalla editada.

### Exportaciones funcionales

Con administrador autenticado se descargaron el padrón de alumnos en PDF y Excel, Actividad en Excel, respaldo SQL estructural y respaldo de solo datos. Las cinco rutas respondieron HTTP 200 como adjuntos. El PDF del padrón contiene las 150 matrículas, tiene 7 páginas en Carta horizontal y fue legible mediante Poppler. El XLSX del padrón pasó su CRC y contiene las 150 matrículas y 155 nodos de fila, incluidos encabezados. Actividad generó un XLSX válido con datos de la cuenta ficticia. La siguiente tabla registra una descarga por fase. Las operaciones previas agregaron entradas de actividad y el SQL llevaba cantidades diferentes, así que estos valores no demuestran una aceleración del backend. Las pruebas de volumen y los cambios de exportación PHP/SQL se documentan aparte.

| Descarga HTTP | Antes | Después |
| --- | ---: | ---: |
| Alumnos PDF, 150 | 58 ms | 74 ms |
| Alumnos XLSX, 150 | 22 ms | 28 ms |
| Actividad XLSX | 23 ms | 34 ms |
| Respaldo SQL estructural | 79 ms | 81 ms |
| Respaldo SQL solo datos | 87 ms | 107 ms |

### Interacción de selectores, descargas e importación

La prueba adicional a 375 px completó cinco aperturas de Asistencia con mediana de 1.025 ms y extremos de 853 y 1.214 ms. El candidato creó cero opciones desplegables antes de abrir un selector y registró un manejador global de desplazamiento. La versión anterior excedió el límite de 6,5 s en los tres primeros intentos. Los otros dos intentos se interrumpieron al reiniciar la navegación tras un timeout, así que no aportan una duración exacta. Abrir un segundo selector cerró el anterior y se verificó el cierre por Escape y clic fuera.

Desde la interfaz de Restauración se descargó el SQL mediante la ventana de progreso. El botón medía 44 px, tenía radio de 8 px, recibió el foco, carecía de sombra y cerró por Escape. Desde Alumnos se confirmó una importación CSV de dos matrículas ficticias con su modal. El POST respondió HTTP 200, devolvió a Alumnos y los dos registros quedaron en estado `INSCRITO`. Playwright no pudo releer el cuerpo JSON tras la redirección automática. No se observó un porcentaje intermedio estable con estas operaciones pequeñas, por lo que la cifra de progreso en red lenta queda pendiente.

## Importación y exportación a volumen

Pruebas contra MySQL 8.4 y PHP 8.5 locales con un esquema aislado. Se usó el ZIP anterior como control, el mismo código HTTP autenticado y archivos de alumnos sintéticos. Los tiempos de cada serie de importación son observaciones individuales. Coincidieron con otras pruebas en el equipo. `Com_stmt_execute` cuenta ejecuciones de sentencias del servidor en la sesión HTTP, incluyendo autenticación y actividad.

- **Importación CSV de alumnos**. Se valida la estructura inicial y se itera por filas sin retener todo el archivo. Se memorizan búsquedas de estructuras de grupo y programa, se toman bloqueos de lectura sobre grupos que se usan y se acumulan hasta 250 inscripciones para cada sentencia. La matrícula inicial se consulta una vez por secuencia y se obtiene de nuevo si la restricción única detecta un conflicto. Se conserva una sola transacción y se devuelve el resumen habitual.
- **Respaldo SQL de solo datos**. Antes PDO almacenaba una tabla completa de resultados en memoria. Ahora las filas se leen por flujo dentro de una instantánea consistente. El progreso indica tablas recorridas, evitando releer las tablas grandes para contarlas. Se conservan los lotes de salida, la firma y el contrato SQL de fusión. Se libera la sesión PHP para que otras peticiones autenticadas no queden esperando el cierre de la descarga.
- **Límite existente de importación**. El endpoint valida un máximo de 10 MiB. El CSV sintético de un millón ocupó 34.000.033 bytes. Una carga de ese tamaño necesita lotes operativos, un importador de administración asíncrono o un cambio de límite acompañado de pruebas de retención de bloqueos. También queda por certificar un flujo XLSX realmente masivo. La mejora actual de memoria de entrada se aplica al CSV.

| Operación | Volumen | Antes | Después |
| --- | ---: | ---: | ---: |
| Importación HTTP, matrícula activa | 1.000 | 2,020 s · 12.019 ejecuciones | 1,157 s · 4.028 ejecuciones |
| Importación HTTP, matrícula activa | 10.000 | 20,640 s · 120.019 ejecuciones | 12,254 s · 40.064 ejecuciones |
| Importación, tiempo registrado por PHP | 100.000 | 309,505 s · 1.200.019 ejecuciones. El cliente agotó 310 s. | 67,463 s PHP · 68,473 s HTTP · 400.424 ejecuciones |
| Exportación SQL en flujo | 1.000.000 | 3,152 s · 57,3 MiB PHP | 2,394 s · 16,0 MiB PHP |


La mediana del respaldo corresponde a tres pares HTTP alternados desde la misma base. Las sentencias de asistencia histórica resultaron idénticas. Se restauró el respaldo con exactamente un millón de filas, rango de identificadores 1–1.000.000 y suma de IDs 500.000.500.000. La importación de 100.000 confirmó el mismo número de alumnos, matrículas e inscripciones. El pico asignado a PHP bajó de 40 a 13 MiB. La subida de un millón de alumnos se rechazó en 1,075 s y dejó cero filas nuevas, por el límite de 10 MiB.

## Validación final de los ZIP regenerados

Los archivos y `SHA256SUMS.txt` coinciden byte a byte entre el directorio de entrega del proyecto y la carpeta de salidas. Los ZIP anteriores y su manifiesto quedaron en `release_v1.0.254.pre-auditoria-carga.bak/`. Se verificaron de nuevo CRC, huellas, lista de exclusiones y sintaxis del código activo. El instalador contiene 432 entradas. El delta contiene 68 entradas y 70 altas, actualizaciones o retiros de rutas en su plan.

- **Instalación limpia reextraída.** El diagnóstico completó 29 comprobaciones sin errores. Formulario y CSS servidos, rechazo de base ocupada y de envío sin token, creación de 35 tablas en un esquema vacío, versión 1.0.254, cero alumnos y un administrador. Segundo acceso al instalador con 403 y primer acceso al panel con 200.
- **Parche reextraído.** Verificación de código base y estructura, aplicación, segunda ejecución idempotente, dos reversiones del marcador, reversión de archivos, hashes correctos y conservación de un marcador y un adjunto de prueba. Se ejecutó desde una copia de la referencia, por socket privado.
- **Descargas del ZIP final.** El padrón PDF y XLSX de alumno sintético devolvió HTTP 200 y conservó su matrícula. El respaldo de solo datos fue un adjunto SQL completo. Los casos de navegador en el capítulo correspondiente comparan el mismo ZIP anterior con el cambio focalizado de JavaScript para aislar su efecto.
- **Prueba XLSX de un millón.** La variante previa agotó memoria antes de generar el archivo. La variante en flujo exportó 1.000.150 alumnos en **51,949 s** con **4 MiB de pico de memoria asignada a PHP**. El XLSX pesó 22.734.774 bytes, pasó CRC y se contaron 1.000.155 filas XML, incluidos cinco encabezados. El consumo del proceso MySQL, compresión HTTP, descarga al navegador e impacto en otras sesiones quedan fuera de esa medida CLI.

- **Importación XLSX complementaria.** El formato plano con encabezados de importación insertó una fila e inscripción y descartó un duplicado. Un libro de prueba con una línea de título anterior al encabezado rebotó en la validación preexistente. Se debe usar la plantilla de importación y verificar los libros concretos de la escuela. Esta comprobación no acredita importación XLSX masiva.
