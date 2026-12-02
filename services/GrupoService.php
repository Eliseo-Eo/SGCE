<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceGrupoContarActivos(PDO $Pdo): int {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    if ($CicloId <= 0) { return 0; }
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM Grupos WHERE CicloId = ? AND Activo = 1");
    $Stmt->execute([$CicloId]);
    return (int)$Stmt->fetchColumn();
}

function SgceGrupoListarActivos(PDO $Pdo): array {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    if ($CicloId <= 0) { return []; }
    $Stmt = $Pdo->prepare("SELECT G.Id, G.CicloId, G.OfertaId, G.ProgramaId, G.EtapaId, G.Grado, G.Grupo, G.Turno,
        CA.Nombre AS ProgramaNombre, OE.TipoPeriodizacion, EA.Nombre AS EtapaNombre, EA.Orden AS EtapaOrden
        FROM Grupos G
        LEFT JOIN ProgramasEducativos CA ON CA.Id = G.ProgramaId
        LEFT JOIN OfertasEducativas OE ON OE.Id = G.OfertaId
        LEFT JOIN EtapasAcademicas EA ON EA.Id = G.EtapaId
        WHERE G.CicloId = ? AND G.Activo = 1
        ORDER BY G.Turno, COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)), CA.Nombre, G.Grupo ASC");
    $Stmt->execute([$CicloId]);
    return $Stmt->fetchAll();
}

function SgceGrupoObtenerActivoPorId(PDO $Pdo, int $GrupoId) {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    $Stmt = $Pdo->prepare("SELECT G.Id, G.CicloId, G.OfertaId, G.ProgramaId, G.EtapaId, G.Grado, G.Grupo, G.Turno,
        CA.Nombre AS ProgramaNombre, OE.TipoPeriodizacion, EA.Nombre AS EtapaNombre, EA.Orden AS EtapaOrden
        FROM Grupos G
        LEFT JOIN ProgramasEducativos CA ON CA.Id = G.ProgramaId
        LEFT JOIN OfertasEducativas OE ON OE.Id = G.OfertaId
        LEFT JOIN EtapasAcademicas EA ON EA.Id = G.EtapaId
        WHERE G.Id = ? AND G.CicloId = ? AND G.Activo = 1 LIMIT 1");
    $Stmt->execute([$GrupoId, $CicloId]);
    return $Stmt->fetch();
}

function SgceGrupoFiltrosListado(array $Entrada): array {
    return [
        'buscar' => SgceParametroBusqueda($Entrada, 'BuscarGrupos'),
        'etapa' => max(0, (int)($Entrada['EtapaFiltro'] ?? 0)),
        'grupo' => SgceNormalizarGrupo($Entrada['GrupoFiltro'] ?? ''),
        'turno' => SgceNormalizarTurno($Entrada['TurnoFiltro'] ?? ''),
    ];
}

function SgceGrupoWhereListado(int $CicloId, array $Filtros, array &$Parametros): string {
    $Where = ['G.Activo = 1'];
    if ($CicloId > 0) { $Where[] = 'G.CicloId = ?'; $Parametros[] = $CicloId; }
    if ($Filtros['buscar'] !== '') {
        $Where[] = "(CONCAT_WS(' ', G.Grado, EA.Nombre, PE.Nombre, G.Grupo, G.Turno) LIKE ? ESCAPE '!'
            OR CONCAT(G.Grado, G.Grupo) LIKE ? ESCAPE '!')";
        $Like = SgceLikeContieneLiteral($Filtros['buscar']);
        array_push($Parametros, $Like, $Like);
    }
    if ($Filtros['etapa'] > 0) {
        $Where[] = 'COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)) = ?';
        $Parametros[] = $Filtros['etapa'];
    }
    if ($Filtros['grupo'] !== '') { $Where[] = 'G.Grupo = ?'; $Parametros[] = $Filtros['grupo']; }
    if ($Filtros['turno'] !== '') { $Where[] = 'G.Turno = ?'; $Parametros[] = $Filtros['turno']; }
    return implode(' AND ', $Where);
}

function SgceGrupoDesdeListado(): string {
    return 'FROM Grupos G
        LEFT JOIN EtapasAcademicas EA ON EA.Id = G.EtapaId
        LEFT JOIN ProgramasEducativos PE ON PE.Id = G.ProgramaId';
}

function SgceGrupoContarFiltrados(PDO $Pdo, int $CicloId, array $Filtros): int {
    if ($CicloId <= 0) { return 0; }
    $Parametros = [];
    $Where = SgceGrupoWhereListado($CicloId, $Filtros, $Parametros);
    $Stmt = $Pdo->prepare('SELECT COUNT(*) ' . SgceGrupoDesdeListado() . " WHERE {$Where}");
    $Stmt->execute($Parametros);
    return (int)$Stmt->fetchColumn();
}

function SgceGrupoPagina(PDO $Pdo, int $CicloId, array $Filtros, int $Limite, int $Offset): array {
    if ($CicloId <= 0) { return []; }
    $Parametros = [];
    $Where = SgceGrupoWhereListado($CicloId, $Filtros, $Parametros);
    $Stmt = $Pdo->prepare('SELECT G.Id, G.CicloId, G.OfertaId, G.ProgramaId, G.EtapaId, G.Grado, G.Grupo, G.Turno,
        PE.Nombre AS ProgramaNombre, OE.TipoPeriodizacion, EA.Nombre AS EtapaNombre, EA.Orden AS EtapaOrden '
        . SgceGrupoDesdeListado() . "
        LEFT JOIN OfertasEducativas OE ON OE.Id = G.OfertaId
        WHERE {$Where}
        ORDER BY G.Turno, COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)), PE.Nombre, G.Grupo, G.Id
        LIMIT ? OFFSET ?");
    foreach ($Parametros as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Parametros) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}

function SgceGrupoOpcionesFiltro(PDO $Pdo, int $CicloId): array {
    if ($CicloId <= 0) { return []; }
    $Stmt = $Pdo->prepare('SELECT DISTINCT G.Grado, G.Grupo, G.Turno,
        COALESCE(EA.Orden, CAST(G.Grado AS UNSIGNED)) AS EtapaOrden, EA.Nombre AS EtapaNombre,
        OE.TipoPeriodizacion
        FROM Grupos G
        LEFT JOIN EtapasAcademicas EA ON EA.Id = G.EtapaId
        LEFT JOIN OfertasEducativas OE ON OE.Id = G.OfertaId
        WHERE G.CicloId = ? AND G.Activo = 1
        ORDER BY EtapaOrden, G.Grado, G.Grupo, G.Turno, EtapaNombre, TipoPeriodizacion');
    $Stmt->execute([$CicloId]);
    return $Stmt->fetchAll();
}
