<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceCantidadPlaneaciones($Pdo) {
    try {
        $Oferta = SgceOfertaActiva($Pdo);
        $ConfigAcademica = SgceConfiguracionAcademicaPorOferta($Pdo, (int)($Oferta['Id'] ?? 0));
        if (isset($ConfigAcademica['UsaPlaneaciones']) && (int)$ConfigAcademica['UsaPlaneaciones'] !== 1) { return 0; }
        $Cantidad = (int)($ConfigAcademica['PlaneacionesCantidad'] ?? 0);
        if ($Cantidad > 0) { return max(1, min(12, $Cantidad)); }
    } catch (Throwable $E) {}
    $Config = SgceObtenerConfiguracion($Pdo);
    if (isset($Config['UsaPlaneaciones']) && (int)$Config['UsaPlaneaciones'] !== 1) { return 0; }
    $Cantidad = (int)($Config['PlaneacionesCantidad'] ?? 1);
    return max(1, min(12, $Cantidad));
}

function SgceEstadosPlaneacion() {
    return [
        'PENDIENTE' => 'PENDIENTE',
        'SUBIDA' => 'SUBIDA',
        'APROBADA' => 'APROBADA',
        'DEVUELTA' => 'DEVUELTA',
    ];
}

function SgceMateriasDocente($Pdo, $MaestroId) {
    $Ciclo = SgceCicloActivo($Pdo);
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    if ($CicloId <= 0) { return []; }
    $Stmt = $Pdo->prepare("SELECT A.MateriaNombre, G.ProgramaId, PE.Nombre AS ProgramaNombre,
        GROUP_CONCAT(CONCAT(G.Grado, ' ', G.Grupo, ' - ', G.Turno) ORDER BY G.Turno, CAST(G.Grado AS UNSIGNED), G.Grado, G.Grupo SEPARATOR ', ') AS Grupos
        FROM Asignaciones A
        INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId
        INNER JOIN ProgramasEducativos PE ON PE.Id = G.ProgramaId
        WHERE A.MaestroId = ? AND A.CicloId = ? AND A.Activo = 1 AND G.Activo = 1
        GROUP BY A.MateriaNombre, G.ProgramaId, PE.Nombre
        ORDER BY PE.Nombre ASC, A.MateriaNombre ASC");
    $Stmt->execute([(int)$MaestroId, $CicloId]);
    return $Stmt->fetchAll(PDO::FETCH_ASSOC);
}


function SgcePuedeConfigurarCalendarioPlaneaciones($UserSession): bool {
    if (!is_array($UserSession)) { return false; }
    if (SgceTieneRol($UserSession, ['admin'])) { return true; }
    if (!SgceTieneRol($UserSession, ['administrativo'])) { return false; }
    $Username = strtolower(trim((string)($UserSession['Username'] ?? '')));
    return str_starts_with($Username, 'coordinador_');
}

function SgcePlaneacionVentanas(PDO $Pdo, int $CicloId, int $OfertaId, int $Cantidad): array {
    $Salida = [];
    for ($I = 1; $I <= max(0, $Cantidad); $I++) { $Salida[$I] = null; }
    if ($CicloId <= 0 || $OfertaId <= 0 || $Cantidad <= 0 || !SgceDbTablaExiste($Pdo, 'PlaneacionesVentanas')) { return $Salida; }
    $Stmt = $Pdo->prepare('SELECT Id, CicloId, OfertaId, Numero, FechaApertura, FechaCierre, ConfiguradoPor, FechaActualizacion FROM PlaneacionesVentanas WHERE CicloId = ? AND OfertaId = ? AND Numero BETWEEN 1 AND ? ORDER BY Numero');
    $Stmt->execute([$CicloId, $OfertaId, $Cantidad]);
    foreach ($Stmt->fetchAll(PDO::FETCH_ASSOC) as $Row) { $Salida[(int)$Row['Numero']] = $Row; }
    return $Salida;
}

function SgcePlaneacionEstadoVentana(?array $Ventana, ?string $FechaHoy = null): string {
    if (!$Ventana || empty($Ventana['FechaApertura']) || empty($Ventana['FechaCierre'])) { return 'SIN_CONFIGURAR'; }
    $Hoy = $FechaHoy ?: date('Y-m-d');
    if ($Hoy < (string)$Ventana['FechaApertura']) { return 'PROXIMA'; }
    if ($Hoy > (string)$Ventana['FechaCierre']) { return 'CERRADA'; }
    return 'ABIERTA';
}

function SgcePlaneacionEtiquetaVentana(?array $Ventana, ?string $FechaHoy = null): array {
    $Estado = SgcePlaneacionEstadoVentana($Ventana, $FechaHoy);
    $Info = [
        'Estado' => $Estado,
        'Clase' => 'PlaneacionVentanaSinConfigurar',
        'Etiqueta' => 'SIN CALENDARIO',
        'Mensaje' => 'Coordinación todavía no ha configurado el periodo de entrega.',
    ];
    if ($Estado === 'PROXIMA') {
        $Info['Clase'] = 'PlaneacionVentanaProxima';
        $Info['Etiqueta'] = 'PRÓXIMA';
        $Info['Mensaje'] = 'Disponible del ' . date('d/m/Y', strtotime((string)$Ventana['FechaApertura'])) . ' al ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . '.';
    } elseif ($Estado === 'ABIERTA') {
        $Info['Clase'] = 'PlaneacionVentanaAbierta';
        $Info['Etiqueta'] = 'ABIERTA';
        $Info['Mensaje'] = 'Entrega habilitada hasta el ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . ' a las 23:59.';
    } elseif ($Estado === 'CERRADA') {
        $Info['Clase'] = 'PlaneacionVentanaCerrada';
        $Info['Etiqueta'] = 'CERRADA';
        $Info['Mensaje'] = 'El periodo de entrega terminó el ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . '.';
    }
    return $Info;
}

function SgcePlaneacionProrrogaActiva(PDO $Pdo, int $PlaneacionId): ?array {
    if ($PlaneacionId <= 0 || !SgceDbTablaExiste($Pdo, 'PlaneacionesProrrogas')) { return null; }
    $Stmt = $Pdo->prepare('SELECT Id, PlaneacionId, FechaLimite, ConcedidaPor, Motivo, Activo, FechaActualizacion FROM PlaneacionesProrrogas WHERE PlaneacionId = ? AND Activo = 1 AND FechaLimite >= ? LIMIT 1');
    $Stmt->execute([$PlaneacionId, date('Y-m-d H:i:s')]);
    $Row = $Stmt->fetch(PDO::FETCH_ASSOC);
    return $Row ?: null;
}

function SgcePlaneacionPermisoSubida(PDO $Pdo, int $CicloId, int $OfertaId, int $Numero, ?array $RegistroActual = null, ?array $Ventana = null): array {
    $Info = SgcePlaneacionEtiquetaVentana($Ventana);
    if ($Info['Estado'] === 'ABIERTA') {
        return ['Permitida' => true, 'Modo' => 'VENTANA', 'InfoVentana' => $Info, 'Prorroga' => null, 'Mensaje' => $Info['Mensaje']];
    }
    $PlaneacionId = (int)($RegistroActual['Id'] ?? 0);
    if ($PlaneacionId > 0) {
        $Prorroga = SgcePlaneacionProrrogaActiva($Pdo, $PlaneacionId);
        if ($Prorroga) {
            return [
                'Permitida' => true,
                'Modo' => 'PRORROGA',
                'InfoVentana' => $Info,
                'Prorroga' => $Prorroga,
                'Mensaje' => 'Prórroga individual habilitada hasta el ' . date('d/m/Y H:i', strtotime((string)$Prorroga['FechaLimite'])) . '.',
            ];
        }
    }
    return ['Permitida' => false, 'Modo' => $Info['Estado'], 'InfoVentana' => $Info, 'Prorroga' => null, 'Mensaje' => $Info['Mensaje']];
}

function SgcePlaneacionVersionesPorIds(PDO $Pdo, array $PlaneacionIds): array {
    $Ids = array_values(array_unique(array_filter(array_map('intval', $PlaneacionIds), static fn($V) => $V > 0)));
    if (!$Ids || !SgceDbTablaExiste($Pdo, 'PlaneacionesVersiones')) { return []; }
    $Placeholders = implode(',', array_fill(0, count($Ids), '?'));
    $Stmt = $Pdo->prepare("SELECT V.Id, V.PlaneacionId, V.VersionArchivo, V.Titulo, V.ArchivoOriginal, V.ArchivoGuardado, V.MimeType, V.TamanoBytes, V.Estado, V.NotaRevision, V.RevisadoPor, V.FechaRevision, V.FechaSubida, U.NombreCompleto AS RevisorNombre FROM PlaneacionesVersiones V LEFT JOIN Usuarios U ON U.Id = V.RevisadoPor WHERE V.PlaneacionId IN ({$Placeholders}) ORDER BY V.PlaneacionId, V.VersionArchivo DESC");
    $Stmt->execute($Ids);
    $Salida = [];
    foreach ($Stmt->fetchAll(PDO::FETCH_ASSOC) as $Row) { $Salida[(int)$Row['PlaneacionId']][] = $Row; }
    return $Salida;
}

function SgcePlaneacionSincronizarVersionActual(PDO $Pdo, int $PlaneacionId, int $VersionArchivo): void {
    if ($PlaneacionId <= 0 || $VersionArchivo <= 0 || !SgceDbTablaExiste($Pdo, 'PlaneacionesVersiones')) { return; }
    $Stmt = $Pdo->prepare("INSERT IGNORE INTO PlaneacionesVersiones (PlaneacionId, VersionArchivo, Titulo, ArchivoOriginal, ArchivoGuardado, MimeType, TamanoBytes, Estado, NotaRevision, RevisadoPor, FechaRevision, FechaSubida) SELECT Id, VersionArchivo, Titulo, ArchivoOriginal, ArchivoGuardado, MimeType, TamanoBytes, Estado, NotaRevision, RevisadoPor, FechaRevision, FechaActualizacion FROM Planeaciones WHERE Id = ? AND VersionArchivo = ? LIMIT 1");
    $Stmt->execute([$PlaneacionId, $VersionArchivo]);
}

/**
 * Construye un nombre corto y determinista para el advisory lock de una entrega.
 * GET_LOCK es por conexión y protege incluso la primera V1, cuando aún no existe
 * una fila en Planeaciones que pueda bloquearse con SELECT ... FOR UPDATE.
 */
function SgcePlaneacionLockNombre(int $CicloId, int $OfertaId, int $ProgramaId, int $MaestroId, string $Materia, int $Numero): string {
    $MateriaCanonica = function_exists('mb_strtolower') ? mb_strtolower(trim($Materia), 'UTF-8') : strtolower(trim($Materia));
    $Huella = hash('sha256', implode('|', [$CicloId, $OfertaId, $ProgramaId, $MaestroId, $MateriaCanonica, $Numero]));
    return 'sgce:plan:' . substr($Huella, 0, 48);
}

function SgcePlaneacionAdquirirLock(PDO $Pdo, int $CicloId, int $OfertaId, int $ProgramaId, int $MaestroId, string $Materia, int $Numero, int $TimeoutSegundos = 10): string {
    $Nombre = SgcePlaneacionLockNombre($CicloId, $OfertaId, $ProgramaId, $MaestroId, $Materia, $Numero);
    $TimeoutSegundos = max(1, min(30, $TimeoutSegundos));
    $Stmt = $Pdo->prepare('SELECT GET_LOCK(?, ?)');
    $Stmt->execute([$Nombre, $TimeoutSegundos]);
    $Resultado = $Stmt->fetchColumn();
    if ((string)$Resultado !== '1') {
        throw new RuntimeException('Otra carga de esta misma planeación se está procesando. Espera unos segundos e inténtalo nuevamente.');
    }
    return $Nombre;
}

function SgcePlaneacionLiberarLock(PDO $Pdo, ?string $Nombre): void {
    if (!$Nombre) { return; }
    try {
        $Stmt = $Pdo->prepare('SELECT RELEASE_LOCK(?)');
        $Stmt->execute([$Nombre]);
    } catch (Throwable $E) {
        // El lock también se libera al cerrar la conexión. No ocultar el resultado
        // de una operación ya confirmada por un fallo de liberación no crítico.
    }
}

function SgcePlaneacionValidarFecha(string $Fecha): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $Fecha)) { return false; }
    $D = DateTime::createFromFormat('!Y-m-d', $Fecha);
    return $D instanceof DateTime && $D->format('Y-m-d') === $Fecha;
}
