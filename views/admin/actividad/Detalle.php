<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
$EsAsistencia = $DetalleActividad['Tipo'] === 'asistencia';
$EsPlaneacion = $DetalleActividad['Tipo'] === 'planeaciones';
$DocenteDetalle = $DetalleActividad['Docente'];
$EscaparDetalle = static fn($Valor): string => htmlspecialchars((string)$Valor, ENT_QUOTES, 'UTF-8');
?>
<div data-contenido-detalle>
    <h3 data-titulo-detalle><?=$EscaparDetalle($DetalleActividad['Titulo'])?> · <?=$EscaparDetalle($DocenteDetalle['NombreCompleto'])?></h3>
    <?php if ($EsAsistencia): ?>
        <p><?=$EscaparDetalle($Desde)?> al <?=$EscaparDetalle($Hasta)?>. «Sin pases en el rango» indica que la asignación no tiene registros en esas fechas. Este indicador no compara contra un horario de clases.</p>
    <?php else: ?>
        <p><?=count($DetalleActividad['Filas'])?> pendiente(s) vencida(s) del ciclo activo. <?=$EsPlaneacion ? 'Cada planeación corresponde a una materia y programa.' : 'Cada captura corresponde a una materia, grupo y periodo.'?></p>
    <?php endif; ?>
    <?php if ($DetalleActividad['Filas']): ?>
        <div class="activity-detail-scroll" tabindex="0" role="region" aria-label="Registros del detalle">
            <table class="activity-detail-table">
                <thead><tr><th scope="col"><?=$EsPlaneacion ? 'Oferta y programa' : 'Grupo'?></th><th scope="col">Materia</th>
                    <th scope="col"><?=$EsAsistencia ? 'Fecha del pase' : ($EsPlaneacion ? 'Planeación' : 'Periodo')?></th>
                    <th scope="col"><?=$EsAsistencia ? 'Fecha de captura' : 'Fecha límite'?></th><th scope="col">Estado</th></tr></thead>
                <tbody>
                <?php foreach ($DetalleActividad['Filas'] as $Registro): ?>
                    <tr><td><?=$EscaparDetalle($Registro['Contexto'])?></td><td><?=$EscaparDetalle($Registro['Materia'])?></td>
                        <td><?=$EscaparDetalle($Registro['Referencia'] ?? '—')?></td><td><?=$EscaparDetalle($Registro['Fecha'] ?? '—')?></td>
                        <td><?=$EscaparDetalle($Registro['Estado'])?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p><?=$EsAsistencia ? 'No hay asignaciones ni pases en el rango seleccionado.' : 'No hay pendientes vencidos para este docente.'?></p>
    <?php endif; ?>
</div>
