<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/services/MaestroService.php';

// Funciones académicas de asignaciones docentes.

function SgceGrupoTieneUsoAcademico(PDO $Pdo, int $GrupoId): bool {
    if ($GrupoId <= 0) { return false; }
    // Asistencias y calificaciones solo atribuían uso cuando existía su asignación.
    $Stmt = $Pdo->prepare('SELECT
        EXISTS (SELECT 1 FROM AlumnoInscripciones WHERE GrupoId = ?)
        OR EXISTS (SELECT 1 FROM MateriasGrupo WHERE GrupoId = ?)
        OR EXISTS (SELECT 1 FROM Asignaciones WHERE GrupoId = ?)');
    $Stmt->execute([$GrupoId, $GrupoId, $GrupoId]);
    return (bool)$Stmt->fetchColumn();
}

function SgceCicloOfertaTieneCalificaciones(PDO $Pdo, int $CicloId, int $OfertaId): bool {
    if ($CicloId <= 0 || $OfertaId <= 0) { return false; }
    $Stmt = $Pdo->prepare('SELECT 1 FROM PeriodosEvaluacion P INNER JOIN Calificaciones Cal ON Cal.PeriodoId = P.Id WHERE P.CicloId = ? AND P.OfertaId = ? LIMIT 1');
    $Stmt->execute([$CicloId, $OfertaId]);
    return $Stmt->fetchColumn() !== false;
}

function SgceCicloOfertaTienePlaneaciones(PDO $Pdo, int $CicloId, int $OfertaId): bool {
    if ($CicloId <= 0 || $OfertaId <= 0 || !SgceDbTablaExiste($Pdo, 'Planeaciones')) { return false; }
    $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM Planeaciones WHERE CicloId = ? AND OfertaId = ?');
    $Stmt->execute([$CicloId, $OfertaId]);
    return (int)$Stmt->fetchColumn() > 0;
}

function SgceAsignacionTieneDatosAcademicos(PDO $Pdo, int $AsignacionId): bool {
    if ($AsignacionId <= 0) { return false; }
    // Consultar las fuentes obligatorias en la misma instantánea durante un archivado concurrente.
    $Stmt = $Pdo->prepare("SELECT 1 FROM Asignaciones A WHERE A.Id = ? AND (
        EXISTS (SELECT 1 FROM Calificaciones C WHERE C.AsignacionId = A.Id)
        OR EXISTS (SELECT 1 FROM Asistencias P WHERE P.CicloId = A.CicloId AND P.AsignacionId = A.Id)
        OR EXISTS (SELECT 1 FROM AsistenciasArchivo H WHERE H.CicloId = A.CicloId AND H.AsignacionId = A.Id)
    )");
    $Stmt->execute([$AsignacionId]);
    return $Stmt->fetchColumn() !== false;
}

function SgceBloquearAsignacionAdministrativa(PDO $Pdo, int $AsignacionId, int $CicloId, int $NuevoMaestroId = 0): array {
    if (!$Pdo->inTransaction()) { throw new LogicException('La asignación debe editarse dentro de una transacción.'); }

    $Ciclo = $Pdo->prepare('SELECT Id FROM CiclosEscolares WHERE Id = ? AND Activo = 1 LOCK IN SHARE MODE');
    $Ciclo->execute([$CicloId]);
    if (!$Ciclo->fetchColumn()) { throw new RuntimeException('El ciclo de la asignación dejó de estar activo.'); }

    if ($NuevoMaestroId > 0) {
        $Docente = $Pdo->prepare("SELECT Id FROM Usuarios WHERE Id = ? AND Rol = 'maestro' AND Activo = 1 LOCK IN SHARE MODE");
        $Docente->execute([$NuevoMaestroId]);
        if (!$Docente->fetchColumn()) { throw new RuntimeException('El nuevo docente debe estar activo.'); }
    }

    $Bloqueo = $Pdo->prepare('SELECT Id, MaestroId FROM Asignaciones WHERE Id = ? AND CicloId = ? AND Activo = 1 FOR UPDATE');
    $Bloqueo->execute([$AsignacionId, $CicloId]);
    $Asignacion = $Bloqueo->fetch(PDO::FETCH_ASSOC);
    if (!$Asignacion) { throw new RuntimeException('La asignación no está activa en el ciclo actual.'); }
    return $Asignacion;
}

/**
 * Responsable de la asignación en el momento de la captura. Las expresiones son alias/columnas
 * que entregan los repositorios, nunca parámetros de una solicitud.
 * Dos responsables en el mismo segundo de un relevo se consideran indeterminados.
 */
function SgceAsignacionResponsableHistoricoSql(string $Asignacion, string $FechaRegistro): string {
    return "COALESCE(
        (SELECT CASE WHEN MIN(H.MaestroId) = MAX(H.MaestroId) THEN MIN(H.MaestroId) END
         FROM AsignacionDocenteHistorial H
         WHERE H.AsignacionId = {$Asignacion}.Id
           AND (H.FechaInicio IS NULL OR H.FechaInicio <= {$FechaRegistro})
           AND (H.FechaFin IS NULL OR H.FechaFin >= {$FechaRegistro})),
        CASE WHEN NOT EXISTS (SELECT 1 FROM AsignacionDocenteHistorial H0 WHERE H0.AsignacionId = {$Asignacion}.Id)
           THEN {$Asignacion}.MaestroId END
    )";
}

