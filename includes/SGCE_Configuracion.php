<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

const SGCE_DIAS_RECORDATORIOS_ACADEMICOS = '10,7,5,4,3,2,1,0';

function SgceConfiguracionDefault() {
    return [
        'NombreEscuela' => 'ESCUELA SIN CONFIGURAR',
        'ClaveCentroTrabajo' => '',
        'DirectorNombre' => '',
        'MunicipioEstado' => '',
        'TelefonoEscuela' => '',
        'CorreoEscuela' => '',
        'CorreoSistema' => 'relay@cheosoft.com',
        'CorreoPruebaExitosaEn' => '',
        'LemaInstitucional' => '',
        'ColorInstitucional' => '#97051E',
        'SistemaNombre' => 'SGCE',
        'VersionSistema' => \Sgce\Foundation\Version::current(),
        'UrlBaseSistema' => defined('SGCE_BASE_URL') ? SGCE_BASE_URL : '',
        'CalendarioCalificacionesActivo' => '0',
        'CalendarioCalificacionesJson' => '{}',
        'RecordatoriosAcademicosActivos' => '0',
        'AvisosAcademicosActivos' => '1',
        'AvisosCalificacionesActivos' => '',
        'AvisosPlaneacionesActivos' => '',
        'RecordatoriosAcademicosDias' => SGCE_DIAS_RECORDATORIOS_ACADEMICOS,
        'RecordatoriosUltimaEjecucionEn' => '',
        'RecordatoriosUltimoResultadoJson' => '{}',
        'CronRecordatoriosEstadoJson' => '{}',
        'CronBackupDiarioEstadoJson' => '{}',
        'CronMantenimientoEstadoJson' => '{}',
        'CronBackupSemanalEstadoJson' => '{}',
        'CronMetricasEstadoJson' => '{}',
        'ActividadEnLineaMinutos' => '3',
        'ActividadInactivaMinutos' => '10',
        'MetricasRetencionDias' => '90',
        'ConsultaPublicaAsistenciaLimiteDetalle' => '600',
        'NombreOfertaAcademica' => '',
        'NivelEducativo' => 'SECUNDARIA',
        'TipoPeriodizacion' => 'ANUAL',
        'TotalEtapas' => '3',
        'UsaProgramas' => '0',
        'PeriodosCantidad' => '3',
        'PeriodosNombreBase' => 'PARCIAL',
        'PeriodosModo' => 'AUTOMATICO',
        'PeriodosPersonalizados' => '',
        'UsaPlaneaciones' => '1',
        'TipoPlaneacion' => 'CICLO',
        'PlaneacionesCantidad' => '1',
        'TurnosDisponibles' => 'MATUTINO\nVESPERTINO',
        'CalificacionMinima' => '5',
        'CalificacionMaxima' => '10',
        'CalificacionAprobatoria' => '6',
        'CalificacionDecimales' => '1',
        'MatriculaAutomatica' => '1',
        'MatriculaPrefijo' => 'SGCE',
        'MatriculaIncluirCiclo' => '1',
    ];
}

function SgceObtenerConfiguracion($Pdo, $ForzarRecarga = false) {
    if (!$ForzarRecarga && isset($GLOBALS['SGCE_CONFIG_CACHE']) && is_array($GLOBALS['SGCE_CONFIG_CACHE'])) {
        return $GLOBALS['SGCE_CONFIG_CACHE'];
    }

    try {
        $Valores = $Pdo->query('SELECT Clave, Valor FROM ConfiguracionSistema')->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Exception $E) {
        $Valores = [];
    }
    $Config = SgceConfiguracionConValores($Valores);
    $GLOBALS['SGCE_CONFIG_CACHE'] = $Config;
    return $Config;
}

function SgceConfiguracionConValores(array $Valores): array {
    $Config = SgceConfiguracionDefault();
    foreach (array_intersect_key($Valores, $Config) as $Clave => $Valor) {
        $Config[$Clave] = (string)$Valor;
    }
    return $Config;
}

