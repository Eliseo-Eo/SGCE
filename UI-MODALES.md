# Inventario y avance de unificación de modales

Actualizado: 2026-11-29. Alcance del barrido: `views/`, `modules/`, `includes/`, `assets/js/`, `public/`, `reports/` e `Instalar.php`; se excluyeron archivos minificados, respaldos, dependencias y configuración local. Se buscó HTML modal, selectores de Bootstrap, constructores JavaScript y confirmaciones nativas. Los identificadores con PHP son por registro. La clasificación indica la función, no prueba visual. `[~]` = adaptada parcialmente o pendiente de comprobación; `[ ]` = pendiente; `[x]` = migración verificada (ninguna verificada en navegador).

## Componentes y construcción

- [~] **B — confirmación global**: `assets/js/shared/confirm-modal.js`, `#SgceConfirmModalGlobal`, constructor JS; tamaño heredado 600 × 600 en algunas páginas, ahora componente `SgceModal--small` (640 px). Título, contexto, icono y acción se toman de `data-sgce-confirm-*`; botones Cancelar/Confirmar y cierre. Añadidos foco en Cancelar y retorno al disparador, sin cambiar el envío. El dato del registro se muestra solo cuando se proporciona; quedan usos sin nombre específico por revisar. Bootstrap conserva su trampa de foco; el caso anidado y el fallback necesitan pruebas. Sin Bootstrap JS, el mismo componente abre con fondo propio, trampa de Tab, Escape y retorno de foco; probado con simulación de eventos, falta prueba visual.
- [~] **A — constructor de edición**: `assets/js/admin/AdminEditModals.js`, decora `.MaestroEdicion` y vuelve a ejecutarse tras filtros parciales mediante `assets/js/admin/AdminServerFilters.js`. Comparte cabecera, pie, medidas y foco; no se eliminan clases anteriores porque scripts y estilos aún pueden depender de ellas. Las reglas originales en `sgce-bundle.min.css`, `sgce-admin-bundle.min.css`, `sgce-design-system.css` y `sgce-release.css` se conservan. Falta validar distribución de campos, tamaños efectivos y cierre/retorno de foco en todas las variantes.
- [~] **B — alternativa sin Bootstrap**: `assets/js/shared/confirm-modal.js` muestra el mismo componente y conserva la acción del disparador; Escape, foco, limpieza y envío se comprobaron con simulación. Falta prueba visual.

## Modales PHP

| Progreso | Tipo y archivo / id | Tamaño previo; título; botones; acción y reversibilidad |
|---|---|---|
| [~] | A `views/admin/maestros.php` `EM{Id}` | 600 × 600 heredado; Editar docente; Cancelar/Actualizar docente; `EditMaestro` actualiza el registro. No es borrado. |
| [~] | A `views/admin/grupos.php` `EG{Id}` | 600 × 600 heredado; Editar grupo; Cancelar/Actualizar grupo; guarda cambios del grupo. No es borrado. |
| [~] | A `views/admin/materias.php` y `views/admin/partials/materias_modals.php` `EMat{Id}` | 600 × 600 heredado; Editar materia; Cancelar/Actualizar materia; actualiza la materia del grupo. Inicial y respuesta parcial. |
| [~] | A `views/admin/alumnos.php` y `views/admin/partials/alumnos_modals.php` `EAl{Id}` | 600 × 600 heredado; Editar alumno; Cancelar/Guardar cambios; actualiza el registro. Inicial y respuesta parcial. |
| [~] | A `views/admin/asignaciones.php` y `views/admin/partials/asignaciones_modals.php` `EAsg{Id}` | Mediana heredada; Editar asignación; Cancelar/Guardar; actualiza asignación y puede registrar relevo con motivo. Inicial y respuesta parcial; probar datos académicos y relieves existentes. |
| [~] | A `views/admin/avisos/Index.php` `ModalEditarAviso{Id}` | 600 × 600 heredado; Editar aviso; Cancelar/Guardar; actualiza aviso. |
| [~] | B `views/admin/avisos/Index.php` `ModalEliminarAviso{Id}` | 600 × 600 heredado; Eliminar aviso; Cancelar/Sí, eliminar; `AvisosAdminService.php` ejecuta `DELETE FROM Avisos`, sin restauración verificada. |
| [~] | C `modules/ConductaAdmin.php` `ConductaRevisionModal` | `modal-lg`; Revisar reporte de conducta; Cancelar/Guardar revisión; `ActualizarRevision` guarda seguimiento y visibilidad. |
| [~] | C `views/asistencia/partials/Formulario.php` `ModalConductaPaseLista` | `modal-lg`, pantalla completa móvil; Reporte de conducta; Quitar reporte/Cancelar/Guardar en lista; `assets/js/Asistencia.js` modifica la captura antes de guardar el pase, no equivale por sí sola al envío final. Verificar su eliminación y la trampa de foco. |
| [~] | A `modules/PlaneacionesAdmin.php` `PlaneacionesCalendarioModal` | Bootstrap normal; Planeación N; Quitar calendario/Cancelar/Guardar fechas; guarda o quita las fechas. Quitar conserva archivos/historial y una prórroga vigente; usa confirmación anidada. |
| [~] | C `modules/PlaneacionesAdmin.php` `ModalRevision{Id}` | `modal-lg`; Analizar planeación; Cancelar/Guardar revisión; `RevisarPlaneacion` actualiza estado, nota y posible prórroga. Las etiquetas y controles comparten rejilla alineada; falta comprobación visual. |
| [~] | D `modules/PlaneacionesAdmin.php` `ModalHistorialAdmin{Id}` | Antes `modal-xl`; ahora 760 px con desplazamiento interno; Historial de entregas; Cerrar/descarga por versión. Solo lectura. Consulta ordena `VersionArchivo DESC`; primera nota abierta, estado vacío, aprobación con borde verde. Falta prueba visual con 1 y 5 versiones. |
| [~] | D `modules/Planeaciones.php` `HistorialPlaneacion{Id}` | `modal-lg`; Historial de versiones; Cerrar/descargar; solo lectura. Ahora muestra tarjetas con estados, observaciones y desplazamiento interno; falta comprobar visualmente y con múltiples versiones. |

