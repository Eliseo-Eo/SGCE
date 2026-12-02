<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceImportarAsignacionesMensaje(array $Resumen): string {
    return 'Archivo analizado: ' . (int)($Resumen['Filas'] ?? 0) . ' fila(s), '
        . (int)($Resumen['Nuevas'] ?? 0) . ' nueva(s), '
        . (int)($Resumen['Reactivar'] ?? 0) . ' reactivable(s), '
        . (int)($Resumen['Ya existentes'] ?? 0) . ' ya existente(s), '
        . (int)($Resumen['Errores'] ?? 0) . ' error(es).';
}

function SgceImportarAsignacionesAnalizarService(PDO $Pdo, array $UserSession, int $CicloActivoImportacionId): void {
    if ($CicloActivoImportacionId <= 0) { RedirectAdminImportar('asignaciones', 'Primero configura un ciclo escolar activo.', true); }

    $ErrorArchivo = ValidarArchivoImportacionSubido($_FILES['CsvAsignaciones'] ?? null);
    if ($ErrorArchivo !== '') { RedirectAdminImportar('asignaciones', $ErrorArchivo, true); }

    try {
        $Filas = LeerFilasImportacionSubida($_FILES['CsvAsignaciones'], ['Asignaciones', 'Carga Academica', 'Cargas Academicas']);
        $ErrorFormato = SgceValidarImportacionAsignacionesPrevia($Filas);
        if ($ErrorFormato !== '') { RedirectAdminImportar('asignaciones', $ErrorFormato, true); }
        $Datos = SgceImportacionAsignacionesExtraerDatos($Filas);
        if (count($Datos) > 5000) { RedirectAdminImportar('asignaciones', 'El archivo supera el máximo de 5000 asignaciones por operación.', true); }
        $Analisis = SgceImportacionAsignacionesAnalizarDatos($Pdo, $Datos, $CicloActivoImportacionId, 'SgcePublicarProgreso');

        $NombreArchivo = basename((string)($_FILES['CsvAsignaciones']['name'] ?? 'archivo'));
        $Hash = @hash_file('sha256', (string)($_FILES['CsvAsignaciones']['tmp_name'] ?? '')) ?: '';
        $Creado = time();
        $Expira = $Creado + 1800;
        $Payload = [
            'Version' => 1,
            'UsuarioId' => (int)($UserSession['Id'] ?? 0),
            'CicloId' => $CicloActivoImportacionId,
            'Archivo' => $NombreArchivo,
            'Hash' => $Hash,
            'Creado' => $Creado,
            'Expira' => $Expira,
            'Filas' => $Analisis['Datos'],
        ];
        $Vista = [
            'Archivo' => $NombreArchivo,
            'Hash' => $Hash,
            'Creado' => $Creado,
            'Expira' => $Expira,
            'Resumen' => $Analisis['Resumen'],
            'Resultados' => $Analisis['Resultados'],
            'Errores' => array_slice($Analisis['Errores'], 0, 50),
        ];
        SgceImportacionAsignacionesGuardarPrevia($Payload, $Vista);
        SgcePublicarProgreso('Preparando la vista previa', count($Datos), count($Datos));
        SgceGuardarReporteImportacionFinal('asignaciones_previa', $Analisis['Resumen'], $Analisis['Errores']);

        $_SESSION['Mensaje'] = SgceImportarAsignacionesMensaje($Analisis['Resumen']);
        $_SESSION['MensajeTipo'] = ((int)$Analisis['Resumen']['Errores'] > 0) ? 'danger' : 'success';
        SgceRedirigirOperacion('Admin.php?Tab=asignaciones');
    } catch (Throwable $E) {
        error_log('SGCE análisis importación asignaciones: ' . $E->getMessage());
        RedirectAdminImportar('asignaciones', $E instanceof RuntimeException ? $E->getMessage() : 'No se pudo analizar el archivo de asignaciones.', true);
    }
}

function SgceImportarAsignacionesCancelarService(): void {
    SgceImportacionAsignacionesLimpiarPreviaSesion();
    $_SESSION['Mensaje'] = 'Vista previa de importación descartada. No se modificó ninguna asignación.';
    header('Location: Admin.php?Tab=asignaciones');
    exit;
}

