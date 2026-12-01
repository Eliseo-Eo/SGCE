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
    $PasesSql = SgceActividadPasesSql();
    $EntregasSql = SgceActividadEntregasSql();
    $VentanasSql = SgceActividadVentanasSql($Pdo, $CicloId, $Hoy, $Parametros);
    $ArchivoSql = SgceDbTablaExiste($Pdo, 'BitacoraMovimientosArchivo')
        ? "(SELECT MAX(BA.FechaRegistro) FROM BitacoraMovimientosArchivo BA WHERE BA.UsuarioId = U.Id AND BA.Accion = 'INICIO_SESION')"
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
            {$PasesSql}
        ), Asistencia AS (
            SELECT MaestroId, COUNT(*) AS Total, SUM(DATE(PrimerRegistro) = FechaDia) AS MismoDia
            FROM Pases GROUP BY MaestroId
        ), Entregas AS (
            {$EntregasSql}
        ), Planes AS (
            SELECT MaestroId, COUNT(*) AS Esperadas, SUM(Id IS NOT NULL) AS Entregadas,
                SUM(Id IS NOT NULL AND PrimeraEntrega <= Cierre) AS ATiempo,
                SUM(Vencida) AS PendientesVencidas
            FROM Entregas GROUP BY MaestroId
        ), Calificaciones AS ({$VentanasSql}), DocentesBase AS (
            SELECT U.Id, U.NombreCompleto, U.Username, U.Correo, U.CorreoVerificadoEn, S.UltimaActiva,
                NULLIF(GREATEST(
                    COALESCE(S.Ultima, '1000-01-01 00:00:00'),
                    COALESCE((SELECT MAX(B.FechaRegistro) FROM BitacoraMovimientos B WHERE B.UsuarioId = U.Id AND B.Accion = 'INICIO_SESION'), '1000-01-01 00:00:00'),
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
        $Sumas[] = "COALESCE(SUM(CASE WHEN Incluido THEN {$Expresion} ELSE 0 END), 0) AS {$Nombre}";
    }
    $Resumen = $Pdo->prepare($Sql . ",
        Seleccion AS (SELECT D.*, ({$Where}) AS Incluido FROM DocentesIndicadores D)
        SELECT COUNT(*) AS TotalDocentes, COALESCE(SUM(Incluido), 0) AS TotalFiltrados,
            COUNT(CASE WHEN DATE(UltimaConexion) = ? THEN 1 END) AS ActivosHoy,
            COUNT(CASE WHEN EstadoConexion = 'NUNCA' THEN 1 END) AS Nunca,
            COUNT(CASE WHEN CuentaEstado = 'PENDIENTE' THEN 1 END) AS CuentasPendientes,
            COUNT(CASE WHEN CuentaEstado = 'SIN_VERIFICAR' THEN 1 END) AS CorreosSinVerificar,
            COUNT(CASE WHEN CuentaEstado = 'COMPLETA' THEN 1 END) AS CuentasCompletas,
            " . implode(', ', $Sumas) . ' FROM Seleccion');
    $ParametrosListado = array_merge($Parametros, $ParametrosFiltro);
    $Resumen->execute([...$ParametrosListado, $Hoy]);
    $Totales = $Resumen->fetch(PDO::FETCH_ASSOC);
    $TotalDocentes = (int)$Totales['TotalDocentes'];
    $TotalFiltrados = (int)$Totales['TotalFiltrados'];
    $ResumenFiltrado = array_intersect_key($Totales, $CamposTotales);
    $Opciones['Pagina'] = SgcePaginaAcotada($Opciones['Pagina'], $TotalFiltrados, $Opciones['PorPagina']);

    // El orden y la dirección ya están restringidos a las opciones del formulario.
    $Orden = $Opciones['Orden'];
    $Direccion = $Opciones['Direccion'] === 'desc' ? 'DESC' : 'ASC';
    $ListadoSql = $Sql . " SELECT * FROM DocentesIndicadores WHERE {$Where}
        ORDER BY {$Orden} IS NULL, {$Orden} {$Direccion}, Id";
    if (!$Exportar) { $ListadoSql .= ' LIMIT ? OFFSET ?'; }
    $Listado = $Pdo->prepare($ListadoSql);
    foreach ($ParametrosListado as $Indice => $Valor) { $Listado->bindValue($Indice + 1, $Valor); }
    if (!$Exportar) {
        $Listado->bindValue(count($ParametrosListado) + 1, $Opciones['PorPagina'], PDO::PARAM_INT);
        $Listado->bindValue(count($ParametrosListado) + 2, ($Opciones['Pagina'] - 1) * $Opciones['PorPagina'], PDO::PARAM_INT);
    }
    $Listado->execute();
    $Docentes = $Listado->fetchAll(PDO::FETCH_ASSOC);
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
    $Filas = SgceActividadCalificacionesSql($Pdo, $CicloId, $Hoy, $Parametros);
    return "SELECT MaestroId, COUNT(*) AS Esperadas, SUM(Completa) AS Completas,
        SUM(ATiempo) AS ATiempo, SUM(Vencida) AS PendientesVencidas
        FROM ({$Filas}) F GROUP BY MaestroId";
}

function SgceActividadCalificacionesSql(PDO $Pdo, int $CicloId, string $Hoy, array &$Parametros): string {
    $Vacio = 'SELECT NULL AS MaestroId, NULL AS GrupoId, NULL AS Materia, NULL AS Periodo, NULL AS Cierre,
        0 AS Completa, 0 AS ATiempo, 0 AS Vencida WHERE 1 = 0';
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
    return "SELECT A.MaestroId, G.Id AS GrupoId, A.MateriaNombre AS Materia, P.Nombre AS Periodo, V.Cierre,
        CASE WHEN C.Estado = 'COMPLETA' THEN 1 ELSE 0 END AS Completa,
        CASE WHEN C.Estado = 'COMPLETA' AND C.PrimeraCompletadaEn < DATE_ADD(V.Cierre, INTERVAL 1 DAY)
            THEN 1 ELSE 0 END AS ATiempo,
        CASE WHEN COALESCE(C.Estado, 'PENDIENTE') <> 'COMPLETA' AND V.Cierre < ?
            THEN 1 ELSE 0 END AS Vencida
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
            )";
}

function SgceActividadPasesSql(): string {
    return "SELECT A.MaestroId, Asi.AsignacionId, Asi.FechaDia, MIN(Asi.FechaRegistro) AS PrimerRegistro
    FROM Asistencias Asi INNER JOIN Asignaciones A ON A.Id = Asi.AsignacionId
    WHERE Asi.CicloId = ? AND Asi.FechaDia BETWEEN ? AND ?
    GROUP BY A.MaestroId, Asi.AsignacionId, Asi.FechaDia";
}

function SgceActividadEntregasSql(): string {
    return "SELECT E.*, (E.Id IS NULL OR E.Estado = 'DEVUELTA') AND E.Cierre < CURDATE() AS Vencida
    FROM (SELECT C.MaestroId, C.OfertaId, C.ProgramaId, C.MateriaNombre, W.Numero, P.Id, P.Estado,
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
    LEFT JOIN PlaneacionesProrrogas PR ON PR.PlaneacionId = P.Id) E";
}

function SgceActividadDetalle(PDO $Pdo, int $CicloId, int $MaestroId, string $Tipo, string $Desde, string $Hasta): array {
    switch ($Tipo) {
        case 'asistencia':
            $Pases = SgceActividadPasesSql();
            $Sql = "WITH Pases AS ({$Pases})
                SELECT CONCAT_WS(' · ', G.Grado, G.Grupo, G.Turno) AS Contexto, A.MateriaNombre AS Materia,
                    P.FechaDia AS Referencia, DATE(P.PrimerRegistro) AS Fecha,
                    CASE WHEN P.FechaDia IS NULL THEN 'Sin pases en el rango'
                         WHEN DATE(P.PrimerRegistro) = P.FechaDia THEN 'Registrado el mismo día'
                         ELSE 'Registrado en otra fecha' END AS Estado
                FROM Asignaciones A
                INNER JOIN Grupos G ON G.Id = A.GrupoId
                LEFT JOIN Pases P ON P.AsignacionId = A.Id
                WHERE A.MaestroId = ? AND (P.FechaDia IS NOT NULL OR (A.CicloId = ? AND A.Activo = 1 AND G.Activo = 1))
                ORDER BY CASE WHEN P.FechaDia IS NULL THEN 0 WHEN DATE(P.PrimerRegistro) = P.FechaDia THEN 2 ELSE 1 END,
                    P.FechaDia DESC, Contexto, Materia";
            $Parametros = [$CicloId, $Desde, $Hasta, $MaestroId, $CicloId];
            break;
        case 'planeaciones':
            $Entregas = SgceActividadEntregasSql();
            $Sql = "SELECT CONCAT_WS(' · ', O.Nombre, PR.Nombre) AS Contexto, E.MateriaNombre AS Materia,
                    CONCAT('Planeación ', E.Numero) AS Referencia, E.Cierre AS Fecha,
                    CASE WHEN E.Id IS NULL THEN 'Sin entregar' ELSE 'Devuelta' END AS Estado
                FROM ({$Entregas}) E
                LEFT JOIN OfertasEducativas O ON O.Id = E.OfertaId
                LEFT JOIN ProgramasEducativos PR ON PR.Id = E.ProgramaId
                WHERE E.MaestroId = ? AND E.Vencida = 1
                ORDER BY E.Cierre, Contexto, Materia, E.Numero";
            $Parametros = [$CicloId, $CicloId, $CicloId, $MaestroId];
            break;
        case 'calificaciones':
            $Parametros = [];
            $Filas = SgceActividadCalificacionesSql($Pdo, $CicloId, date('Y-m-d'), $Parametros);
            $Sql = "SELECT CONCAT_WS(' · ', G.Grado, G.Grupo, G.Turno) AS Contexto, F.Materia,
                    F.Periodo AS Referencia, F.Cierre AS Fecha, 'Captura pendiente' AS Estado
                FROM ({$Filas}) F INNER JOIN Grupos G ON G.Id = F.GrupoId
                WHERE F.MaestroId = ? AND F.Vencida = 1
                ORDER BY F.Cierre, Contexto, F.Materia, F.Periodo";
            $Parametros[] = $MaestroId;
            break;
        default:
            return [];
    }

    $Consulta = $Pdo->prepare($Sql);
    $Consulta->execute($Parametros);
    return $Consulta->fetchAll(PDO::FETCH_ASSOC);
}