function SgceGuardarConfiguracion($Pdo, $Datos) {
    unset($GLOBALS['SGCE_CONFIG_CACHE']);
    $Permitidas = array_keys(SgceConfiguracionDefault());
    $Stmt = $Pdo->prepare('INSERT INTO ConfiguracionSistema (Clave, Valor) VALUES (?, ?) ON DUPLICATE KEY UPDATE Valor = VALUES(Valor), FechaActualizacion = CURRENT_TIMESTAMP');
    foreach ($Permitidas as $Clave) {
        if (array_key_exists($Clave, $Datos)) {
            $Stmt->execute([$Clave, (string)$Datos[$Clave]]);
        }
    }
}

function SgceNormalizarUrlBaseSistema($Url): string {
    $Url = trim((string)$Url);
    if ($Url === '') { return ''; }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $Url) && !preg_match('#^https?://#i', $Url)) { return ''; }
    if (preg_match('#^https?://#i', $Url)) {
        $Partes = parse_url($Url);
        if (empty($Partes['host'])) { return ''; }
        $Scheme = strtolower((string)($Partes['scheme'] ?? 'https'));
        $Host = strtolower((string)$Partes['host']);
        $Puerto = isset($Partes['port']) ? ':' . (int)$Partes['port'] : '';
        $Path = '/' . trim((string)($Partes['path'] ?? ''), '/');
        $Path = $Path === '/' ? '/' : $Path . '/';
        return $Scheme . '://' . $Host . $Puerto . $Path;
    }
    $Url = '/' . trim($Url, '/');
    return $Url === '/' ? '/' : $Url . '/';
}



