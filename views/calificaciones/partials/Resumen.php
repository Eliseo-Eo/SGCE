<?php
if (!defined('SGCE_APP')) { exit; }
$EtiquetaResumenDocente = 'Resumen del periodo seleccionado';
$ContadoresDocente = [
    ['👥', 'Alumnos del grupo', $TotalAlumnos, 'azul', ''],
    ['✅', 'Calificados', $Calificados . ' de ' . $TotalAlumnos, 'verde', ''],
    ['📝', 'Por calificar', $TotalAlumnos - $Calificados, 'naranja', ''],
    ['📈', 'Promedio general', $PromedioGrupo, 'azul', ''],
];
require dirname(__DIR__, 2) . '/shared/ResumenDocente.php';
