<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceImportacionAsignacionesDir(): string {
    $Dir = dirname(__DIR__, 2) . '/storage/tmp_uploads/import_assignments';
    if (function_exists('SgceAsegurarCarpetaProtegida')) {
        SgceAsegurarCarpetaProtegida($Dir);
    } elseif (!is_dir($Dir)) {
        @mkdir($Dir, 0750, true);
    }
    return $Dir;
}

function SgceImportacionAsignacionesLimpiarPreviaSesion(): void {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $Previa = $_SESSION['SgceAsignacionesPrevia'] ?? null;
    if (is_array($Previa)) {
        $Token = (string)($Previa['Token'] ?? '');
        if (preg_match('/^[a-f0-9]{48}$/', $Token)) {
            $Ruta = SgceImportacionAsignacionesDir() . '/previa_' . $Token . '.json';
            if (is_file($Ruta)) { @unlink($Ruta); }
        }
    }
    unset($_SESSION['SgceAsignacionesPrevia']);
}

function SgceImportacionAsignacionesPreviaSesion(): array {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $Previa = $_SESSION['SgceAsignacionesPrevia'] ?? [];
    if (!is_array($Previa)) { return []; }
    $Expira = (int)($Previa['Expira'] ?? 0);
    if ($Expira > 0 && $Expira < time()) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        return [];
    }
    return $Previa;
}

