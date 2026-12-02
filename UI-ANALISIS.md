# Análisis de la capa visual (UI) — SGCE

> Alcance analizado: `assets/css/**`, `includes/SGCE_Layout.php`, `includes/SGCE_UI.php`, `includes/SGCE_Componentes.php`, `includes/SGCE_Reportes.php`, `modules/**`, `views/**`, `public/**`, `Instalar.php` y `assets/js/**` (solo referencias a estilos/modales). Se excluyeron `vendor`, `node_modules`, `storage`, `repositories`, `reports`, `respaldos` y `logs`.

---

## 1. Hojas CSS existentes y cuál funciona hoy como hoja compartida

En `assets/css/` existen **15 archivos CSS físicos** (858,843 bytes en total). Adicionalmente, `SgceLayoutCssConsolidationMap()` en `includes/SGCE_Layout.php` mantiene **53 rutas CSS legacy/virtuales** que ya no existen en disco y se redirigen automáticamente a los *bundles* actuales.

### Inventario físico en `assets/css/`

| Archivo | Líneas | Tamaño | Rol / alcance |
| --- | ---: | ---: | --- |
| `assets/css/sgce-bundle.min.css` | 2 | 281,367 B | Base global histórica (layout, tablas, botones, alertas, modales). Cargada siempre. |
| `assets/css/sgce-responsive-bundle.min.css` | 16 | 49,811 B | Reglas responsivas globales. Cargada siempre. |
| `assets/css/sgce-design-system.css` | 1,723 | 89,722 B | Sistema semántico (`SgceSemanticBtn`, `SgceBtnSave/Utility/Cancel/Danger/Edit`, `SgceHero`) y consolidación v227–v229. Cargada siempre. |
| **`assets/css/sgce-release.css`** | **1,206** | **56,885 B** | **Capa final compartida actual**: cargada al último en todo `<head>`. Contiene el estándar plano de **Avisos**, **Maestros**, **Periodos**, `.SgceAccionesFila` / `.SgceAccionFila` y overrides de producción. |
| `assets/css/sgce-admin-bundle.min.css` | 15 | 258,326 B | Bundle consolidado de módulos administrativos (incluye estilos metálicos heredados). |
| `assets/css/sgce-reporting-ui.css` | 507 | 21,602 B | Menú unificado de exportación (`SgceReportExportMenu`, `SgceReportExportTrigger`). |
| `assets/css/sgce-docente-bundle.min.css` | 5 | 59,516 B | Bundle de vistas docentes (Asistencia, Calificar, Planeaciones docente). |
| `assets/css/sgce-public-bundle.min.css` | 1 | 10,560 B | Bundle de login y consulta pública. |
| `assets/css/sgce-installer.min.css` | 1 | 4,078 B | Exclusivo de `Instalar.php`. |
| `assets/css/sgce-report-print.css` | 158 | 5,111 B | Exclusivo de impresión en `includes/SGCE_Reportes.php`. |
| `assets/css/calendario-academico.css` | 8 | 4,415 B | Tarjetas de calendario de entregas/evaluación (`PeriodosAdmin.php`, `CalificarGrupo.php`). |
| `assets/css/cuenta-seguridad.css` | 6 | 3,663 B | Flujos de cuenta, login y usuarios (`SgceAccount*`). |
| `assets/css/periodos-acciones.css` | 33 | 1,322 B | Botones y badges planos de `PeriodosAdmin.php` (`.PeriodoAccion`). |
| `assets/css/modules/actividad-admin.css` | 53 | 7,526 B | Estilos propios de `views/admin/actividad/Index.php`. |
| `assets/css/modules/cron-status.css` | 10 | 4,939 B | Panel de estado de cron en `views/admin/configuracion/Index.php`. |

### ¿Cuál funciona hoy como hoja compartida?

En realidad conviven **cuatro capas compartidas** inyectadas en cada página por `SgceLayoutHeadBase()` (`includes/SGCE_Layout.php`):
1. `sgce-bundle.min.css` (base histórica).
2. `sgce-responsive-bundle.min.css` (responsive global).
3. `sgce-design-system.css` (tokens y botones semánticos).
4. **`sgce-release.css`** (última en cascada): es la hoja que hoy gobierna el diseño de referencia de **Avisos** y **Maestros**, los botones planos de fila (`.SgceAccionesFila .SgceAccionFila`) y el botón `.SgceBtnVolverInicio` claro.

---

## 2. Cómo se cargan los estilos (qué archivo los incluye en cada módulo)

El cargador central es **`includes/SGCE_Layout.php`**:
- `SgceLayoutHeadBase($Titulo, $Pdo, $CssExtra)` incluye siempre: Bootstrap 5.3.3, FontAwesome 6.5.2, Poppins 5.0.8, `sgce-bundle.min.css`, el bloque `<style id="SgceTemaInstitucional">` de `SgceEstilosTema($Pdo)` (`includes/SGCE_UI.php`), los archivos `$CssExtra` normalizados vía `SgceLayoutCssConsolidationMap()`, `sgce-responsive-bundle.min.css`, `sgce-design-system.css` y `sgce-release.css`.
- `SgceLayoutAdminCss($Pdo)` llama a `SgceLayoutHeadBase()` pasando `SgceLayoutAdminCssList()` (`sgce-admin-bundle.min.css` + `sgce-reporting-ui.css`).