function SgceTurnosDisponibles(?PDO $Pdo = null): array {
    $Texto = '';
    if ($Pdo instanceof PDO) {
        $Config = SgceObtenerConfiguracion($Pdo);
        $Texto = (string)($Config['TurnosDisponibles'] ?? '');
    }
    if ($Texto === '') { $Texto = "MATUTINO
VESPERTINO"; }
    $Turnos = [];
    foreach (preg_split('/[,;
]+/u', $Texto) as $Turno) {
        $Turno = SgceNormalizarMayusculas($Turno);
        if ($Turno !== '' && preg_match('/^[0-9A-ZÁÉÍÓÚÜÑ ._\-\/]{1,40}$/u', $Turno) && !in_array($Turno, $Turnos, true)) {
            $Turnos[] = $Turno;
        }
    }
    return $Turnos ?: ['MATUTINO','VESPERTINO'];
}

function SgceTurnosTextoSeguro(string $Texto): string {
    $Turnos = [];
    foreach (preg_split('/[,;
]+/u', $Texto) as $Turno) {
        $Turno = SgceNormalizarMayusculas($Turno);
        if ($Turno !== '' && preg_match('/^[0-9A-ZÁÉÍÓÚÜÑ ._\-\/]{1,40}$/u', $Turno) && !in_array($Turno, $Turnos, true)) {
            $Turnos[] = $Turno;
        }
    }
    return implode(PHP_EOL, $Turnos ?: ['MATUTINO','VESPERTINO']);
}

function SgceCalificacionConfig(PDO $Pdo): array {
    $Config = SgceObtenerConfiguracion($Pdo);
    $Min = is_numeric($Config['CalificacionMinima'] ?? null) ? (float)$Config['CalificacionMinima'] : 5.0;
    $Max = is_numeric($Config['CalificacionMaxima'] ?? null) ? (float)$Config['CalificacionMaxima'] : 10.0;
    if ($Min < 0) { $Min = 0.0; }
    if ($Max > 100) { $Max = 100.0; }
    if ($Min >= $Max) { $Min = 5.0; $Max = 10.0; }
    $Aprobatoria = is_numeric($Config['CalificacionAprobatoria'] ?? null) ? (float)$Config['CalificacionAprobatoria'] : 6.0;
    $Aprobatoria = max($Min, min($Max, $Aprobatoria));
    $Decimales = !empty($Config['CalificacionDecimales']) ? 1 : 0;
    return ['Minima'=>$Min,'Maxima'=>$Max,'Aprobatoria'=>$Aprobatoria,'Decimales'=>$Decimales];
}

function SgceCalificacionNormalizar(PDO $Pdo, $Valor): ?float {
    $Texto = trim((string)$Valor);
    if ($Texto === '') { return null; }
    if (!is_numeric($Texto)) { return null; }
    $Cfg = SgceCalificacionConfig($Pdo);
    $Cal = (float)$Texto;
    if ($Cal < $Cfg['Minima'] || $Cal > $Cfg['Maxima']) { return null; }
    return $Cfg['Decimales'] ? round($Cal, 2) : round($Cal, 0);
}

function SgceCalificacionTextoRango(PDO $Pdo): string {
    $Cfg = SgceCalificacionConfig($Pdo);
    return rtrim(rtrim(number_format($Cfg['Minima'], 2, '.', ''), '0'), '.') . ' a ' . rtrim(rtrim(number_format($Cfg['Maxima'], 2, '.', ''), '0'), '.');
}

function SgceMatriculaAutomaticaActiva(PDO $Pdo): bool {
    $Config = SgceObtenerConfiguracion($Pdo);
    return (string)($Config['MatriculaAutomatica'] ?? '1') === '1';
}

function SgceMatriculaPrefijo(PDO $Pdo): string {
    $Config = SgceObtenerConfiguracion($Pdo);
    $Prefijo = SgceNormalizarMayusculas((string)($Config['MatriculaPrefijo'] ?? 'SGCE'));
    return preg_match('/^[A-Z0-9]{2,12}$/', $Prefijo) ? $Prefijo : 'SGCE';
}

function SgceMatriculaAbrirSecuencia(PDO $Pdo, int $CicloId): ?array {
    if (!SgceMatriculaAutomaticaActiva($Pdo)) { return null; }
    if (!$Pdo->inTransaction()) { throw new LogicException('La matrícula requiere una transacción.'); }

    $Anio = date('Y');
    if ($CicloId > 0) {
        $Stmt = $Pdo->prepare('SELECT FechaInicio FROM CiclosEscolares WHERE Id = ?');
        $Stmt->execute([$CicloId]);
        if (preg_match('/^(\d{4})-/', (string)$Stmt->fetchColumn(), $Partes)) {
            $Anio = $Partes[1];
        }
    }
    $Base = SgceMatriculaPrefijo($Pdo) . '-' . $Anio . '-';
    $Clave = 'MatriculaSecuencia:' . $Base;
    // La misma fila serializa altas e importaciones del prefijo y año hasta el commit.
    $Pdo->prepare("INSERT INTO ConfiguracionSistema (Clave, Valor) VALUES (?, '0')
        ON DUPLICATE KEY UPDATE Valor = Valor")->execute([$Clave]);
    $Stmt = $Pdo->prepare('SELECT Valor FROM ConfiguracionSistema WHERE Clave = ? FOR UPDATE');
    $Stmt->execute([$Clave]);
    $Guardado = max(0, (int)$Stmt->fetchColumn());
    return [
        'Base' => $Base, 'Anio' => (int)$Anio, 'Clave' => $Clave,
        'Consecutivo' => $Guardado ?: SgceMatriculaMaximoRegistrado($Pdo, $Base),
        'Guardado' => $Guardado,
    ];
}

function SgceMatriculaMaximoRegistrado(PDO $Pdo, string $Base): int {
    $InicioNumero = strlen($Base) + 1;
    $Stmt = $Pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(Matricula, ?) AS UNSIGNED)), 0)
        FROM Alumnos WHERE Matricula LIKE ? AND SUBSTRING(Matricula, ?) REGEXP '^[0-9]{6,18}$'");
    $Stmt->execute([$InicioNumero, $Base . '%', $InicioNumero]);
    return (int)$Stmt->fetchColumn();
}

