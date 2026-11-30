# Estado visual de SGCE

## 1. Capas y carga
[VERIFICADO] `includes/SGCE_Layout.php:174` carga proveedores, `sgce-bundle.min.css`, tema institucional inline, extras normalizados, `sgce-responsive-bundle.min.css`, `sgce-design-system.css` y `sgce-release.css`, en ese orden. La cascada depende de importancia, especificidad y orden; release no gana automáticamente.
[VERIFICADO] Los CSS sin `.min` son editables. Hay seis `.min.css` propios sin fuente completa localizada, según `CSS-AUDITORIA.md`. El instalador y la impresión tienen carga independiente.
[VERIFICADO] El estándar compartido comienza en `sgce-release.css:751`; variables `:root` en líneas 235, 424, 1973 y 2079. Valores de layout: ancho 1360px, padding superior y lateral 24px, separación hero 24px, fila 56px y tabla mínima 800px. Las demás variables se encuentran en esos bloques.

## 2. Estándar vigente
[VERIFICADO] Guardar/Publicar con `.SgceSemanticBtn.SgceBtnSave`: fondo #dcfce7, borde #86efac, texto #166534, `sgce-release.css:852`.
[VERIFICADO] Actualizar e Importar con `.SgceSemanticBtn` y `.SgceBtnEdit` o `.SgceBtnUtility`: #eff6ff, #bfdbfe, #1e40af, release:859. DIFIERE: la variante sola tiene reglas históricas en design-system:1617 y 1585.
[VERIFICADO] Cancelar y eliminar con `.SgceSemanticBtn` más `.SgceBtnCancel` o `.SgceBtnDanger`: #fff1f2, #fecdd3, #9f1239, release:866. DIFIERE: las variantes solas reciben degradados históricos en design-system:1619-1624.
[VERIFICADO] Acciones de fila `.SgceAccionesFila .SgceAccionFila` con `.SgceAccionEditar` o `.SgceAccionBaja`, release:1043 y siguientes.
[VERIFICADO] Volver `.SgceBtnVolverInicio`, fondo #fff, release:756. Exportar `.SgceReportExportTrigger`, fondo #f5f3ff, texto #5b21b6, release:1329; menú en `sgce-reporting-ui.css`.
[VERIFICADO] Limpiar `.SgceClearFiltersBtn`, reglas en release:1499 y 1628. Selects `assets/js/admin/AdminSearchableSelects.js` construye clases `SgceSearchableSelect*`.
[VERIFICADO] Avisos usa `.AvisoModal*`, Maestros `.MaestroEdicion`; confirmación global `#SgceConfirmModalGlobal`. Layout compartido `.SgceAdminShell` en release:1973.
[VERIFICADO] DIFIERE: Avisos conserva `BtnAvisoPublicar` y `BtnAvisoGuardar`, Maestros conserva `MaestroGuardar` y `MaestroActualizar` en su HTML. La presencia del estándar no implica migración completa.

## 3. Estado por pantalla
[VERIFICADO] Clasificación estática basada en clases encontradas, no confirma aspecto calculado ni revisión visual. PARCIAL indica componentes compartidos y elementos heredados; PENDIENTE indica revisión insuficiente o estilos propios.

