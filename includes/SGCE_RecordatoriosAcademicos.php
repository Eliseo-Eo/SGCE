<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

/** Recordatorios automáticos de planeaciones y calificaciones. */

function SgceRecordatoriosDias(array $Cfg): array {
    $Dias = [];
    foreach (preg_split('/[,;\s]+/', (string)($Cfg['RecordatoriosAcademicosDias'] ?? '')) as $Dia) {
        if ($Dia === '' || !is_numeric($Dia)) { continue; }
        $Valor = max(0, min(60, (int)$Dia));
        if (!in_array($Valor, $Dias, true)) { $Dias[] = $Valor; }
    }
    rsort($Dias, SORT_NUMERIC);
    if (!$Dias || $Dias === [7, 5, 3, 0]) {
        return array_map('intval', explode(',', SGCE_DIAS_RECORDATORIOS_ACADEMICOS));
    }
    return $Dias;
}

function SgceRecordatoriosConfiguracion(PDO $Pdo): array {
    $Cfg = SgceObtenerConfiguracion($Pdo, true);
    return ['Activo'=>(string)($Cfg['RecordatoriosAcademicosActivos'] ?? '0') === '1', 'Dias'=>SgceRecordatoriosDias($Cfg)];
}

function SgceRecordatoriosContar(array &$Resumen, string $Tipo, string $Clave, int $Cantidad = 1): void {
    if (!isset($Resumen[$Clave])) { $Resumen[$Clave] = 0; }
    if (!isset($Resumen[$Tipo]) || !is_array($Resumen[$Tipo])) { $Resumen[$Tipo] = []; }
    if (!isset($Resumen[$Tipo][$Clave])) { $Resumen[$Tipo][$Clave] = 0; }
    $Resumen[$Clave] += $Cantidad;
    $Resumen[$Tipo][$Clave] += $Cantidad;
}

function SgceRecordatoriosDiasHasta(string $Fecha, string $Hoy): ?int {
    if (!SgceFechaYmdValida($Fecha) || !SgceFechaYmdValida($Hoy)) { return null; }
    $Desde = DateTimeImmutable::createFromFormat('!Y-m-d', $Hoy);
    $Hasta = DateTimeImmutable::createFromFormat('!Y-m-d', $Fecha);
    if (!$Desde || !$Hasta) { return null; }
    return (int)$Desde->diff($Hasta)->format('%r%a');
}

function SgceRecordatorioYaEnviado(PDO $Pdo, int $UsuarioId, string $Accion, string $Tabla, int $RegistroId): bool {
    $Sql = 'SELECT 1 FROM BitacoraMovimientos WHERE UsuarioId = ? AND Accion = ? AND TablaAfectada = ? AND RegistroId = ? LIMIT 1';
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute([$UsuarioId,$Accion,$Tabla,$RegistroId]);
    if ($Stmt->fetchColumn()) { return true; }
    if (SgceDbTablaExiste($Pdo, 'BitacoraMovimientosArchivo')) {
        $Stmt = $Pdo->prepare('SELECT 1 FROM BitacoraMovimientosArchivo WHERE UsuarioId = ? AND Accion = ? AND TablaAfectada = ? AND RegistroId = ? LIMIT 1');
        $Stmt->execute([$UsuarioId,$Accion,$Tabla,$RegistroId]);
        return (bool)$Stmt->fetchColumn();
    }
    return false;
}

function SgceRecordatorioRegistrar(PDO $Pdo, array $Docente, string $Accion, string $Tabla, int $RegistroId, string $Detalle): void {
    $DetalleCompleto = 'ENVÍO AUTOMÁTICO · ' . $Detalle;
    $Busqueda = SgceTextoBusquedaNormalizado($Accion . ' ' . $Tabla . ' ' . $RegistroId . ' ' . $DetalleCompleto . ' ' . (string)$Docente['NombreCompleto']);
    $Stmt = $Pdo->prepare('INSERT INTO BitacoraMovimientos (UsuarioId,Rol,Accion,TablaAfectada,RegistroId,Detalle,BusquedaTexto,Ip) VALUES (?,\'maestro\',?,?,?,?,?,?)');
    $Stmt->execute([(int)$Docente['Id'],$Accion,$Tabla,$RegistroId,$DetalleCompleto,mb_substr($Busqueda,0,500,'UTF-8'),ObtenerIpCliente()]);
}

