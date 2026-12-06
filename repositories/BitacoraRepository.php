<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceRepoBitacoraFiltros(PDO $Pdo, array $Entrada): array {
    $Desde = SgceFechaYmdValida((string)($Entrada['DesdeFiltro'] ?? '')) ? (string)$Entrada['DesdeFiltro'] : '';
    $Hasta = SgceFechaYmdValida((string)($Entrada['HastaFiltro'] ?? '')) ? (string)$Entrada['HastaFiltro'] : '';

    if ($Desde === '' && $Hasta === '') {
        // El rango filtra la hora registrada por la base, como se muestra en el listado.
        $Hasta = (string)$Pdo->query('SELECT CURDATE()')->fetchColumn();
        $Desde = SgceFechaYmdSumarDias($Hasta, -30);
    }

    if ($Desde !== '' && $Hasta !== '') {
        try {
            $D1 = new DateTimeImmutable($Desde);
            $D2 = new DateTimeImmutable($Hasta);
            if ($D2 < $D1) {
                $Hasta = $Desde;
            } elseif ((int)$D1->diff($D2)->format('%a') > 370) {
                $Desde = SgceFechaYmdSumarDias($Hasta, -370);
            }
        } catch (Throwable $E) {
            $Hasta = (string)$Pdo->query('SELECT CURDATE()')->fetchColumn();
            $Desde = SgceFechaYmdSumarDias($Hasta, -30);
        }
    }

    return [
        'buscar' => trim((string)($Entrada['BuscarBitacora'] ?? '')),
        'accion' => trim((string)($Entrada['AccionFiltro'] ?? '')),
        'usuario_id' => max(0, (int)($Entrada['UsuarioIdFiltro'] ?? 0)),
        'desde' => $Desde,
        'hasta' => $Hasta,
    ];
}

function SgceRepoBitacoraWhere(array $Filtros, array &$Params): string {
    $Where = ['1=1'];
    if (!empty($Filtros['buscar'])) {
        $FullText = SgceFullTextBusqueda($Filtros['buscar']);
        if ($FullText !== '') {
            $Where[] = '(MATCH(B.BusquedaTexto, B.Accion, B.TablaAfectada, B.Detalle) AGAINST (? IN BOOLEAN MODE) OR U.NombreBusqueda LIKE ? OR U.NombreCompleto LIKE ?)';
            $Params[] = $FullText;
            $Params[] = SgceLikePrefijoBusqueda($Filtros['buscar']);
            $Params[] = SgceLikePrefijoBusqueda($Filtros['buscar']);
        } else {
            $Where[] = '(B.BusquedaTexto LIKE ? OR U.NombreBusqueda LIKE ?)';
            $Params[] = SgceLikePrefijoBusqueda($Filtros['buscar']);
            $Params[] = SgceLikePrefijoBusqueda($Filtros['buscar']);
        }
    }
    if (!empty($Filtros['accion'])) { $Where[] = 'B.Accion = ?'; $Params[] = $Filtros['accion']; }
    if (!empty($Filtros['usuario_id'])) { $Where[] = 'B.UsuarioId = ?'; $Params[] = (int)$Filtros['usuario_id']; }
    if (!empty($Filtros['desde'])) { $Where[] = 'B.FechaRegistro >= ?'; $Params[] = $Filtros['desde'] . ' 00:00:00'; }
    if (!empty($Filtros['hasta'])) { $Where[] = 'B.FechaRegistro <= ?'; $Params[] = $Filtros['hasta'] . ' 23:59:59'; }
    return implode(' AND ', $Where);
}

function SgceRepoBitacoraContar(PDO $Pdo, array $Filtros = [], ?string $UltimoIdIncluido = null): int {
    $Params = [];
    $Where = SgceRepoBitacoraWhere($Filtros, $Params);
    if ($UltimoIdIncluido !== null) {
        $Where .= ' AND B.Id <= CAST(? AS UNSIGNED)';
        $Params[] = $UltimoIdIncluido;
    }
    $JoinUsuarios = empty($Filtros['buscar']) ? '' : 'LEFT JOIN Usuarios U ON U.Id = B.UsuarioId';
    $Stmt = $Pdo->prepare("SELECT COUNT(*) FROM BitacoraMovimientos B {$JoinUsuarios} WHERE {$Where}");
    $Stmt->execute($Params);
    return (int)$Stmt->fetchColumn();
}

function SgceRepoBitacoraListar(PDO $Pdo, array $Filtros, int $Limit, int $Offset, ?array $Cursor = null): array {
    $Params = [];
    $Where = SgceRepoBitacoraWhere($Filtros, $Params);
    $Invertir = $Cursor['antes'] ?? false;
    $Orden = $Invertir ? 'ASC' : 'DESC';
    if ($Cursor !== null) {
        $Offset = 0;
        if (isset($Cursor['fecha'])) {
            $Comparar = $Invertir ? '>' : '<';
            $Where .= " AND (B.FechaRegistro {$Comparar} ? OR (B.FechaRegistro = ? AND B.Id {$Comparar} CAST(? AS UNSIGNED)))";
            array_push($Params, $Cursor['fecha'], $Cursor['fecha'], $Cursor['id']);
        }
    }
    $Columnas = 'B.Id, B.UsuarioId, B.Rol, B.Accion, B.TablaAfectada, B.RegistroId, B.Detalle, B.Ip, B.FechaRegistro, U.NombreCompleto';
    if ($Offset >= 1000 && empty($Filtros['buscar'])) {
        // El índice recorre solo fecha e ID de las páginas omitidas; se leen las filas completas al final.
        $Sql = "SELECT {$Columnas}
            FROM (
                SELECT B.Id, B.FechaRegistro
                FROM BitacoraMovimientos B
                WHERE {$Where}
                ORDER BY B.FechaRegistro DESC, B.Id DESC
                LIMIT ? OFFSET ?
            ) Pagina
            INNER JOIN BitacoraMovimientos B ON B.Id = Pagina.Id
            LEFT JOIN Usuarios U ON U.Id = B.UsuarioId
            ORDER BY Pagina.FechaRegistro DESC, Pagina.Id DESC";
    } else {
        $Sql = "SELECT {$Columnas}
            FROM BitacoraMovimientos B
            LEFT JOIN Usuarios U ON U.Id = B.UsuarioId
            WHERE {$Where}
            ORDER BY B.FechaRegistro {$Orden}, B.Id {$Orden}
            LIMIT ? OFFSET ?";
    }
    $Stmt = $Pdo->prepare($Sql);
    foreach ($Params as $I => $Param) { $Stmt->bindValue($I + 1, $Param); }
    SgceBindLimitOffset($Stmt, count($Params) + 1, $Limit, $Offset);
    $Stmt->execute();
    $Filas = $Stmt->fetchAll();
    return $Invertir ? array_reverse($Filas) : $Filas;
}

