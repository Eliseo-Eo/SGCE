<?php
if (!defined('SGCE_APP')) { exit; }
$IconoDocente = '🎓';
$TituloDocente = 'Calificaciones';
$DetalleDocente = sprintf('%s · %s «%s» · %s', $InfoClase['MateriaNombre'], $InfoClase['Grado'], $InfoClase['Grupo'], $InfoClase['Turno']);
$RegresoDocente = 'Maestro.php';
require dirname(__DIR__, 2) . '/shared/EncabezadoDocente.php';
