<?php if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<?php require_once dirname(__DIR__, 3) . '/includes/SGCE_IconosPanel.php'; ?><?= SgceHeadConIconosPanel(SgceLayoutHeadBase('Configuración | SGCE', $Pdo, ['assets/css/configuracion-botones-metalicos.css'])) ?>
<?= SgceLayoutCssTags(['assets/css/modules/cron-status.css']) ?>
</head>
<body class="SgceConfigPage">
<div class="SgcePageWrap SgceModuleWrap container-fluid px-4 py-4" role="main">
    <section class="SgceHero mb-4">
        <div class="SgceHeroInfo">
            <div class="SgceHeroIcon"><span class="SgceColorIcon" aria-hidden="true">🏫</span></div>
            <div>
                <h1>CONFIGURACIÓN GENERAL</h1>
                <p>Datos institucionales, ciclo escolar activo y periodos usados en reportes, boletas y paneles.</p>
            </div>
        </div>
        <div class="SgceHeroActions">
            <a href="ConfiguracionAdmin.php?DiagnosticoServidor=1" class="SgceBtnVolverInicio"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i><span>Diagnóstico del servidor</span></a>
            <a href="Admin.php?Tab=inicio" class="SgceBtnVolverInicio" title="Volver al inicio" aria-label="Volver al inicio"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Volver al inicio</span></a>
        </div>
    </section>

    <?php if ($Mensaje !== ''): ?>
        <div class="alert alert-<?= HGlobal($MensajeTipo) ?> alert-dismissible fade show shadow-sm border-0 rounded-4" role="alert">
            <i class="fa-solid <?= $MensajeTipo === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?> me-2" aria-hidden="true"></i><?= HGlobal($Mensaje) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    <?php endif; ?>

    <section class="SgceCronCenter" id="EstadoCron">
        <div class="SgceCronCenterHead">
            <div class="SgceCronCenterTitle">
                <span class="SgceCronCenterIcon"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i></span>
                <div><span class="SgceEyebrow">AUTOMATIZACIÓN</span><h2>Estado de tareas programadas</h2><p>Supervisa los cinco procesos propios de SGCE desde un solo lugar.</p></div>
            </div>
            <div class="SgceCronControlesCorreo">
                <input form="SgceConfigMainForm" type="hidden" name="ControlesAvisosAcademicos" value="1">
                <div class="SgceCronCorreoGrid">
                    <label class="SgceCronReminderControl SgceCronCorreoOpcion">
                        <input form="SgceConfigMainForm" type="checkbox" name="AvisosCalificacionesActivos" value="1" <?= $PreferenciasAvisos['administracion'] ? 'checked' : '' ?>>
                        <span><strong>Avisos de calificaciones</strong><small>Cuando un grupo llega al 90 %.</small></span>
                    </label>
                    <label class="SgceCronReminderControl SgceCronCorreoOpcion">
                        <input form="SgceConfigMainForm" type="checkbox" name="AvisosPlaneacionesActivos" value="1" <?= $PreferenciasAvisos['coordinacion'] ? 'checked' : '' ?>>
                        <span><strong>Avisos de planeaciones</strong><small>Entrega, aprobación o devolución.</small></span>
                    </label>
                    <label class="SgceCronReminderControl SgceCronCorreoOpcion">
                        <input form="SgceConfigMainForm" type="checkbox" name="RecordatoriosAcademicosActivos" value="1" <?= $RecordatoriosActivosConfig ? 'checked' : '' ?>>
                        <span><strong>Recordatorios académicos</strong><small>Planeaciones y calificaciones, a <?= HGlobal($RecordatoriosDiasConfig) ?> días del cierre.</small></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="SgceCronGrid">
            <?php
            $CronIconos = ['metricas_sistema' => '📊', 'recordatorios' => '📬', 'backup_diario' => '💾', 'mantenimiento_diario' => '🛠️', 'backup_semanal' => '📦'];
            $CronHorariosCortos = ['metricas_sistema' => 'Cada minuto', 'recordatorios' => 'Cada hora · min 10', 'backup_diario' => 'Diario · 01:00', 'mantenimiento_diario' => 'Diario · 02:00'];
            foreach ($CronEstadosConfig as $CronEstado):
                $CronId = $CronEstado['Id'];
                $CronDatos = $CronEstado['Datos'];
                $CronVisual = (string)$CronEstado['EstadoVisual'];
                $CronEtiqueta = match ($CronVisual) {
                    'CORRECTO' => 'Correcto',
                    'FALLO' => 'Falló',
                    'EJECUTANDO' => 'Ejecutando',
                    'ATRASADO' => 'Atrasado',
                    default => 'Sin ejecuciones',
                };
                $CronFin = is_string($CronDatos['Fin'] ?? null) ? strtotime($CronDatos['Fin']) : false;
                $CronInicio = is_string($CronDatos['Inicio'] ?? null) ? strtotime($CronDatos['Inicio']) : false;
                $CronMostrarInicio = $CronFin === false && $CronInicio !== false;
                $CronFecha = $CronMostrarInicio ? $CronInicio : $CronFin;
            ?>
                <article class="SgceCronCard SgceCronCard--<?= HGlobal($CronId) ?> Is<?= HGlobal($CronVisual) ?>">
                    <div class="SgceCronCardTop">
                        <span class="SgceCronCardIcon SgceColorIcon" aria-hidden="true"><?= HGlobal($CronIconos[$CronId] ?? '⚙️') ?></span>
                        <span class="SgceCronBadge"><?= HGlobal($CronEtiqueta) ?></span>
                    </div>
                    <h3><?= HGlobal($CronEstado['Nombre']) ?></h3>
                    <dl>
                        <div><dt>Horario</dt><dd><?= HGlobal($CronHorariosCortos[$CronId] ?? $CronEstado['Horario']) ?></dd></div>
                        <div>
                            <dt><?= $CronMostrarInicio ? ($CronVisual === 'EJECUTANDO' ? 'Inició a las' : 'Último inicio') : 'Última ejecución' ?></dt>
                            <dd><?php if ($CronFecha !== false): ?><time datetime="<?= HGlobal(date('c', $CronFecha)) ?>"><?= HGlobal(date('d/m/Y H:i', $CronFecha)) ?></time><?php else: ?>Sin registro<?php endif; ?></dd>
                        </div>
                    </dl>
                    <details class="SgceCronDetails">
                        <summary>Ver detalle<span class="visually-hidden"> de <?= HGlobal($CronEstado['Nombre']) ?></span></summary>
                        <p><?= HGlobal($CronEstado['Descripcion']) ?></p>
                        <p><?= HGlobal($CronEstado['Horario']) ?><?php if ($CronFecha !== false): ?> · <?= HGlobal(date('H:i:s', $CronFecha)) ?><?php endif; ?></p>
                        <?php if (isset($CronDatos['DuracionMs'])): ?><p>Duración: <?= HGlobal(number_format(((int)$CronDatos['DuracionMs']) / 1000, 2)) ?> s</p><?php endif; ?>
                        <?php if (!empty($CronDatos['Mensaje'])): ?><div class="SgceCronMessage"><?= HGlobal($CronDatos['Mensaje']) ?></div><?php endif; ?>
                    </details>
                </article>
            <?php endforeach; ?>

            <?php
            $ResumenCorreo = $CronEstadosConfig['recordatorios']['Datos']['Resumen'] ?? [];
            $ResumenCorreo = is_array($ResumenCorreo) ? $ResumenCorreo : [];
            $ResumenPlan = is_array($ResumenCorreo['Planeaciones'] ?? null) ? $ResumenCorreo['Planeaciones'] : [];
            $ResumenCal = is_array($ResumenCorreo['Calificaciones'] ?? null) ? $ResumenCorreo['Calificaciones'] : [];
            $DesgloseCorreo = $ResumenPlan || $ResumenCal;
            $EnviadosCorreo = $DesgloseCorreo ? (int)($ResumenPlan['Enviados'] ?? 0) + (int)($ResumenCal['Enviados'] ?? 0) : (int)($ResumenCorreo['Enviados'] ?? 0);
            $FallidosCorreo = $DesgloseCorreo ? (int)($ResumenPlan['Fallidos'] ?? 0) + (int)($ResumenCal['Fallidos'] ?? 0) : (int)($ResumenCorreo['Fallidos'] ?? 0);
            ?>
            <article class="SgceCronCard SgceCronCard--envios">
                <div class="SgceCronCardTop">
                    <span class="SgceCronCardIcon SgceColorIcon" aria-hidden="true">✉️</span>
                    <span class="SgceCronBadge">Resumen</span>
                </div>
                <h3>Envíos de recordatorios</h3>
                <dl>
                    <div><dt>Enviados</dt><dd><?= $ResumenCorreo ? $EnviadosCorreo : 'Sin registro' ?></dd></div>
                    <div><dt>Fallidos</dt><dd><?= $ResumenCorreo ? $FallidosCorreo : 'Sin registro' ?></dd></div>
                </dl>
                <details class="SgceCronDetails">
                    <summary>Ver detalle<span class="visually-hidden"> de envíos de recordatorios</span></summary>
                    <?php if ($DesgloseCorreo): ?>
                        <div class="SgceCronMailSplit">
                            <?php foreach (['Planeaciones' => $ResumenPlan, 'Calificaciones' => $ResumenCal] as $TipoCorreo => $DatosCorreo): ?>
                                <div>
                                    <small><?= HGlobal($TipoCorreo) ?></small>
                                    <strong><?= (int)($DatosCorreo['Enviados'] ?? 0) ?> enviados</strong>
                                    <span><?= (int)($DatosCorreo['Candidatos'] ?? 0) ?> candidatos · <?= (int)($DatosCorreo['OmitidosDuplicado'] ?? 0) ?> duplicados</span>
                                    <span><?= (int)($DatosCorreo['DocentesSinCorreo'] ?? 0) ?> sin correo · <?= (int)($DatosCorreo['Fallidos'] ?? 0) ?> fallidos</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p>Candidatos: avisos que correspondían hoy. Duplicados: ya enviados. Sin correo: docentes sin correo verificado. Fallidos: envíos que el servidor de correo no completó.</p>
                    <?php else: ?>
                        <p><?= $ResumenCorreo ? 'La última ejecución solo registró un resultado combinado.' : 'Aún no hay resultados de envío.' ?></p>
                    <?php endif; ?>
                </details>
            </article>
        </div>
        <div class="SgceCronFoot"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Después de instalar la actualización, respaldo y mantenimiento mostrarán su primera ejecución cuando llegue su siguiente horario. El cron de Moodle es independiente y no aparece aquí.</span></div>
    </section>

    <form method="post" id="SgceConfigMainForm" class="SgceConfigFormRedisenada SgceConfigGridRedisenada">
        <?= CampoCsrf() ?>
        <div class="SgceConfigTwoColumns">
        <div class="SgceConfigLeftCol">
        <section class="SgceConfigCard SgceConfigCardWide SgceConfigSchoolCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">🏫</span></span>
                <div><h2>Datos de la escuela</h2><p>Esta información aparece en boletas, reportes y pantallas públicas.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigNombreEscuela">Nombre oficial</label><input class="form-control FormControl InputUpper" name="NombreEscuela" id="SgceConfigNombreEscuela" value="<?= HGlobal($Config['NombreEscuela']) ?>" required></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigClaveCentroTrabajo">CCT / Clave</label><input class="form-control FormControl InputUpper" name="ClaveCentroTrabajo" id="SgceConfigClaveCentroTrabajo" value="<?= HGlobal($Config['ClaveCentroTrabajo']) ?>"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigDirectorNombre">Director(a)</label><input class="form-control FormControl InputUpper" name="DirectorNombre" id="SgceConfigDirectorNombre" value="<?= HGlobal($Config['DirectorNombre']) ?>"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigMunicipioEstado">Municipio y estado</label><input class="form-control FormControl InputUpper" name="MunicipioEstado" id="SgceConfigMunicipioEstado" value="<?= HGlobal($Config['MunicipioEstado']) ?>"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigTelefonoEscuela">Teléfono</label><input class="form-control FormControl InputDigits" name="TelefonoEscuela" id="SgceConfigTelefonoEscuela" value="<?= HGlobal($Config['TelefonoEscuela']) ?>" inputmode="numeric" maxlength="15" pattern="\d{0,15}"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigCorreoEscuela">Correo institucional</label><input class="form-control FormControl" type="email" name="CorreoEscuela" id="SgceConfigCorreoEscuela" value="<?= HGlobal($Config['CorreoEscuela']) ?>" maxlength="120" required><small class="text-muted fw-semibold">Correo de contacto de la escuela para reportes y datos institucionales.</small></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigLemaInstitucional">Lema o leyenda inferior</label><input class="form-control FormControl" name="LemaInstitucional" id="SgceConfigLemaInstitucional" value="<?= HGlobal($Config['LemaInstitucional']) ?>"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="ColorInstitucional">Color institucional</label><div class="SgceColorControl"><input class="form-control FormControl" type="color" name="ColorInstitucional" id="ColorInstitucional" value="<?= HGlobal(SgceNormalizarColorHex($Config['ColorInstitucional'] ?? '#97051E')) ?>"><span id="ColorInstitucionalTexto"><?= HGlobal(SgceNormalizarColorHex($Config['ColorInstitucional'] ?? '#97051E')) ?></span></div></div>
            </div>
        </section>

        <section class="SgceConfigCard SgceConfigCardWide SgceConfigAcademicCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">🧭</span></span>
                <div>
                    <h2>Estructura académica</h2>
                    <p>Define si el sistema trabajará como primaria, secundaria, bachillerato, universidad, maestría, doctorado o curso. El módulo de migración usará esta estructura académica.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="SgceFieldLabel" for="SgceConfigNombreOfertaAcademica">Nombre de la oferta educativa</label>
                    <input class="form-control FormControl InputUpper" name="NombreOfertaAcademica" id="SgceConfigNombreOfertaAcademica" value="<?= HGlobal($Config['NombreOfertaAcademica'] ?? ($OfertaActivaConfig['Nombre'] ?? 'SECUNDARIA')) ?>" maxlength="140" required>
                </div>
                <div class="col-md-6">
                    <label class="SgceFieldLabel" for="SgceConfigNivelEducativo">Nivel educativo</label>
                    <select name="NivelEducativo" id="SgceConfigNivelEducativo" class="form-select FormControl" data-sgce-select="neutral" aria-label="Nivel educativo" required>
                        <?php foreach(SgceNivelEducativoOpciones() as $ClaveNivel => $TextoNivel): ?>
                            <option value="<?= HGlobal($ClaveNivel) ?>" <?= $NivelEducativoConfig === $ClaveNivel ? 'selected' : '' ?>><?= HGlobal($TextoNivel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 SgceAcademicOrgField">
                    <label class="SgceFieldLabel" for="SgceConfigTipoPeriodizacion">Organización académica</label>
                    <select name="TipoPeriodizacion" id="SgceConfigTipoPeriodizacion" class="form-select FormControl" data-sgce-select="neutral" aria-label="Organización académica" required>
                        <?php foreach(SgceTipoPeriodizacionOpciones() as $ClaveTipo => $TextoTipo): ?>
                            <option value="<?= HGlobal($ClaveTipo) ?>" <?= $TipoPeriodizacionConfig === $ClaveTipo ? 'selected' : '' ?>><?= HGlobal($TextoTipo) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 SgceAcademicStagesField">
                    <label class="SgceFieldLabel" for="SgceConfigTotalEtapas">Cantidad de <?= HGlobal($EtiquetaEtapaUiMinus) ?>s / etapas</label>
                    <input class="form-control FormControl InputDigits" name="TotalEtapas" id="SgceConfigTotalEtapas" value="<?= HGlobal((string)$TotalEtapasConfig) ?>" min="1" max="20" maxlength="2" inputmode="numeric" required>
                </div>
                <div class="col-12 SgcePrettyCheckWrap SgceAcademicProgramsCheckFull">
                    <label class="SgcePrettyCheck SgcePrettyCheckHorizontal">
                        <input class="form-check-input" type="checkbox" name="UsaProgramas" value="1" <?= $UsaProgramasConfig ? 'checked' : '' ?>>
                        <span><strong>Usa programas educativos</strong><small>Programas, especialidades o posgrados</small></span>
                    </label>
                </div>
                <div class="col-12 SgceProgramasTextareaWrap">
                    <label class="SgceFieldLabel" for="SgceConfigProgramasIniciales">Programas educativos iniciales opcionales</label>
                    <textarea class="form-control FormControl InputUpper SgceProgramasDependiente" name="ProgramasIniciales" id="SgceConfigProgramasIniciales" rows="2" placeholder="Ejemplo: INFORMÁTICA, CONTABILIDAD, ENFERMERÍA" <?= $UsaProgramasConfig ? '' : 'disabled' ?>><?php $ProgramasVisiblesConfig = array_values(array_filter(array_column($ProgramasConfig, 'Nombre'), static fn($P) => $P !== 'GENERAL')); if (!empty($ProgramasVisiblesConfig)) { echo HGlobal(implode(', ', $ProgramasVisiblesConfig)); } ?></textarea>
                    <small class="text-muted fw-semibold SgceProgramasHelp <?= $UsaProgramasConfig ? '' : 'SgceMuted' ?>">Activa “Usa programas educativos” para capturar programas. En primaria/secundaria puedes dejarlo desactivado.</small>
                </div>
            </div>
        </section>

        <section class="SgceConfigCard SgceConfigCardWide SgceConfigMailCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">📧</span></span>
                <div><h2>Correo y notificaciones</h2><p>Configuración técnica y diagnóstico del correo utilizado por SGCE.</p></div>
            </div>
            <div class="SgceConfigMailGrid">
                <div class="SgceConfigMailPane">
                    <div class="SgceConfigMailPaneTitle"><i class="fa-solid fa-at" aria-hidden="true"></i><span>Remitente del sistema</span></div>
                    <label class="SgceFieldLabel" for="SgceConfigCorreoSistema">Correo remitente SGCE</label>
                    <input class="form-control FormControl" id="SgceConfigCorreoSistema" type="email" name="CorreoSistema" value="<?= HGlobal($Config['CorreoSistema'] ?? 'relay@cheosoft.com') ?>" maxlength="190" required>
                    <small class="SgceConfigMailHelp">Se utiliza para verificación, recuperación y notificaciones. Primero guarda cualquier cambio antes de realizar una prueba.</small>
                    <?php if (!empty($Config['CorreoPruebaExitosaEn'])): ?>
                        <span class="SgceConfigMailStatus"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Última prueba aceptada: <?= HGlobal($Config['CorreoPruebaExitosaEn']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="SgceConfigMailPane SgceConfigMailTestPane">
                    <div class="SgceConfigMailPaneTitle"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span>Prueba de entrega</span></div>
                    <label class="SgceFieldLabel" for="SgceConfigCorreoPrueba">Correo de destino</label>
                    <input class="form-control FormControl" id="SgceConfigCorreoPrueba" type="email" name="CorreoPruebaDestino" maxlength="190" placeholder="destino@gmail.com">
                    <button class="SgceUtilityPetrolBtn SgceSemanticBtn SgceBtnUtility" type="submit" name="AccionConfig" value="ProbarCorreo" formnovalidate><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span>Enviar correo de prueba</span></button>
                    <small class="SgceConfigMailHelp">La prueba utiliza el remitente que ya está guardado en SGCE.</small>
                </div>
            </div>
            <div class="SgceConfigMailTechnical"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>Las credenciales SMTP permanecen en Hestia/Exim/IONOS. SGCE no almacena la contraseña del relay.</span></div>
        </section>

        </div>

        <div class="SgceConfigRightCol">

        <section class="SgceConfigCard SgceConfigCardWide SgceConfigAcademicCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">⚙️</span></span>
                <div><h2>Parámetros multinivel</h2><p>Turnos, escala de calificaciones y matrícula automática para adaptar SGCE a distintas instituciones.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-12"><label class="SgceFieldLabel" for="SgceConfigTurnosDisponibles">Turnos disponibles</label><textarea class="form-control FormControl InputUpper" name="TurnosDisponibles" id="SgceConfigTurnosDisponibles" rows="3" placeholder="MATUTINO
VESPERTINO
NOCTURNO"><?= HGlobal($TurnosDisponiblesConfigTexto) ?></textarea><small class="text-muted fw-semibold">Un turno por línea. Ejemplo: MATUTINO, VESPERTINO, NOCTURNO, SABATINO, EN LÍNEA.</small></div>
                <div class="col-md-4"><label class="SgceFieldLabel SgceFieldLabelMulti" for="SgceConfigCalificacionMinima">Calificación mínima</label><input class="form-control FormControl" type="number" step="0.01" min="0" max="100" name="CalificacionMinima" id="SgceConfigCalificacionMinima" value="<?= HGlobal((string)$CalificacionConfigUi['Minima']) ?>"></div>
                <div class="col-md-4"><label class="SgceFieldLabel SgceFieldLabelMulti" for="SgceConfigCalificacionAprobatoria">Calificación aprobatoria</label><input class="form-control FormControl" type="number" step="0.01" min="0" max="100" name="CalificacionAprobatoria" id="SgceConfigCalificacionAprobatoria" value="<?= HGlobal((string)$CalificacionConfigUi['Aprobatoria']) ?>"></div>
                <div class="col-md-4"><label class="SgceFieldLabel SgceFieldLabelMulti" for="SgceConfigCalificacionMaxima">Calificación máxima</label><input class="form-control FormControl" type="number" step="0.01" min="0" max="100" name="CalificacionMaxima" id="SgceConfigCalificacionMaxima" value="<?= HGlobal((string)$CalificacionConfigUi['Maxima']) ?>"></div>
                <div class="col-md-6"><label class="SgcePrettyCheck"><input class="form-check-input" type="checkbox" name="CalificacionDecimales" value="1" <?= !empty($CalificacionConfigUi['Decimales']) ? 'checked' : '' ?>><span><strong>Permitir decimales</strong><small>Ejemplo: 8.5 o 92.75</small></span></label></div>
                <div class="col-md-6"><label class="SgcePrettyCheck"><input class="form-check-input" type="checkbox" name="MatriculaAutomatica" id="SgceConfigMatriculaAutomatica" value="1" <?= $MatriculaAutomaticaConfig ? 'checked' : '' ?>><span><strong>Matrícula automática</strong><small>Generar folio si no se captura manualmente</small></span></label></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigMatriculaPrefijo">Prefijo de matrícula</label><input class="form-control FormControl InputUpperAscii SgceMatriculaDependiente" name="MatriculaPrefijo" id="SgceConfigMatriculaPrefijo" value="<?= HGlobal($MatriculaPrefijoConfig) ?>" maxlength="12" pattern="[A-Z0-9]{2,12}" placeholder="SGCE" data-sgce-matricula-campo="1"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigMatriculaEjemplo">Formato generado</label><input class="form-control FormControl SgceMatriculaDependiente" id="SgceConfigMatriculaEjemplo" value="<?= HGlobal($MatriculaPrefijoConfig . '-' . date('Y') . '-000001') ?>" readonly data-sgce-matricula-campo="1"><small class="text-muted fw-semibold SgceMatriculaHelp">Solo se usa si Matrícula automática está activada.</small></div>
            </div>
        </section>

        <section class="SgceConfigCard SgceConfigCycleCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">📅</span></span>
                <div><h2>Ciclo activo</h2><p>Rango usado para asistencias, reportes y estadísticas.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-12"><label class="SgceFieldLabel" for="SgceConfigCicloNombre">Nombre del ciclo</label><input class="form-control FormControl InputUpper" name="CicloNombre" id="SgceConfigCicloNombre" value="<?= HGlobal($CicloActivo['Nombre'] ?? '') ?>" maxlength="40" required></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigFechaInicio">Fecha inicio</label><input class="form-control FormControl" type="date" data-sgce-fecha name="FechaInicio" id="SgceConfigFechaInicio" value="<?= HGlobal($CicloActivo['FechaInicio'] ?? '') ?>" required></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigFechaFin">Fecha fin</label><input class="form-control FormControl" type="date" data-sgce-fecha name="FechaFin" id="SgceConfigFechaFin" value="<?= HGlobal($CicloActivo['FechaFin'] ?? '') ?>" required></div>
            </div>
        </section>

        <section class="SgceConfigCard SgceConfigPeriodsCard">
            <div class="SgceConfigHead">
                <span><span class="SgceColorIcon" aria-hidden="true">📋</span></span>
                <div><h2>Periodos y planeaciones</h2><p>Los periodos ya no son fijos. SGCE los crea según la oferta educativa y el ciclo activo.</p></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigPeriodosCantidad">Cantidad de periodos</label><input class="form-control FormControl InputDigits" name="PeriodosCantidad" id="SgceConfigPeriodosCantidad" value="<?= HGlobal((string)$PeriodosCantidadConfig) ?>" required min="1" max="12" maxlength="2" inputmode="numeric"></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigPeriodosNombreBase">Nombre base</label><input class="form-control FormControl InputUpper" name="PeriodosNombreBase" id="SgceConfigPeriodosNombreBase" value="<?= HGlobal($PeriodosNombreBaseConfig) ?>" maxlength="60" required placeholder="PARCIAL / TRIMESTRE / UNIDAD"></div>
                <div class="col-12"><label class="SgceFieldLabel" for="SgceConfigPeriodosModo">Modo de periodos</label><select class="form-select FormControl" name="PeriodosModo" id="SgceConfigPeriodosModo" data-sgce-select="neutral" aria-label="Modo de periodos"><option value="AUTOMATICO" <?= $PeriodosModoConfig === 'AUTOMATICO' ? 'selected' : '' ?>>Automático</option><option value="PERSONALIZADO" <?= $PeriodosModoConfig === 'PERSONALIZADO' ? 'selected' : '' ?>>Personalizado</option></select></div>
                <div class="col-12"><label class="SgceFieldLabel" for="SgceConfigPeriodosPersonalizados">Periodos personalizados</label><textarea class="form-control FormControl InputUpper SgcePeriodosPersonalizadosDependiente" name="PeriodosPersonalizados" id="SgceConfigPeriodosPersonalizados" rows="3" placeholder="PARCIAL 1, PARCIAL 2, ORDINARIO" <?= $PeriodosModoConfig === 'PERSONALIZADO' ? '' : 'disabled' ?>><?= HGlobal($PeriodosModoConfig === 'PERSONALIZADO' ? $PeriodosPersonalizadosConfig : '') ?></textarea><small class="text-muted fw-semibold SgcePeriodosPersonalizadosHelp <?= $PeriodosModoConfig === 'PERSONALIZADO' ? '' : 'SgceMuted' ?>">Solo se captura cuando el modo de periodos está en personalizado.</small></div>
                <div class="col-12"><label class="SgcePrettyCheck"><input class="form-check-input" type="checkbox" name="UsaPlaneaciones" value="1" <?= $UsaPlaneacionesConfig ? 'checked' : '' ?>><span><strong>La institución usa planeaciones</strong><small>Control de entregas por materia</small></span></label></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigTipoPlaneacion">Tipo de planeación</label><select class="form-select FormControl SgcePlaneacionesDependiente" name="TipoPlaneacion" id="SgceConfigTipoPlaneacion" data-sgce-select="neutral" aria-label="Tipo de planeación" <?= $UsaPlaneacionesConfig ? '' : 'disabled' ?>><option value="CICLO" <?= $TipoPlaneacionConfig === 'CICLO' ? 'selected' : '' ?>>Por ciclo</option><option value="PERIODO" <?= $TipoPlaneacionConfig === 'PERIODO' ? 'selected' : '' ?>>Por periodo de evaluación</option><option value="UNIDAD" <?= $TipoPlaneacionConfig === 'UNIDAD' ? 'selected' : '' ?>>Por unidad/tema</option><option value="SEMANA" <?= $TipoPlaneacionConfig === 'SEMANA' ? 'selected' : '' ?>>Semanal</option></select></div>
                <div class="col-md-6"><label class="SgceFieldLabel" for="SgceConfigPlaneacionesCantidad">Planeaciones a entregar</label><input class="form-control FormControl InputDigits SgcePlaneacionesDependiente" name="PlaneacionesCantidad" id="SgceConfigPlaneacionesCantidad" value="<?= HGlobal((string)$PlaneacionesCantidad) ?>" <?= $UsaPlaneacionesConfig ? 'required' : 'disabled' ?> min="1" max="12" maxlength="2" inputmode="numeric"><small class="text-muted fw-semibold SgcePlaneacionesHelp <?= $UsaPlaneacionesConfig ? '' : 'SgceMuted' ?>">Se solicitará la cantidad configurada de planeaciones por materia durante el ciclo escolar.</small></div>
            </div>
        </section>
        </div>
        </div>

        <section class="SgceConfigActions SgceConfigActionsInline SgceConfigActionsFull">
            <div>
                <strong><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Cambios globales</strong>
                <span>Al guardar se actualizan reportes, boletas, consulta pública y paneles.</span>
            </div>
            <button type="submit" id="BtnGuardarConfiguracionVerdeMetalico" class="SgceConfigSave BtnConfiguracionGuardarMetalico"><span class="SgceColorIcon" aria-hidden="true">💾</span> Guardar todos los cambios</button>
        </section>
    </form>

</div>
<?= SgceLayoutSharedJs(['assets/js/shared/theme.js', 'assets/js/admin/AdminSearchableSelects.js', 'assets/js/ConfiguracionAdmin.js', 'assets/js/shared/fecha.js']) ?>
</body>
</html>