function SgceMatriculaActualizar(
    PDO $Pdo,
    PDOStatement $Actualizar,
    PDOStatement $Leer,
    int $AlumnoId,
    array &$Secuencia
): string {
    for ($Intento = 0; $Intento < 5; $Intento++) {
        if ($Secuencia['Consecutivo'] >= min(PHP_INT_MAX, 999999999999999999)) {
            throw new RuntimeException('Se agotó el consecutivo de matrícula para este prefijo y año.');
        }
        $Siguiente = $Secuencia['Consecutivo'] + 1;
        $Matricula = $Secuencia['Base'] . str_pad((string)$Siguiente, 6, '0', STR_PAD_LEFT);
        try {
            $Actualizar->execute([$Matricula, $Secuencia['Anio'], $AlumnoId]);
            if ($Actualizar->rowCount() === 1) {
                $Secuencia['Consecutivo'] = $Siguiente;
                return $Matricula;
            }
            $Leer->execute([$AlumnoId]);
            $Actual = trim((string)$Leer->fetchColumn());
            $Leer->closeCursor();
            if ($Actual !== '') { return $Actual; }
            throw new RuntimeException('No se pudo guardar la matrícula del alumno.');
        } catch (PDOException $Error) {
            if ((int)($Error->errorInfo[1] ?? 0) !== 1062) { throw $Error; }
            $Secuencia['Consecutivo'] = max($Siguiente, SgceMatriculaMaximoRegistrado($Pdo, $Secuencia['Base']));
        }
    }
    throw new RuntimeException('No se pudo reservar una matrícula única para el alumno.');
}

function SgceMatriculaGuardarSecuencia(PDO $Pdo, array $Secuencia): void {
    if ($Secuencia['Consecutivo'] === $Secuencia['Guardado']) { return; }
    $Pdo->prepare('UPDATE ConfiguracionSistema SET Valor = ? WHERE Clave = ?')
        ->execute([(string)$Secuencia['Consecutivo'], $Secuencia['Clave']]);
}