| Pantalla | Estado y evidencia / pendiente |
|---|---|
| Panel principal | PARCIAL; `DashboardModuleCard`, `DashboardRiskTable`; revisar sus componentes propios. |
| Avisos | PARCIAL; `SgceAccionFila`, `BtnAvisoPublicar`, `BtnAvisoGuardar`; revisar variantes propias. |
| Maestros | PARCIAL; `SgceAccionFila`, `MaestroBoton`; revisar variantes propias. |
| Grupos | PARCIAL; `SgceAccionFila`, IDs `BtnGuardarGrupoVerdeMetalico`, `BtnImportarGrupoAzulMetalico`; revisar overrides. |
| Materias | PARCIAL; `ActionBtn`, `AdminActions`, `BtnMateriaGuardarMetalico`; revisar acciones y modales. |
| Alumnos | PARCIAL; `ActionBtn`, `AdminActions`, `BtnAlumnoGuardarMetalico`; revisar acciones y modales. |
| Expedientes | PARCIAL; `ActionBtn`, `BtnExpedienteLoadVerdeMetalico`; revisar acciones propias. |
| Asignaciones | PARCIAL; `ActionBtn`, `AdminActions`, `BtnAsignacionVincularMetalico` y `SgceAccionFila`; revisar acciones restantes. |
| Bitácora | PARCIAL; `SgceBitacoraClear` y exportación compartida; revisar composición. |
| Usuarios | PENDIENTE; `BtnUsuarioGuardarMetalico`, `SgceBtnWarning`; revisar acciones inline. |
| Configuración | PENDIENTE; `BtnConfiguracionGuardarMetalico`, `SgceBtnUtility`; revisar estilos propios. |
| Actividad | PARCIAL; `SgceBtnVolverInicio` y hoja `modules/actividad-admin.css`; revisar composición. |
| Periodos | PARCIAL; `SgceBtnVolverInicio` y `periodos-acciones.css`; revisar acciones. |
| Conducta | PARCIAL; `ActionBtn`, `BtnAsistenciaVerdeMetalico`, `SgceBtnSave`; revisar acciones. |
| Planeaciones Admin | PENDIENTE; `ActionBtn`, `AdminActions`, `BtnBuscarPlaneacionesVerdeMetalico`; revisar controles. |
| Migración | PENDIENTE; `SgceBtnDangerAction`, `SgceBtnVolverInicio`; revisar estilos y acciones. |
| Respaldos | PENDIENTE; `ActionBtn`, `BtnRespaldosExportarVerdeMetalico`, `BtnRespaldosImportarAzulMetalico`; revisar controles. |
| Docentes | PENDIENTE; `sgce-docente-bundle.min.css` según mapa de carga; revisar vistas. |
| Cuenta | PENDIENTE; `cuenta-seguridad.css` según carga; revisar vistas. |
| Público | PENDIENTE; `sgce-public-bundle.min.css` según mapa de carga; revisar vistas. |
| Instalador | PENDIENTE; `sgce-installer.min.css` y carga manual; revisar interfaz. |

[VERIFICADO] Grupos muestra «Asistencias» y conserva `ExportExcel` y `ExportPdf` en `views/admin/grupos.php`.
[DECISIÓN DEL USUARIO] No tocar los chips Excel/PDF por fila de Grupos. Se eliminó «Asis. hoy» y se renombró «Asis. todas» a «Asistencias».

