<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
$EsAsistencia = $DetalleActividad['Tipo'] === 'asistencia';
$EsPlaneacion = $DetalleActividad['Tipo'] === 'planeaciones';
$DocenteDetalle = $DetalleActividad['Docente'];
$EscaparDetalle = static fn($Valor): string => htmlspecialchars((string)$Valor, ENT_QUOTES, 'UTF-8');
?>
<div data-contenido-detalle>
    <h3 data-titulo-detalle><span data-categoria-detalle><?=$EscaparDetalle($DetalleActividad['Titulo'])?></span> · <span data-docente-detalle><?=$EscaparDetalle($DocenteDetalle['NombreCompleto'])?></span></h3>
    <?php if ($EsAsistencia): ?>
        <p class="activity-detail-summary"><strong><?=$EscaparDetalle($Desde)?> al <?=$EscaparDetalle($Hasta)?></strong> «Sin pases en el rango» indica que la asignación no tiene registros en esas fechas. Este indicador no compara contra un horario de clases.</p>
    <?php else: ?>
        <?php $TotalPendientes = count($DetalleActividad['Filas']); ?>
        <p class="activity-detail-summary"><strong><?=$TotalPendientes?> <?=$TotalPendientes === 1 ? 'pendiente vencido' : 'pendientes vencidos'?></strong> del ciclo activo. <?=$EsPlaneacion ? 'Cada planeación corresponde a una materia y programa.' : 'Cada captura corresponde a una materia, grupo y periodo.'?></p>
    <?php endif; ?>
    <?php if ($DetalleActividad['Filas']): ?>
        <div class="activity-detail-scroll" tabindex="0" role="region" aria-label="Registros del detalle">
            <table class="activity-detail-table">
                <thead><tr><th scope="col"><?=$EsPlaneacion ? 'Oferta y programa' : 'Grupo'?></th><th scope="col">Materia</th>
                    <th scope="col"><?=$EsAsistencia ? 'Fecha del pase' : ($EsPlaneacion ? 'Planeación' : 'Periodo')?></th>
                    <th scope="col"><?=$EsAsistencia ? 'Fecha de captura' : 'Fecha límite'?></th><th scope="col">Estado</th></tr></thead>
                <tbody>
                <?php foreach ($DetalleActividad['Filas'] as $Registro): ?>
                    <?php $TonoEstado = match ($Registro['Estado']) {
                        'Registrado el mismo día' => 'completo',
                        'Sin pases en el rango', 'Registrado en otra fecha' => 'aviso',
                        default => 'pendiente',
                    }; ?>
                    <tr><td><?=$EscaparDetalle($Registro['Contexto'])?></td><td><?=$EscaparDetalle($Registro['Materia'])?></td>
                        <td><?=$EscaparDetalle($Registro['Referencia'] ?? '—')?></td><td><?=$EscaparDetalle($Registro['Fecha'] ?? '—')?></td>
                        <td><span class="activity-detail-tag is-<?=$TonoEstado?>"><?=$EscaparDetalle($Registro['Estado'])?></span></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p><?=$EsAsistencia ? 'No hay asignaciones ni pases en el rango seleccionado.' : 'No hay pendientes vencidos para este docente.'?></p>
    <?php endif; ?>
</div>
