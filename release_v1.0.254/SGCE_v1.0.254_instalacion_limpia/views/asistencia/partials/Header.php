<?php
if (!defined('SGCE_APP')) { exit; }
$IconoDocente = '📝';
$TituloDocente = 'Pase de lista';
$DetalleDocente = sprintf('%s · %s «%s» · %s · %s', $InfoClase['MateriaNombre'], $InfoClase['Grado'], $InfoClase['Grupo'], $InfoClase['Turno'], date('d/m/Y', strtotime($FechaConsulta)));
$RegresoDocente = SgceUrlInicioPorRol($UserSession);
$TextoRegresoDocente = $UserSession['Rol'] === 'maestro' ? 'Volver al portal' : 'Volver al inicio';
require dirname(__DIR__, 2) . '/shared/EncabezadoDocente.php';