function SgceImportacionAsignacionesGuardarPrevia(array $Payload, array $Vista): string {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    SgceImportacionAsignacionesLimpiarPreviaSesion();

    $Token = bin2hex(random_bytes(24));
    $Ruta = SgceImportacionAsignacionesDir() . '/previa_' . $Token . '.json';
    $Payload['Token'] = $Token;
    $Json = json_encode($Payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($Json === false || file_put_contents($Ruta, $Json, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo preparar la vista previa de asignaciones. Revisa permisos de storage/tmp_uploads.');
    }
    @chmod($Ruta, 0640);

    $Vista['Token'] = $Token;
    $_SESSION['SgceAsignacionesPrevia'] = $Vista;
    return $Token;
}

function SgceImportacionAsignacionesCargarPreviaServidor(string $Token): array {
    if (!preg_match('/^[a-f0-9]{48}$/', $Token)) { return []; }
    $Ruta = SgceImportacionAsignacionesDir() . '/previa_' . $Token . '.json';
    if (!is_file($Ruta)) { return []; }
    $Raw = file_get_contents($Ruta);
    if ($Raw === false) { return []; }
    $Payload = json_decode($Raw, true);
    return is_array($Payload) ? $Payload : [];
}

function SgceImportacionAsignacionesContexto(PDO $Pdo, int $CicloId): array {
    if ($CicloId <= 0) { throw new RuntimeException('Primero configura un ciclo escolar activo.'); }
    $Oferta = SgceOfertaActiva($Pdo);
    $OfertaId = (int)($Oferta['Id'] ?? 0);
    if ($OfertaId <= 0) { throw new RuntimeException('Primero configura la estructura académica.'); }

    $Etapas = SgceEtapasAcademicasListar($Pdo, $OfertaId, true);
    $PorOrden = [];
    $PorNombre = [];
    foreach ($Etapas as $Etapa) {
        $PorOrden[(int)$Etapa['Orden']] = $Etapa;
        $PorNombre[SgceNormalizarMayusculas((string)$Etapa['Nombre'])] = $Etapa;
        $PorNombre[SgceNormalizarMayusculas(SgceEtapaNombreVisual($Etapa, (string)($Oferta['TipoPeriodizacion'] ?? 'ANUAL')))] = $Etapa;
    }
    return [
        'CicloId' => $CicloId,
        'OfertaId' => $OfertaId,
        'Oferta' => $Oferta,
        'EtapasPorOrden' => $PorOrden,
        'EtapasPorNombre' => $PorNombre,
    ];
}

function SgceImportacionAsignacionesNombreCoincide(string $Archivo, string $Sistema): bool {
    return SgceTextoBusquedaNormalizado($Archivo) !== ''
        && SgceTextoBusquedaNormalizado($Archivo) === SgceTextoBusquedaNormalizado($Sistema);
}

function SgceImportacionAsignacionesResolverFila(PDO $Pdo, array $Data, int $NumeroFila, array $Ctx): array {
    $Data = array_values(array_map(static fn($V) => trim((string)$V), $Data));
    $Extra = array_slice($Data, 6);
    if (count(array_filter($Extra, static fn($V) => trim((string)$V) !== '')) > 0) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'La fila contiene columnas adicionales. Usa exactamente: USUARIO, DOCENTE, MATERIA, GRADO, GRUPO, TURNO.', 'Datos' => array_slice($Data, 0, 8)];
    }
    if (count($Data) < 6) { $Data = array_pad($Data, 6, ''); }

    [$Usuario, $Docente, $MateriaEntrada, $EtapaEntrada, $GrupoEntrada, $TurnoEntrada] = array_slice($Data, 0, 6);
    $Docente = SgceNormalizarNombre($Docente);
    $Materia = SgceNormalizarMayusculas($MateriaEntrada);
    $EtapaTxt = SgceNormalizarEtapaAcademica($EtapaEntrada);
    $Grupo = SgceNormalizarGrupo($GrupoEntrada);
    $Turno = SgceNormalizarTurno($TurnoEntrada);

    if ($Usuario === '' || !preg_match('/^[a-zA-Z0-9._@-]{3,80}$/', $Usuario)) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'USUARIO inválido.', 'Datos' => $Data];
    }
    if ($Docente === '' || SgceLongitudTexto($Docente) > 140) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'DOCENTE inválido.', 'Datos' => $Data];
    }
    if ($Materia === '' || SgceLongitudTexto($Materia) > 140) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'MATERIA inválida.', 'Datos' => $Data];
    }
    if ($EtapaTxt === '' || $Grupo === '' || $Turno === '') {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'GRADO, GRUPO o TURNO inválido.', 'Datos' => $Data];
    }

    $StmtUsuario = $Pdo->prepare("SELECT Id, Username, NombreCompleto, Rol, Activo FROM Usuarios WHERE Username = ? LIMIT 1");
    $StmtUsuario->execute([$Usuario]);
    $UsuarioRow = $StmtUsuario->fetch();
    if (!$UsuarioRow) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'El USUARIO no existe en SGCE.', 'Datos' => $Data];
    }
    if ((string)$UsuarioRow['Rol'] !== 'maestro' || (int)$UsuarioRow['Activo'] !== 1) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'El USUARIO existe, pero no corresponde a un docente activo.', 'Datos' => $Data];
    }
    if (!SgceImportacionAsignacionesNombreCoincide($Docente, (string)$UsuarioRow['NombreCompleto'])) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'El nombre del DOCENTE no coincide con el USUARIO. En SGCE: ' . (string)$UsuarioRow['NombreCompleto'] . '.', 'Datos' => $Data];
    }

    $EtapaId = SgceResolverEtapaImportacionMateria($EtapaTxt, $Ctx['EtapasPorOrden'], $Ctx['EtapasPorNombre']);
    if ($EtapaId <= 0) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'El GRADO/ETAPA no existe en la estructura académica activa.', 'Datos' => $Data];
    }

    $StmtGrupo = $Pdo->prepare('SELECT Id, Grado, Grupo, Turno, ProgramaId, EtapaId FROM Grupos WHERE CicloId = ? AND OfertaId = ? AND EtapaId = ? AND Grupo = ? AND Turno = ? AND Activo = 1 ORDER BY Id ASC');
    $StmtGrupo->execute([(int)$Ctx['CicloId'], (int)$Ctx['OfertaId'], $EtapaId, $Grupo, $Turno]);
    $Grupos = $StmtGrupo->fetchAll();
    if (count($Grupos) === 0) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'No existe un grupo activo que coincida con GRADO/ETAPA, GRUPO y TURNO.', 'Datos' => $Data];
    }
    if (count($Grupos) > 1) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'La combinación GRADO/ETAPA, GRUPO y TURNO es ambigua entre varios programas educativos. Esta asignación debe resolverse manualmente.', 'Datos' => $Data];
    }
    $GrupoRow = $Grupos[0];
    $GrupoId = (int)$GrupoRow['Id'];

    $StmtMaterias = $Pdo->prepare('SELECT Id, MateriaId, MateriaNombre, HorasSemana, Activo FROM MateriasGrupo WHERE CicloId = ? AND GrupoId = ? AND Activo = 1 ORDER BY Id ASC');
    $StmtMaterias->execute([(int)$Ctx['CicloId'], $GrupoId]);
    $Coincidentes = [];
    $MateriaClave = SgceTextoBusquedaNormalizado($Materia);
    foreach ($StmtMaterias->fetchAll() as $MateriaRow) {
        if (SgceTextoBusquedaNormalizado((string)$MateriaRow['MateriaNombre']) === $MateriaClave) { $Coincidentes[] = $MateriaRow; }
    }
    if (count($Coincidentes) === 0) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'La MATERIA no está registrada en el grupo indicado.', 'Datos' => $Data];
    }
    if (count($Coincidentes) > 1) {
        return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'La MATERIA es ambigua dentro del grupo. Revisa el catálogo de materias.', 'Datos' => $Data];
    }
    $MateriaGrupo = $Coincidentes[0];
    $MateriaGrupoId = (int)$MateriaGrupo['Id'];

    $StmtAsignacion = $Pdo->prepare('SELECT A.Id, A.MaestroId, A.Activo, U.Username, U.NombreCompleto FROM Asignaciones A INNER JOIN Usuarios U ON U.Id = A.MaestroId WHERE A.MateriaGrupoId = ? LIMIT 1');
    $StmtAsignacion->execute([$MateriaGrupoId]);
    $Asignacion = $StmtAsignacion->fetch();

    $Estado = 'NUEVA';
    $Detalle = 'Lista para crear.';
    if ($Asignacion) {
        if ((int)$Asignacion['Activo'] === 1) {
            if ((int)$Asignacion['MaestroId'] === (int)$UsuarioRow['Id']) {
                $Estado = 'YA_EXISTENTE';
                $Detalle = 'Ya está asignada al mismo docente; no se duplicará.';
            } else {
                return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'CONFLICTO: la materia ya está asignada a ' . (string)$Asignacion['NombreCompleto'] . ' (' . (string)$Asignacion['Username'] . '). Usa Editar para un relevo/interinato.', 'Datos' => $Data];
            }
        } else {
            if (SgceAsignacionTieneDatosAcademicos($Pdo, (int)$Asignacion['Id'])) {
                return ['Ok' => false, 'Fila' => $NumeroFila, 'Motivo' => 'La asignación existe inactiva pero conserva datos académicos. Debe revisarse manualmente.', 'Datos' => $Data];
            }
            $Estado = 'REACTIVAR';
            $Detalle = 'Asignación inactiva sin datos académicos; se puede reactivar.';
        }
    }

    return [
        'Ok' => true,
        'Fila' => $NumeroFila,
        'Estado' => $Estado,
        'Detalle' => $Detalle,
        'Usuario' => (string)$UsuarioRow['Username'],
        'Docente' => (string)$UsuarioRow['NombreCompleto'],
        'MaestroId' => (int)$UsuarioRow['Id'],
        'Materia' => (string)$MateriaGrupo['MateriaNombre'],
        'MateriaGrupoId' => $MateriaGrupoId,
        'MateriaId' => (int)$MateriaGrupo['MateriaId'],
        'HorasSemana' => (int)$MateriaGrupo['HorasSemana'],
        'GrupoId' => $GrupoId,
        'Grado' => (string)$GrupoRow['Grado'],
        'Grupo' => (string)$GrupoRow['Grupo'],
        'Turno' => (string)$GrupoRow['Turno'],
        'Datos' => [$Usuario, $Docente, $Materia, $EtapaEntrada, $Grupo, $Turno],
    ];
}