Usuarios y Configuración no mostraron un constructor modal propio en el barrido literal; Usuarios usa formularios en la tabla y la confirmación global. Respaldos y Migración también usan confirmación global. `Instalar.php` no mostró modal Bootstrap; revisar manualmente las alertas de `assets/js/Instalar.js` si se amplía el alcance.

## Disparadores de la confirmación global y acciones verificadas

- [~] Maestros: `views/admin/maestros.php` desactiva cuenta (`Usuarios.Activo=0`) si no hay asignaciones activas; invalida sesión y tokens. No borra el docente. Reactivación posterior no verificada aquí.
- [~] Grupos: `views/admin/grupos.php` desactiva (`Grupos.Activo=0`), impide hacerlo con uso académico. Texto corregido a Desactivar. Historial conservado; reactivación no verificada.
- [~] Materias: `views/admin/materias.php` y `views/admin/partials/materias_tbody.php` desactivan `MateriasGrupo` si no hay asignación ni historial. Botón corregido a Desactivar. Reactivación no verificada.
- [~] Alumnos: `views/admin/alumnos.php` y `views/admin/partials/alumnos_tbody.php` marcan `AlumnoInscripciones.Estado=BAJA` en ciclo activo, conservando historial. Botón corregido a Dar de baja; se quitó una afirmación de irreversibilidad sin respaldo. Reincorporación no verificada.
- [~] Asignaciones: `views/admin/asignaciones.php` y `views/admin/partials/asignaciones_tbody.php` desactivan `Asignaciones` si no hay calificaciones ni asistencias y cierran historial de docente; no borran los datos. Reversión no verificada.
- [~] Conducta: `modules/ConductaAdmin.php` acción `CancelarReporte` actualiza estado a CANCELADO y visibilidad a 0; el registro permanece. Confirmación usa VOLVER y SÍ, CANCELAR REPORTE. Reactivación del reporte no verificada.
- [~] Usuarios: `views/admin/usuarios/Index.php` `ReiniciarAcceso` invalida seguridad y genera contraseña temporal; `DesactivarUsuario` conserva usuario y registros; el servicio contempla reactivación. Confirmación incluye nombre del usuario.
- [~] Cerrar sesión: `modules/admin/AdminVista.php`, `modules/Maestro.php`, `modules/Planeaciones.php`, enlace `Logout.php`; termina la sesión, se puede iniciar otra vez.
- [~] Importaciones: formularios de Maestros, Grupos, Materias, Alumnos y vista previa de Asignaciones; llaman `Importar.php`. Efecto depende del archivo; no asumir reversibilidad sin revisar cada importador.
- [~] Respaldos: `modules/RestaurarBD.php` importación/restauración SQL y borrado de datos escolares; acciones potencialmente destructivas. Reversibilidad depende del respaldo y modo, no verificada.
- [~] Migración: `modules/MigracionAdmin.php` migración individual o masiva, con respaldo informado por la pantalla; no se ha comprobado la restauración completa.
- [~] Calendario de Planeaciones: botón `EliminarCalendarioPlaneacion` elimina la ventana; archivos y prórrogas se conservan según el texto del formulario. Reprogramar es posible; comprobar confirmación anidada.

## Siguientes pasos y restricciones

1. Comprobar las modales adaptadas y el filtrado parcial en F5; depurar interacción teclado, foco y clases CSS heredadas antes de marcar `[x]`.
2. Comprobar visualmente Avisos, Conducta, Asistencia y las modales de Planeaciones en escritorio y móvil, incluida la alineación de `Resultado de la revisión` y `Archivo cargado`.
3. Revisar si existen otras modales construidas indirectamente, las confirmaciones de configuración/instalador y la semántica de cada handler. El barrido literal no garantiza exhaustividad.
4. Sustituir progresivamente las clases de caja/cabecera/pie solo cuando se haya confirmado que no las usan JS, CSS ni el comportamiento AJAX. No borrar las reglas heredadas durante esta tarea.
5. No editar `.min.css`, no leer `config/database.local.php`, conservar datos, ids y acciones; respaldos de esta continuación en `~/respaldos/sgce-modales-continuacion-20261129/` y anteriores en `~/respaldos/sgce-modales-20261129/`. Los `.bak` preexistentes dentro del proyecto no se han eliminado ni modificado.
