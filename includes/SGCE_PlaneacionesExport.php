<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgcePlaneacionesExportFiltros(array $Entrada, int $CantidadPlaneaciones): array {
    $Estado = strtoupper(trim((string)($Entrada['Estado'] ?? '')));
    if (!in_array($Estado, ['', 'PENDIENTE', 'SUBIDA', 'APROBADA', 'DEVUELTA'], true)) { $Estado = ''; }
    $Numero = (int)($Entrada['Numero'] ?? 0);
    if ($Numero < 1 || $Numero > $CantidadPlaneaciones) { $Numero = 0; }
    return [
        'MaestroId' => max(0, (int)($Entrada['MaestroId'] ?? 0)),
        'GrupoId' => max(0, (int)($Entrada['GrupoId'] ?? 0)),
        'Materia' => SgceNormalizarMateriaPlaneacion((string)($Entrada['Materia'] ?? '')),
        'Estado' => $Estado,
        'Numero' => $Numero,
    ];
}

function SgcePlaneacionesExportFilas(PDO $Pdo, int $CicloId, int $OfertaId, int $CantidadPlaneaciones, array $Filtro, bool $SoloConArchivo = false, ?int $Limite = null): array {
    if ($CicloId <= 0 || $OfertaId <= 0 || $CantidadPlaneaciones <= 0) { return []; }
    $Params = [$CicloId, $OfertaId];
    $Where = ["A.CicloId = ?", "G.OfertaId = ?", "A.Activo = 1", "G.Activo = 1", "G.CicloId = A.CicloId", "U.Rol = 'maestro'", "U.Activo = 1"];
    if ((int)$Filtro['MaestroId'] > 0) { $Where[] = 'U.Id = ?'; $Params[] = (int)$Filtro['MaestroId']; }
    if ((int)$Filtro['GrupoId'] > 0) { $Where[] = 'G.Id = ?'; $Params[] = (int)$Filtro['GrupoId']; }
    if ((string)$Filtro['Materia'] !== '') { $Where[] = 'A.MateriaNombre = ?'; $Params[] = (string)$Filtro['Materia']; }

    $Combos = "SELECT U.Id AS MaestroId,U.NombreCompleto,A.MateriaNombre,G.ProgramaId,PE.Nombre AS ProgramaNombre,
        GROUP_CONCAT(DISTINCT CONCAT(G.Grado,' ',G.Grupo,' - ',G.Turno) ORDER BY G.Turno,G.Grado,G.Grupo SEPARATOR ', ') AS Grupos
        FROM Asignaciones A
        INNER JOIN Usuarios U ON U.Id=A.MaestroId
        INNER JOIN Grupos G ON G.Id=A.GrupoId AND G.CicloId=A.CicloId
        INNER JOIN ProgramasEducativos PE ON PE.Id=G.ProgramaId
        WHERE " . implode(' AND ', $Where) . "
        GROUP BY U.Id,U.NombreCompleto,A.MateriaNombre,G.ProgramaId,PE.Nombre";

    $Numeros = [];
    for ($I = 1; $I <= $CantidadPlaneaciones; $I++) { $Numeros[] = 'SELECT ' . $I . ' AS Numero'; }
    $Outer = [];
    $OuterParams = [];
    if ((int)$Filtro['Numero'] > 0) { $Outer[] = 'N.Numero = ?'; $OuterParams[] = (int)$Filtro['Numero']; }
    if ((string)$Filtro['Estado'] !== '') { $Outer[] = "COALESCE(P.Estado,'PENDIENTE') = ?"; $OuterParams[] = (string)$Filtro['Estado']; }
    if ($SoloConArchivo) { $Outer[] = "P.Id IS NOT NULL AND COALESCE(P.ArchivoGuardado,'') <> ''"; }
    $Sql = "SELECT C.MaestroId,C.NombreCompleto,C.MateriaNombre,C.ProgramaId,C.ProgramaNombre,C.Grupos,N.Numero,
        COALESCE(P.Estado,'PENDIENTE') AS Estado,P.Id,P.ArchivoGuardado,P.ArchivoOriginal,P.VersionArchivo,
        P.FechaSubida,P.FechaActualizacion,P.NotaRevision,R.NombreCompleto AS RevisorNombre,
        V.FechaApertura,V.FechaCierre
        FROM ({$Combos}) C
        CROSS JOIN (" . implode(' UNION ALL ', $Numeros) . ") N
        LEFT JOIN Planeaciones P ON P.CicloId=? AND P.OfertaId=? AND P.ProgramaId=C.ProgramaId AND P.MaestroId=C.MaestroId AND P.MateriaNombre=C.MateriaNombre AND P.Numero=N.Numero
        LEFT JOIN Usuarios R ON R.Id=P.RevisadoPor
        LEFT JOIN PlaneacionesVentanas V ON V.CicloId=? AND V.OfertaId=? AND V.Numero=N.Numero"
        . ($Outer ? ' WHERE ' . implode(' AND ', $Outer) : '')
        . ' ORDER BY N.Numero,C.NombreCompleto,C.MateriaNombre'
        . ($Limite === null ? '' : ' LIMIT ' . max(1, $Limite));
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute(array_merge($Params, [$CicloId, $OfertaId, $CicloId, $OfertaId], $OuterParams));
    return $Stmt->fetchAll(PDO::FETCH_ASSOC);
}

function SgcePlaneacionesNombreSeguro(string $Nombre, string $Defecto = 'archivo'): string {
    $Nombre = trim($Nombre);
    $Nombre = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', '_', $Nombre);
    $Nombre = trim((string)preg_replace('/\s+/u', ' ', (string)$Nombre), " ._");
    if ($Nombre === '' || $Nombre === '.' || $Nombre === '..') { $Nombre = $Defecto; }
    return function_exists('mb_substr') ? mb_substr($Nombre, 0, 120, 'UTF-8') : substr($Nombre, 0, 120);
}

function SgcePlaneacionesCsvSeguro($Valor): string {
    $Texto = str_replace(["\r\n", "\r"], "\n", (string)$Valor);
    if ($Texto !== '' && in_array($Texto[0], ['=', '+', '-', '@'], true)) { $Texto = "'" . $Texto; }
    return $Texto;
}