function SgceRecordatorioEliminarMarca(PDO $Pdo, int $UsuarioId, string $Accion, string $Tabla, int $RegistroId): void {
    $Stmt = $Pdo->prepare('DELETE FROM BitacoraMovimientos WHERE UsuarioId=? AND Accion=? AND TablaAfectada=? AND RegistroId=?');
    $Stmt->execute([$UsuarioId,$Accion,$Tabla,$RegistroId]);
    if (SgceDbTablaExiste($Pdo, 'BitacoraMovimientosArchivo')) {
        $Stmt = $Pdo->prepare('DELETE FROM BitacoraMovimientosArchivo WHERE UsuarioId=? AND Accion=? AND TablaAfectada=? AND RegistroId=?');
        $Stmt->execute([$UsuarioId,$Accion,$Tabla,$RegistroId]);
    }
}

function SgceRecordatoriosAgruparDocentes(array $Filas): array {
    $Salida = [];
    foreach ($Filas as $Fila) {
        $Id = (int)($Fila['Id'] ?? 0);
        if ($Id <= 0) { continue; }
        if (!isset($Salida[$Id])) {
            $Salida[$Id] = [
                'Id'=>$Id, 'Username'=>(string)($Fila['Username'] ?? ''),
                'NombreCompleto'=>(string)($Fila['NombreCompleto'] ?? ''),
                'Correo'=>(string)($Fila['Correo'] ?? ''),
                'CorreoVerificadoEn'=>$Fila['CorreoVerificadoEn'] ?? null,
                'DebeCompletarCuenta'=>(int)($Fila['DebeCompletarCuenta'] ?? 1),
                'Pendientes'=>[],
            ];
        }
        $Salida[$Id]['Pendientes'][] = $Fila;
    }
    return $Salida;
}

function SgceRecordatoriosDocenteNotificable(array $Docente): bool {
    return (int)($Docente['DebeCompletarCuenta'] ?? 1) === 0
        && !empty($Docente['CorreoVerificadoEn'])
        && filter_var(trim((string)($Docente['Correo'] ?? '')), FILTER_VALIDATE_EMAIL);
}

function SgceRecordatoriosTextoMomento(int $Dias): string {
    if ($Dias === 0) { return 'vence hoy'; }
    if ($Dias === 1) { return 'vence mañana'; }
    return 'vence en ' . $Dias . ' días';
}

function SgceRecordatoriosBloqueVencimiento(string $Fecha, int $Dias): string {
    [$Fondo, $Borde, $Texto] = $Dias <= 1
        ? ['#fffbeb', '#fde68a', '#92400e']
        : ['#eff6ff', '#bfdbfe', '#1e40af'];
    return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:16px 0;border:1px solid ' . $Borde
        . ';border-radius:8px;background:' . $Fondo . '"><tr><td style="padding:12px 14px;color:' . $Texto
        . '"><span style="font-size:13px">Fecha de cierre</span><br><strong>'
        . HGlobal(date('d/m/Y', strtotime($Fecha))) . ' a las 23:59</strong></td></tr></table>';
}

function SgceRecordatoriosPendientesPlaneacion(PDO $Pdo, array $Ventana): array {
    $Sql = "SELECT U.Id, U.Username, U.NombreCompleto, U.Correo, U.CorreoVerificadoEn, U.DebeCompletarCuenta,
                   A.MateriaNombre, G.ProgramaId, COALESCE(PE.Nombre,'GENERAL') AS ProgramaNombre,
                   GROUP_CONCAT(DISTINCT CONCAT(G.Grado,' ',G.Grupo,' ',G.Turno) ORDER BY G.Turno,G.Grado,G.Grupo SEPARATOR ', ') AS Grupos,
                   MAX(COALESCE(P.Estado,'PENDIENTE')) AS EstadoEntrega
            FROM Asignaciones A
            INNER JOIN Usuarios U ON U.Id = A.MaestroId AND U.Activo = 1 AND U.Rol = 'maestro'
            INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId AND G.Activo = 1
            LEFT JOIN ProgramasEducativos PE ON PE.Id = G.ProgramaId
            LEFT JOIN Planeaciones P ON P.CicloId = A.CicloId AND P.OfertaId = G.OfertaId
                AND P.ProgramaId = G.ProgramaId AND P.MaestroId = A.MaestroId
                AND P.MateriaNombre = A.MateriaNombre AND P.Numero = ?
            LEFT JOIN PlaneacionesProrrogas PR ON PR.PlaneacionId = P.Id AND PR.Activo = 1
            WHERE A.CicloId = ? AND G.OfertaId = ? AND A.Activo = 1
              AND (P.Id IS NULL OR P.Estado = 'DEVUELTA')
              AND (PR.Id IS NULL OR DATE(PR.FechaLimite) <= ?)
            GROUP BY U.Id,U.Username,U.NombreCompleto,U.Correo,U.CorreoVerificadoEn,U.DebeCompletarCuenta,
                     A.MateriaNombre,G.ProgramaId,PE.Nombre
            ORDER BY U.NombreCompleto,A.MateriaNombre";
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute([(int)$Ventana['Numero'],(int)$Ventana['CicloId'],(int)$Ventana['OfertaId'],(string)$Ventana['FechaCierre']]);
    return SgceRecordatoriosAgruparDocentes($Stmt->fetchAll(PDO::FETCH_ASSOC));
}

