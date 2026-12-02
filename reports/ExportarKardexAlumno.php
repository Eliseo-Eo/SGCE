<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Pdf.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { http_response_code(403); exit('Acceso denegado.'); }
if (!SgcePuedeAdministrarReportes($UserSession)) { http_response_code(403); exit('No tienes permiso.'); }
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$AlumnoId = (int)($_GET['AlumnoId'] ?? 0);
$CicloId = (int)($_GET['CicloId'] ?? 0);
$Tipo = SgceReporteFormato($_GET['Formato'] ?? $_GET['Tipo'] ?? 'Pdf');
if ($AlumnoId <= 0) { http_response_code(400); exit('Alumno inválido.'); }

try {
    $DatosKardex = SgceKardexAlumnoReporteDatos($Pdo, $AlumnoId, $CicloId);
} catch (InvalidArgumentException $E) {
    http_response_code(400);
    exit($E->getMessage());
} catch (RuntimeException $E) {
    http_response_code((int)$E->getCode() === 404 ? 404 : 500);
    exit($E->getMessage());
}

SgceReportePosicional($Pdo, $UserSession, $Tipo, 'Kardex individual', $DatosKardex['Subtitulo'],
    ['Ciclo', 'Grupo', 'Materia', 'Docente', 'Calificaciones', 'Promedio'], $DatosKardex['Filas'],
    $DatosKardex['TituloArchivo'], 'L', [80, 70, 150, 135, 285, 50]);