| Módulo / Vista | Archivo que incluye el `<head>` | Función y CSS extra solicitados | CSS efectivos tras `SgceLayoutCssConsolidationMap()` |
| --- | --- | --- | --- |
| `Admin.php` (`inicio`, `maestros`, `grupos`, `materias`, `alumnos`, `expedientes`, `asignaciones`, `bitacora`) | `modules/admin/AdminVista.php` | `SgceLayoutAdminCss($Pdo)` | Base + `sgce-admin-bundle.min.css` + `sgce-reporting-ui.css` + Resp. + DS + Release |
| **Avisos** (`AvisosAdmin.php`) | `views/admin/avisos/Index.php` | `SgceLayoutHeadBase(..., ['assets/css/sgce-admin-bundle.min.css'])` | Base + `sgce-admin-bundle.min.css` + Resp. + DS + Release *(sin `sgce-reporting-ui.css`)* |
| **Actividad** (`ActividadAdmin.php`) | `views/admin/actividad/Index.php` | `SgceLayoutHeadBase(..., array_merge(SgceLayoutAdminCssList(), ['assets/css/modules/actividad-admin.css']))` | Base + Admin + Reporting + `actividad-admin.css` + Resp. + DS + Release |
| **Usuarios** (`UsuariosAdmin.php`) | `views/admin/usuarios/Index.php` | `SgceLayoutHeadBase(..., ['usuarios-botones-metalicos.css', 'components/pagination.css', 'components/filter-bars.css', 'modules/config-users-layout.css', 'components/admin-table-layout.css', 'cuenta-seguridad.css', 'sgce-reporting-ui.css'])` | Los 5 primeros se consolidan en `sgce-admin-bundle.min.css` + `cuenta-seguridad.css` + `sgce-reporting-ui.css` + Base/Resp./DS/Release |
| **Configuración** (`ConfiguracionAdmin.php`) | `views/admin/configuracion/Index.php` | `SgceLayoutHeadBase(..., ['configuracion-botones-metalicos.css', 'modules/cron-status.css'])` | `sgce-admin-bundle.min.css` + `modules/cron-status.css` + Base/Resp./DS/Release |
| **Periodos** (`PeriodosAdmin.php`) | `modules/PeriodosAdmin.php` | `SgceLayoutHeadBase(..., ['periodos-verde-metalico.css', 'admin-paginacion-busqueda.css', 'calendario-academico.css', 'periodos-acciones.css'])` | `sgce-admin-bundle.min.css` + `calendario-academico.css` + `periodos-acciones.css` + Base/Resp./DS/Release |
| **Conducta** (`ConductaAdmin.php`) | `modules/ConductaAdmin.php` | `SgceLayoutHeadBase(..., ['conducta-disciplina.css', 'admin-paginacion-busqueda.css'])` | `sgce-admin-bundle.min.css` + Base/Resp./DS/Release |
| **Planeaciones Admin** (`PlaneacionesAdmin.php`) | `modules/PlaneacionesAdmin.php` | `SgceLayoutHeadBase(..., ['planeaciones-botones-metalicos.css', 'modules/planeaciones-admin-review-modal.css', 'admin-paginacion-busqueda.css'])` | `sgce-admin-bundle.min.css` + Base/Resp./DS/Release |
| **Migración** (`MigracionAdmin.php`) | `modules/MigracionAdmin.php` | `SgceLayoutHeadBase(..., ['configuracion-botones-metalicos.css', 'migracion-botones-metalicos.css'])` | `sgce-admin-bundle.min.css` + Base/Resp./DS/Release |
| **Respaldos** (`RestaurarBD.php`) | `modules/RestaurarBD.php` | `SgceLayoutHeadBase(..., ['respaldos-botones-metalicos.css'])` | `sgce-admin-bundle.min.css` + Base/Resp./DS/Release |
| **Expediente Alumno** (`HistorialAlumno.php`) | `modules/HistorialAlumno.php` | `SgceLayoutHeadBase(..., ['expediente-alumno.css'])` *(fallback sin periodos sin `$CssExtra`)* | `sgce-admin-bundle.min.css` + Base/Resp./DS/Release |
| **Reportes** (`ReportesAdmin.php`) | Delega a `reports/ReportesAdmin.php` | *(Directorio `reports/` excluido del análisis por alcance)* | — |
| **Portal Docente** (`Maestro.php`) | `modules/Maestro.php` | `SgceLayoutHeadBase($Titulo, $Pdo)` (sin `$CssExtra`) | Base + Resp. + DS + Release |
| **Asistencia** (`Asistencia.php`) | `views/asistencia/PaseLista.php` | `SgceLayoutHeadBase(..., ['assets/css/asistencia-botones-metalicos.css'])` | `sgce-docente-bundle.min.css` + Base/Resp./DS + Release |
| **Calificar** (`Calificar.php`) | `views/calificaciones/CalificarGrupo.php` | `SgceLayoutHeadBase(..., ['calificar-botones-metalicos.css', 'calendario-academico.css'])` | `sgce-docente-bundle.min.css` + `calendario-academico.css` + Base/Resp./DS + Release |
| **Planeaciones Docente** (`Planeaciones.php`) | `modules/Planeaciones.php` | `SgceLayoutHeadBase(..., ['modules/planeaciones-docente.css'])` | `sgce-docente-bundle.min.css` + Base/Resp./DS + Release |
| **Cuenta** (`MiCuenta`, `Activar`, `ConfirmarCorreo`, `RecuperarPassword`, `RestablecerPassword`) | `views/cuenta/*.php` | `SgceLayoutHeadBase(..., ['assets/css/cuenta-seguridad.css'])` | `cuenta-seguridad.css` + Base/Resp./DS + Release |
| **Login** (`public/index.php`) | `public/index.php` | `SgceLayoutHeadBase(..., ['assets/css/cuenta-seguridad.css'])` | `cuenta-seguridad.css` + Base/Resp./DS + Release |
| **Consultas Públicas** (`ConsultaPadre.php`, `ConsultaCalificaciones.php`) | `public/Consulta*.php` | `SgceLayoutHeadBase(..., ['assets/css/consulta-publica-botones-metalicos.css'])` | `sgce-public-bundle.min.css` + Base/Resp./DS + Release |
| **Instalador** (`Instalar.php`) | `Instalar.php` (`InstalarHeadAssets()`) | Manual sin `SgceLayoutHeadBase` | Bootstrap + FA + Poppins + `sgce-bundle.min.css` + `sgce-responsive-bundle.min.css` + `sgce-installer.min.css` |
| **Impresión / Seguridad / Error** | `SGCE_Reportes.php`, `SGCE_Seguridad.php`, `SGCE_ErrorHandler.php` | Carga manual autónoma | Impresión: `sgce-report-print.css`; Acceso denegado: `sgce-bundle` + `sgce-responsive`; ErrorHandler: `<style>` autónomo |

---

## 3. Clases usadas por módulo (botones, tablas y modales)

> Nota sobre confirmación global: `assets/js/shared/confirm-modal.js` inyecta `#SgceConfirmModalGlobal` (`.modal.fade.SgceConfirmModal`) con cabecera `.SgceConfirmHeader`, botones `.SgceConfirmCancel` y `.SgceConfirmAccept`, y **solo agrega `.MaestroConfirmacion` si el disparador está dentro de `#maestros`** (lo que en `sgce-release.css` lo vuelve plano).