function SgceImportacionAsignacionesExtraerDatos(array $Filas): array {
    $Datos = [];
    foreach ($Filas as $Indice => $Data) {
        $Data = array_values(array_map(static fn($V) => trim((string)$V), (array)$Data));
        if (EsFilaVacia($Data)) { continue; }
        if (EsEncabezadoAsignacion($Data)) { continue; }
        $Datos[] = ['Fila' => $Indice + 1, 'Datos' => $Data];
    }
    return $Datos;
}

function SgceImportacionAsignacionesAnalizarDatos(PDO $Pdo, array $Datos, int $CicloId): array {
    $Ctx = SgceImportacionAsignacionesContexto($Pdo, $CicloId);
    $Resumen = [
        'Filas' => count($Datos),
        'Nuevas' => 0,
        'Reactivar' => 0,
        'Ya existentes' => 0,
        'Errores' => 0,
    ];
    $Resultados = [];
    $Errores = [];
    $VistosMateriaGrupo = [];
    $HorasNuevas = 0;

    foreach ($Datos as $Item) {
        $Fila = (int)($Item['Fila'] ?? 0);
        $Data = (array)($Item['Datos'] ?? []);
        $Resultado = SgceImportacionAsignacionesResolverFila($Pdo, $Data, $Fila, $Ctx);

        if (!empty($Resultado['Ok'])) {
            $MateriaGrupoId = (int)$Resultado['MateriaGrupoId'];
            if (isset($VistosMateriaGrupo[$MateriaGrupoId])) {
                $Anterior = $VistosMateriaGrupo[$MateriaGrupoId];
                $Resultado = [
                    'Ok' => false,
                    'Fila' => $Fila,
                    'Motivo' => 'La misma materia-grupo aparece más de una vez en el archivo (también en fila ' . $Anterior . ').',
                    'Datos' => $Data,
                ];
            } else {
                $VistosMateriaGrupo[$MateriaGrupoId] = $Fila;
            }
        }

        if (empty($Resultado['Ok'])) {
            $Resumen['Errores']++;
            if (count($Errores) < 1000) {
                $Errores[] = [
                    'Fila' => (int)($Resultado['Fila'] ?? $Fila),
                    'Motivo' => (string)($Resultado['Motivo'] ?? 'Error de validación.'),
                    'Datos' => array_values(array_map(static fn($V) => (string)$V, (array)($Resultado['Datos'] ?? $Data))),
                ];
            }
        } else {
            if ($Resultado['Estado'] === 'NUEVA') { $Resumen['Nuevas']++; $HorasNuevas += (int)$Resultado['HorasSemana']; }
            elseif ($Resultado['Estado'] === 'REACTIVAR') { $Resumen['Reactivar']++; $HorasNuevas += (int)$Resultado['HorasSemana']; }
            else { $Resumen['Ya existentes']++; }
        }
        if (count($Resultados) < 60) { $Resultados[] = $Resultado; }
    }

    $Resumen['Válidas'] = $Resumen['Nuevas'] + $Resumen['Reactivar'] + $Resumen['Ya existentes'];
    $Resumen['Horas a activar'] = $HorasNuevas;
    return ['Resumen' => $Resumen, 'Resultados' => $Resultados, 'Errores' => $Errores, 'Datos' => $Datos];
}

