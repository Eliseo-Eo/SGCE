<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceBitacoraArchivarAntigua(PDO $Pdo, int $Dias = 365): int {
    $Dias = max(30, min(3650, $Dias));
    if (!SgceDbTablaExiste($Pdo, 'BitacoraMovimientosArchivo')) {
        $Pdo->exec("CREATE TABLE IF NOT EXISTS BitacoraMovimientosArchivo LIKE BitacoraMovimientos");
    }
    // Comparar también los bytes de texto para conservar diferencias de acentos, mayúsculas y espacios.
    $MismaFila = "Archivo.UsuarioId <=> Viva.UsuarioId
        AND CAST(Archivo.Rol AS BINARY) <=> CAST(Viva.Rol AS BINARY)
        AND CAST(Archivo.Accion AS BINARY) = CAST(Viva.Accion AS BINARY)
        AND CAST(Archivo.TablaAfectada AS BINARY) <=> CAST(Viva.TablaAfectada AS BINARY)
        AND Archivo.RegistroId <=> Viva.RegistroId
        AND CAST(Archivo.Detalle AS BINARY) <=> CAST(Viva.Detalle AS BINARY)
        AND CAST(Archivo.BusquedaTexto AS BINARY) = CAST(Viva.BusquedaTexto AS BINARY)
        AND CAST(Archivo.Ip AS BINARY) <=> CAST(Viva.Ip AS BINARY)
        AND Archivo.FechaRegistro = Viva.FechaRegistro";
    $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $Pdo->beginTransaction();
    try {
        $StmtLote = $Pdo->prepare("SELECT Viva.Id FROM BitacoraMovimientos Viva
            LEFT JOIN BitacoraMovimientosArchivo Archivo ON Archivo.Id = Viva.Id
            WHERE Viva.FechaRegistro < DATE_SUB(NOW(), INTERVAL ? DAY)
              AND (Archivo.Id IS NULL OR ($MismaFila))
            ORDER BY Viva.FechaRegistro, Viva.Id LIMIT 5000 FOR UPDATE");
        $StmtLote->bindValue(1, $Dias, PDO::PARAM_INT);
        $StmtLote->execute();
        $Ids = $StmtLote->fetchAll(PDO::FETCH_COLUMN);
        $StmtLote->closeCursor();
        if (!$Ids) {
            $Pdo->commit();
            return 0;
        }
        $Parametros = implode(',', array_fill(0, count($Ids), '?'));
        $StmtInsert = $Pdo->prepare("INSERT INTO BitacoraMovimientosArchivo
            (Id, UsuarioId, Rol, Accion, TablaAfectada, RegistroId, Detalle, BusquedaTexto, Ip, FechaRegistro)
            SELECT Viva.Id, Viva.UsuarioId, Viva.Rol, Viva.Accion, Viva.TablaAfectada,
                Viva.RegistroId, Viva.Detalle, Viva.BusquedaTexto, Viva.Ip, Viva.FechaRegistro
            FROM BitacoraMovimientos Viva
            LEFT JOIN BitacoraMovimientosArchivo Archivo ON Archivo.Id = Viva.Id
            WHERE Viva.Id IN ($Parametros) AND Archivo.Id IS NULL");
        $StmtInsert->execute($Ids);
        $StmtDelete = $Pdo->prepare("DELETE Viva FROM BitacoraMovimientos Viva
            INNER JOIN BitacoraMovimientosArchivo Archivo ON Archivo.Id = Viva.Id AND ($MismaFila)
            WHERE Viva.Id IN ($Parametros)");
        $StmtDelete->execute($Ids);
        $Movidas = $StmtDelete->rowCount();
        $Pdo->commit();
        return $Movidas;
    } catch (Throwable $Error) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $Error;
    }
}

function SgceAsistenciasAsegurarArchivo(PDO $Pdo): void {
    $Pdo->exec("CREATE TABLE IF NOT EXISTS AsistenciasArchivo LIKE Asistencias");
}

function SgceAsistenciaExcluirCopiaArchivada(string $Alias): string {
    return "AND NOT EXISTS (
        SELECT 1 FROM Asistencias Duplicada
        WHERE Duplicada.CicloId = {$Alias}.CicloId AND Duplicada.AsignacionId = {$Alias}.AsignacionId
          AND Duplicada.AlumnoId = {$Alias}.AlumnoId AND Duplicada.FechaDia = {$Alias}.FechaDia
    )";
}

function SgceAsistenciaOrigenLectura(
    PDO $Pdo,
    int $CicloId,
    int $AlumnoId = 0,
    int $AsignacionId = 0,
    ?string $Desde = null,
    ?string $Hasta = null,
    bool $Hoy = false
): string {
    if ($CicloId <= 0 || !SgceDbTablaExiste($Pdo, 'AsistenciasArchivo')) { return 'Asistencias'; }

    // Acota las dos ramas antes de unirlas para no materializar el histórico completo.
    $Filtros = ['CicloId = ' . $CicloId];
    if ($AlumnoId > 0) { $Filtros[] = 'AlumnoId = ' . $AlumnoId; }
    if ($AsignacionId > 0) { $Filtros[] = 'AsignacionId = ' . $AsignacionId; }
    if ($Hoy) {
        $Filtros[] = 'FechaDia = ' . $Pdo->quote(date('Y-m-d'));
    } elseif ($Desde !== null && $Hasta !== null && SgceFechaYmdValida($Desde) && SgceFechaYmdValida($Hasta)) {
        $Filtros[] = 'FechaDia BETWEEN ' . $Pdo->quote($Desde) . ' AND ' . $Pdo->quote($Hasta);
    }
    $Activas = implode(' AND Viva.', $Filtros);
    $Archivadas = implode(' AND Hist.', $Filtros);
    $ExcluirCopia = SgceAsistenciaExcluirCopiaArchivada('Hist');
    return "(
        SELECT Viva.Id, Viva.CicloId, Viva.AsignacionId, Viva.AlumnoId, Viva.FechaDia, Viva.Estado, Viva.FechaRegistro
        FROM Asistencias Viva
        WHERE Viva.{$Activas}
        UNION ALL
        SELECT Hist.Id, Hist.CicloId, Hist.AsignacionId, Hist.AlumnoId, Hist.FechaDia, Hist.Estado, Hist.FechaRegistro
        FROM AsistenciasArchivo Hist
        WHERE Hist.{$Archivadas}
          {$ExcluirCopia}
    )";
}