function SgceRecordatoriosPendientesCalificaciones(PDO $Pdo, int $CicloId, int $OfertaId, int $PeriodoId): array {
    $Sql = "SELECT U.Id,U.Username,U.NombreCompleto,U.Correo,U.CorreoVerificadoEn,U.DebeCompletarCuenta,
                   A.Id AS AsignacionId,A.MateriaNombre,G.Grado,G.Grupo,G.Turno,
                   COUNT(DISTINCT AI.AlumnoId) AS TotalAlumnos,
                   COUNT(DISTINCT C.AlumnoId) AS Calificados,
                   COUNT(DISTINCT AI.AlumnoId) - COUNT(DISTINCT C.AlumnoId) AS Faltantes
            FROM Asignaciones A
            INNER JOIN Usuarios U ON U.Id = A.MaestroId AND U.Activo = 1 AND U.Rol = 'maestro'
            INNER JOIN Grupos G ON G.Id = A.GrupoId AND G.CicloId = A.CicloId AND G.Activo = 1
            INNER JOIN AlumnoInscripciones AI ON AI.CicloId = A.CicloId AND AI.GrupoId = A.GrupoId AND AI.Estado = 'INSCRITO'
            INNER JOIN Alumnos AL ON AL.Id = AI.AlumnoId AND AL.Activo = 1
            LEFT JOIN Calificaciones C ON C.AlumnoId = AI.AlumnoId AND C.AsignacionId = A.Id AND C.PeriodoId = ?
            WHERE A.CicloId = ? AND G.OfertaId = ? AND A.Activo = 1
            GROUP BY U.Id,U.Username,U.NombreCompleto,U.Correo,U.CorreoVerificadoEn,U.DebeCompletarCuenta,
                     A.Id,A.MateriaNombre,G.Grado,G.Grupo,G.Turno
            HAVING COUNT(DISTINCT AI.AlumnoId) > COUNT(DISTINCT C.AlumnoId)
            ORDER BY U.NombreCompleto,G.Turno,G.Grado,G.Grupo,A.MateriaNombre";
    $Stmt = $Pdo->prepare($Sql);
    $Stmt->execute([$PeriodoId,$CicloId,$OfertaId]);
    return SgceRecordatoriosAgruparDocentes($Stmt->fetchAll(PDO::FETCH_ASSOC));
}

function SgceRecordatoriosEnviarPlaneacion(PDO $Pdo, array $Ventana, int $Dias, string $Hoy, bool $Simulacion, array &$Resumen): void {
    $Docentes = SgceRecordatoriosPendientesPlaneacion($Pdo, $Ventana);
    $Accion = 'RECORDATORIO_PLANEACION_' . $Dias . 'D';
    foreach ($Docentes as $Docente) {
        if (!SgceRecordatoriosDocenteNotificable($Docente)) { SgceRecordatoriosContar($Resumen, 'Planeaciones', 'DocentesSinCorreo'); continue; }
        if (SgceRecordatorioYaEnviado($Pdo,(int)$Docente['Id'],$Accion,'PlaneacionesVentanas',(int)$Ventana['Id'])) { SgceRecordatoriosContar($Resumen, 'Planeaciones', 'OmitidosDuplicado'); continue; }
        $Items = '';
        foreach ($Docente['Pendientes'] as $P) {
            $Items .= '<li><strong>' . HGlobal((string)$P['MateriaNombre']) . '</strong> · ' . HGlobal((string)$P['ProgramaNombre']) . '<br><span style="color:#64748b">Grupos: ' . HGlobal((string)$P['Grupos']) . '</span></li>';
        }
        $Momento = SgceRecordatoriosTextoMomento($Dias);
        $Contenido = SgceCuentaHtmlSaludo($Docente)
            . '<p>Tu <strong>planeación ' . (int)$Ventana['Numero'] . '</strong> ' . HGlobal($Momento) . '.</p>'
            . SgceRecordatoriosBloqueVencimiento((string)$Ventana['FechaCierre'], $Dias)
            . '<ul style="padding-left:20px;line-height:1.7">' . $Items . '</ul>'
            . SgceCorreoBoton(SgceUrlSistema($Pdo,'Planeaciones.php'), 'REVISAR MIS PLANEACIONES');
        SgceRecordatoriosContar($Resumen, 'Planeaciones', 'Candidatos');
        if ($Simulacion) { SgceRecordatoriosContar($Resumen, 'Planeaciones', 'Simulados'); continue; }
        try {
            SgceRecordatorioRegistrar($Pdo,$Docente,$Accion,'PlaneacionesVentanas',(int)$Ventana['Id'],'PLANEACIÓN ' . (int)$Ventana['Numero'] . ' · CIERRE ' . $Ventana['FechaCierre']);
            try {
                SgceCorreoEnviar($Pdo,(string)$Docente['Correo'],'SGCE: planeación ' . (int)$Ventana['Numero'] . ' ' . $Momento,SgceCorreoPlantilla($Pdo,'Recordatorio de planeación',$Contenido,'Recordatorios académicos'));
            } catch (Throwable $EEnvio) {
                SgceRecordatorioEliminarMarca($Pdo,(int)$Docente['Id'],$Accion,'PlaneacionesVentanas',(int)$Ventana['Id']);
                throw $EEnvio;
            }
            SgceRecordatoriosContar($Resumen, 'Planeaciones', 'Enviados');
        } catch (Throwable $E) {
            SgceRecordatoriosContar($Resumen, 'Planeaciones', 'Fallidos');
            if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('RECORDATORIO_PLANEACION',$E); }
        }
    }
}

