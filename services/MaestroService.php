<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceMaestroContarActivos(PDO $Pdo): int {
    return (int)$Pdo->query("SELECT COUNT(*) FROM Usuarios WHERE Rol='maestro' AND Activo = 1")->fetchColumn();
}

function SgceMaestroListarActivos(PDO $Pdo): array {
    return $Pdo->query("SELECT Id, NombreCompleto, Username FROM Usuarios WHERE Rol='maestro' AND Activo = 1 ORDER BY NombreCompleto ASC")->fetchAll();
}

function SgceMaestroExisteActivo(PDO $Pdo, int $MaestroId): bool {
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios WHERE Id = ? AND Rol = 'maestro' AND Activo = 1");
    $Stmt->execute([$MaestroId]);
    return (int)$Stmt->fetchColumn() > 0;
}

function SgceMaestroWhereListado(string $Buscar, array &$Parametros): string {
    $Where = "U.Rol = 'maestro' AND U.Activo = 1";
    if ($Buscar !== '') {
        $Where .= " AND (U.NombreCompleto LIKE ? ESCAPE '!' OR U.Username LIKE ? ESCAPE '!')";
        $Like = SgceLikeContieneLiteral($Buscar);
        array_push($Parametros, $Like, $Like);
    }
    return $Where;
}

function SgceMaestroContarFiltrados(PDO $Pdo, string $Buscar): int {
    $Parametros = [];
    $Where = SgceMaestroWhereListado($Buscar, $Parametros);
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM Usuarios U WHERE {$Where}");
    $Stmt->execute($Parametros);
    return (int)$Stmt->fetchColumn();
}

function SgceMaestroPagina(PDO $Pdo, string $Buscar, int $Limite, int $Offset): array {
    $Parametros = [];
    $Where = SgceMaestroWhereListado($Buscar, $Parametros);
    $Stmt = $Pdo->prepare("SELECT U.Id, U.NombreCompleto, U.Username FROM Usuarios U
        WHERE {$Where} ORDER BY U.NombreCompleto, U.Id LIMIT ? OFFSET ?");
    foreach ($Parametros as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Parametros) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}