function SgceDocenteAsignacionesActuales(PDO $Pdo, int $MaestroId): int {
    if ($MaestroId <= 0 || !SgceDbTablaExiste($Pdo, 'Asignaciones')) { return 0; }
    $Stmt = $Pdo->prepare("SELECT COUNT(*)
        FROM Asignaciones A
        INNER JOIN CiclosEscolares C ON C.Id = A.CicloId AND C.Activo = 1
        INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId AND G.Activo = 1
        WHERE A.MaestroId = ? AND A.Activo = 1");
    $Stmt->execute([$MaestroId]);
    return (int)$Stmt->fetchColumn();
}

function SgceAsignacionTieneHistorialActivo(PDO $Pdo, int $AsignacionId, int $MaestroId): bool {
    if (!SgceDbTablaExiste($Pdo, 'AsignacionDocenteHistorial')) { return false; }
    $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM AsignacionDocenteHistorial WHERE AsignacionId = ? AND MaestroId = ? AND FechaFin IS NULL');
    $Stmt->execute([$AsignacionId, $MaestroId]);
    return (int)$Stmt->fetchColumn() > 0;
}

function SgceRegistrarDocenteAsignacionActual(PDO $Pdo, int $AsignacionId, int $MaestroId, int $UsuarioId = 0, string $Tipo = 'TITULAR', string $Motivo = ''): void {
    if ($AsignacionId <= 0 || $MaestroId <= 0 || !SgceDbTablaExiste($Pdo, 'AsignacionDocenteHistorial')) { return; }
    $Tipo = in_array($Tipo, ['TITULAR','INTERINATO','RELEVO'], true) ? $Tipo : 'TITULAR';
    if (SgceAsignacionTieneHistorialActivo($Pdo, $AsignacionId, $MaestroId)) { return; }
    $Momento = $Pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
    $StmtCerrar = $Pdo->prepare('UPDATE AsignacionDocenteHistorial SET FechaFin = ? WHERE AsignacionId = ? AND FechaFin IS NULL');
    $StmtCerrar->execute([$Momento, $AsignacionId]);
    $Stmt = $Pdo->prepare('INSERT INTO AsignacionDocenteHistorial (AsignacionId, MaestroId, FechaInicio, TipoMovimiento, Motivo, RegistradoPor) VALUES (?, ?, ?, ?, ?, NULLIF(?,0))');
    $Stmt->execute([$AsignacionId, $MaestroId, $Momento, $Tipo, $Motivo, $UsuarioId]);
}


function SgceAsignacionCrearOReactivar(PDO $Pdo, int $MaestroId, int $MateriaGrupoId, int $CicloId, int $UsuarioId = 0, string $Motivo = 'ALTA DE ASIGNACIÓN'): array {
    if ($MaestroId <= 0 || $MateriaGrupoId <= 0 || $CicloId <= 0) { throw new RuntimeException('Datos de asignación inválidos.'); }

    $TransaccionPropia = !$Pdo->inTransaction();
    if ($TransaccionPropia) { $Pdo->beginTransaction(); }
    try {
        // Bloquea también al docente para impedir que una desactivación concurrente
        // ocurra entre la validación y la creación/reactivación de la asignación.
        $StmtMaestro = $Pdo->prepare("SELECT Id FROM Usuarios WHERE Id = ? AND Rol = 'maestro' AND Activo = 1 FOR UPDATE");
        $StmtMaestro->execute([$MaestroId]);
        if (!(int)$StmtMaestro->fetchColumn()) { throw new RuntimeException('El docente debe estar activo.'); }

        $StmtMateria = $Pdo->prepare('SELECT MG.Id, MG.CicloId, MG.GrupoId, MG.MateriaId, MG.MateriaNombre, MG.HorasSemana, MG.Activo, G.Activo AS GrupoActivo FROM MateriasGrupo MG INNER JOIN Grupos G ON G.Id = MG.GrupoId AND G.CicloId = MG.CicloId WHERE MG.Id = ? FOR UPDATE');
        $StmtMateria->execute([$MateriaGrupoId]);
        $MateriaGrupo = $StmtMateria->fetch();
        if (!$MateriaGrupo || (int)$MateriaGrupo['CicloId'] !== $CicloId || (int)$MateriaGrupo['Activo'] !== 1 || (int)$MateriaGrupo['GrupoActivo'] !== 1) {
            throw new RuntimeException('La materia seleccionada debe pertenecer al ciclo activo y estar habilitada.');
        }

        $StmtAsignacion = $Pdo->prepare('SELECT Id, MaestroId, Activo FROM Asignaciones WHERE MateriaGrupoId = ? LIMIT 1 FOR UPDATE');
        $StmtAsignacion->execute([$MateriaGrupoId]);
        $Asignacion = $StmtAsignacion->fetch();

        if ($Asignacion && (int)$Asignacion['Activo'] === 1) {
            if ((int)$Asignacion['MaestroId'] === $MaestroId) {
                if ($TransaccionPropia) { $Pdo->commit(); }
                return ['Id' => (int)$Asignacion['Id'], 'Estado' => 'YA_EXISTENTE'];
            }
            throw new RuntimeException('Esa materia ya tiene otro docente asignado. Usa Editar para registrar un relevo/interinato.');
        }

        if ($Asignacion && SgceAsignacionTieneDatosAcademicos($Pdo, (int)$Asignacion['Id'])) {
            throw new RuntimeException('La asignación está inactiva pero conserva datos académicos. Debe revisarse manualmente antes de reactivarla.');
        }

        if ($Asignacion) {
            $AsignacionId = (int)$Asignacion['Id'];
            $Pdo->prepare('UPDATE Asignaciones SET MaestroId = ?, CicloId = ?, GrupoId = ?, MateriaGrupoId = ?, MateriaId = ?, MateriaNombre = ?, MateriaBusqueda = ?, HorasSemana = ?, Activo = 1 WHERE Id = ?')
                ->execute([$MaestroId, $CicloId, (int)$MateriaGrupo['GrupoId'], $MateriaGrupoId, (int)$MateriaGrupo['MateriaId'], (string)$MateriaGrupo['MateriaNombre'], SgceTextoBusquedaNormalizado((string)$MateriaGrupo['MateriaNombre']), (int)$MateriaGrupo['HorasSemana'], $AsignacionId]);
            SgceRegistrarDocenteAsignacionActual($Pdo, $AsignacionId, $MaestroId, $UsuarioId, 'TITULAR', $Motivo !== '' ? $Motivo : 'REACTIVACIÓN DE ASIGNACIÓN');
            if ($TransaccionPropia) { $Pdo->commit(); }
            return ['Id' => $AsignacionId, 'Estado' => 'REACTIVADA'];
        }

        $Pdo->prepare('INSERT INTO Asignaciones (CicloId, MaestroId, GrupoId, MateriaGrupoId, MateriaId, MateriaNombre, MateriaBusqueda, HorasSemana, Activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)')
            ->execute([$CicloId, $MaestroId, (int)$MateriaGrupo['GrupoId'], $MateriaGrupoId, (int)$MateriaGrupo['MateriaId'], (string)$MateriaGrupo['MateriaNombre'], SgceTextoBusquedaNormalizado((string)$MateriaGrupo['MateriaNombre']), (int)$MateriaGrupo['HorasSemana']]);
        $AsignacionId = (int)$Pdo->lastInsertId();
        SgceRegistrarDocenteAsignacionActual($Pdo, $AsignacionId, $MaestroId, $UsuarioId, 'TITULAR', $Motivo !== '' ? $Motivo : 'ALTA DE ASIGNACIÓN');
        if ($TransaccionPropia) { $Pdo->commit(); }
        return ['Id' => $AsignacionId, 'Estado' => 'CREADA'];
    } catch (Throwable $E) {
        if ($TransaccionPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    }
}

function SgceRelevarDocenteAsignacion(PDO $Pdo, int $AsignacionId, int $NuevoMaestroId, int $UsuarioId = 0, string $Motivo = '', int $CicloEsperadoId = 0): bool {
    if ($NuevoMaestroId <= 0) { throw new RuntimeException('Selecciona un docente activo.'); }
    if ($CicloEsperadoId <= 0) {
        $Ciclo = $Pdo->prepare('SELECT CicloId FROM Asignaciones WHERE Id = ?');
        $Ciclo->execute([$AsignacionId]);
        $CicloEsperadoId = (int)$Ciclo->fetchColumn();
    }
    $Asignacion = SgceBloquearAsignacionAdministrativa($Pdo, $AsignacionId, $CicloEsperadoId, $NuevoMaestroId);
    $MaestroAnteriorId = (int)$Asignacion['MaestroId'];
    if ($MaestroAnteriorId === $NuevoMaestroId) {
        SgceRegistrarDocenteAsignacionActual($Pdo, $AsignacionId, $NuevoMaestroId, $UsuarioId, 'TITULAR', 'REGISTRO ACTUAL SIN CAMBIO');
        return false;
    }
    if (trim($Motivo) === '') { throw new RuntimeException('Captura el motivo del cambio docente.'); }

    $TieneHistorial = SgceAsignacionTieneHistorialActivo($Pdo, $AsignacionId, $MaestroAnteriorId);
    $Momento = $Pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
    $UltimoCierre = null;
    if (!$TieneHistorial) {
        $StmtCierre = $Pdo->prepare('SELECT MAX(FechaFin) FROM AsignacionDocenteHistorial WHERE AsignacionId = ? AND FechaFin <= ?');
        $StmtCierre->execute([$AsignacionId, $Momento]);
        $UltimoCierre = $StmtCierre->fetchColumn();
    }
    $Pdo->prepare('UPDATE AsignacionDocenteHistorial SET FechaFin = ? WHERE AsignacionId = ? AND FechaFin IS NULL')
        ->execute([$Momento, $AsignacionId]);
    if (!$TieneHistorial) {
        $Pdo->prepare('INSERT INTO AsignacionDocenteHistorial (AsignacionId, MaestroId, FechaInicio, FechaFin, TipoMovimiento, Motivo, RegistradoPor) VALUES (?, ?, ?, ?, ?, ?, NULLIF(?,0))')
            ->execute([$AsignacionId, $MaestroAnteriorId, $UltimoCierre, $Momento, 'TITULAR', 'DOCENTE RESPONSABLE ANTERIOR ANTES DEL RELEVO', $UsuarioId]);
    }
    $Pdo->prepare('UPDATE Asignaciones SET MaestroId = ? WHERE Id = ?')->execute([$NuevoMaestroId, $AsignacionId]);
    $Pdo->prepare('INSERT INTO AsignacionDocenteHistorial (AsignacionId, MaestroId, FechaInicio, TipoMovimiento, Motivo, RegistradoPor) VALUES (?, ?, ?, ?, ?, NULLIF(?,0))')
        ->execute([$AsignacionId, $NuevoMaestroId, $Momento, 'INTERINATO', $Motivo, $UsuarioId]);
    return true;
}

