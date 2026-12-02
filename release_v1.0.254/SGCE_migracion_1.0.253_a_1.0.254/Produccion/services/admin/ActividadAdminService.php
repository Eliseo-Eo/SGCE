<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceActividadAdminDatos(PDO $Pdo, string $Desde, string $Hasta, array $Consulta, bool $Exportar = false): array {
    $Hoy = date('Y-m-d');
    if (!SgceFechaYmdValida($Hasta) || $Hasta > $Hoy) { $Hasta = $Hoy; }
    if (!SgceFechaYmdValida($Desde) || $Desde > $Hasta || strtotime($Desde) < strtotime($Hasta . ' -366 days')) {
        $Desde = date('Y-m-d', strtotime($Hasta . ' -29 days'));
    }
    $Ciclo = SgceCicloActivo($Pdo) ?: [];
    $CicloId = (int)($Ciclo['Id'] ?? 0);
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $OnlineMin = max(1, min(10, (int)($Cfg['ActividadEnLineaMinutos'] ?? 3)));
    $IdleMin = max($OnlineMin + 1, min(120, (int)($Cfg['ActividadInactivaMinutos'] ?? 10)));
    $Ahora = time();
    $Opciones = SgceActividadOpciones($Consulta);
    $Buscar = mb_substr(SgceParametroBusqueda($Consulta, 'Buscar'), 0, 100, 'UTF-8');

    $Parametros = [$Desde, $Hasta, $CicloId, $Desde, $Hasta, $CicloId, $CicloId, $CicloId];
    $VentanasSql = SgceActividadVentanasSql($Pdo, $CicloId, $Hoy, $Parametros);
    // El orden por usuario y fecha permite usar el índice inverso y detenerse en el primer inicio.
    $ArchivoSql = SgceDbTablaExiste($Pdo, 'BitacoraMovimientosArchivo')
        ? "(SELECT BA.FechaRegistro FROM BitacoraMovimientosArchivo BA WHERE BA.UsuarioId = U.Id AND BA.Accion = 'INICIO_SESION' ORDER BY BA.UsuarioId DESC, BA.FechaRegistro DESC LIMIT 1)"
        : 'NULL';
    array_push($Parametros, date('Y-m-d H:i:s', $Ahora - $OnlineMin * 60), date('Y-m-d H:i:s', $Ahora - $IdleMin * 60));
    $Sql = "WITH
        Sesiones AS (
            SELECT UsuarioId, MAX(UltimaActividad) AS Ultima,
                MAX(CASE WHEN Estado = 'ACTIVA' THEN UltimaActividad END) AS UltimaActiva
            FROM UsuariosSesionesActividad GROUP BY UsuarioId
        ), Uso AS (
            SELECT UsuarioId, SUM(SegundosActivos) AS SegundosActivos, SUM(IniciosSesion) AS IniciosSesion, COUNT(*) AS DiasActivos
            FROM UsuariosActividadDiaria WHERE Fecha BETWEEN ? AND ? GROUP BY UsuarioId
        ), Pases AS (
            SELECT A.MaestroId, Asi.FechaDia, MIN(Asi.FechaRegistro) AS PrimerRegistro
            FROM Asistencias Asi INNER JOIN Asignaciones A ON A.Id = Asi.AsignacionId
            WHERE Asi.CicloId = ? AND Asi.FechaDia BETWEEN ? AND ?
            GROUP BY A.MaestroId, Asi.AsignacionId, Asi.FechaDia
        ), Asistencia AS (
            SELECT MaestroId, COUNT(*) AS Total, SUM(DATE(PrimerRegistro) = FechaDia) AS MismoDia
            FROM Pases GROUP BY MaestroId
        ), Entregas AS (
            SELECT C.MaestroId, P.Id, P.Estado,
                DATE(COALESCE((SELECT MIN(V.FechaSubida) FROM PlaneacionesVersiones V WHERE V.PlaneacionId = P.Id), P.FechaSubida)) AS PrimeraEntrega,
                COALESCE(DATE(CASE WHEN PR.Activo = 1 THEN PR.FechaLimite END), W.FechaCierre) AS Cierre
            FROM (
                SELECT DISTINCT A.MaestroId, G.OfertaId, G.ProgramaId, A.MateriaNombre
                FROM Asignaciones A INNER JOIN Grupos G ON G.Id = A.GrupoId
                WHERE A.CicloId = ? AND A.Activo = 1 AND G.Activo = 1
            ) C
            INNER JOIN PlaneacionesVentanas W ON W.CicloId = ? AND W.OfertaId = C.OfertaId
            LEFT JOIN Planeaciones P ON P.CicloId = ? AND P.OfertaId = C.OfertaId AND P.ProgramaId = C.ProgramaId
                AND P.MaestroId = C.MaestroId AND P.MateriaNombre = C.MateriaNombre AND P.Numero = W.Numero
            LEFT JOIN PlaneacionesProrrogas PR ON PR.PlaneacionId = P.Id
        ), Planes AS (
            SELECT MaestroId, COUNT(*) AS Esperadas, SUM(Id IS NOT NULL) AS Entregadas,
                SUM(Id IS NOT NULL AND PrimeraEntrega <= Cierre) AS ATiempo,
                SUM((Id IS NULL OR Estado = 'DEVUELTA') AND Cierre < CURDATE()) AS PendientesVencidas
            FROM Entregas GROUP BY MaestroId
        ), Calificaciones AS ({$VentanasSql}), DocentesBase AS (
            SELECT U.Id, U.NombreCompleto, U.Username, U.Correo, U.CorreoVerificadoEn, S.UltimaActiva,
                NULLIF(GREATEST(
                    COALESCE(S.Ultima, '1000-01-01 00:00:00'),
                    COALESCE((SELECT B.FechaRegistro FROM BitacoraMovimientos B WHERE B.UsuarioId = U.Id AND B.Accion = 'INICIO_SESION' ORDER BY B.UsuarioId DESC, B.FechaRegistro DESC LIMIT 1), '1000-01-01 00:00:00'),
                    COALESCE({$ArchivoSql}, '1000-01-01 00:00:00')
                ), '1000-01-01 00:00:00') AS UltimaConexion,
                CASE WHEN U.DebeCompletarCuenta = 1 THEN 'PENDIENTE'
                     WHEN U.CorreoVerificadoEn IS NULL THEN 'SIN_VERIFICAR' ELSE 'COMPLETA' END AS CuentaEstado,
                COALESCE(D.SegundosActivos, 0) AS SegundosActivos, COALESCE(D.IniciosSesion, 0) AS IniciosSesion, COALESCE(D.DiasActivos, 0) AS DiasActivos,
                COALESCE(A.Total, 0) AS Asistencias, COALESCE(A.MismoDia, 0) AS AsistenciasMismoDia,
                COALESCE(P.Esperadas, 0) AS PlaneacionesEsperadas, COALESCE(P.Entregadas, 0) AS PlaneacionesEntregadas,
                COALESCE(P.ATiempo, 0) AS PlaneacionesATiempo,
                COALESCE(P.PendientesVencidas, 0) AS PlaneacionesPendientesVencidas,
                COALESCE(C.Esperadas, 0) AS CalificacionesEsperadas, COALESCE(C.Completas, 0) AS CalificacionesCompletas,
                COALESCE(C.ATiempo, 0) AS CalificacionesATiempo,
                COALESCE(C.PendientesVencidas, 0) AS CalificacionesPendientesVencidas
            FROM Usuarios U
            LEFT JOIN Sesiones S ON S.UsuarioId = U.Id
            LEFT JOIN Uso D ON D.UsuarioId = U.Id
            LEFT JOIN Asistencia A ON A.MaestroId = U.Id
            LEFT JOIN Planes P ON P.MaestroId = U.Id
            LEFT JOIN Calificaciones C ON C.MaestroId = U.Id
            WHERE U.Rol = 'maestro' AND U.Activo = 1
        ), DocentesIndicadores AS (
            SELECT B.*,
                CASE WHEN UltimaConexion IS NULL THEN 'NUNCA' WHEN UltimaActiva >= ? THEN 'EN_LINEA'
                    WHEN UltimaActiva >= ? THEN 'INACTIVO' ELSE 'FUERA' END AS EstadoConexion,
                CASE WHEN PlaneacionesEsperadas = 0 THEN 'SIN_CALENDARIO'
                    WHEN PlaneacionesPendientesVencidas > 0 THEN 'VENCIDAS' ELSE 'AL_DIA' END AS PlaneacionesEstado,
                CASE WHEN CalificacionesEsperadas = 0 THEN 'SIN_CALENDARIO'
                    WHEN CalificacionesPendientesVencidas > 0 THEN 'VENCIDAS' ELSE 'AL_DIA' END AS CalificacionesEstado,
                ROUND(100.0 * AsistenciasMismoDia / NULLIF(Asistencias, 0), 1) AS AsistenciaPct,
                ROUND(100.0 * PlaneacionesATiempo / NULLIF(PlaneacionesEsperadas, 0), 1) AS PlaneacionesPct,
                ROUND(100.0 * CalificacionesATiempo / NULLIF(CalificacionesEsperadas, 0), 1) AS CalificacionesPct
            FROM DocentesBase B
        )";

    $Filtros = [];
    $ParametrosFiltro = [];
    if ($Buscar !== '') {
        $Filtros[] = "CONCAT_WS(' ', NombreCompleto, Username, Correo) LIKE ? ESCAPE '!'";
        $ParametrosFiltro[] = SgceLikeContieneLiteral($Buscar);
    }
    foreach (['Estado' => 'EstadoConexion', 'CuentaEstado' => 'CuentaEstado',
              'PlaneacionesEstado' => 'PlaneacionesEstado', 'CalificacionesEstado' => 'CalificacionesEstado'] as $Clave => $Columna) {
        if ($Opciones[$Clave] === '') { continue; }
        $Filtros[] = "{$Columna} = ?";
        $ParametrosFiltro[] = $Opciones[$Clave];
    }
    $Where = $Filtros ? implode(' AND ', $Filtros) : '1 = 1';
    $CamposTotales = [
        'Horas' => 'SegundosActivos / 3600.0', 'Accesos' => 'IniciosSesion', 'Dias' => 'DiasActivos',
        'Asistencias' => 'Asistencias', 'AsistenciasMismoDia' => 'AsistenciasMismoDia',
        'PlaneacionesEsperadas' => 'PlaneacionesEsperadas', 'PlaneacionesATiempo' => 'PlaneacionesATiempo',
        'PlaneacionesPendientesVencidas' => 'PlaneacionesPendientesVencidas',
        'CalificacionesEsperadas' => 'CalificacionesEsperadas', 'CalificacionesATiempo' => 'CalificacionesATiempo',
        'CalificacionesPendientesVencidas' => 'CalificacionesPendientesVencidas',
    ];
    $Sumas = [];
    foreach ($CamposTotales as $Nombre => $Expresion) {
        $Sumas[] = "COALESCE(SUM(CASE WHEN Incluido THEN {$Expresion} ELSE 0 END), 0) AS Resumen{$Nombre}";
    }
    // La selección se comparte entre el resumen y el listado. DISTINCT conserva una fila por docente.
    $Orden = $Opciones['Orden'];
    $Direccion = $Opciones['Direccion'] === 'desc' ? 'DESC' : 'ASC';
    $OrdenListado = "{$Orden} IS NULL, {$Orden} {$Direccion}, Id";
    $ParametrosListado = [...$Parametros, ...$ParametrosFiltro, $Hoy];
    $SqlListado = $Sql . ",
        Seleccion AS (SELECT DISTINCT D.*, ({$Where}) AS Incluido FROM DocentesIndicadores D),
        Totales AS (
            SELECT COUNT(*) AS TotalDocentes, COALESCE(SUM(Incluido), 0) AS TotalFiltrados,
                COUNT(CASE WHEN DATE(UltimaConexion) = ? THEN 1 END) AS ActivosHoy,
                COUNT(CASE WHEN EstadoConexion = 'NUNCA' THEN 1 END) AS Nunca,
                COUNT(CASE WHEN CuentaEstado = 'PENDIENTE' THEN 1 END) AS CuentasPendientes,
                COUNT(CASE WHEN CuentaEstado = 'SIN_VERIFICAR' THEN 1 END) AS CorreosSinVerificar,
                COUNT(CASE WHEN CuentaEstado = 'COMPLETA' THEN 1 END) AS CuentasCompletas,
                " . implode(', ', $Sumas) . " FROM Seleccion
        ), Listado AS (
            SELECT S.*, ROW_NUMBER() OVER (ORDER BY {$OrdenListado}) AS NumeroFila
            FROM Seleccion S WHERE Incluido
        )";
    if ($Exportar) {
        $SqlListado .= ' SELECT T.*, L.* FROM Totales T LEFT JOIN Listado L ON TRUE';
    } else {
        $SqlListado .= ', Ventana AS (
            SELECT T.*, CAST(? AS UNSIGNED) AS PorPagina, CAST(? AS UNSIGNED) AS Solicitada FROM Totales T
        ), Limite AS (
            SELECT V.*, LEAST(Solicitada,GREATEST(1,CEIL(TotalFiltrados / PorPagina))) AS PaginaReal FROM Ventana V
        ) SELECT T.*, L.* FROM Limite T
            LEFT JOIN Listado L ON L.NumeroFila > (T.PaginaReal - 1) * T.PorPagina AND L.NumeroFila <= T.PaginaReal * T.PorPagina';
        array_push($ParametrosListado, $Opciones['PorPagina'], $Opciones['Pagina']);
    }
    $Listado = $Pdo->prepare($SqlListado . ' ORDER BY L.NumeroFila');
    $Listado->execute($ParametrosListado);
    $Filas = $Listado->fetchAll(PDO::FETCH_ASSOC);
    $Totales = $Filas[0];
    $TotalDocentes = (int)$Totales['TotalDocentes'];
    $TotalFiltrados = (int)$Totales['TotalFiltrados'];
    $ResumenFiltrado = [];
    foreach ($CamposTotales as $Nombre => $_) { $ResumenFiltrado[$Nombre] = $Totales['Resumen' . $Nombre]; }
    $Opciones['Pagina'] = SgcePaginaAcotada($Opciones['Pagina'], $TotalFiltrados, $Opciones['PorPagina']);
    $Quitar = array_fill_keys(array_map(static fn(string $Nombre): string => 'Resumen' . $Nombre, array_keys($CamposTotales)), true)
        + array_fill_keys([
        'TotalDocentes', 'TotalFiltrados', 'ActivosHoy', 'Nunca', 'CuentasPendientes',
        'CorreosSinVerificar', 'CuentasCompletas', 'PorPagina', 'Solicitada', 'PaginaReal', 'NumeroFila', 'Incluido',
    ], true);
    $Docentes = [];
    foreach ($Filas as $Fila) {
        if ($Fila['Id'] !== null) { $Docentes[] = array_diff_key($Fila, $Quitar); }
    }
    foreach ($Docentes as &$Docente) {
        foreach (['AsistenciaPct', 'PlaneacionesPct', 'CalificacionesPct'] as $Campo) {
            if ($Docente[$Campo] !== null) { $Docente[$Campo] = (float)$Docente[$Campo]; }
        }
    }
    unset($Docente);
    $Filtrados = $Exportar ? $Docentes : [];
    $ConteosGlobales = SgceActividadConteosActuales($Pdo);
    $EnLinea = (int)$ConteosGlobales['EnLinea'];
    $Inactivos = (int)$ConteosGlobales['Inactivos'];
    $UltimaMetrica = SgceDbTablaExiste($Pdo, 'MetricasSistema')
        ? $Pdo->query('SELECT * FROM MetricasSistema ORDER BY FechaRegistro DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) : false;
    return array_merge(array_intersect_key($Totales, array_flip([
        'ActivosHoy', 'Nunca', 'CuentasPendientes', 'CorreosSinVerificar', 'CuentasCompletas',
    ])), compact('Desde', 'Hasta', 'Buscar', 'Ciclo', 'Docentes', 'Filtrados', 'EnLinea', 'Inactivos', 'UltimaMetrica',
        'OnlineMin', 'IdleMin', 'Opciones', 'TotalDocentes', 'TotalFiltrados', 'ResumenFiltrado'));
}

