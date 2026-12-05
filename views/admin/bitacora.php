<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
?>
<?php if ($PuedeVerBitacora && $TabActual === 'bitacora'): ?>
                <div class="tab-pane fade show active SgceActivePane" id="bitacora">
                    <div class="card card-custom p-4 SgceBitacoraCard">
                        <div class="SgceBitacoraHead">
                            <div class="SgceBitacoraTitle">
                                <span class="SgceBitacoraIcon"><span class="SgceColorIcon" aria-hidden="true">🕘</span></span>
                                <h4>BITÁCORA DE MOVIMIENTOS</h4>
                            </div>

                            <form method="GET" class="SgceBitacoraToolbarForm SgceServerFilterBar" data-sgce-server-filter="1">
                                <input type="hidden" name="Tab" value="bitacora">
                                <input type="hidden" name="PagBitacora" value="1">

                                <div class="SgceBitacoraToolbarRow" aria-label="Búsqueda, filtros y acciones de bitácora">
                                    <div class="SgceSearchBox SgceSearchBoxSmall SgceBitacoraSearch">
                                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                        <input type="text" id="SearchBitacora" name="BuscarBitacora" value="<?= htmlspecialchars((string)($FiltroBitacora['buscar'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar movimiento..." aria-label="Buscar movimiento">
                                    </div>

                                    <select name="AccionFiltro" data-sgce-select-palette="neutral" data-sgce-search-panel-width="264" class="form-select form-select-sm SgceQuickFilter SgceBitacoraSelect" data-sgce-searchable-select="1" data-sgce-searchable-fixed="1" data-sgce-search-placeholder="Buscar acción..." aria-label="Filtrar bitácora por acción">
                                        <option value="">Acción</option>
                                        <?php foreach($BitacoraAccionesFiltro as $AccionFiltroItem): ?>
                                            <option value="<?= htmlspecialchars($AccionFiltroItem, ENT_QUOTES, 'UTF-8') ?>"<?= $SgceSelected($FiltroBitacora['accion'] ?? '', $AccionFiltroItem) ?>><?= htmlspecialchars($AccionFiltroItem, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <select name="UsuarioIdFiltro" data-sgce-select-palette="neutral" data-sgce-search-panel-width="300" data-sgce-remote-options="bitacora-usuarios" class="form-select form-select-sm SgceQuickFilter SgceBitacoraSelect SgceBitacoraSelectUsuario" data-sgce-searchable-select="1" data-sgce-searchable-fixed="1" data-sgce-search-placeholder="Buscar nombre de usuario..." aria-label="Filtrar bitácora por usuario">
                                        <option value="">Usuario</option>
                                        <?php foreach($BitacoraUsuariosFiltro as $UsuarioFiltroItem): ?>
                                            <option value="<?= (int)$UsuarioFiltroItem['Id'] ?>"<?= $SgceSelected($FiltroBitacora['usuario_id'] ?? '', (int)$UsuarioFiltroItem['Id']) ?>><?= htmlspecialchars($UsuarioFiltroItem['NombreCompleto'], ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <div class="SgceBitacoraDateField">
                                        <label for="BitacoraDesde">Desde</label>
                                        <input type="date" data-sgce-fecha id="BitacoraDesde" name="DesdeFiltro" value="<?= htmlspecialchars((string)($FiltroBitacora['desde'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="SgceQuickFilter" aria-label="Desde">
                                    </div>

                                    <div class="SgceBitacoraDateField">
                                        <label for="BitacoraHasta">Hasta</label>
                                        <input type="date" data-sgce-fecha id="BitacoraHasta" name="HastaFiltro" value="<?= htmlspecialchars((string)($FiltroBitacora['hasta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="SgceQuickFilter" aria-label="Hasta">
                                    </div>

                                    <a class="SgceClearFiltersBtn SgceBitacoraClear" href="Admin.php?Tab=bitacora" title="Limpiar filtros">
                                        <i class="fa-solid fa-eraser" aria-hidden="true"></i><span>Limpiar</span>
                                    </a>

                                    <div class="SgceBitacoraExport">
                                        <?= SgceReporteBotones('bitacora', [
                                            'BuscarBitacora'=>$FiltroBitacora['buscar']??'', 'AccionFiltro'=>$FiltroBitacora['accion']??'',
                                            'UsuarioIdFiltro'=>$FiltroBitacora['usuario_id']??0, 'DesdeFiltro'=>$FiltroBitacora['desde']??'',
                                            'HastaFiltro'=>$FiltroBitacora['hasta']??''
                                        ]) ?>
                                    </div>

                                    <?php require __DIR__ . '/partials/bitacora_count.php'; ?>
                                </div>
                            </form>
                        </div>

                        <div class="SgceInfoBanner mb-4">
                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            <span>Esta pantalla registra movimientos importantes. Por rendimiento se muestra por defecto el rango de los últimos 30 días; puedes ampliar el rango hasta 370 días por consulta.</span>
                        </div>

                        <div class="table-responsive SgceTableWrap">
                            <table class="table table-hover align-middle text-center SgceBitacoraTable" id="TableBitacora" data-sgce-server-paged="1">
                                <colgroup>
                                    <col class="SgceBitColFecha">
                                    <col class="SgceBitColUsuario">
                                    <col class="SgceBitColRol">
                                    <col class="SgceBitColAccion">
                                    <col class="SgceBitColTabla">
                                    <col class="SgceBitColRegistro">
                                    <col class="SgceBitColDetalle">
                                    <col class="SgceBitColIp">
                                </colgroup>
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                        <th>Rol</th>
                                        <th scope="col" class="SgceBitacoraAccionCol">Acción</th>
                                        <th>Tabla</th>
                                        <th>Registro</th>
                                        <th>Detalle</th>
                                        <th>IP</th>
                                    </tr>
                                </thead>
                                <tbody data-sgce-partial-tbody="bitacora">
                                    <?php require __DIR__ . '/partials/bitacora_tbody.php'; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="SgcePartialPager" data-sgce-partial-pager="bitacora">


                            <?= SgceRenderPager('PagBitacora', $PagBitacora, $TotalBitacoraTabla, $PageSizeBitacora, ['Tab' => 'bitacora', 'CursorBitacora' => null], ParametrosPagina: $EnlacesBitacora) ?>


                        </div>
                    </div>
                </div>
        <?php endif; ?>