function SgceRecordatoriosEnviarCalificaciones(PDO $Pdo, array $Periodo, array $Ventana, int $Dias, string $Hoy, bool $Simulacion, array &$Resumen): void {
    $Docentes = SgceRecordatoriosPendientesCalificaciones($Pdo,(int)$Periodo['CicloId'],(int)$Periodo['OfertaId'],(int)$Periodo['Id']);
    $Accion = 'RECORDATORIO_CALIFICACIONES_' . $Dias . 'D';
    foreach ($Docentes as $Docente) {
        if (!SgceRecordatoriosDocenteNotificable($Docente)) { SgceRecordatoriosContar($Resumen, 'Calificaciones', 'DocentesSinCorreo'); continue; }
        if (SgceRecordatorioYaEnviado($Pdo,(int)$Docente['Id'],$Accion,'PeriodosEvaluacion',(int)$Periodo['Id'])) { SgceRecordatoriosContar($Resumen, 'Calificaciones', 'OmitidosDuplicado'); continue; }
        $Items = '';
        foreach ($Docente['Pendientes'] as $P) {
            $Items .= '<li><strong>' . HGlobal((string)$P['MateriaNombre']) . '</strong> · ' . HGlobal((string)$P['Grado'] . ' ' . $P['Grupo'] . ' · ' . $P['Turno']) . ' · faltan <strong>' . (int)$P['Faltantes'] . '</strong> de ' . (int)$P['TotalAlumnos'] . '</li>';
        }
        $Momento = SgceRecordatoriosTextoMomento($Dias);
        $Contenido = SgceCuentaHtmlSaludo($Docente)
            . '<p>La captura de <strong>' . HGlobal((string)$Periodo['Nombre']) . '</strong> ' . HGlobal($Momento) . '.</p>'
            . SgceRecordatoriosBloqueVencimiento((string)$Ventana['FechaCierre'], $Dias)
            . '<ul style="padding-left:20px;line-height:1.7">' . $Items . '</ul>'
            . SgceCorreoBoton(SgceUrlSistema($Pdo,'Maestro.php'), 'CAPTURAR CALIFICACIONES');
        SgceRecordatoriosContar($Resumen, 'Calificaciones', 'Candidatos');
        if ($Simulacion) { SgceRecordatoriosContar($Resumen, 'Calificaciones', 'Simulados'); continue; }
        try {
            SgceRecordatorioRegistrar($Pdo,$Docente,$Accion,'PeriodosEvaluacion',(int)$Periodo['Id'],'PERIODO ' . (string)$Periodo['Nombre'] . ' · CIERRE ' . $Ventana['FechaCierre']);
            try {
                SgceCorreoEnviar($Pdo,(string)$Docente['Correo'],'SGCE: ' . (string)$Periodo['Nombre'] . ' ' . $Momento,SgceCorreoPlantilla($Pdo,'Recordatorio de calificaciones',$Contenido,'Recordatorios académicos'));
            } catch (Throwable $EEnvio) {
                SgceRecordatorioEliminarMarca($Pdo,(int)$Docente['Id'],$Accion,'PeriodosEvaluacion',(int)$Periodo['Id']);
                throw $EEnvio;
            }
            SgceRecordatoriosContar($Resumen, 'Calificaciones', 'Enviados');
        } catch (Throwable $E) {
            SgceRecordatoriosContar($Resumen, 'Calificaciones', 'Fallidos');
            if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('RECORDATORIO_CALIFICACIONES',$E); }
        }
    }
}

