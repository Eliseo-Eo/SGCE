<?php
if (!defined('SGCE_APP') && PHP_SAPI !== 'cli') { http_response_code(403); exit; }

function SgceAvisosAcademicosPreferencias(array $Config): array {
    $Anterior = ($Config['AvisosAcademicosActivos'] ?? '1') === '1';
    $Calificaciones = match ($Config['AvisosCalificacionesActivos'] ?? '') {
        '1' => true, '0' => false, default => $Anterior,
    };
    $Planeaciones = match ($Config['AvisosPlaneacionesActivos'] ?? '') {
        '1' => true, '0' => false, default => $Anterior,
    };
    return ['administracion' => $Calificaciones, 'coordinacion' => $Planeaciones, 'docente' => $Planeaciones];
}

function SgceAvisoAcademicoDestinatario(array $Usuario, string $Destino): bool {
    if ((int)$Usuario['Activo'] !== 1 || (int)$Usuario['DebeCompletarCuenta'] !== 0
        || empty($Usuario['CorreoVerificadoEn']) || !filter_var($Usuario['Correo'], FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return match ($Destino) {
        'coordinacion' => $Usuario['Rol'] === 'administrativo' && SgcePuedeConfigurarCalendarioPlaneaciones($Usuario),
        'administracion' => in_array($Usuario['Rol'], ['admin', 'administrativo'], true),
        'docente' => $Usuario['Rol'] === 'maestro',
        default => false,
    };
}

function SgceAvisoAcademicoEncolar(PDO $Pdo, string $Evento, string $Destino, ?int $DocenteId, string $Titulo,
    string $Resumen, array $Datos, string $Ruta, array $Query, string $Accion, string $Tono = 'azul'): void {
    if (!(SgceAvisosAcademicosPreferencias(SgceObtenerConfiguracion($Pdo))[$Destino] ?? false)) { return; }
    $Sql = 'SELECT Id, Username, Rol, Activo, DebeCompletarCuenta, Correo, CorreoVerificadoEn FROM Usuarios ';
    if ($Destino === 'docente') {
        $Consulta = $Pdo->prepare($Sql . 'WHERE Id = ?');
        $Consulta->execute([$DocenteId]);
    } else {
        $Consulta = $Pdo->query($Sql . "WHERE Activo = 1 AND Rol IN ('admin','administrativo')");
    }

    $Usuarios = [];
    foreach ($Consulta->fetchAll(PDO::FETCH_ASSOC) as $Usuario) {
        if (SgceAvisoAcademicoDestinatario($Usuario, $Destino)) {
            $Usuarios[strtolower($Usuario['Correo'])] ??= (int)$Usuario['Id'];
        }
    }
    if (!$Usuarios) { return; }

    $Url = SgceUrlSistema($Pdo, $Ruta, $Query);
    $Bloques = '<p style="margin:0 0 18px">' . HGlobal($Resumen) . '</p>';
    [$Fondo, $Texto] = match ($Tono) {
        'verde' => ['#ecfdf5', '#166534'],
        'ambar' => ['#fffbeb', '#92400e'],
        default => ['#eff6ff', '#1e40af'],
    };
    $Bloques .= '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:' . $Fondo . ';border-radius:8px">';
    foreach ($Datos as $Etiqueta => $Valor) {
        $Bloques .= '<tr><td style="padding:7px 14px;overflow-wrap:anywhere"><strong style="color:' . $Texto . '">'
            . HGlobal($Etiqueta) . '</strong><br>' . nl2br(HGlobal((string)$Valor)) . '</td></tr>';
    }
    $Bloques .= '</table>' . SgceCorreoBoton($Url, $Accion);
    $Html = SgceCorreoPlantilla($Pdo, $Titulo, $Bloques, 'Avisos académicos');
    $Plano = $Titulo . "\n\n" . $Resumen . "\n\n";
    foreach ($Datos as $Etiqueta => $Valor) { $Plano .= $Etiqueta . ': ' . $Valor . "\n"; }
    $Plano .= "\n" . $Accion . ': ' . $Url;
    $Valores = implode(',', array_fill(0, count($Usuarios), '(?,?,?,?,?,?)'));
    $Parametros = [];
    foreach ($Usuarios as $Id) { array_push($Parametros, $Evento, $Id, $Destino, 'SGCE · ' . $Titulo, $Html, $Plano); }
    $Insercion = $Pdo->prepare("INSERT INTO AvisosAcademicosCorreo (Evento,UsuarioId,Destino,Asunto,Html,Texto)
        VALUES {$Valores} ON DUPLICATE KEY UPDATE Id=Id");
    $Insercion->execute($Parametros);
    if ($Insercion->rowCount() > 0 && PHP_SAPI !== 'cli') {
        register_shutdown_function(static function () use ($Pdo, $Evento): void {
            if ($Pdo->inTransaction()) { return; }
            if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
            if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }
            SgceAvisoAcademicoIntentar(static fn() => SgceAvisosAcademicosProcesar($Pdo, $Evento));
        });
    }
}

function SgceAvisoAcademicoIntentar(callable $Operacion): void {
    try { $Operacion(); }
    catch (Throwable $Error) { SgceRegistrarErrorTecnico('AVISO_ACADEMICO', $Error); }
}

function SgceAvisosAcademicosLlaveRestauracion(PDO $Pdo): string {
    return 'sgce:avisos:restore:' . substr(hash('sha256', (string)$Pdo->query('SELECT DATABASE()')->fetchColumn()), 0, 40);
}

function SgceAvisosAcademicosTomarBloqueo(PDO $Pdo, string $Llave, int $Espera = 0): bool {
    $Stmt = $Pdo->prepare('SELECT GET_LOCK(?, ?)');
    $Stmt->execute([$Llave, $Espera]);
    return (string)$Stmt->fetchColumn() === '1';
}

function SgceAvisosAcademicosSoltarBloqueo(PDO $Pdo, string $Llave): void {
    $Stmt = $Pdo->prepare('SELECT RELEASE_LOCK(?)');
    $Stmt->execute([$Llave]);
}

function SgceAvisosAcademicosProcesar(PDO $Pdo, ?string $Evento = null): array {
    $Llave = SgceAvisosAcademicosLlaveRestauracion($Pdo);
    if (!SgceAvisosAcademicosTomarBloqueo($Pdo, $Llave)) {
        return ['Enviados' => 0, 'Fallidos' => 0, 'Omitidos' => 0];
    }

    try {
        return SgceAvisosAcademicosProcesarCola($Pdo, $Evento);
    } finally {
        SgceAvisosAcademicosSoltarBloqueo($Pdo, $Llave);
    }
}

function SgceAvisosAcademicosProcesarCola(PDO $Pdo, ?string $Evento): array {
    $Resumen = ['Enviados' => 0, 'Fallidos' => 0, 'Omitidos' => 0];
    $Destinos = array_keys(array_filter(SgceAvisosAcademicosPreferencias(SgceObtenerConfiguracion($Pdo, true))));
    if (!$Destinos || !SgceDbTablaExiste($Pdo, 'AvisosAcademicosCorreo')) { return $Resumen; }
    $Marcadores = implode(',', array_fill(0, count($Destinos), '?'));
    $Consulta = $Pdo->prepare("SELECT Id FROM AvisosAcademicosCorreo
        WHERE CerradoEn IS NULL AND ReintentarEn <= NOW() AND Destino IN ({$Marcadores})"
        . ($Evento !== null ? ' AND Evento = ?' : '') . ' ORDER BY Id LIMIT 50');
    $Consulta->execute($Evento !== null ? [...$Destinos, $Evento] : $Destinos);
    $Bloquear = $Pdo->prepare('SELECT GET_LOCK(?, 0)');
    $Liberar = $Pdo->prepare('SELECT RELEASE_LOCK(?)');
    $Leer = $Pdo->prepare('SELECT A.*, U.Username, U.Rol, U.Activo, U.Correo, U.CorreoVerificadoEn, U.DebeCompletarCuenta
        FROM AvisosAcademicosCorreo A LEFT JOIN Usuarios U ON U.Id = A.UsuarioId
        WHERE A.Id = ? AND A.CerradoEn IS NULL AND A.ReintentarEn <= NOW()');
    $Cerrar = $Pdo->prepare('UPDATE AvisosAcademicosCorreo SET CerradoEn = NOW(), EnviadoEn = IF(?, NOW(), NULL), Html = NULL, Texto = NULL WHERE Id = ?');
    $Reprogramar = $Pdo->prepare('UPDATE AvisosAcademicosCorreo SET ReintentarEn = NOW() + INTERVAL 15 MINUTE WHERE Id = ?');
    $Base = $Pdo->query('SELECT DATABASE()')->fetchColumn();
    foreach ($Consulta->fetchAll(PDO::FETCH_COLUMN) as $Id) {
        $Llave = 'sgce:aviso:' . substr(hash('sha256', $Base . ':' . $Id), 0, 45);
        $Bloquear->execute([$Llave]);
        if ((string)$Bloquear->fetchColumn() !== '1') { continue; }
        try {
            $Leer->execute([$Id]);
            $Aviso = $Leer->fetch(PDO::FETCH_ASSOC);
            if (!$Aviso) { continue; }
            if (!SgceAvisoAcademicoDestinatario($Aviso, $Aviso['Destino'])) {
                $Cerrar->execute([0, $Id]);
                $Resumen['Omitidos']++;
                continue;
            }
            try {
                SgceCorreoEnviar($Pdo, $Aviso['Correo'], $Aviso['Asunto'], $Aviso['Html'], $Aviso['Texto']);
            } catch (Throwable $Error) {
                $Reprogramar->execute([$Id]);
                $Resumen['Fallidos']++;
                SgceRegistrarErrorTecnico('ENVIO_AVISO_ACADEMICO', $Error);
                continue;
            }
            $Cerrar->execute([1, $Id]);
            $Resumen['Enviados']++;
        } finally {
            $Liberar->execute([$Llave]);
            $Liberar->closeCursor();
        }
    }
    return $Resumen;
}

function SgceAvisoAcademicoCalificaciones(PDO $Pdo, int $AsignacionId, int $PeriodoId, int $GrupoId, int $CicloId): void {
    if (!SgceAvisosAcademicosPreferencias(SgceObtenerConfiguracion($Pdo))['administracion']) { return; }
    $Padron = SgceCalificarAlumnosConCalificacion($Pdo, $AsignacionId, $PeriodoId, $GrupoId, $CicloId);
    $Total = count($Padron);
    $Capturados = count(array_filter($Padron, static fn(array $Alumno) => $Alumno['Calificacion'] !== null && $Alumno['Calificacion'] !== ''));
    if ($Total === 0 || $Capturados * 10 < $Total * 9) { return; }
    $Evento = "calificaciones:{$AsignacionId}:{$PeriodoId}";
    $YaEncolado = $Pdo->prepare('SELECT 1 FROM AvisosAcademicosCorreo WHERE Evento = ? LIMIT 1');
    $YaEncolado->execute([$Evento]);
    if ($YaEncolado->fetchColumn()) { return; }
    $Info = $Pdo->prepare('SELECT A.MateriaNombre, U.NombreCompleto AS Docente, G.Grado, G.Grupo, G.Turno,
        P.Nombre AS Periodo, C.Nombre AS Ciclo FROM Asignaciones A JOIN Usuarios U ON U.Id=A.MaestroId
        JOIN Grupos G ON G.Id=A.GrupoId JOIN CiclosEscolares C ON C.Id=A.CicloId
        JOIN PeriodosEvaluacion P ON P.Id=? AND P.CicloId=A.CicloId AND P.OfertaId=G.OfertaId WHERE A.Id=?');
    $Info->execute([$PeriodoId, $AsignacionId]);
    $Clase = $Info->fetch(PDO::FETCH_ASSOC);
    if (!$Clase) { return; }
    $Grupo = implode(' · ', [$Clase['Grado'] . ' ' . $Clase['Grupo'], $Clase['Turno']]);
    SgceAvisoAcademicoEncolar($Pdo, $Evento, 'administracion', null,
        'Grupo con al menos 90 % de calificaciones', 'La captura alcanzó el mínimo de calificaciones para este grupo y materia.',
        ['Docente' => $Clase['Docente'], 'Materia' => $Clase['MateriaNombre'], 'Grupo' => $Grupo,
            'Periodo' => $Clase['Periodo'] . ' · ' . $Clase['Ciclo'],
            'Avance' => "{$Capturados} de {$Total} alumnos (" . number_format($Capturados * 100 / $Total, 1, '.', '') . ' %)',
            'Por calificar' => $Total - $Capturados],
        'ReportesAdmin.php', [], 'Abrir reportes', 'verde');
}
