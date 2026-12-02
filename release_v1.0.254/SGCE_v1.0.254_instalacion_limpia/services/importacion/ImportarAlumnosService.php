<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceImportarAlumnosService(PDO $Pdo, array $UserSession, int $CicloActivoImportacionId): void {
        $GrupoId = intval($_POST['GrupoId'] ?? 0);

        $ErrorArchivo = ValidarArchivoImportacionSubido($_FILES['CsvAlumnos'] ?? null);
        if ($ErrorArchivo !== '') {
            RedirectAdminImportar('alumnos', $ErrorArchivo, true);
        }

        $Archivo = $_FILES['CsvAlumnos'];
        $EsCsv = ExtensionImportacion($Archivo['name']) === 'csv';
        try {
            $Filas = $EsCsv
                ? SgceIterarFilasCsv($Archivo['tmp_name'])
                : LeerFilasImportacionSubida($Archivo, ['Alumnos', 'Padron de Alumnos', 'Padrón de Alumnos']);
        } catch (Exception $E) {
            error_log('SGCE importación alumnos: ' . $E->getMessage());
            RedirectAdminImportar('alumnos', $E->getMessage(), true);
        }

        $Insertados = 0;
        $Reactivados = 0;
        $Duplicados = 0;
        $Invalidos = 0;
        $Saltados = 0;
        $GrupoNoEncontrado = 0;
        $SinGrupoDestino = 0;
        $ErroresImportacion = [];

        if ($CicloActivoImportacionId <= 0) {
            RedirectAdminImportar('alumnos', 'Primero configura un ciclo escolar activo.', true);
        }

        $OfertaImportacion = SgceOfertaActiva($Pdo);
        $OfertaImportacionId = (int)($OfertaImportacion['Id'] ?? 0);
        if ($OfertaImportacionId <= 0) {
            RedirectAdminImportar('alumnos', 'Primero configura la estructura académica.', true);
        }

        $UsaProgramas = !empty($OfertaImportacion['UsaProgramas']);
        try {
            $ErrorFormatoPrevio = SgceValidarImportacionAlumnosPrevia($Filas, $GrupoId > 0, $UsaProgramas);
        } catch (RuntimeException $Error) {
            RedirectAdminImportar('alumnos', $Error->getMessage(), true);
        }
        if ($ErrorFormatoPrevio !== '') {
            RedirectAdminImportar('alumnos', $ErrorFormatoPrevio, true);
        }

        $EtapasImportacion = SgceEtapasAcademicasListar($Pdo, $OfertaImportacionId, true);
        $MapaEtapasPorOrden = [];
        $MapaEtapasPorNombre = [];
        foreach ($EtapasImportacion as $EtImp) {
            $MapaEtapasPorOrden[(int)$EtImp['Orden']] = $EtImp;
            $MapaEtapasPorNombre[SgceNormalizarMayusculas($EtImp['Nombre'])] = $EtImp;
            $MapaEtapasPorNombre[SgceNormalizarMayusculas(SgceEtapaNombreVisual($EtImp, (string)($OfertaImportacion['TipoPeriodizacion'] ?? 'ANUAL')))] = $EtImp;
        }

        $CheckGrupo = $Pdo->prepare("SELECT OfertaId, ProgramaId, EtapaId FROM Grupos
            WHERE Id = ? AND CicloId = ? AND Activo = 1 LOCK IN SHARE MODE");
        $CheckGrupoEstructura = $Pdo->prepare("SELECT Id, OfertaId, ProgramaId, EtapaId FROM Grupos
            WHERE CicloId = ? AND OfertaId = ? AND ProgramaId = ? AND EtapaId = ? AND Grupo = ? AND Turno = ?
              AND Activo = 1 LOCK IN SHARE MODE");
        $Check = $Pdo->prepare("SELECT A.Id, A.Matricula, AI.Estado
            FROM Alumnos A INNER JOIN AlumnoInscripciones AI ON AI.AlumnoId = A.Id
            WHERE A.NombreCompleto = ? AND AI.CicloId = ? AND AI.GrupoId = ?
            ORDER BY FIELD(AI.Estado, 'INSCRITO', 'BAJA', 'PROMOVIDO', 'EGRESADO'), A.Id LIMIT 1");
        $CheckBase = $Pdo->prepare("SELECT A.Id, A.Matricula, AI.Estado
            FROM Alumnos A LEFT JOIN AlumnoInscripciones AI ON AI.AlumnoId = A.Id AND AI.CicloId = ?
            WHERE A.NombreCompleto = ? AND A.GrupoId = ? LIMIT 1");
        $StmtReinscribir = $Pdo->prepare("UPDATE AlumnoInscripciones SET Estado = 'INSCRITO'
            WHERE AlumnoId = ? AND CicloId = ? AND GrupoId = ? AND Estado = 'BAJA'");
        $StmtReactivar = $Pdo->prepare("UPDATE Alumnos SET Activo = 1, GrupoId = ?, NombreBusqueda = ? WHERE Id = ?");
        $Stmt = $Pdo->prepare("INSERT INTO Alumnos (NombreCompleto, NombreBusqueda, GrupoId, Activo) VALUES (?, ?, ?, 1)");

        $StmtMatricula = $Pdo->prepare("UPDATE Alumnos SET Matricula = ?, AnioIngreso = COALESCE(AnioIngreso, ?)
            WHERE Id = ? AND (Matricula IS NULL OR Matricula = '')");
        $MatriculaAutomatica = SgceMatriculaAutomaticaActiva($Pdo);
        $MatriculaSiguiente = null;
        $MatriculaBase = null;
        $MatriculaAnio = 0;
        $Programas = [];
        $GruposPorEstructura = [];
        $GruposPorId = [];
        $Inscripciones = [];
        $GuardarInscripciones = static function () use ($Pdo, &$Inscripciones): void {
            if (!$Inscripciones) { return; }
            $Tuplas = implode(',', array_fill(0, count($Inscripciones), "(?,?,?,?,?,?,'INSCRITO')"));
            $Stmt = $Pdo->prepare('INSERT INTO AlumnoInscripciones (AlumnoId, CicloId, GrupoId, OfertaId, ProgramaId, EtapaId, Estado) VALUES ' . $Tuplas);
            $Stmt->execute(array_merge(...array_values($Inscripciones)));
            $Inscripciones = [];
        };

        try {
            // La recuperación de una matrícula concurrente debe ver el último valor confirmado.
            $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $Pdo->beginTransaction();

            if ($GrupoId > 0) {
                $CheckGrupo->execute([$GrupoId, $CicloActivoImportacionId]);
                $GruposPorId[$GrupoId] = $CheckGrupo->fetch();
                if (!$GruposPorId[$GrupoId]) {
                    $Pdo->rollBack();
                    RedirectAdminImportar('alumnos', 'El grupo seleccionado no existe en el ciclo activo.', true);
                }
            }

            if ($EsCsv) {
                $Filas = SgceIterarFilasCsv($Archivo['tmp_name'], static function ($Etapa, $Leidas, $Total): void {
                    SgcePublicarProgreso('Procesando filas de alumnos', $Leidas, $Total);
                });
            }
            $TotalFilas = is_array($Filas) ? count($Filas) : 0;
            $Leidas = 0;
            foreach ($Filas as $NumeroFila => $Data) {
                if (!$EsCsv) { SgcePublicarProgreso('Procesando filas de alumnos', $Leidas++, $TotalFilas); }
                $Data = array_map(static fn($Valor) => trim((string)$Valor), $Data);
                if (EsFilaVacia($Data)) { continue; }
                if (EsEncabezadoAlumno($Data)) { $Saltados++; continue; }

                $Nombre = SgceNormalizarNombre($Data[0] ?? '');
                if ($Nombre === '' || mb_strlen($Nombre, 'UTF-8') > 160) {
                    $Invalidos++;
                    SgceImportacionReporteAgregar($ErroresImportacion, $NumeroFila + 1,
                        'El nombre del alumno está vacío o supera 160 caracteres.', [mb_substr($Nombre, 0, 160, 'UTF-8')]);
                    continue;
                }

                $GrupoDestinoId = $GrupoId;
                if (SgceFilaAlumnoTraeGrupo($Data)) {
                    $EtapaTxt = SgceNormalizarEtapaAcademica($Data[1] ?? '');
                    $GrupoTxt = SgceNormalizarGrupo($Data[2] ?? '');
                    $Turno = SgceNormalizarTurno($Data[3] ?? '');
                    $EtapaId = SgceResolverEtapaImportacionMateria($EtapaTxt, $MapaEtapasPorOrden, $MapaEtapasPorNombre);

                    if ($EtapaId <= 0 || $GrupoTxt === '' || $Turno === '') {
                        $GrupoNoEncontrado++;
                        $Invalidos++;
                        continue;
                    }

                    if ($UsaProgramas) {
                        $ProgramaNombre = SgceNormalizarPrograma($Data[4] ?? '');
                        if ($ProgramaNombre === '') { $Invalidos++; continue; }
                        $ProgramaId = $Programas[$ProgramaNombre] ?? SgceProgramaCrearOReactivar($Pdo, $ProgramaNombre, '', $OfertaImportacionId);
                        if (count($Programas) < 4096) { $Programas[$ProgramaNombre] = $ProgramaId; }
                    } else {
                        $ProgramaId = $Programas['GENERAL'] ??= SgceProgramaGeneralId($Pdo, $OfertaImportacionId);
                    }

                    $ClaveGrupo = $ProgramaId . ':' . $EtapaId . ':' . $GrupoTxt . ':' . $Turno;
                    $GrupoDestinoId = $GruposPorEstructura[$ClaveGrupo] ?? null;
                    if ($GrupoDestinoId === null) {
                        $CheckGrupoEstructura->execute([$CicloActivoImportacionId, $OfertaImportacionId, $ProgramaId, $EtapaId, $GrupoTxt, $Turno]);
                        $GrupoRow = $CheckGrupoEstructura->fetch();
                        $GrupoDestinoId = (int)($GrupoRow['Id'] ?? 0);
                        if ($GrupoDestinoId > 0) { $GruposPorId[$GrupoDestinoId] = $GrupoRow; }
                        if (count($GruposPorEstructura) < 4096) { $GruposPorEstructura[$ClaveGrupo] = $GrupoDestinoId; }
                    }
                    if ($GrupoDestinoId === 0) {
                        $GrupoNoEncontrado++;
                        $Invalidos++;
                        continue;
                    }
                }

                if ($GrupoDestinoId <= 0) {
                    $SinGrupoDestino++;
                    $Invalidos++;
                    continue;
                }

                $Check->execute([$Nombre, $CicloActivoImportacionId, $GrupoDestinoId]);
                $AlumnoExistente = $Check->fetch();
                if (($AlumnoExistente['Estado'] ?? null) === 'INSCRITO') {
                    $Duplicados++;
                    continue;
                }

                $Reingreso = ($AlumnoExistente['Estado'] ?? null) === 'BAJA';
                if (!$AlumnoExistente) {
                    $CheckBase->execute([$CicloActivoImportacionId, $Nombre, $GrupoDestinoId]);
                    $AlumnoExistente = $CheckBase->fetch();
                    if (isset($Inscripciones[(int)($AlumnoExistente['Id'] ?? 0)])) {
                        $Duplicados++;
                        continue;
                    }
                }

                if ($AlumnoExistente && !$Reingreso && $AlumnoExistente['Estado'] !== null) {
                    $Invalidos++;
                    SgceImportacionReporteAgregar($ErroresImportacion, $NumeroFila + 1,
                        'La inscripción existente de este alumno requiere revisión antes de importar.', $Data);
                    continue;
                }

                $NombreBusqueda = SgceTextoBusquedaNormalizado($Nombre);
                if ($AlumnoExistente) {
                    $AlumnoId = (int)$AlumnoExistente['Id'];
                    if ($Reingreso) {
                        $StmtReinscribir->execute([$AlumnoId, $CicloActivoImportacionId, $GrupoDestinoId]);
                        if ($StmtReinscribir->rowCount() !== 1) {
                            throw new RuntimeException('La inscripción del alumno cambió durante la importación.');
                        }
                    }
                    $StmtReactivar->execute([$GrupoDestinoId, $NombreBusqueda, $AlumnoId]);
                } else {
                    $Stmt->execute([$Nombre, $NombreBusqueda, $GrupoDestinoId]);
                    $AlumnoId = (int)$Pdo->lastInsertId();
                }

                if (!$Reingreso) {
                    $Grupo = $GruposPorId[$GrupoDestinoId];
                    $Inscripciones[$AlumnoId] = [$AlumnoId, $CicloActivoImportacionId, $GrupoDestinoId,
                        (int)$Grupo['OfertaId'], (int)$Grupo['ProgramaId'], (int)$Grupo['EtapaId']];
                    if (count($Inscripciones) >= 250) { $GuardarInscripciones(); }
                }
                if ($MatriculaAutomatica && trim((string)($AlumnoExistente['Matricula'] ?? '')) === '') {
                    for ($Intento = 0; $Intento < 5; $Intento++) {
                        if ($MatriculaSiguiente === null) {
                            $Primera = SgceGenerarMatricula($Pdo, $CicloActivoImportacionId);
                            if (!preg_match('/\A([A-Z0-9]+-(\d{4})-)(\d+)\z/', $Primera, $Partes)) {
                                throw new RuntimeException('No se pudo obtener el consecutivo de matrícula.');
                            }
                            $MatriculaBase = $Partes[1];
                            $MatriculaAnio = (int)$Partes[2];
                            $MatriculaSiguiente = (int)$Partes[3];
                        }
                        $Matricula = $MatriculaBase . str_pad((string)$MatriculaSiguiente, 6, '0', STR_PAD_LEFT);
                        try {
                            $StmtMatricula->execute([$Matricula, $MatriculaAnio, $AlumnoId]);
                            if ($StmtMatricula->rowCount() > 0) { $MatriculaSiguiente++; }
                            break;
                        } catch (PDOException $Error) {
                            if ((int)($Error->errorInfo[1] ?? 0) !== 1062) { throw $Error; }
                            $MatriculaSiguiente = null;
                        }
                    }
                }
                if ($AlumnoExistente) { $Reactivados++; } else { $Insertados++; }
            }

            $GuardarInscripciones();
            SgcePublicarProgreso('Confirmando cambios en la base de datos…');
            $Pdo->commit();
            SgcePublicarProgreso('Cambios guardados', 1, 1);
            RegistrarBitacora($Pdo, $UserSession, 'IMPORTAR_ALUMNOS', 'Alumnos', null, 'ALUMNOS IMPORTADOS: ' . $Insertados);

        } catch (Throwable $E) {
            if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
            error_log('SGCE importación alumnos: ' . $E->getMessage());
            RedirectAdminImportar('alumnos', 'Error al importar los alumnos.', true);
        }

        if (($Insertados + $Reactivados + $Duplicados) <= 0 && $SinGrupoDestino > 0) {
            RedirectAdminImportar('alumnos', 'No se importó ningún alumno. Selecciona un grupo destino o usa una hoja Alumnos con columnas: NOMBRE COMPLETO, AÑO, GRUPO, TURNO.', true);
        }

        if ($Invalidos > 0 || $GrupoNoEncontrado > 0 || $SinGrupoDestino > 0) {
            SgceImportacionReporteAgregar($ErroresImportacion, 0, 'Resumen de filas omitidas en alumnos.', [
                'INVALIDOS' => $Invalidos,
                'GRUPO_NO_ENCONTRADO' => $GrupoNoEncontrado,
                'SIN_GRUPO_DESTINO' => $SinGrupoDestino,
                'ENCABEZADOS_OMITIDOS' => $Saltados,
            ]);
        }
        SgceGuardarReporteImportacionFinal('alumnos', [
            'Insertados' => $Insertados,
            'Reactivados' => $Reactivados,
            'Duplicados omitidos' => $Duplicados,
            'Inválidos omitidos' => $Invalidos,
            'Encabezados omitidos' => $Saltados,
        ], $ErroresImportacion);

        $Mensaje = "Se importaron $Insertados alumnos correctamente.";
        if ($Reactivados > 0) { $Mensaje .= " ($Reactivados alumnos reactivados)"; }
        if ($Duplicados > 0) { $Mensaje .= " ($Duplicados duplicados omitidos)"; }
        if ($Invalidos > 0) { $Mensaje .= " ($Invalidos registros inválidos omitidos)"; }
        if ($GrupoNoEncontrado > 0) { $Mensaje .= " ($GrupoNoEncontrado filas no coincidieron con un grupo activo)"; }
        if ($Saltados > 0) { $Mensaje .= " ($Saltados encabezados/títulos omitidos)"; }

        RedirectAdminImportar('alumnos', $Mensaje);
}