function SgceImportarAsignacionesConfirmarService(PDO $Pdo, array $UserSession, int $CicloActivoImportacionId): void {
    $Token = strtolower(trim((string)($_POST['TokenPreviaAsignaciones'] ?? '')));
    $PreviaSesion = SgceImportacionAsignacionesPreviaSesion();
    if ($Token === '' || $Token !== (string)($PreviaSesion['Token'] ?? '')) {
        RedirectAdminImportar('asignaciones', 'La vista previa de importación no es válida o ya expiró. Analiza nuevamente el archivo.', true);
    }

    $Payload = SgceImportacionAsignacionesCargarPreviaServidor($Token);
    if (!$Payload) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        RedirectAdminImportar('asignaciones', 'La vista previa ya no está disponible. Analiza nuevamente el archivo.', true);
    }
    if ((int)($Payload['UsuarioId'] ?? 0) !== (int)($UserSession['Id'] ?? 0)) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        RedirectAdminImportar('asignaciones', 'La vista previa pertenece a otra sesión de usuario.', true);
    }
    if ((int)($Payload['CicloId'] ?? 0) !== $CicloActivoImportacionId || $CicloActivoImportacionId <= 0) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        RedirectAdminImportar('asignaciones', 'El ciclo activo cambió desde el análisis. Analiza nuevamente el archivo.', true);
    }
    if ((int)($Payload['Expira'] ?? 0) < time()) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        RedirectAdminImportar('asignaciones', 'La vista previa expiró. Analiza nuevamente el archivo.', true);
    }

    $Datos = (array)($Payload['Filas'] ?? []);
    if (!$Datos || count($Datos) > 5000) {
        SgceImportacionAsignacionesLimpiarPreviaSesion();
        RedirectAdminImportar('asignaciones', 'La vista previa no contiene asignaciones válidas.', true);
    }

    $Creadas = 0;
    $Reactivadas = 0;
    $Existentes = 0;
    try {
        $Pdo->beginTransaction();
        $StmtCiclo = $Pdo->prepare('SELECT Id FROM CiclosEscolares WHERE Id = ? AND Activo = 1 FOR UPDATE');
        $StmtCiclo->execute([$CicloActivoImportacionId]);
        if (!(int)$StmtCiclo->fetchColumn()) { throw new RuntimeException('El ciclo escolar dejó de estar activo.'); }

        // Primera revalidación dentro de la transacción.
        $Analisis = SgceImportacionAsignacionesAnalizarDatos($Pdo, $Datos, $CicloActivoImportacionId, 'SgcePublicarProgreso');
        if ((int)($Analisis['Resumen']['Errores'] ?? 0) > 0) {
            $PrimerError = (string)($Analisis['Errores'][0]['Motivo'] ?? 'El estado de las asignaciones cambió.');
            throw new RuntimeException('La importación ya no coincide con la base de datos: ' . $PrimerError . ' Analiza nuevamente el archivo.');
        }

        // Bloqueo estable de todos los docentes/materias que serán tocados.
        $ResueltosCompletos = [];
        $Ctx = SgceImportacionAsignacionesContexto($Pdo, $CicloActivoImportacionId);
        foreach ($Datos as $Item) {
            $R = SgceImportacionAsignacionesResolverFila($Pdo, (array)($Item['Datos'] ?? []), (int)($Item['Fila'] ?? 0), $Ctx);
            if (empty($R['Ok'])) { throw new RuntimeException((string)($R['Motivo'] ?? 'Error de revalidación.')); }
            $ResueltosCompletos[] = $R;
        }
        $MaestroIds = array_values(array_unique(array_map(static fn($R) => (int)$R['MaestroId'], $ResueltosCompletos)));
        $MateriaGrupoIds = array_values(array_unique(array_map(static fn($R) => (int)$R['MateriaGrupoId'], $ResueltosCompletos)));
        sort($MaestroIds, SORT_NUMERIC);
        sort($MateriaGrupoIds, SORT_NUMERIC);
        if ($MaestroIds) {
            $Place = implode(',', array_fill(0, count($MaestroIds), '?'));
            $StmtLock = $Pdo->prepare("SELECT Id FROM Usuarios WHERE Id IN ($Place) ORDER BY Id FOR UPDATE");
            $StmtLock->execute($MaestroIds); $StmtLock->fetchAll();
        }
        if ($MateriaGrupoIds) {
            $Place = implode(',', array_fill(0, count($MateriaGrupoIds), '?'));
            $StmtLock = $Pdo->prepare("SELECT Id FROM MateriasGrupo WHERE Id IN ($Place) ORDER BY Id FOR UPDATE");
            $StmtLock->execute($MateriaGrupoIds); $StmtLock->fetchAll();
            $StmtLock = $Pdo->prepare("SELECT Id FROM Asignaciones WHERE MateriaGrupoId IN ($Place) ORDER BY MateriaGrupoId FOR UPDATE");
            $StmtLock->execute($MateriaGrupoIds); $StmtLock->fetchAll();
        }

        // Segunda revalidación después de adquirir los bloqueos.
        $AnalisisBloqueado = SgceImportacionAsignacionesAnalizarDatos($Pdo, $Datos, $CicloActivoImportacionId, 'SgcePublicarProgreso');
        if ((int)($AnalisisBloqueado['Resumen']['Errores'] ?? 0) > 0) {
            $PrimerError = (string)($AnalisisBloqueado['Errores'][0]['Motivo'] ?? 'Conflicto concurrente.');
            throw new RuntimeException('La importación fue modificada por otra operación concurrente: ' . $PrimerError);
        }

        usort($ResueltosCompletos, static fn($A, $B) => ((int)$A['MateriaGrupoId']) <=> ((int)$B['MateriaGrupoId']));
        $Aplicadas = 0;
        $Total = count($ResueltosCompletos);
        foreach ($ResueltosCompletos as $R) {
            SgcePublicarProgreso('Guardando asignaciones', $Aplicadas++, $Total);
            $Resultado = SgceAsignacionCrearOReactivar(
                $Pdo,
                (int)$R['MaestroId'],
                (int)$R['MateriaGrupoId'],
                $CicloActivoImportacionId,
                (int)($UserSession['Id'] ?? 0),
                'IMPORTACIÓN MASIVA DE ASIGNACIONES'
            );
            if ($Resultado['Estado'] === 'CREADA') { $Creadas++; }
            elseif ($Resultado['Estado'] === 'REACTIVADA') { $Reactivadas++; }
            else { $Existentes++; }
        }

        RegistrarBitacora($Pdo, $UserSession, 'IMPORTAR_ASIGNACIONES', 'Asignaciones', null,
            'IMPORTACIÓN MASIVA. CREADAS: ' . $Creadas . ', REACTIVADAS: ' . $Reactivadas . ', YA EXISTENTES: ' . $Existentes . ', ARCHIVO: ' . (string)($Payload['Archivo'] ?? ''));
        SgcePublicarProgreso('Confirmando cambios en la base de datos…');
        $Pdo->commit();
        SgcePublicarProgreso('Cambios guardados', 1, 1);
    } catch (Throwable $E) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        error_log('SGCE confirmación importación asignaciones: ' . $E->getMessage());
        RedirectAdminImportar('asignaciones', $E instanceof RuntimeException ? $E->getMessage() : 'Error al importar las asignaciones. No se realizó ningún cambio.', true);
    }

    SgceGuardarReporteImportacionFinal('asignaciones', [
        'Creadas' => $Creadas,
        'Reactivadas' => $Reactivadas,
        'Ya existentes' => $Existentes,
        'Total procesadas' => $Creadas + $Reactivadas + $Existentes,
        'Archivo' => (string)($Payload['Archivo'] ?? ''),
    ], []);
    SgceImportacionAsignacionesLimpiarPreviaSesion();

    $Mensaje = 'Importación completada de forma transaccional: ' . $Creadas . ' nueva(s), ' . $Reactivadas . ' reactivada(s) y ' . $Existentes . ' ya existente(s).';
    RedirectAdminImportar('asignaciones', $Mensaje, false);
}