function SgceAsistenciasArchivarCiclosCerrados(PDO $Pdo, int $Lote = 5000): int {
    $Lote = max(100, min(50000, $Lote));
    if (!SgceDbTablaExiste($Pdo, 'Asistencias')) { return 0; }
    SgceAsistenciasAsegurarArchivo($Pdo);
    $Pdo->beginTransaction();
    try {
        $Pdo->exec("INSERT IGNORE INTO AsistenciasArchivo
            (Id, CicloId, AsignacionId, AlumnoId, Fecha, Estado, FechaRegistro)
            SELECT Asi.Id, Asi.CicloId, Asi.AsignacionId, Asi.AlumnoId, Asi.Fecha, Asi.Estado, Asi.FechaRegistro
            FROM Asistencias Asi
            INNER JOIN CiclosEscolares C ON C.Id = Asi.CicloId AND C.Activo = 0
            WHERE NOT EXISTS (
                SELECT 1 FROM AsistenciasArchivo Otra
                WHERE Otra.Id = Asi.Id AND (
                    Otra.CicloId <> Asi.CicloId OR Otra.AsignacionId <> Asi.AsignacionId
                    OR Otra.AlumnoId <> Asi.AlumnoId OR Otra.Fecha <> Asi.Fecha
                    OR Otra.Estado <> Asi.Estado OR Otra.FechaRegistro <> Asi.FechaRegistro
                )
            ) AND NOT EXISTS (
                SELECT 1 FROM AsistenciasArchivo Otra
                WHERE Otra.CicloId = Asi.CicloId AND Otra.AsignacionId = Asi.AsignacionId
                  AND Otra.AlumnoId = Asi.AlumnoId AND Otra.FechaDia = Asi.FechaDia AND Otra.Id <> Asi.Id
            )
            ORDER BY Asi.CicloId ASC, Asi.Id ASC
            LIMIT {$Lote}");
        $Movidas = $Pdo->exec("DELETE FROM Asistencias
            WHERE Id IN (
                SELECT Id FROM (
                    SELECT Asi.Id
                    FROM Asistencias Asi
                    INNER JOIN CiclosEscolares C ON C.Id = Asi.CicloId AND C.Activo = 0
                    INNER JOIN AsistenciasArchivo Copia ON Copia.Id = Asi.Id
                        AND Copia.CicloId = Asi.CicloId AND Copia.AsignacionId = Asi.AsignacionId
                        AND Copia.AlumnoId = Asi.AlumnoId AND Copia.Fecha = Asi.Fecha
                        AND Copia.Estado = Asi.Estado AND Copia.FechaRegistro = Asi.FechaRegistro
                    ORDER BY Asi.CicloId ASC, Asi.Id ASC
                    LIMIT {$Lote}
                ) SgceAsistenciasArchivadas
            )");
        $Pdo->commit();
        return (int)$Movidas;
    } catch (Throwable $Error) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $Error;
    }
}


function SgceMantenimientoLimpiarSesionesExpiradas(PDO $Pdo): int {
    $Stmt = $Pdo->prepare("UPDATE Usuarios SET SessionToken = NULL, SessionTokenExpira = NULL WHERE SessionToken IS NOT NULL AND SessionTokenExpira IS NOT NULL AND SessionTokenExpira < NOW()");
    $Stmt->execute();
    return (int)$Stmt->rowCount();
}

function SgceMantenimientoLimpiarIntentosSeguridad(PDO $Pdo, int $Dias = 30): int {
    $Dias = max(1, min(365, $Dias));
    $Stmt = $Pdo->prepare("DELETE FROM IntentosSeguridad WHERE UltimoIntento < DATE_SUB(NOW(), INTERVAL ? DAY) AND (BloqueadoHasta IS NULL OR BloqueadoHasta < NOW())");
    $Stmt->bindValue(1, $Dias, PDO::PARAM_INT);
    $Stmt->execute();
    return (int)$Stmt->rowCount();
}

function SgceMantenimientoLimpiarTokensCuenta(PDO $Pdo, int $DiasUsados = 7): int {
    if (!SgceDbTablaExiste($Pdo, 'UsuariosTokensSeguridad')) { return 0; }
    $DiasUsados = max(1, min(90, $DiasUsados));
    $Stmt = $Pdo->prepare("DELETE FROM UsuariosTokensSeguridad WHERE ExpiraEn < NOW() OR (UsadoEn IS NOT NULL AND UsadoEn < DATE_SUB(NOW(), INTERVAL ? DAY))");
    $Stmt->bindValue(1, $DiasUsados, PDO::PARAM_INT);
    $Stmt->execute();
    return (int)$Stmt->rowCount();
}

function SgceMantenimientoLimpiarBloqueosExpirados(PDO $Pdo): int {
    $Stmt = $Pdo->prepare("DELETE FROM IntentosSeguridad WHERE BloqueadoHasta IS NOT NULL AND BloqueadoHasta < NOW()");
    $Stmt->execute();
    return (int)$Stmt->rowCount();
}

function SgceMantenimientoLimpiarRespaldosTemporales(int $Dias = 7): int {
    $Dias = max(1, min(90, $Dias));
    $Dir = defined('SGCE_BACKUP_DIR') ? SGCE_BACKUP_DIR : dirname(__DIR__) . '/storage/backups';
    if (!is_dir($Dir)) { return 0; }
    $Limite = time() - ($Dias * 86400);
    $Patrones = [
        'PreMigracion_Datos_*.sql',
        'PreMigracion_*.tmp',
        'RestorePreview_*.sql',
        'SGCE_TEMP_*.sql',
    ];
    $Eliminados = 0;
    foreach ($Patrones as $Patron) {
        foreach (glob(rtrim($Dir, '/\\') . DIRECTORY_SEPARATOR . $Patron) ?: [] as $Archivo) {
            if (is_file($Archivo) && (int)@filemtime($Archivo) < $Limite && @unlink($Archivo)) { $Eliminados++; }
        }
    }
    return $Eliminados;
}



function SgceMantenimientoCerrarProrrogasPlaneaciones(PDO $Pdo): int {
    if (!SgceDbTablaExiste($Pdo, 'PlaneacionesProrrogas')) { return 0; }
    $Stmt = $Pdo->prepare("UPDATE PlaneacionesProrrogas SET Activo = 0 WHERE Activo = 1 AND FechaLimite < ?");
    $Stmt->execute([date('Y-m-d H:i:s')]);
    return (int)$Stmt->rowCount();
}


function SgceMantenimientoLimpiarPreviasAsignaciones(int $Horas = 2): int {
    $Horas = max(1, min(72, $Horas));
    $Dir = dirname(__DIR__) . '/storage/tmp_uploads/import_assignments';
    if (!is_dir($Dir)) { return 0; }
    $Limite = time() - ($Horas * 3600);
    $Eliminados = 0;
    foreach (glob(rtrim($Dir, '/\\') . DIRECTORY_SEPARATOR . 'previa_*.json') ?: [] as $Archivo) {
        if (is_file($Archivo) && (int)@filemtime($Archivo) < $Limite && @unlink($Archivo)) { $Eliminados++; }
    }
    return $Eliminados;
}

function SgceMantenimientoDiario(PDO $Pdo, array $Opciones = []): array {
    $DiasBitacora = (int)($Opciones['DiasBitacora'] ?? 365);
    $DiasIntentos = (int)($Opciones['DiasIntentos'] ?? 30);
    $DiasRespaldosTemporales = (int)($Opciones['DiasRespaldosTemporales'] ?? 7);
    return [
        'BitacoraArchivada' => SgceBitacoraArchivarAntigua($Pdo, $DiasBitacora),
        'AsistenciasArchivadas' => SgceAsistenciasArchivarCiclosCerrados($Pdo),
        'SesionesExpiradasLimpiadas' => SgceMantenimientoLimpiarSesionesExpiradas($Pdo),
        'SesionesActividadExpiradas' => function_exists('SgceActividadCerrarExpiradas') ? SgceActividadCerrarExpiradas($Pdo, 10) : 0,
        'IntentosSeguridadLimpiados' => SgceMantenimientoLimpiarIntentosSeguridad($Pdo, $DiasIntentos),
        'BloqueosExpiradosLimpiados' => SgceMantenimientoLimpiarBloqueosExpirados($Pdo),
        'TokensCuentaEliminados' => SgceMantenimientoLimpiarTokensCuenta($Pdo, 7),
        'ProrrogasPlaneacionesCerradas' => SgceMantenimientoCerrarProrrogasPlaneaciones($Pdo),
        'RespaldosTemporalesEliminados' => SgceMantenimientoLimpiarRespaldosTemporales($DiasRespaldosTemporales),
        'PreviasAsignacionesEliminadas' => SgceMantenimientoLimpiarPreviasAsignaciones(2),
        'Fecha' => date('Y-m-d H:i:s'),
    ];
}