function SgceRecordatoriosEjecutar(PDO $Pdo, bool $Simulacion = false, ?string $Fecha = null): array {
    $Hoy = $Fecha ?: date('Y-m-d');
    if (!SgceFechaYmdValida($Hoy)) { throw new InvalidArgumentException('La fecha de ejecución no es válida.'); }
    $Config = SgceRecordatoriosConfiguracion($Pdo);
    $Resumen = [
        'Activo'=>$Config['Activo'], 'Simulacion'=>$Simulacion, 'Fecha'=>$Hoy,
        'VentanasCoincidentes'=>0, 'Candidatos'=>0, 'Enviados'=>0, 'Simulados'=>0,
        'DocentesSinCorreo'=>0, 'OmitidosDuplicado'=>0, 'Fallidos'=>0,
        'Planeaciones'=>['VentanasCoincidentes'=>0,'Candidatos'=>0,'Enviados'=>0,'Simulados'=>0,'DocentesSinCorreo'=>0,'OmitidosDuplicado'=>0,'Fallidos'=>0],
        'Calificaciones'=>['VentanasCoincidentes'=>0,'Candidatos'=>0,'Enviados'=>0,'Simulados'=>0,'DocentesSinCorreo'=>0,'OmitidosDuplicado'=>0,'Fallidos'=>0],
    ];
    if ($Config['Activo'] || $Simulacion) {
        $DiasPermitidos = $Config['Dias'];
        $StmtPlan = $Pdo->query("SELECT PV.Id,PV.CicloId,PV.OfertaId,PV.Numero,PV.FechaApertura,PV.FechaCierre FROM PlaneacionesVentanas PV INNER JOIN CiclosEscolares C ON C.Id=PV.CicloId AND C.Activo=1 INNER JOIN OfertasEducativas O ON O.Id=PV.OfertaId AND O.Activo=1");
        foreach ($StmtPlan->fetchAll(PDO::FETCH_ASSOC) as $Ventana) {
            $Dias = SgceRecordatoriosDiasHasta((string)$Ventana['FechaCierre'],$Hoy);
            if ($Dias === null || !in_array($Dias,$DiasPermitidos,true)) { continue; }
            SgceRecordatoriosContar($Resumen, 'Planeaciones', 'VentanasCoincidentes');
            SgceRecordatoriosEnviarPlaneacion($Pdo,$Ventana,$Dias,$Hoy,$Simulacion,$Resumen);
        }

        $Calendario = SgceCalificacionesCalendarioConfiguracion($Pdo,false);
        if ($Calendario['Activo'] || $Simulacion) {
            $StmtPeriodos = $Pdo->query("SELECT P.Id,P.CicloId,P.OfertaId,P.Nombre,P.Orden FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id=P.CicloId AND C.Activo=1 INNER JOIN OfertasEducativas O ON O.Id=P.OfertaId AND O.Activo=1 WHERE P.Activo=1");
            foreach ($StmtPeriodos->fetchAll(PDO::FETCH_ASSOC) as $Periodo) {
                $Clave = SgceCalificacionesVentanaClave((int)$Periodo['CicloId'],(int)$Periodo['OfertaId'],(int)$Periodo['Id']);
                $Ventana = $Calendario['Ventanas'][$Clave] ?? null;
                if (!$Ventana) { continue; }
                $Dias = SgceRecordatoriosDiasHasta((string)$Ventana['FechaCierre'],$Hoy);
                if ($Dias === null || !in_array($Dias,$DiasPermitidos,true)) { continue; }
                SgceRecordatoriosContar($Resumen, 'Calificaciones', 'VentanasCoincidentes');
                SgceRecordatoriosEnviarCalificaciones($Pdo,$Periodo,$Ventana,$Dias,$Hoy,$Simulacion,$Resumen);
            }
        }
    }
    if (!$Simulacion) {
        SgceGuardarConfiguracion($Pdo, [
            'RecordatoriosUltimaEjecucionEn'=>date('Y-m-d H:i:s'),
            'RecordatoriosUltimoResultadoJson'=>json_encode($Resumen,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),
        ]);
    }
    return $Resumen;
}