### 3.1 Módulos de referencia
- **Avisos** (`views/admin/avisos/Index.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Publicar `SgceSemanticBtn BtnAvisoPublicar`; Editar fila `SgceAccionFila SgceAccionEditar` (en `.SgceAccionesFila`); Eliminar fila `SgceAccionFila SgceAccionBaja`; Modal cancelar `SgceSemanticBtn BtnAvisoCancelar`; Modal guardar `SgceSemanticBtn BtnAvisoGuardar`; Modal eliminar `SgceSemanticBtn BtnAvisoEliminar`.
  - **Tablas**: `.SgceCard.AvisosTableCard` > `.table-responsive.AvisosTableResponsive` > `table.table.align-middle.AvisosTable` + `SgceRenderPager()` (`.SgcePagerServer`).
  - **Modales**: `.modal.fade.AvisoModal.AvisoModalEdicion` y `.AvisoModalBorrado` > `.modal-content.AvisoModalPanel` > `.modal-header.AvisoModalHeader` (`.AvisoModalIcono`, `.modal-title`) > `.modal-body.AvisoModalBody` > `.modal-footer.AvisoModalFooter` > `.AccionesModalAviso`.
- **Maestros** (`views/admin/maestros.php` + `AdminVista.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar `MaestroBoton MaestroGuardar`; Importar `MaestroBoton MaestroImportar`; Exportar `SgceReporteBotones()` (`.SgceReportExportTrigger`); Editar fila `SgceAccionFila SgceAccionEditar` (en `.SgceAccionesFila`); Desactivar fila `SgceAccionFila SgceAccionBaja` (dispara `#SgceConfirmModalGlobal.MaestroConfirmacion`); Modal cancelar `MaestroBoton MaestroCancelar`; Modal actualizar `MaestroBoton MaestroActualizar`.
  - **Tablas**: `.card.card-custom.MaestrosTableCard` > `.table-responsive` > `table#TableMaestros.table.table-hover.text-center.align-middle` + `#PagerMaestros.SgcePagerServer.SgceClientPager`.
  - **Modales**: `.modal.fade.MaestroEdicion` > `header.MaestroCabecera` (sin `btn-close`, gradiente azul) > `.modal-body` > `.MaestroPie`.

### 3.2 Pestañas de `Admin.php` (`views/admin/*.php`)
- **Inicio** (`inicio.php`):
  - **Botones**: En `AdminVista.php`: `SgceHeroBtn SgceHeroAccountBtn` (Mi cuenta) y `SgceHeroBtn SgceHeroLogout` (Cerrar sesión). En cuerpo: tarjetas enlace `.DashboardModuleCard`. Sin botones CRUD ni modales.
  - **Tablas**: `.card.card-custom.DashboardRiskPro` > `.table-responsive.DashboardRiskTableWrap` > `table.table.table-hover.align-middle.text-center.DashboardRiskTable`.
  - **Modales**: Ninguno propio (usa `#SgceConfirmModalGlobal` en Cerrar sesión).
- **Grupos** (`grupos.php`):
  - **Botones**: Volver `SgceBtnVolverInicio` (desde `AdminVista.php`); Guardar `#BtnGuardarGrupoVerdeMetalico.BtnGrupoGuardarMetalico`; Importar `#BtnImportarGrupoAzulMetalico.BtnGrupoImportarMetalico.SgceImportMainBtn`; Limpiar `SgceClearFiltersBtn`; Exportar `SgceReporteBotones()`; Editar fila `ActionBtn ActionEdit BtnGroupEdit` (en `.AdminActions`); Eliminar fila `ActionBtn ActionDelete BtnGroupDelete`; Modal guardar `SgceSemanticBtn SgceBtnSave` (sin botón cancelar).
  - **Tablas**: `.card.card-custom.MaestrosTableCard.GruposTableCard` > `.table-responsive` > `table#TableGrupos.table.table-hover.text-center.align-middle` + `#PagerGrupos.SgcePagerServer.SgceClientPager` (con celdas `.ExportIcons` > `.ExportIcon.ExportExcel`/`.ExportPdf`).
  - **Modales**: `.modal.fade` (`#EG*`, `modal-sm`) plano sin `.modal-header` ni `.modal-footer` (título `<h6 class="mb-3 border-bottom pb-2">`) + `#SgceConfirmModalGlobal` sin `.MaestroConfirmacion`.
- **Materias** (`materias.php` + `partials/materias_*.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar `#BtnGuardarMateriaVerdeMetalico.BtnMateriaGuardarMetalico`; Importar `#BtnImportarMateriaAzulMetalico.BtnMateriaImportarMetalico.SgceImportMainBtn`; Limpiar `SgceClearFiltersBtn`; Exportar `SgceReporteBotones()`; Editar fila `ActionBtn ActionEdit BtnMateriaEdit` (en `.AdminActions`); Eliminar fila `ActionBtn ActionDelete BtnMateriaDelete`; Modal guardar `SgceSemanticBtn SgceBtnSave` (sin cancelar).
  - **Tablas**: `.card.card-custom.MaestrosTableCard.GruposTableCard.MateriasTableCard` > `.table-responsive` > `table#TableMaterias.table.table-hover.text-center.align-middle` + `.SgcePartialPager` (`SgceRenderPager`).
  - **Modales**: `.modal.fade` (`#EMat*`, `modal-sm`) dentro de `.SgceAjaxModals`, plano sin `.modal-header`/`.modal-footer` + `#SgceConfirmModalGlobal`.
- **Alumnos** (`alumnos.php` + `partials/alumnos_*.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar `#BtnGuardarAlumnoVerdeMetalico.BtnAlumnoGuardarMetalico`; Importar `#BtnImportarAlumnoAzulMetalico.BtnAlumnoImportarMetalico.SgceImportMainBtn`; Limpiar `SgceClearFiltersBtn`; Exportar `SgceReporteBotones()`; Fila: `ActionBtn BtnStudentFile` (Expediente), `ActionBtn BtnStudentEdit` (Editar), `ActionBtn BtnStudentDelete` (Eliminar) dentro de `.AdminActions.AlumnosActions`; Modal guardar `SgceSemanticBtn SgceBtnSave` (sin cancelar).
  - **Tablas**: `.card.card-custom.AlumnosTableCard` > `.table-responsive` > `table#TableAlumnos.table.table-hover.align-middle` + `.SgcePartialPager` (`SgceRenderPager`).
  - **Modales**: `.modal.fade` (`#EAl*`) dentro de `.SgceAjaxModals`, plano sin `.modal-header`/`.modal-footer` + `#SgceConfirmModalGlobal`.
- **Expedientes** (`expedientes.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Cargar `#BtnCargarExpedientesVerdeMetalico.BtnExpedienteLoadVerdeMetalico`; Limpiar `ActionBtn BtnExpedienteClean SgceClearFiltersBtn`; Abrir expediente en fila `ActionBtn BtnExpedienteOpen`.
  - **Tablas**: `.card.card-custom.ExpedientesCard` > `.table-responsive.ExpedientesTableWrap` > `table#TableExpedientes.table.table-hover.align-middle` + `#PagerExpedientes.SgcePagerServer`.
  - **Modales**: Ninguno.
- **Asignaciones** (`asignaciones.php` + `partials/asignaciones_*.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Vincular/Guardar `#BtnVincularAsignacionVerdeMetalico.BtnAsignacionVincularMetalico`; Importación (analizar/confirmar/descartar): `SgceSemanticBtn SgceBtnUtility`, `SgceSemanticBtn SgceBtnSave`, `SgceSemanticBtn SgceBtnGhost`; Limpiar `SgceClearFiltersBtn`; Exportar `SgceReporteBotones()`; Editar fila `ActionBtn ActionEdit BtnAsignacionEdit`; Eliminar fila `ActionBtn ActionDelete BtnAsignacionDelete` (en `.AdminActions`); Modal guardar `SgceSemanticBtn SgceBtnSave` (sin cancelar).
  - **Tablas**: Tabla principal `table#TableAsig.table.table-hover.align-middle` en `.AsignacionesTableWrap` + `.SgcePartialPager` (`SgceRenderPager`); tabla de vista previa `table.table.table-sm.align-middle`.
  - **Modales**: `.modal.fade.SgceAsignacionEditModal` > `.ModalEditarPro.SgceAsignacionEditDialog`, sin `.modal-header`/`.modal-footer` + `#SgceConfirmModalGlobal`.
- **Bitácora** (`bitacora.php` + `partials/bitacora_*.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Limpiar `SgceClearFiltersBtn SgceBitacoraClear`; Exportar `SgceReporteBotones()`. Sin acciones por fila ni modales.
  - **Tablas**: `.card.card-custom.SgceBitacoraCard` > `.table-responsive.SgceTableWrap` > `table#TableBitacora.table.table-hover.align-middle.text-center.SgceBitacoraTable` + `.SgcePartialPager` (`SgceRenderPager`).
  - **Modales**: Ninguno.

### 3.3 Módulos administrativos independientes
- **Usuarios y Roles** (`views/admin/usuarios/Index.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar nuevo `#BtnGuardarUsuarioVerdeMetalico.BtnUserCreateSave.BtnUsuarioGuardarMetalico`; Buscar `BtnFilter`; Exportar `SgceReporteBotones()`; Fila (edición inline dentro de `.ActionsInline`): `BtnSmall BtnUserSave` (Modificar), `BtnSmall BtnReactivate SgceBtnWarning` (Reiniciar acceso), `BtnSmall BtnDisable` (Baja), `BtnSmall BtnReactivate` (Reactivar).
  - **Tablas**: `.CardPanel.SgceUsersTableCard` > `.table-responsive` > `table.table.align-middle.UsuariosTable.SgceUsersTable` + `SgceRenderPager()`.
  - **Modales**: Ninguno propio (usa `#SgceConfirmModalGlobal` en Reiniciar acceso y Baja).
- **Configuración** (`views/admin/configuracion/Index.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Probar correo `SgceUtilityPetrolBtn SgceSemanticBtn SgceBtnUtility`; Guardar cambios `#BtnGuardarConfiguracionVerdeMetalico.SgceConfigSave.BtnConfiguracionGuardarMetalico`.
  - **Tablas / Modales**: No tiene tablas ni modales.
- **Actividad** (`views/admin/actividad/Index.php`):
  - **Botones**: Exportar `SgceReportExportTrigger dropdown-toggle SgceActionExport`; Actualizar `SgceBtnVolverInicio SgceActionNeutral`; Volver `SgceBtnVolverInicio SgceActionNeutral`; Ver cron `SgceBtnVolverInicio`; Rango `activity-range`; Filtrar `BtnFilter SgceActionApply`; Limpiar `activity-range SgceClearFiltersBtn SgceActionClear`.
  - **Tablas**: `.SgceActivityTableWrap` > `table` (serie gráfica) y `table.activity-teachers` + `SgceRenderPager()`.
  - **Modales**: Ninguno.
- **Ciclos y Periodos** (`modules/PeriodosAdmin.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar calendario/ciclo/periodo `SgceSemanticBtn PeriodoAccion Guardar`; Cancelar edición `PeriodoAccion Cancelar`; Editar en tabla `PeriodoAccion Editar`.
  - **Tablas**: `.SgcePeriodCard.SgcePeriodTableCard` > `.table-responsive.SgcePeriodTableBox` > `table.table.align-middle.SgcePeriodTable` + `SgceRenderPager()`.
  - **Modales**: Ninguno (edición en formulario lateral por query string).
- **Conducta y Disciplina** (`modules/ConductaAdmin.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar reporte `btn BtnGuardar BtnAsistenciaVerdeMetalico ConductaPrimarySave`; Filtrar `ConductaActionBtn ConductaActionPrimary SgceActionApply`; Limpiar `ConductaActionBtn ConductaActionSecondary SgceClearFiltersBtn SgceActionClear`; Exportar PDF `ConductaActionBtn ConductaActionPdf SgceActionExport`; Revisar fila `btn ConductaReviewBtn`; Modal cancelar `btn ConductaRevisionCancel`; Modal guardar `btn ConductaRevisionSave SgceBtnSave`.
  - **Tablas**: `.ConductaTableCard` > `.table-responsive.ConductaTableWrap` > `table.table.align-middle.mb-0.SgceTable.ConductaAdminTable` + `.ConductaTableFooter` (`SgceRenderPager(..., false)`).
  - **Modales**: `.modal.fade.ConductaRevisionModal` > `.ConductaRevisionModalContent` > `.ConductaRevisionHeader` + `.modal-body` + `.modal-footer.ConductaRevisionFooter`.
- **Planeaciones Admin** (`modules/PlaneacionesAdmin.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Configurar calendario `PlaneacionesCalendarConfigure`; Buscar `#BtnBuscarPlaneacionesVerdeMetalico.BtnPlaneacionesBuscarVerdeMetalico.SgceBtnUtility`; Exportar `SgceReportExportTrigger`; Descargar ZIP `PlaneacionesZipBtn`; Descargar archivo `BtnPlaneacionDownload`; Revisar `ActionBtn BtnTeacherEdit`; Historial `BtnPlaneacionHistory`; Modal calendario: `PlaneacionesCalendarDelete`, `PlaneacionesCalendarCancel SgceBtnCancel`, `PlaneacionesCalendarSave SgceBtnSave`; Modal revisión: `PlaneacionReviewCancel SgceBtnCancel`, `PlaneacionReviewSave SgceBtnSave`.
  - **Tablas**: `.SgceConfigCard.PlaneacionesSeguimientoCard` > `.table-responsive.PlaneacionesSeguimientoTableWrap` > `table.table.align-middle.SgceTablePro` + `SgceRenderPager()`; y tabla `table.table.align-middle.SgceTablePro` dentro de `#ModalHistorialAdmin*`.
  - **Modales**: `#PlaneacionesCalendarioModal.PlaneacionesCalendarModal` (`.PlaneacionesCalendarModalHeader`/`.PlaneacionesCalendarModalFooter`), `#ModalRevision*` (`.PlaneacionReviewModal`, `.PlaneacionReviewHeader`/`.PlaneacionReviewFooter`), `#ModalHistorialAdmin*` (`.PlaneacionHistoryModal`) + `#SgceConfirmModalGlobal`.
- **Migración** (`modules/MigracionAdmin.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Accesos `SgceQuickLink`; Copiar periodos `btn btn-success rounded-pill`; Ver grupos `btn btn-outline-secondary`; Simular `btn btn-outline-primary rounded-pill`; Migrar grupo / ciclo `SgceBtnDangerAction` (dispara `#SgceConfirmModalGlobal`).
  - **Tablas / Modales**: Sin tablas ni modales propios (usa `#SgceConfirmModalGlobal`).
- **Respaldos** (`modules/RestaurarBD.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Exportar `#BtnExportarSoloDatosVerdeMetalico.ActionBtn.BtnRespaldosExportarVerdeMetalico.SgceBtnUtility` y `.ActionBtn.BtnRespaldosImportarAzulMetalico.SgceBtnUtility`; Importar `#BtnImportarRespaldoAzulMetalico.ActionBtn.BtnRespaldosImportarAzulMetalico.SgceBtnUtility`; Borrar datos `#BtnBorrarDatosRojoFijo.ActionBtn.BtnRespaldosBorrarRojoFijo`.
  - **Tablas / Modales**: Sin tablas ni modales propios (usa `#SgceConfirmModalGlobal`).
- **Expediente del Alumno** (`modules/HistorialAlumno.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Exportar PDF `BtnBack BtnExpedientePdf`; Filtrar `BtnPrimary BtnExpedienteFilter`.
  - **Tablas**: 3 tarjetas `.Card.ExpedienteAlumnoPanel` > `.table-responsive.ExpedienteTableWrap` > `table.table.align-middle.ExpedienteAlumnoTable`.
  - **Modales**: Ninguno.

### 3.4 Docentes, Cuenta, Público e Instalador
- **Portal Docente** (`modules/Maestro.php`):
  - **Botones**: `SgceHeroBtn SgceHeroAccountBtn`, `SgceHeroBtn SgceHeroLogout`, enlaces `MaestroHeroStat MaestroHeroLink`, acciones `btn BotonAccion BtnCalificaciones`/`BtnAsistencia`/`BtnPlaneacionesDocente`, exportar `btn BtnExport ExportCalifExcel`/`Pdf`/`ExportAsisExcel`/`Pdf`. Sin tablas ni modales propios.
- **Asistencia** (`views/asistencia/PaseLista.php` + partials):
  - **Botones**: Volver `SgceBtnVolverInicio`; Cargar fecha `#BtnCargarFechaAsistenciaVerdeMetalico.BtnPrimary.BtnAsistenciaVerdeMetalico.SgceBtnUtility`; Conducta en fila `btn SgceConductaModalBtn`; Guardar `#BtnGuardarAsistenciaVerdeMetalico.btn.BtnGuardar.BtnAsistenciaVerdeMetalico`; Modal conducta: `btn SgceConductaRemoveBtn`, `btn SgceConductaCancelBtn`, `btn SgceConductaSaveBtn`.
  - **Tablas**: `.card.MainCard` > `table.table.align-middle.mb-0.SgceTable.SgceAttendanceMobileTable.SgceConductaTable`.
  - **Modales**: `#ModalConductaPaseLista.modal.fade` (`.SgceConductaModalContent`, `.SgceConductaModalHeader`, `.modal-footer`).
- **Calificar** (`views/calificaciones/CalificarGrupo.php` + partials):
  - **Botones**: Volver `SgceBtnVolverInicio`; Guardar `#BtnGuardarCalificacionesVerdeMetalico.btn.BtnGuardar.BtnGuardarCalificacionesVerdeMetalico`.
  - **Tablas**: `.card.MainCard` > `table.table.align-middle.mb-0.SgceTable.SgceGradesMobileTable`.
  - **Modales**: Ninguno.
- **Planeaciones Docente** (`modules/Planeaciones.php`):
  - **Botones**: Volver `SgceBtnVolverInicio`; Cerrar sesión `SgceHeroBtn SgceHeroLogout`; Descargar `BtnPlaneacionDownload`; Historial `BtnPlaneacionHistory`; Subir `BtnPrimary PlaneacionUploadBtn`.
  - **Tablas / Modales**: Tabla `table.table.align-middle.SgceTablePro` dentro de `#HistorialPlaneacion*` (`.PlaneacionHistoryModal`).
- **Cuenta** (`views/cuenta/*.php`):
  - **Botones**: `SgceAccountBtn SgceAccountBtnPrimary` (guardar/enviar/confirmar) y `SgceAccountBtn SgceAccountBtnSecondary` (volver/cerrar sesión). Sin tablas ni modales.
- **Público** (`public/index.php`, `ConsultaPadre.php`, `ConsultaCalificaciones.php`):
  - **Botones**: Login `btn BtnLogin`, `BtnVerPassword`, `BtnConsultaPadre`; Consultas: Volver `SgceBtnVolverInicio`, Consultar `#BtnConsultaPublica*VerdeMetalico.BtnPrincipal.BtnConsultaPublicaVerdeMetalico`, PDF `BtnPrincipal BtnPdfPublico`.
  - **Tablas**: `.ConsultaDetalleTable` > `table.table.align-middle.mb-0` (y `.ConsultaCalificacionesTable`). Sin modales.
- **Instalador** (`Instalar.php`):
  - **Botones**: `SgceInstallerDetailsBtn`, `BtnPrimary SgceInstallerVerifyBtn`, `BtnPrimary SgceInstallerBtn`, `SgceInstallerAlertClose`, `SgceInstallerLockedButton`. Sin tablas ni modales.

---

## 4. Clases duplicadas con otro nombre y clases huérfanas que nadie usa

### 4.1 Clases duplicadas que cumplen el mismo rol visual
1. **Acciones de fila en tabla (Editar / Eliminar-Desactivar)**:
   - Estándar objetivo: `.SgceAccionesFila` > `.SgceAccionFila` + `.SgceAccionEditar` / `.SgceAccionBaja` (Avisos, Maestros).
   - Duplicados activos: `.AdminActions` + `.ActionBtn.ActionEdit`/`.ActionDelete` + `.BtnGroupEdit`/`.BtnGroupDelete` (Grupos), `.BtnMateriaEdit`/`.BtnMateriaDelete` (Materias), `.BtnStudentEdit`/`.BtnStudentDelete`/`.BtnStudentFile` (Alumnos), `.BtnAsignacionEdit`/`.BtnAsignacionDelete` (Asignaciones), `.BtnTeacherEdit` (PlaneacionesAdmin), `.BtnExpedienteOpen` (Expedientes), `.ActionsInline` + `.BtnSmall.BtnUserSave`/`.BtnDisable`/`.BtnReactivate` (Usuarios), `.PeriodoAccion.Editar` (Periodos).
2. **Botón Guardar / Publicar / Actualizar**:
   - Referencia Avisos/Maestros: `.BtnAvisoPublicar`, `.BtnAvisoGuardar`, `.MaestroBoton.MaestroGuardar`, `.MaestroBoton.MaestroActualizar`.
   - Duplicados: `.SgceSemanticBtn.SgceBtnSave` (sistema semántico), `.PeriodoAccion.Guardar`, `.ConductaRevisionSave`, `.PlaneacionesCalendarSave`, `.PlaneacionReviewSave`, `.SgceAccountBtnPrimary`, más los IDs/clases metálicos por módulo (`#BtnGuardarGrupoVerdeMetalico`, `#BtnGuardarMateriaVerdeMetalico`, `#BtnGuardarAlumnoVerdeMetalico`, `#BtnVincularAsignacionVerdeMetalico`, `#BtnGuardarUsuarioVerdeMetalico`, `#BtnGuardarConfiguracionVerdeMetalico`, `#BtnGuardarAsistenciaVerdeMetalico`, `#BtnGuardarCalificacionesVerdeMetalico`) y `.BtnPrimary` / `.BtnGuardar` / `.BtnPrincipal`.
3. **Botón Cancelar**:
   - `.BtnAvisoCancelar`, `.MaestroCancelar`, `.PeriodoAccion.Cancelar`, `.SgceBtnCancel`, `.ConductaRevisionCancel`, `.PlaneacionesCalendarCancel`, `.PlaneacionReviewCancel`, `.SgceConductaCancelBtn`, `.SgceConfirmCancel`.
4. **Botón Importar / Utilidad / Filtrar**:
   - `.MaestroImportar`, `.BtnGrupoImportarMetalico`, `.BtnMateriaImportarMetalico`, `.BtnAlumnoImportarMetalico`, `.BtnRespaldosImportarAzulMetalico`, `.SgceSemanticBtn.SgceBtnUtility`, `.BtnExpedienteLoadVerdeMetalico`, `.BtnCargarFechaAsistenciaVerdeMetalico`, `.BtnBuscarPlaneacionesVerdeMetalico`, `.BtnFilter`, `.ConductaActionBtn`.
5. **Contenedores de tarjeta, tabla y modal**:
   - Tarjetas: `.SgceCard` (Avisos) vs `.card.card-custom` (Admin tabs) vs `.CardPanel` (Usuarios) vs `.SgceConfigCard` (Configuración, Conducta, PlaneacionesAdmin) vs `.SgcePeriodCard` (Periodos) vs `.SgceRestoreCard` (Respaldos) vs `.Card` (Expediente) vs `.MainCard` (Docentes).
   - Tablas: `.AvisosTable`, `.SgceTable`, `.SgceTablePro`, `.UsuariosTable.SgceUsersTable`, `.SgcePeriodTable`, `.ConductaAdminTable`, `.ExpedienteAlumnoTable`, `.SgceBitacoraTable`, `.activity-teachers`.
   - Modales de edición/confirmación: `.AvisoModal` (`.AvisoModalEdicion`/`.AvisoModalBorrado`) vs `.MaestroEdicion` vs `.modal.fade` sin estilos en Grupos/Materias/Alumnos/Asignaciones vs `.ConductaRevisionModal` vs `.PlaneacionReviewModal` / `.PlaneacionesCalendarModal` vs `#SgceConfirmModalGlobal` (con variante condicional `.MaestroConfirmacion`).
6. **Clases HTML sin regla CSS propia (alias heredados o ganchos JS)**:
   - En `maestros.php`: `MaestroActualizar`, `MaestroImportar` (heredan solo `.MaestroBoton` por defecto).
   - En `grupos.php`, `materias.php`, `alumnos.php`: `BtnGrupoGuardarMetalico`, `BtnMateriaGuardarMetalico`, `BtnAlumnoGuardarMetalico` (no están en CSS; solo aplican sus `#ID`), además de clases duplicadas de layout sin regla CSS (`GruposFormStack`, `GruposFieldGroup`, `AlumnosFormStack`, `AlumnosFieldGroup`, `MateriasCardTitle`, `MateriasFieldGroup`, `MateriasImportTitle`, `MateriasInput`, `SgceFilterBarGrupos`, `SgceFilterBarAlumnos`, `SgceQuickFilterMateria`, `SgceActionNeutral` en Actividad).

### 4.2 Clases e IDs huérfanos en CSS (definidos en CSS pero sin uso en los módulos analizados)
> Nota: algunos selectores orientados a reportes (`ReportHero*`, `SgceReportBtn`, `SgceBtnGenerate`, `SgceAcademicReportActions`, `BtnReporte*Metalico`, `BtnGenerarBoletaRojoMetalico`, `BtnExportar*VerdeMetalico`, `BtnExportarKardexAzulMetalico`) pueden estar en uso dentro de `reports/`, que quedó excluido del análisis.

Huérfanos confirmados fuera de `reports/`:
- **En `sgce-release.css`**: `.AlumnosTableWrap` (la vista `alumnos.php` no la usa), `.SgcePeriodSubmit` (`PeriodosAdmin.php` usa `.PeriodoAccion.Guardar`).
- **En `sgce-design-system.css`**: `.BtnMaestroImportarMetalico`, `#BtnGuardarMaestroVerdeMetalico`, `.BtnPeriodoVerdeMetalico`, `#BtnGuardarCicloVerdeMetalico`, `#BtnGuardarPeriodoVerdeMetalico`, `.BtnVerdeMetalicoForzado`, `.SgceBtnEdit`, `.SgceBtnSemantic`, `.SgceTableCard`.
- **En `sgce-admin-bundle.min.css` y `sgce-bundle.min.css`** (residuos de iteraciones anteriores):
  - Botones/acciones antiguos: `.AccionesAviso` (mencionada en `AGENTS.md`, reemplazada en `views/admin/avisos/Index.php` por `.SgceAccionesFila`), `.BtnMaestroGuardarMetalico`, `.BtnMaestroImportarMetalico`, `#BtnImportarMaestroAzulMetalico`, `.BtnGuinda` / `.btn-guinda`, `.BtnConfirmDelete`, `.BtnCancelDelete`, `.BtnConfirmActivar`, `.BtnConfirmDesactivar`, `.BtnConfirmarBajaUsuario`, `.BtnModalCancel`, `.BtnModalDanger`, `.ActionDanger`, `.ActionInfo`, `.ActionSuccess`, `.BtnGroupPrimary`, `.BtnStudentPrimary`, `.BtnTeacherPrimary`, `.BtnTeacherDelete`, `.BtnAsignacionPrimary`, `.SgceBtnInicio`, `.SgceBtnPrimary`, `.SgceBtnSecondary`, `.SgceBtnSuccess`, `.SgceBtnMetal`, `.SgceActions`, `.SgceTableActions`, `.ExportBtns`, `.BtnExcel`, `.BtnBoletaPdf`, `.SgceBtnExcel`, `.SgceBtnPdf`.
  - Modales/tablas/chips antiguos: `.AvisoTituloModal`, `.AvisosTableTop`, `.AlumnosHelpText`, `.AsignacionGradoChip`, `.AsignacionGrupoChip*`, `.DeleteModalBody`, `.DeleteModalContent`, `.DeleteModalHeader`, `.SgceModalContent`, `.SgceModalHead`, `.SgceModalIcon`, `.SgceModalInfoBox`, `.SgceCompactTable`, `.SgceTableUnified`, `.HeroCard`, `.MaestroCardIcon`, `.SgceHeroSubtitle`, `.PlaneacionesCalendarioActions`, `.PlaneacionesCalendarioDates`, `.PlaneacionesCalendarioHint`, `.ConductaPageBtn`, `.ConductaPageSingle`, `.ConductaPagination`, `.ExpedientesCleanField`, `.GrupoTextoSimple`, `.MateriasCountBadge`, `.SgceBitacoraFilterActions`, `.SgceMigrationWarning`.
- **En `sgce-docente-bundle.min.css`**: `.BtnCancelDelete`, `.BtnModalCancel`.
- **En `sgce-responsive-bundle.min.css`**: 52 clases huérfanas de layouts previos (`.AccionesInline`, `.AsignacionesFormCard`, `.AvisosFilterBar`, `.BtnLimpiar`, `.ConsultaActions`, `.ConsultaFiltros`, `.ConsultaForm`, `.ConsultaPadreTable`, `.ConsultaPanel`, `.ConsultaResultadoCard`, `.ConsultaWrap`, `.GruposTableWrap`, `.MaestrosTableWrap`, `.MateriasTableWrap`, `.PlaneacionesFilterBar`, `.PlaneacionesGrid`, `.PlaneacionesMateriasGrid`, `.PublicHero*`, `.SgceAsignacionEditHeader`/`.SgceAsignacionEditBody`/`.SgceAsignacionEditFooter`, `.SgceTableInfo`, `.TableActions`, `.TopActions`, `.TopBarActions`, etc.).

---

## 5. Módulos con estilos en línea (`style="..."`) o bloques `<style>` propios

- **Vistas y módulos HTML (`views/**`, `modules/**`, `public/**`, `Instalar.php`)**: **0 ocurrencias** de atributos `style="..."` o etiquetas `<style>` propias (compatibilidad estricta con CSP).
- **JavaScript (`assets/js/**`)**: **0 ocurrencias** de manipulación `style="..."` o inserción de `<style>` (únicamente uso de Canvas API `fillStyle`/`strokeStyle` en `assets/js/modules/actividad-admin.js`).
- **Exclusivamente en helpers de `includes/`** (fuera de vistas HTML de módulos):
  - `includes/SGCE_UI.php` (`SgceEstilosTema`): inyecta `<style nonce="..." id="SgceTemaInstitucional">` con las variables `:root` del color institucional en todos los `<head>`.
  - `includes/SGCE_ErrorHandler.php`: página autónoma de error fatal con `<style nonce="...">`.
  - `includes/SGCE_Correo.php` e `includes/SGCE_RecordatoriosAcademicos.php`: `style="..."` en plantillas HTML de correo electrónico.
  - `includes/SGCE_Xlsx.php`: XML `<styleSheet>` de hojas Excel.

---

## 6. Estado de homologación (de menor a mayor esfuerzo)

### Ya homologados / referencia
1. **Avisos** (`views/admin/avisos/Index.php`): **Referencia completa** (hero con `.SgceBtnVolverInicio` claro, layout 2 columnas, tabla limpia 14 px, `.SgceAccionesFila` / `.SgceAccionFila`, modales `.AvisoModalEdicion`/`.AvisoModalBorrado` con botones planos centrados).
2. **Maestros** (`views/admin/maestros.php`): **Referencia de catálogo** (tarjetas izquierda/tabla derecha, `.SgceAccionesFila` / `.SgceAccionFila`, botones `.MaestroBoton` planos, `.MaestroEdicion` con `.MaestroCabecera` azul + `.MaestroPie` y `#SgceConfirmModalGlobal.MaestroConfirmacion`).
3. **Ciclos y Periodos** (`modules/PeriodosAdmin.php`): **Mayormente homologado** en `sgce-release.css` + `periodos-acciones.css` (`.SgceBtnVolverInicio` claro, `.PeriodoAccion.Guardar`/`.Cancelar`/`.Editar` planos, `.SgcePeriodTable` 14 px), aunque con nombres propios (`PeriodoAccion`) y edición en formulario lateral en vez de modal.

### Faltantes, ordenados de menor a mayor esfuerzo
1. **Grupos, Materias y Alumnos** (`views/admin/grupos.php`, `materias.php`, `alumnos.php` — **Esfuerzo bajo**): ya comparten el layout de 2 columnas de Maestros y usan `SgceLayoutAdminCss()`. Solo requieren cambiar `.AdminActions`/`.ActionBtn` por `.SgceAccionesFila`/`.SgceAccionFila`, sustituir botones metálicos (`#BtnGuardar*`, `#BtnImportar*`) por la variante plana, y agregar cabecera azul + botón Cancelar en sus modales de edición (`#EG*`, `#EMat*`, `#EAl*`).
2. **Expedientes y Bitácora** (`views/admin/expedientes.php`, `bitacora.php` — **Esfuerzo bajo-medio**): sin modales propios; `expedientes` debe migrar `#BtnCargarExpedientesVerdeMetalico` y `.BtnExpedienteOpen`, y `bitacora` homologar estilos de tabla/filtros con el tono plano de Avisos/Maestros.
3. **Asignaciones** (`views/admin/asignaciones.php` — **Esfuerzo medio**): la importación ya usa `SgceSemanticBtn` (`SgceBtnUtility`/`SgceBtnSave`/`SgceBtnGhost`); falta migrar `#BtnVincularAsignacionVerdeMetalico`, `.AdminActions`/`.ActionBtn` en `#TableAsig`, la confirmación global y el modal `#EAsg*`.
4. **Respaldos y Migración** (`modules/RestaurarBD.php`, `modules/MigracionAdmin.php` — **Esfuerzo medio**): sin tablas ni modales CRUD propios; solo requieren homologar botones metálicos/Bootstrap (`BtnRespaldos*`, `btn-outline-*`, `SgceBtnDangerAction`) y su integración con `#SgceConfirmModalGlobal`.
5. **Configuración y Actividad** (`views/admin/configuracion/Index.php`, `actividad/Index.php` — **Esfuerzo medio-alto**): formularios y tableros extensos con CSS especializado (`cron-status.css`, `actividad-admin.css`); requieren homologar botones de acción/hero (en `actividad`, `.SgceHeroActions` aún usa degradados y `border-radius: 999px`) y tabla de docentes en `actividad`.
6. **Conducta Admin, Planeaciones Admin y Usuarios** (`modules/ConductaAdmin.php`, `PlaneacionesAdmin.php`, `views/admin/usuarios/Index.php` — **Esfuerzo alto**): múltiples acciones por fila, filtros complejos, edición inline por fila en `usuarios` (`.ActionsInline` + `.BtnSmall`), y modales propios complejos (`.ConductaRevisionModal`, `.PlaneacionesCalendarModal`, `.PlaneacionReviewModal`, `.PlaneacionHistoryModal`).
7. **Capas fuera de administración** (`Maestro.php`, `PaseLista.php`, `CalificarGrupo.php`, `Planeaciones.php`, `views/cuenta/*`, `public/*`, `Instalar.php` — **Esfuerzo alto / evaluar alcance**): dependen de `sgce-docente-bundle.min.css`, `sgce-public-bundle.min.css`, `cuenta-seguridad.css` y `sgce-installer.min.css`.

---

## 7. Propuesta de clases estándar, basada en Avisos y Maestros

La propuesta reutiliza las clases existentes de `assets/css/sgce-release.css` y `assets/css/sgce-design-system.css` sin crear sistemas paralelos:

| Elemento UI | Clase(s) estándar recomendada(s) | Referencia actual / ajuste mínimo en CSS |
| --- | --- | --- |
| **Encabezado (Hero)** | `.SgceHero` > `.SgceHeroInfo` + `.SgceHeroActions` | Existente en `sgce-design-system.css` / `Avisos` |
| **Botón Volver al inicio** | `a.SgceBtnVolverInicio` | Generalizar en `sgce-release.css` la regla blanca/borde `#e5c8cd` (hoy limitada a `AvisosBody`, `#PanelPeriodos` y `#maestros`) |
| **Layout 2 columnas (form + tabla)** | `.SgceCard` / `.card.card-custom` (izq. formulario, der. tabla) | Patrón `AvisosLayout` / `MaestrosLayoutRow` |
| **Botón Guardar / Publicar (verde)** | `.SgceSemanticBtn.SgceBtnSave` *(o unificar bajo `.SgceSemanticBtn` plano en `sgce-release.css`)* | Estilo plano `#dcfce7` / `#86efac` / `#166534` (`.BtnAvisoPublicar` / `.MaestroGuardar`) |
| **Botón Actualizar / Guardar modal (azul)** | `.SgceSemanticBtn.SgceBtnEdit` | Estilo plano `#eff6ff` / `#bfdbfe` / `#1e40af` (`.BtnAvisoGuardar`) |
| **Botón Importar / Utilidad (azul)** | `.SgceSemanticBtn.SgceBtnUtility` | Estilo plano `#eff6ff` / `#bfdbfe` / `#1e40af` (`.MaestroBoton` azul) |
| **Botón Cancelar (neutro)** | `.SgceSemanticBtn.SgceBtnCancel` | Estilo plano `#f8fafc` / `#cbd5e1` / `#334155` (`.BtnAvisoCancelar` / `.SgceConfirmCancel`) |
| **Botón Eliminar / Desactivar (rojo)** | `.SgceSemanticBtn.SgceBtnDanger` | Estilo plano `#fff1f2` / `#fecdd3` / `#9f1239` (`.BtnAvisoEliminar` / `.SgceConfirmAccept`) |
| **Botón Exportar** | `SgceReporteBotones()` (`.SgceReportExportMenu` / `.SgceReportExportTrigger`) | Mantener helper de `includes/SGCE_Reportes.php` |
| **Acciones de fila en tabla** | `.SgceAccionesFila` > `.SgceAccionFila.SgceAccionEditar` y `.SgceAccionFila.SgceAccionBaja` | Ya existe en `sgce-release.css` (quitar restricción `:is(#TableMaestros, .AvisosTable)` para que aplique a toda tabla) |
| **Tabla + Paginador** | `.table-responsive` > `table.table.align-middle` + `SgceRenderPager()` (`.SgcePagerServer`) / `.SgceClientPager` | Datos 14 px `font-weight: 400`, `th` `600`, paginación centrada |
| **Modal de edición / borrado** | `.modal.fade.AvisoModal` (`.AvisoModalEdicion` / `.AvisoModalBorrado`) con `.AvisoModalHeader`, `.AvisoModalBody`, `.AvisoModalFooter`, `.AccionesModalAviso` *(o generalizar el prefijo de `AvisoModal*` en `sgce-release.css`)* | Cabecera gradiente azul en edición y rojo en borrado; Cancelar neutro a la izquierda y confirmación azul/roja a la derecha |
| **Modal de confirmación JS** | `#SgceConfirmModalGlobal` (`assets/js/shared/confirm-modal.js`) | Aplicar la apariencia plana de `.MaestroConfirmacion` de forma global (sin restringir a `Elemento.closest('#maestros')`) |