function SgceImportacionAsignacionesBloquearObjetos(PDO $Pdo, array $Analisis): void {
    $MateriaGrupoIds = [];
    $MaestroIds = [];
    foreach ((array)($Analisis['Resultados'] ?? []) as $R) {
        if (empty($R['Ok'])) { continue; }
        $MateriaGrupoIds[] = (int)$R['MateriaGrupoId'];
        $MaestroIds[] = (int)$R['MaestroId'];
    }
    // Si la vista fue truncada a 60 resultados, resolver IDs desde todos los datos sin usar esta función.
    $MateriaGrupoIds = array_values(array_unique(array_filter($MateriaGrupoIds)));
    $MaestroIds = array_values(array_unique(array_filter($MaestroIds)));

    if ($MaestroIds) {
        sort($MaestroIds, SORT_NUMERIC);
        $Place = implode(',', array_fill(0, count($MaestroIds), '?'));
        $Stmt = $Pdo->prepare("SELECT Id FROM Usuarios WHERE Id IN ($Place) ORDER BY Id FOR UPDATE");
        $Stmt->execute($MaestroIds);
        $Stmt->fetchAll();
    }
    if ($MateriaGrupoIds) {
        sort($MateriaGrupoIds, SORT_NUMERIC);
        $Place = implode(',', array_fill(0, count($MateriaGrupoIds), '?'));
        $Stmt = $Pdo->prepare("SELECT Id FROM MateriasGrupo WHERE Id IN ($Place) ORDER BY Id FOR UPDATE");
        $Stmt->execute($MateriaGrupoIds);
        $Stmt->fetchAll();
        $Stmt = $Pdo->prepare("SELECT Id FROM Asignaciones WHERE MateriaGrupoId IN ($Place) ORDER BY MateriaGrupoId FOR UPDATE");
        $Stmt->execute($MateriaGrupoIds);
        $Stmt->fetchAll();
    }
}
