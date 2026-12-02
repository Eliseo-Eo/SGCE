<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

$SgceBootstrapSearch = dirname(__DIR__) . '/app/bootstrap.php';
if (is_file($SgceBootstrapSearch)) { require_once $SgceBootstrapSearch; }

function SgceTextoBusquedaNormalizado($Texto): string { return \Sgce\Support\Search::normalize($Texto); }

function SgceLikePrefijoBusqueda($Texto): string { return \Sgce\Support\Search::likePrefix($Texto); }

function SgceFullTextBusqueda($Texto): string { return \Sgce\Support\Search::booleanFullText($Texto); }

function SgceParametroBusqueda(array $Entrada, string $Nombre): string {
    $Valor = $Entrada[$Nombre] ?? '';
    return is_string($Valor) ? mb_substr(trim($Valor), 0, 120, 'UTF-8') : '';
}

function SgceLikeContieneLiteral(string $Texto): string {
    return '%' . strtr($Texto, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function SgceBindLimitOffset(PDOStatement $Stmt, int $Inicio, int $Limit, int $Offset): void {
    $Stmt->bindValue($Inicio, max(1, min(200, $Limit)), PDO::PARAM_INT);
    $Stmt->bindValue($Inicio + 1, max(0, $Offset), PDO::PARAM_INT);
}

function SgceBitacoraAccionesDisponibles(PDO $Pdo): array {
    try {
        $Stmt = $Pdo->query("SELECT DISTINCT Accion FROM BitacoraMovimientos ORDER BY Accion ASC LIMIT 250");
        return array_values(array_filter($Stmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
    } catch (Throwable $E) { return []; }
}

function SgceMateriaGrupoBasesFiltro(PDO $Pdo, int $CicloId): array {
    if ($CicloId <= 0) { return []; }
    try {
        $Stmt = $Pdo->prepare("SELECT DISTINCT MateriaNombre FROM MateriasGrupo WHERE CicloId = ? AND Activo = 1 ORDER BY MateriaNombre ASC LIMIT 500");
        $Stmt->execute([$CicloId]);
        $Opciones = [];
        foreach ($Stmt->fetchAll(PDO::FETCH_COLUMN) as $Nombre) {
            $Nombre = SgceNormalizarMayusculas((string)$Nombre);
            $Base = trim((string)preg_replace('/\s+\d+$/u', '', $Nombre));
            if ($Base === '') { $Base = $Nombre; }
            if ($Base !== '') { $Opciones[$Base] = ['Value' => $Base, 'Label' => $Base, 'Orden' => 9999]; }
        }
        uasort($Opciones, static fn($A, $B) => strnatcasecmp((string)$A['Label'], (string)$B['Label']));
        return array_values($Opciones);
    } catch (Throwable $E) { return []; }
}

function SgceBitacoraUsuariosOpciones(PDO $Pdo, string $Buscar, int $Limite, int $Offset = 0, int $UsuarioId = 0): array {
    $Where = [];
    $Parametros = [];
    if ($UsuarioId > 0) { $Where[] = 'Id = ?'; $Parametros[] = $UsuarioId; }
    if ($Buscar !== '') {
        $Where[] = "(NombreCompleto LIKE ? ESCAPE '!' OR Username LIKE ? ESCAPE '!')";
        $Like = SgceLikeContieneLiteral($Buscar);
        array_push($Parametros, $Like, $Like);
    }
    $Condicion = $Where ? ' WHERE ' . implode(' AND ', $Where) : '';
    $Stmt = $Pdo->prepare("SELECT Id, NombreCompleto FROM Usuarios{$Condicion} ORDER BY NombreCompleto, Id LIMIT ? OFFSET ?");
    foreach ($Parametros as $Indice => $Valor) { $Stmt->bindValue($Indice + 1, $Valor); }
    SgceBindLimitOffset($Stmt, count($Parametros) + 1, $Limite, $Offset);
    $Stmt->execute();
    return $Stmt->fetchAll();
}