function SgceAsignarMatriculaSiAplica(PDO $Pdo, int $AlumnoId, ?array $Secuencia): ?string {
    if ($Secuencia === null) { return null; }
    $Leer = $Pdo->prepare('SELECT Matricula FROM Alumnos WHERE Id = ? FOR UPDATE');
    $Leer->execute([$AlumnoId]);
    $Actual = trim((string)$Leer->fetchColumn());
    $Leer->closeCursor();
    if ($Actual !== '') { return $Actual; }

    $Actualizar = $Pdo->prepare("UPDATE Alumnos SET Matricula = ?, AnioIngreso = COALESCE(AnioIngreso, ?)
        WHERE Id = ? AND (Matricula IS NULL OR Matricula = '')");
    $Matricula = SgceMatriculaActualizar($Pdo, $Actualizar, $Leer, $AlumnoId, $Secuencia);
    SgceMatriculaGuardarSecuencia($Pdo, $Secuencia);
    return $Matricula;
}

function SgceNivelEducativoOpciones(): array {
    return [
        'PRIMARIA' => 'Primaria',
        'SECUNDARIA' => 'Secundaria',
        'BACHILLERATO' => 'Bachillerato / Preparatoria',
        'UNIVERSIDAD' => 'Universidad / Licenciatura',
        'MAESTRIA' => 'Maestría',
        'DOCTORADO' => 'Doctorado',
        'CURSO' => 'Curso, diplomado o capacitación',
    ];
}

function SgceTipoPeriodizacionOpciones(): array {
    return [
        'ANUAL' => 'Años / grados',
        'SEMESTRAL' => 'Semestres',
        'CUATRIMESTRAL' => 'Cuatrimestres',
        'TRIMESTRAL' => 'Trimestres',
        'MODULAR' => 'Módulos / niveles',
    ];
}

function SgceNivelEducativoValido(string $Nivel): string {
    $Nivel = SgceNormalizarMayusculas($Nivel);
    return array_key_exists($Nivel, SgceNivelEducativoOpciones()) ? $Nivel : 'SECUNDARIA';
}

function SgceTipoPeriodizacionValido(string $Tipo): string {
    $Tipo = SgceNormalizarMayusculas($Tipo);
    return array_key_exists($Tipo, SgceTipoPeriodizacionOpciones()) ? $Tipo : 'ANUAL';
}

function SgceRequiereProgramasEducativosPorDefecto(string $Nivel, string $Tipo): bool {
    $Nivel = SgceNivelEducativoValido($Nivel);
    return in_array($Nivel, ['UNIVERSIDAD','MAESTRIA','DOCTORADO'], true);
}

function SgceModoPeriodosValido(string $Modo): string {
    $Modo = SgceNormalizarMayusculas($Modo);
    return in_array($Modo, ['AUTOMATICO','PERSONALIZADO'], true) ? $Modo : 'AUTOMATICO';
}

function SgceTipoPlaneacionValido(string $Tipo): string {
    $Tipo = SgceNormalizarMayusculas($Tipo);
    return in_array($Tipo, ['CICLO','PERIODO','UNIDAD','SEMANA'], true) ? $Tipo : 'CICLO';
}

function SgceNombreBasePeriodoValido(string $Nombre): string {
    $Nombre = SgceNormalizarMayusculas($Nombre);
    if ($Nombre === '' || !preg_match('/^[0-9A-ZÁÉÍÓÚÜÑ .º°_\-\/]{1,60}$/u', $Nombre)) { return 'PARCIAL'; }
    return $Nombre;
}

function SgceGenerarNombresPeriodos(int $Cantidad, string $NombreBase = 'PARCIAL', string $Modo = 'AUTOMATICO', string $Personalizados = ''): array {
    $Cantidad = max(1, min(12, $Cantidad));
    $Modo = SgceModoPeriodosValido($Modo);
    $NombreBase = SgceNombreBasePeriodoValido($NombreBase);
    $Periodos = [];
    if ($Modo === 'PERSONALIZADO') {
        foreach (preg_split('/[,;\n]+/u', (string)$Personalizados) as $P) {
            $P = SgceNormalizarMayusculas($P);
            if ($P !== '' && mb_strlen($P, 'UTF-8') <= 80 && !in_array($P, $Periodos, true)) { $Periodos[] = $P; }
            if (count($Periodos) >= $Cantidad) { break; }
        }
    }
    for ($I = count($Periodos) + 1; $I <= $Cantidad; $I++) { $Periodos[] = $NombreBase . ' ' . $I; }
    return $Periodos;
}

function SgceConfiguracionAcademicaPorOferta(PDO $Pdo, int $OfertaId = 0): array {
    if ($OfertaId <= 0) { $Oferta = SgceOfertaActiva($Pdo); $OfertaId = (int)($Oferta['Id'] ?? 0); }
    $Default = [
        'OfertaId' => $OfertaId,
        'CantidadPeriodosEvaluacion' => 3,
        'NombreBasePeriodo' => 'PARCIAL',
        'ModoPeriodos' => 'AUTOMATICO',
        'PeriodosPersonalizados' => '',
        'UsaPlaneaciones' => 1,
        'TipoPlaneacion' => 'CICLO',
        'PlaneacionesCantidad' => 1,
    ];
    if ($OfertaId <= 0 || !SgceDbTablaExiste($Pdo, 'ConfiguracionesAcademicas')) { return $Default; }
    $Stmt = $Pdo->prepare('SELECT Id, OfertaId, CantidadPeriodosEvaluacion, NombreBasePeriodo, ModoPeriodos, PeriodosPersonalizados, UsaPlaneaciones, TipoPlaneacion, PlaneacionesCantidad, Activo, FechaCreacion, FechaActualizacion FROM ConfiguracionesAcademicas WHERE OfertaId = ? LIMIT 1');
    $Stmt->execute([$OfertaId]);
    $Row = $Stmt->fetch();
    return $Row ? array_merge($Default, $Row) : $Default;
}

function SgceGuardarConfiguracionAcademica(PDO $Pdo, int $OfertaId, int $CantidadPeriodos, string $NombreBasePeriodo, string $ModoPeriodos, string $PeriodosPersonalizados, bool $UsaPlaneaciones, string $TipoPlaneacion, int $PlaneacionesCantidad): void {
    $CantidadPeriodos = max(1, min(12, $CantidadPeriodos));
    $NombreBasePeriodo = SgceNombreBasePeriodoValido($NombreBasePeriodo);
    $ModoPeriodos = SgceModoPeriodosValido($ModoPeriodos);
    $TipoPlaneacion = SgceTipoPlaneacionValido($TipoPlaneacion);
    $PlaneacionesCantidad = $UsaPlaneaciones ? max(1, min(12, $PlaneacionesCantidad)) : 0;
    $Stmt = $Pdo->prepare("INSERT INTO ConfiguracionesAcademicas (OfertaId, CantidadPeriodosEvaluacion, NombreBasePeriodo, ModoPeriodos, PeriodosPersonalizados, UsaPlaneaciones, TipoPlaneacion, PlaneacionesCantidad, Activo)
        VALUES (?, ?, ?, ?, NULLIF(?, ''), ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE CantidadPeriodosEvaluacion = VALUES(CantidadPeriodosEvaluacion), NombreBasePeriodo = VALUES(NombreBasePeriodo), ModoPeriodos = VALUES(ModoPeriodos), PeriodosPersonalizados = VALUES(PeriodosPersonalizados), UsaPlaneaciones = VALUES(UsaPlaneaciones), TipoPlaneacion = VALUES(TipoPlaneacion), PlaneacionesCantidad = VALUES(PlaneacionesCantidad), Activo = 1");
    $Stmt->execute([$OfertaId, $CantidadPeriodos, $NombreBasePeriodo, $ModoPeriodos, $PeriodosPersonalizados, $UsaPlaneaciones ? 1 : 0, $TipoPlaneacion, $PlaneacionesCantidad]);
}

function SgceSincronizarPeriodosCicloOferta(PDO $Pdo, int $CicloId, int $OfertaId, array $NombresPeriodos): void {
    if ($CicloId <= 0 || $OfertaId <= 0) { return; }
    $NombresPeriodos = array_values(array_filter(array_map(static fn($P) => SgceNormalizarMayusculas((string)$P), $NombresPeriodos), static fn($P) => $P !== ''));
    if (!$NombresPeriodos) { $NombresPeriodos = ['PARCIAL 1','PARCIAL 2','PARCIAL 3']; }
    $StmtTemp = $Pdo->prepare('UPDATE PeriodosEvaluacion SET Nombre = ? WHERE CicloId = ? AND OfertaId = ? AND Orden = ?');
    foreach ($NombresPeriodos as $Idx => $_) { $StmtTemp->execute(['__TEMP_PERIODO_' . ($Idx + 1) . '_' . time(), $CicloId, $OfertaId, $Idx + 1]); }
    $StmtBuscar = $Pdo->prepare('SELECT Id FROM PeriodosEvaluacion WHERE CicloId = ? AND OfertaId = ? AND Orden = ? LIMIT 1');
    $StmtInsertar = $Pdo->prepare('INSERT INTO PeriodosEvaluacion (CicloId, OfertaId, Nombre, Orden, Activo) VALUES (?, ?, ?, ?, 1)');
    $StmtActualizar = $Pdo->prepare('UPDATE PeriodosEvaluacion SET Nombre = ?, Activo = 1 WHERE Id = ?');
    foreach ($NombresPeriodos as $Idx => $Nombre) {
        $Orden = $Idx + 1;
        $StmtBuscar->execute([$CicloId, $OfertaId, $Orden]);
        $Id = (int)$StmtBuscar->fetchColumn();
        if ($Id > 0) { $StmtActualizar->execute([$Nombre, $Id]); }
        else { $StmtInsertar->execute([$CicloId, $OfertaId, $Nombre, $Orden]); }
    }
    $Pdo->prepare('UPDATE PeriodosEvaluacion SET Activo = 0 WHERE CicloId = ? AND OfertaId = ? AND Orden > ?')->execute([$CicloId, $OfertaId, count($NombresPeriodos)]);
}
