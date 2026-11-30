<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
        <?php if ($TabActual === 'inicio'): ?>
<div class="tab-pane fade show active SgceActivePane" id="inicio">
            <?php
                $DashboardFechaHoy = date('d/m/Y');
                $DashboardCicloNombre = trim((string)($CicloActivo['Nombre'] ?? 'CICLO NO CONFIGURADO'));
                $DashboardEstadoTexto = 'Sin pases de lista hoy';
                $DashboardEstadoClase = 'StatusNeutral';
                if ((int)$AsistenciasHoy > 0 && (int)$FaltasHoy > 0) {
                    $DashboardEstadoTexto = 'Actividad con incidencias';
                    $DashboardEstadoClase = 'StatusWarning';
                } elseif ((int)$AsistenciasHoy > 0) {
                    $DashboardEstadoTexto = 'Asistencia registrada';
                    $DashboardEstadoClase = 'StatusOk';
                }

                $DashboardKpis = [
                    ['Promedio general', $PromedioGeneral, '⭐', 'KpiGold', 'Ciclo activo'],
                    ['Maestros activos', $TotalMaestrosActivos, '👨‍🏫', 'KpiGreen', 'Docentes disponibles'],
                    ['Grupos activos', $TotalGruposActivos, '👥', 'KpiCyan', 'Etapa académica y turno'],
                    ['Alumnos activos', $TotalAlumnosActivos, '📚', 'KpiBlue', 'Inscritos vigentes'],
                    ['Asistencias hoy', $AsistenciasHoy, '✅', 'KpiAttendance', 'Registros del día'],
                    ['Faltas hoy', $FaltasHoy, '❌', 'KpiSoftRed', 'Incidencias actuales'],
                    ['Reportes hoy', $ConductaHoy, '🧭', 'KpiAttendance', 'Conducta y disciplina']
                ];
            ?>

            <div class="DashboardTopPro">
                <section class="DashboardAccessPanel">
                    <div class="DashboardSectionHeader">
                        <div>
                            <span class="DashboardSectionKicker"><i class="fa-solid fa-grip" aria-hidden="true"></i> Accesos rápidos</span>
                            <h2>Panel principal</h2>
                        </div>
                        <span class="DashboardMiniBadge"><?= $EsAdmin ? '17 módulos' : '10 módulos' ?></span>
                    </div>

                    <div class="DashboardModuleGridPro ModulosRecomendados">
                        <a href="AvisosAdmin.php" class="DashboardModuleCard DashboardModuleAnuncios">
                            <span class="SgceColorIcon" aria-hidden="true">📣</span>
                            <span>Anuncios</span>
                            <small>Comunicados</small>
                        </a>
                        <?php if (SgcePuedeAdministrarPeriodos($UserSession)): ?>
                        <a href="PeriodosAdmin.php" class="DashboardModuleCard DashboardModulePeriodos">
                            <span class="SgceColorIcon" aria-hidden="true">📅</span>
                            <span>Periodos</span>
                            <small>Ciclos</small>
                        </a>
                        <?php endif; ?>
                        <a href="Admin.php?Tab=maestros" class="DashboardModuleCard DashboardModuleMaestros">
                            <span class="SgceColorIcon" aria-hidden="true">👨‍🏫</span>
                            <span>Maestros</span>
                            <small>Docentes</small>
                        </a>
                        <a href="Admin.php?Tab=grupos" class="DashboardModuleCard DashboardModuleGrupos">
                            <span class="SgceColorIcon" aria-hidden="true">👥</span>
                            <span>Grupos</span>
                            <small>Etapa y turno</small>
                        </a>
                        <a href="Admin.php?Tab=materias" class="DashboardModuleCard DashboardModuleAsignaciones">
                            <span class="SgceColorIcon" aria-hidden="true">📘</span>
                            <span>Materias</span>
                            <small>Horas por grupo</small>
                        </a>
                        <a href="Admin.php?Tab=alumnos" class="DashboardModuleCard DashboardModuleAlumnos">
                            <span class="SgceColorIcon" aria-hidden="true">📚</span>
                            <span>Alumnos</span>
                            <small>Inscripciones</small>
                        </a>
                        <a href="Admin.php?Tab=asignaciones" class="DashboardModuleCard DashboardModuleAsignaciones">
                            <span class="SgceColorIcon" aria-hidden="true">📖</span>
                            <span>Asignaciones</span>
                            <small>Materias</small>
                        </a>
                        <a href="Admin.php?Tab=expedientes" class="DashboardModuleCard DashboardModuleExpedientes">
                            <span class="SgceColorIcon" aria-hidden="true">📁</span>
                            <span>Expedientes</span>
                            <small>Alumnos</small>
                        </a>

                        <a href="ConductaAdmin.php" class="DashboardModuleCard DashboardModuleConducta">
                            <span class="SgceColorIcon" aria-hidden="true">🧭</span>
                            <span>Conducta</span>
                            <small>Disciplina</small>
                        </a>
                        <a href="ReportesAdmin.php" class="DashboardModuleCard DashboardModuleReportes">
                            <span class="SgceColorIcon" aria-hidden="true">📈</span>
                            <span>Reportes</span>
                            <small>Centro</small>
                        </a>
                        <?php if (SgcePuedeVerActividad($UserSession)): ?>
                        <a href="ActividadAdmin.php" class="DashboardModuleCard DashboardModuleReportes">
                            <span class="SgceColorIcon" aria-hidden="true">📡</span>
                            <span>Actividad</span>
                            <small>Uso y cumplimiento</small>
                        </a>
                        <?php endif; ?>
                        <a href="PlaneacionesAdmin.php" class="DashboardModuleCard DashboardModulePlaneaciones">
                            <span class="SgceColorIcon" aria-hidden="true">☁️</span>
                            <span>Planeaciones</span>
                            <small>Docentes</small>
                        </a>
                        <?php if (SgcePuedeGestionarUsuarios($UserSession)): ?>
                        <a href="UsuariosAdmin.php" class="DashboardModuleCard DashboardModuleUsuarios">
                            <span class="SgceColorIcon" aria-hidden="true">⚙️</span>
                            <span>Usuarios</span>
                            <small>Roles</small>
                        </a>
                        <?php endif; ?>
                        <?php if (SgcePuedeRespaldos($UserSession)): ?>
                        <a href="RestaurarBD.php" class="DashboardModuleCard DashboardModuleRespaldos">
                            <span class="SgceColorIcon" aria-hidden="true">💾</span>
                            <span>Respaldos</span>
                            <small>Datos</small>
                        </a>
                        <?php endif; ?>
                        <?php if (SgcePuedeMigrarCicloEscolar($UserSession)): ?>
                        <a href="MigracionAdmin.php" class="DashboardModuleCard DashboardModulePeriodos">
                            <span class="SgceColorIcon" aria-hidden="true">🔁</span>
                            <span>Migración</span>
                            <small>Cierre de ciclo</small>
                        </a>
                        <?php endif; ?>
                        <?php if (SgcePuedeConfigurarSistema($UserSession)): ?>
                        <a href="ConfiguracionAdmin.php" class="DashboardModuleCard DashboardModuleConfiguracion">
                            <span class="SgceColorIcon" aria-hidden="true">🏫</span>
                            <span>Configuración</span>
                            <small>Escuela</small>
                        </a>
                        <?php endif; ?>
                        <?php if (SgcePuedeBitacora($UserSession)): ?>
                        <a href="Admin.php?Tab=bitacora" class="DashboardModuleCard DashboardModuleBitacora">
                            <span class="SgceColorIcon" aria-hidden="true">🛡️</span>
                            <span>Bitácora</span>
                            <small>Movimientos</small>
                        </a>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="DashboardSummaryPanel">
                    <div class="DashboardSectionHeader">
                        <div>
                            <span class="DashboardSectionKicker"><i class="fa-solid fa-chart-simple" aria-hidden="true"></i> Monitoreo escolar</span>
                            <h2>Resumen general</h2>
                        </div>
                        <span class="DashboardMiniBadge DashboardCycleBadge"><?= htmlspecialchars($DashboardCicloNombre, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="DashboardKpiGrid">
                        <article class="DashboardKpiCard DashboardDateCard">
                            <div class="DashboardKpiIcon"><span class="SgceColorIcon" aria-hidden="true">📅</span></div>
                            <div class="DashboardKpiValue"><?= htmlspecialchars($DashboardFechaHoy, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="DashboardKpiLabel">Estado del día</div>
                            <div class="DashboardKpiHint DashboardDateStatus <?= htmlspecialchars($DashboardEstadoClase, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($DashboardEstadoTexto, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </article>
                        <?php foreach($DashboardKpis as $Kpi): ?>
                            <article class="DashboardKpiCard <?= htmlspecialchars($Kpi[3], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="DashboardKpiIcon"><span class="SgceColorIcon" aria-hidden="true"><?= htmlspecialchars($Kpi[2], ENT_QUOTES, 'UTF-8') ?></span></div>
                                <div class="DashboardKpiValue"><?= htmlspecialchars((string)$Kpi[1], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="DashboardKpiLabel"><?= htmlspecialchars($Kpi[0], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="DashboardKpiHint"><?= htmlspecialchars($Kpi[4], ENT_QUOTES, 'UTF-8') ?></div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <div class="row g-3 DashboardRiskRow">

                <div class="col-12">
                    <section class="card card-custom DashboardRiskPro">
                        <div class="DashboardRiskHeader">
                            <div>
                                <span class="DashboardSectionKicker DashboardRiskKicker"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Seguimiento preventivo</span>
                                <h2>Alumnos con mayor riesgo académico y de asistencia</h2>
                                <p>
                                    El riesgo se calcula con faltas, retardos y promedio menor a 7 dentro del ciclo activo.
                                </p>
                            </div>
                            <span class="DashboardRiskCount"><?= count($AlumnosRiesgo) ?> registros</span>
                        </div>

                        <?php if (count($AlumnosRiesgo) === 0): ?>
                            <div class="DashboardRiskEmpty">
                                <div class="DashboardRiskEmptyIcon"><span class="SgceColorIcon" aria-hidden="true">✅</span></div>
                                <div>
                                    <strong>Sin alumnos en riesgo por ahora</strong>
                                    <span>Cuando existan faltas, retardos o promedios bajos, aparecerán aquí automáticamente.</span>
                                </div>
                            </div>
                        <?php else: ?>
                        <div class="table-responsive DashboardRiskTableWrap">
                            <table class="table table-hover align-middle text-center DashboardRiskTable">
                                <thead>
                                    <tr>
                                        <th>Alumno</th>
                                        <th>Grupo</th>
                                        <th>Turno</th>
                                        <th>Prom.</th>
                                        <th>Faltas</th>
                                        <th>Retardos</th>
                                        <th>Nivel</th>
                                        <th>Motivo</th>
                                        <th>Puntos</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach($AlumnosRiesgo as $R): ?>
                                    <?php
                                        $TurnoRiesgo = strtoupper(trim((string)$R['Turno']));
                                        $ClaseTurno = match ($TurnoRiesgo) {
                                            'MATUTINO' => 'DashboardRiskTag--azul',
                                            'VESPERTINO' => 'DashboardRiskTag--violeta',
                                            default => '',
                                        };
                                        $PromedioRiesgo = $R['Promedio'];
                                        $ClasePromedio = match (true) {
                                            $PromedioRiesgo === null => '',
                                            (float)$PromedioRiesgo < 7 => 'DashboardRiskTag--rojo',
                                            (float)$PromedioRiesgo < 9 => 'DashboardRiskTag--naranja',
                                            default => 'DashboardRiskTag--verde',
                                        };
                                        $FaltasRiesgo = (int)$R['Faltas'];
                                        $RetardosRiesgo = (int)$R['Retardos'];
                                        // Un conteo alcanza rojo al aportar por sí solo los 10 puntos de riesgo alto.
                                        $ClaseFaltas = $FaltasRiesgo === 0 ? 'DashboardRiskTag--verde' : ($FaltasRiesgo >= 4 ? 'DashboardRiskTag--rojo' : 'DashboardRiskTag--naranja');
                                        $ClaseRetardos = $RetardosRiesgo === 0 ? 'DashboardRiskTag--verde' : ($RetardosRiesgo >= 10 ? 'DashboardRiskTag--rojo' : 'DashboardRiskTag--naranja');
                                        $ClaseNivelRiesgo = match ($R['NivelRiesgo']) {
                                            'ALTO' => 'DashboardRiskTag--rojo',
                                            'MEDIO' => 'DashboardRiskTag--naranja',
                                            'BAJO' => 'DashboardRiskTag--azul',
                                            default => '',
                                        };
                                    ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($R['NombreCompleto']) ?></td>
                                        <td><?= htmlspecialchars($R['Grado'].' '.$R['Grupo']) ?></td>
                                        <td><span class="badge DashboardRiskTag <?= $ClaseTurno ?>"><?= htmlspecialchars($R['Turno']) ?></span></td>
                                        <td><span class="badge DashboardRiskTag DashboardRiskTag--numero <?= $ClasePromedio ?>"><?= $PromedioRiesgo !== null ? htmlspecialchars($PromedioRiesgo) : 'S/C' ?></span></td>
                                        <td><span class="badge DashboardRiskTag DashboardRiskTag--numero <?= $ClaseFaltas ?>"><?= $FaltasRiesgo ?></span></td>
                                        <td><span class="badge DashboardRiskTag DashboardRiskTag--numero <?= $ClaseRetardos ?>"><?= $RetardosRiesgo ?></span></td>
                                        <td><span class="badge DashboardRiskTag <?= $ClaseNivelRiesgo ?>"><?= htmlspecialchars($R['NivelRiesgo']) ?></span></td>
                                        <td><span class="badge DashboardRiskTag DashboardRiskTag--motivo"><?= htmlspecialchars($R['MotivoRiesgo'] !== '' ? $R['MotivoRiesgo'] : 'SIN MOTIVO') ?></span></td>
                                        <td><span class="badge DashboardRiskTag DashboardRiskTag--numero"><?= htmlspecialchars($R['PuntajeRiesgo']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </section>
                </div>
            </div>
        </div>

        

        
<?php endif; ?>