## 4. Clases protegidas
[VERIFICADO] Los nombres únicos de `tools/reportes/selectores-dudosos-protegidos.tsv` son: #BtnGuardarCicloVerdeMetalico, #BtnGuardarMaestroVerdeMetalico, #BtnGuardarPeriodoVerdeMetalico, .BtnGrupoImportarMetalico, .BtnMaestroImportarMetalico, .BtnPeriodoVerdeMetalico, .BtnVerdeMetalicoForzado, .DashboardKpiCard, .DashboardRiskCount, .DashboardRiskEmpty, .DashboardRiskEmptyIcon, .DashboardRiskHeader, .DashboardRiskKicker, .DashboardRiskPro, .DashboardRiskRow, .DashboardRiskTable, .DashboardRiskTableWrap, .DashboardStatusPill, .IsATRASADO, .IsCORRECTO, .IsEJECUTANDO, .IsFALLO, .KpiAttendance, .KpiBlue, .KpiCyan, .KpiGold, .KpiGreen, .KpiSoftRed, .SgceBtnDanger, .SgceBtnSemantic, .SgceCalendarClosed, .SgceCalendarDisabled, .SgceCalendarOpen, .SgceCalendarUnset, .SgceCalendarUpcoming, .SgceCaptureStatus, .SgceConductaFilaEstado, .SgceCronCard--backup_diario, .SgceCronCard--backup_semanal, .SgceCronCard--mantenimiento_diario, .SgceCronCard--metricas_sistema, .SgceCronCard--recordatorios, .SgceInstallerCheckActions, .SgceInstallerCheckERROR, .SgceInstallerCheckHeader, .SgceInstallerCheckItem, .SgceInstallerCheckOK, .SgceInstallerCheckPanel, .SgceInstallerCheckResults, .SgceInstallerCheckSummary, .SgceInstallerCheckWARNING, .SgcePagerDots, .SgceReportExportBar, .SgceReportExportBtn, .SgceReportExportDropdown, .SgceReportExportDropdownPortal, .SgceReportExportExcel, .SgceReportExportImprimir, .SgceReportExportMenu, .SgceReportExportOption, .SgceReportExportOptionIcon, .SgceReportExportOptionText, .SgceReportExportPdf, .SgceReportExportTrigger, .SgceStatsAlumnos, .SgceStatsCalificados, .SgceStatsGrid, .SgceStatsIconSoft, .SgceStatsPromedio, .SgceTableCard, .StatusNeutral, .StatusOk, .StatusWarning, .active, .bg-danger, .bg-warning, .disabled, .page-item, .page-link, .text-muted, .text-success.
[DECISIÓN DEL USUARIO] No borrar esos nombres ni prefijos dinámicos `SgceCronCard--`, estados `Is`, `SgceInstallerCheck`, `SgceReportExport`, `SgceStats`, `DashboardStatusPill`, `DashboardKpiCard`, `DashboardRisk`, `SgceConductaFilaEstado`, `SgceCaptureStatus`, `page-item`, `active`, `disabled`, `fa-*`.

## 5. Deuda conocida
[VERIFICADO] Conteo literal actual de `!important` por archivo: calendario-academico.css 0; cuenta-seguridad.css 2; actividad-admin.css 2; cron-status.css 0; periodos-acciones.css 0; sgce-admin-bundle.min.css 3561; sgce-bundle.min.css 3270; sgce-design-system.css 1196; sgce-docente-bundle.min.css 693; sgce-installer.min.css 0; sgce-public-bundle.min.css 68; sgce-release.css 1650; sgce-report-print.css 3; sgce-reporting-ui.css 274; sgce-responsive-bundle.min.css 834.
[VERIFICADO] `sgce-design-system.css:1617-1634` conserva degradados y sombras para variantes semánticas aisladas. El bundle administrativo conserva reglas históricas; `CSS-AUDITORIA.md` y `tools/reportes/posibles-conflictos-estandar.tsv` las registran como candidatas, sin resolver cascada efectiva.
[VERIFICADO] `tools/reportes/selectores-dudosos-protegidos.tsv` contiene selectores protegidos y sus motivos; la ausencia de uso literal no demuestra que puedan retirarse.

## 6. Reglas de trabajo
[DECISIÓN DEL USUARIO] No editar `.min.css`, ni cambiar lógica PHP/JS; conservar IDs, `name` y `data-*`. No abrir navegador ni tomar capturas; el usuario revisa con F5.
[DECISIÓN DEL USUARIO] Un chat por pestaña y commit tras cada tarea. Al cerrar, ejecutar `git status --short` y listar los archivos modificados existentes en disco.

## 7. Siguiente paso recomendado
[VERIFICADO] Bitácora tiene filtro y exportación compartidos y no muestra acciones CRUD en la descripción de `UI-ANALISIS.md`; revisar composición.
[VERIFICADO] Actividad tiene hoja propia y botón de regreso compartido; revisar esa hoja y sus controles.
[VERIFICADO] Periodos cuenta con hoja de acciones propia y botón de regreso compartido; revisar esos controles.