function SgceActividadVentanasSql(PDO $Pdo, int $CicloId, string $Hoy, array &$Parametros): string {
    $Vacio = 'SELECT NULL AS MaestroId, 0 AS Esperadas, 0 AS Completas, 0 AS ATiempo, 0 AS PendientesVencidas WHERE 1 = 0';
    if ($CicloId <= 0 || !SgceDbTablaExiste($Pdo, 'CumplimientoCalificaciones')) { return $Vacio; }
    $Ventanas = [];
    $Fechas = [];
    foreach (SgceCalificacionesCalendarioConfiguracion($Pdo, false)['Ventanas'] as $Clave => $Ventana) {
        $Partes = explode(':', $Clave);
        if (count($Partes) !== 3) { continue; }
        [$Ciclo, $Oferta, $Periodo] = array_map('intval', $Partes);
        if ($Ciclo !== $CicloId || $Oferta <= 0 || $Periodo <= 0
            || $Clave !== SgceCalificacionesVentanaClave($CicloId, $Oferta, $Periodo)) { continue; }
        $Ventanas[] = 'SELECT CAST(? AS UNSIGNED) AS OfertaId, CAST(? AS UNSIGNED) AS PeriodoId, CAST(? AS DATE) AS Cierre';
        array_push($Fechas, $Oferta, $Periodo, $Ventana['FechaCierre']);
    }
    if (!$Ventanas) { return $Vacio; }
    $Parametros = array_merge($Parametros, [$Hoy], $Fechas, [$CicloId]);
    return "SELECT A.MaestroId, COUNT(*) AS Esperadas,
        SUM(CASE WHEN C.Estado = 'COMPLETA' THEN 1 ELSE 0 END) AS Completas,
        SUM(CASE WHEN C.Estado = 'COMPLETA' AND C.PrimeraCompletadaEn < DATE_ADD(V.Cierre, INTERVAL 1 DAY)
            THEN 1 ELSE 0 END) AS ATiempo,
        SUM(CASE WHEN COALESCE(C.Estado, 'PENDIENTE') <> 'COMPLETA' AND V.Cierre < ?
            THEN 1 ELSE 0 END) AS PendientesVencidas
        FROM Asignaciones A
        INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId AND G.Activo = 1
        INNER JOIN (" . implode(' UNION ALL ', $Ventanas) . ") V ON V.OfertaId = G.OfertaId
        INNER JOIN PeriodosEvaluacion P ON P.Id = V.PeriodoId AND P.OfertaId = G.OfertaId AND P.CicloId = A.CicloId AND P.Activo = 1
        LEFT JOIN CumplimientoCalificaciones C ON C.AsignacionId = A.Id AND C.PeriodoId = P.Id
        WHERE A.CicloId = ? AND A.Activo = 1
            AND EXISTS (
                SELECT 1 FROM AlumnoInscripciones AI
                INNER JOIN Alumnos Al ON Al.Id = AI.AlumnoId AND Al.Activo = 1
                WHERE AI.CicloId = A.CicloId AND AI.GrupoId = A.GrupoId AND AI.Estado = 'INSCRITO'
            )
        GROUP BY A.MaestroId";
}
