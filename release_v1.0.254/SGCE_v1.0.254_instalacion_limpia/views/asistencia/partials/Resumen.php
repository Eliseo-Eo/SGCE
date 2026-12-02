<?php
if (!defined('SGCE_APP')) { exit; }
$GuardadosAsistencia = array_count_values(array_intersect_key($EstadosRegistrados, array_column($Alumnos, null, 'Id')));
$EtiquetaResumenDocente = 'Asistencia guardada en la fecha seleccionada';
$ContadoresDocente = [
    ['✅', 'Asistencias guardadas', $GuardadosAsistencia['A'] ?? 0, 'verde', 'ContadorAsistencia'],
    ['❌', 'Faltas guardadas', $GuardadosAsistencia['F'] ?? 0, 'rojo', 'ContadorFalta'],
    ['⏰', 'Retardos guardados', $GuardadosAsistencia['R'] ?? 0, 'naranja', 'ContadorRetardo'],
    ['📄', 'Justificantes guardados', $GuardadosAsistencia['J'] ?? 0, 'azul', 'ContadorJustificante'],
];
require dirname(__DIR__, 2) . '/shared/ResumenDocente.php';
