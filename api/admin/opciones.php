<?php
define('SGCE_APP', true);
require __DIR__ . '/_partial.php';
require_once dirname(__DIR__, 2) . '/config/Conexion.php';
require_once dirname(__DIR__, 2) . '/services/MaestroService.php';
require_once dirname(__DIR__, 2) . '/repositories/ConductaRepository.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    SgceApiJson(['ok' => false], 405);
}
$Usuario = VerificarSesionCookie($Pdo);
if (!$Usuario) { SgceApiJson(['ok' => false], 401); }

$Catalogo = $_GET['Catalogo'] ?? '';
if (!in_array($Catalogo, ['conducta-alumnos', 'asignaciones-materias', 'asignaciones-docentes', 'bitacora-usuarios', 'planeaciones-docentes'], true)) {
    SgceApiJson(['ok' => false], 400);
}
if ($Catalogo === 'conducta-alumnos' && !SgcePuedeGestionarConducta($Usuario)) {
    SgceApiJson(['ok' => false], 403);
}
if ($Catalogo === 'bitacora-usuarios' && !SgcePuedeBitacora($Usuario)) {
    SgceApiJson(['ok' => false], 403);
}
if ($Catalogo === 'planeaciones-docentes' && !SgcePuedeGestionarPlaneaciones($Usuario)) {
    SgceApiJson(['ok' => false], 403);
}
if (str_starts_with($Catalogo, 'asignaciones-') && (!SgcePuedePanelAdmin($Usuario)
    || SgceTabAdminPermitida('asignaciones', $Usuario) !== 'asignaciones')) {
    SgceApiJson(['ok' => false], 403);
}

$Buscar = SgceParametroBusqueda($_GET, 'Buscar');
$PorPagina = 25;
$Pagina = min(1000, SgcePaginaActual('Pagina'));
$Offset = ($Pagina - 1) * $PorPagina;
$Limite = $PorPagina + 1;
if (in_array($Catalogo, ['asignaciones-docentes', 'planeaciones-docentes', 'bitacora-usuarios'], true)) {
    $Filas = $Catalogo === 'bitacora-usuarios' ? SgceBitacoraUsuariosOpciones($Pdo, $Buscar, $Limite, $Offset)
        : SgceMaestroPagina($Pdo, $Buscar, $Limite, $Offset);
    $Etiqueta = static fn(array $Fila): string => $Fila['NombreCompleto'];
} else {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    if ($CicloId <= 0) { SgceApiJson(['ok' => true, 'opciones' => [], 'siguiente' => null]); }
    if ($Catalogo === 'conducta-alumnos') {
        $GrupoId = max(0, (int)($_GET['GrupoId'] ?? 0));
        $Filas = SgceConductaRepoAlumnosActivos($Pdo, $CicloId, $Buscar, $GrupoId, 0, $Limite, $Offset);
        $Etiqueta = static fn(array $Fila): string => $Fila['NombreCompleto'] . ' · ' . $Fila['Grado'] . ' ' . $Fila['Grupo'] . ' ' . $Fila['Turno'];
    } else {
        $Filas = SgceMateriaGrupoListarDisponiblesAsignacion($Pdo, $CicloId, $Buscar, $Limite, $Offset);
        $Etiqueta = static fn(array $Fila): string => $Fila['MateriaNombre'] . ' · ' . SgceGrupoNombreVisual($Fila) . ' · ' . $Fila['HorasSemana'] . ' h';
    }
}

$Siguiente = count($Filas) > $PorPagina && $Pagina < 1000 ? $Pagina + 1 : null;
$Opciones = array_map(static fn(array $Fila): array => [
    'valor' => (int)$Fila['Id'],
    'etiqueta' => $Etiqueta($Fila),
], array_slice($Filas, 0, $PorPagina));
SgceApiJson(['ok' => true, 'opciones' => $Opciones, 'siguiente' => $Siguiente]);
