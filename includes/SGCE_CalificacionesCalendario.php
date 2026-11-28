<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

/**
 * Calendario de captura de calificaciones sin cambios de esquema SQL.
 * Las ventanas viven en ConfiguracionSistema como JSON, identificadas por
 * ciclo/oferta/periodo. Los controles de captura se revalidan en servidor.
 */

function SgceCalificacionesVentanaClave(int $CicloId, int $OfertaId, int $PeriodoId): string {
    return $CicloId . ':' . $OfertaId . ':' . $PeriodoId;
}

function SgceCalificacionesCalendarioDecodificar(string $Json): array {
    if (trim($Json) === '') { return []; }
    try {
        $Datos = json_decode($Json, true, 64, JSON_THROW_ON_ERROR);
    } catch (Throwable $E) {
        return [];
    }
    if (!is_array($Datos)) { return []; }
    $Salida = [];
    foreach ($Datos as $Clave => $Ventana) {
        if (!is_string($Clave) || !is_array($Ventana)) { continue; }
        $Apertura = trim((string)($Ventana['FechaApertura'] ?? ''));
        $Cierre = trim((string)($Ventana['FechaCierre'] ?? ''));
        if (!SgceFechaYmdValida($Apertura) || !SgceFechaYmdValida($Cierre) || $Apertura > $Cierre) { continue; }
        $Salida[$Clave] = [
            'CicloId' => (int)($Ventana['CicloId'] ?? 0),
            'OfertaId' => (int)($Ventana['OfertaId'] ?? 0),
            'PeriodoId' => (int)($Ventana['PeriodoId'] ?? 0),
            'FechaApertura' => $Apertura,
            'FechaCierre' => $Cierre,
            'ConfiguradoPor' => (int)($Ventana['ConfiguradoPor'] ?? 0),
            'FechaActualizacion' => trim((string)($Ventana['FechaActualizacion'] ?? '')),
        ];
    }
    return $Salida;
}

function SgceCalificacionesCalendarioConfiguracion(PDO $Pdo, bool $Bloquear = false): array {
    $Sql = "SELECT Clave, Valor FROM ConfiguracionSistema WHERE Clave IN ('CalendarioCalificacionesActivo','CalendarioCalificacionesJson')";
    if ($Bloquear && $Pdo->inTransaction()) { $Sql .= ' FOR UPDATE'; }
    $Filas = $Pdo->query($Sql)->fetchAll(PDO::FETCH_KEY_PAIR);
    return [
        'Activo' => (string)($Filas['CalendarioCalificacionesActivo'] ?? '0') === '1',
        'Ventanas' => SgceCalificacionesCalendarioDecodificar((string)($Filas['CalendarioCalificacionesJson'] ?? '{}')),
    ];
}

function SgceCalificacionesCalendarioActivo(PDO $Pdo): bool {
    return SgceCalificacionesCalendarioConfiguracion($Pdo, false)['Activo'];
}

function SgceCalificacionesVentanaObtener(PDO $Pdo, int $CicloId, int $OfertaId, int $PeriodoId, bool $Bloquear = false): ?array {
    $Config = SgceCalificacionesCalendarioConfiguracion($Pdo, $Bloquear);
    $Clave = SgceCalificacionesVentanaClave($CicloId, $OfertaId, $PeriodoId);
    return $Config['Ventanas'][$Clave] ?? null;
}

function SgceCalificacionesEstadoVentana(?array $Ventana, ?string $FechaHoy = null): string {
    if (!$Ventana || empty($Ventana['FechaApertura']) || empty($Ventana['FechaCierre'])) { return 'SIN_CONFIGURAR'; }
    $Hoy = $FechaHoy ?: date('Y-m-d');
    if ($Hoy < (string)$Ventana['FechaApertura']) { return 'PROXIMA'; }
    if ($Hoy > (string)$Ventana['FechaCierre']) { return 'CERRADA'; }
    return 'ABIERTA';
}

function SgceCalificacionesEtiquetaVentana(?array $Ventana, ?string $FechaHoy = null): array {
    $Estado = SgceCalificacionesEstadoVentana($Ventana, $FechaHoy);
    $Info = [
        'Estado' => $Estado,
        'Clase' => 'SgceCalendarUnset',
        'Etiqueta' => 'SIN CALENDARIO',
        'Mensaje' => 'Administración todavía no configura las fechas de captura de este periodo.',
    ];
    if ($Estado === 'PROXIMA') {
        $Info['Clase'] = 'SgceCalendarUpcoming';
        $Info['Etiqueta'] = 'PRÓXIMA';
        $Info['Mensaje'] = 'Captura disponible del ' . date('d/m/Y', strtotime((string)$Ventana['FechaApertura'])) . ' al ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . '.';
    } elseif ($Estado === 'ABIERTA') {
        $Info['Clase'] = 'SgceCalendarOpen';
        $Info['Etiqueta'] = ((string)$Ventana['FechaCierre'] === ($FechaHoy ?: date('Y-m-d'))) ? 'CIERRA HOY' : 'ABIERTA';
        $Info['Mensaje'] = 'Captura habilitada hasta el ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . ' a las 23:59.';
    } elseif ($Estado === 'CERRADA') {
        $Info['Clase'] = 'SgceCalendarClosed';
        $Info['Etiqueta'] = 'CERRADA';
        $Info['Mensaje'] = 'La captura terminó el ' . date('d/m/Y', strtotime((string)$Ventana['FechaCierre'])) . '. Las calificaciones permanecen disponibles en modo consulta.';
    }
    return $Info;
}

function SgceCalificacionesPermisoCaptura(PDO $Pdo, int $CicloId, int $OfertaId, int $PeriodoId, bool $Bloquear = false): array {
    $Config = SgceCalificacionesCalendarioConfiguracion($Pdo, $Bloquear);
    if (!$Config['Activo']) {
        return ['Permitida'=>true, 'Modo'=>'CONTROL_DESACTIVADO', 'InfoVentana'=>[
            'Estado'=>'DESACTIVADO', 'Clase'=>'SgceCalendarDisabled', 'Etiqueta'=>'CONTROL DE FECHAS DESACTIVADO',
            'Mensaje'=>'La captura está disponible porque administración todavía no activa el calendario obligatorio.',
        ], 'Ventana'=>null];
    }
    $Clave = SgceCalificacionesVentanaClave($CicloId, $OfertaId, $PeriodoId);
    $Ventana = $Config['Ventanas'][$Clave] ?? null;
    $Info = SgceCalificacionesEtiquetaVentana($Ventana);
    return [
        'Permitida' => $Info['Estado'] === 'ABIERTA',
        'Modo' => $Info['Estado'],
        'InfoVentana' => $Info,
        'Ventana' => $Ventana,
    ];
}

function SgceCalificacionesPermisoCapturaPorPeriodo(PDO $Pdo, int $PeriodoId, int $CicloEsperado = 0, bool $Bloquear = false): array {
    $Stmt = $Pdo->prepare('SELECT Id, CicloId, OfertaId, Nombre, Activo FROM PeriodosEvaluacion WHERE Id = ? LIMIT 1');
    $Stmt->execute([$PeriodoId]);
    $Periodo = $Stmt->fetch(PDO::FETCH_ASSOC);
    if (!$Periodo || (int)$Periodo['Activo'] !== 1 || ($CicloEsperado > 0 && (int)$Periodo['CicloId'] !== $CicloEsperado)) {
        throw new RuntimeException('El periodo de evaluación no es válido para esta asignación.');
    }
    return SgceCalificacionesPermisoCaptura($Pdo, (int)$Periodo['CicloId'], (int)$Periodo['OfertaId'], (int)$Periodo['Id'], $Bloquear);
}

function SgceCalificacionesExigirCaptura(PDO $Pdo, int $PeriodoId, int $CicloEsperado = 0, bool $Bloquear = false): array {
    $Permiso = SgceCalificacionesPermisoCapturaPorPeriodo($Pdo, $PeriodoId, $CicloEsperado, $Bloquear);
    if (!$Permiso['Permitida']) {
        throw new RuntimeException((string)$Permiso['InfoVentana']['Mensaje']);
    }
    return $Permiso;
}

function SgceCalificacionesCalendarioMutar(PDO $Pdo, callable $Mutador): void {
    $Lock = false;
    $TransaccionPropia = !$Pdo->inTransaction();
    try {
        $StmtLock = $Pdo->query("SELECT GET_LOCK('sgce:calificaciones:calendario', 5)");
        $Lock = ((string)$StmtLock->fetchColumn() === '1');
        if (!$Lock) { throw new RuntimeException('Otro administrador está modificando el calendario. Intenta nuevamente.'); }
        if ($TransaccionPropia) { $Pdo->beginTransaction(); }
        $Insert = $Pdo->prepare('INSERT IGNORE INTO ConfiguracionSistema (Clave, Valor) VALUES (?, ?)');
        $Insert->execute(['CalendarioCalificacionesActivo', '0']);
        $Insert->execute(['CalendarioCalificacionesJson', '{}']);
        $Config = SgceCalificacionesCalendarioConfiguracion($Pdo, true);
        $Ventanas = $Mutador($Config['Ventanas']);
        if (!is_array($Ventanas)) { throw new RuntimeException('No fue posible preparar el calendario.'); }
        $Json = json_encode($Ventanas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        SgceGuardarConfiguracion($Pdo, ['CalendarioCalificacionesJson'=>$Json]);
        if ($TransaccionPropia) { $Pdo->commit(); }
    } catch (Throwable $E) {
        if ($TransaccionPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
        throw $E;
    } finally {
        if ($Lock) { try { $Pdo->query("SELECT RELEASE_LOCK('sgce:calificaciones:calendario')"); } catch (Throwable $Ignore) {} }
    }
}

function SgceCalificacionesVentanaGuardar(PDO $Pdo, int $CicloId, int $OfertaId, int $PeriodoId, string $Apertura, string $Cierre, int $UsuarioId): void {
    if (!SgceFechaYmdValida($Apertura) || !SgceFechaYmdValida($Cierre) || $Apertura > $Cierre) {
        throw new InvalidArgumentException('Las fechas de captura no son válidas. La apertura debe ser anterior o igual al cierre.');
    }
    $Stmt = $Pdo->prepare('SELECT P.Id, C.FechaInicio, C.FechaFin FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id = P.CicloId WHERE P.Id = ? AND P.CicloId = ? AND P.OfertaId = ? AND P.Activo = 1 LIMIT 1');
    $Stmt->execute([$PeriodoId, $CicloId, $OfertaId]);
    $Periodo = $Stmt->fetch(PDO::FETCH_ASSOC);
    if (!$Periodo) { throw new RuntimeException('El periodo no pertenece al ciclo y oferta seleccionados.'); }
    if ($Apertura < (string)$Periodo['FechaInicio'] || $Cierre > (string)$Periodo['FechaFin']) {
        throw new InvalidArgumentException('Las fechas de captura deben estar dentro del ciclo escolar.');
    }
    SgceCalificacionesCalendarioMutar($Pdo, static function(array $Ventanas) use ($CicloId,$OfertaId,$PeriodoId,$Apertura,$Cierre,$UsuarioId): array {
        $Clave = SgceCalificacionesVentanaClave($CicloId,$OfertaId,$PeriodoId);
        $Ventanas[$Clave] = [
            'CicloId'=>$CicloId, 'OfertaId'=>$OfertaId, 'PeriodoId'=>$PeriodoId,
            'FechaApertura'=>$Apertura, 'FechaCierre'=>$Cierre,
            'ConfiguradoPor'=>$UsuarioId, 'FechaActualizacion'=>date('Y-m-d H:i:s'),
        ];
        return $Ventanas;
    });
}

function SgceCalificacionesVentanaEliminar(PDO $Pdo, int $CicloId, int $OfertaId, int $PeriodoId): void {
    SgceCalificacionesCalendarioMutar($Pdo, static function(array $Ventanas) use ($CicloId,$OfertaId,$PeriodoId): array {
        unset($Ventanas[SgceCalificacionesVentanaClave($CicloId,$OfertaId,$PeriodoId)]);
        return $Ventanas;
    });
}

function SgceCalificacionesCalendarioGuardarCompleto(PDO $Pdo, array $Entradas, bool $Activo, int $UsuarioId): array {
    $Periodos = $Pdo->query("SELECT P.Id,P.CicloId,P.OfertaId,C.FechaInicio,C.FechaFin FROM PeriodosEvaluacion P INNER JOIN CiclosEscolares C ON C.Id=P.CicloId AND C.Activo=1 INNER JOIN OfertasEducativas O ON O.Id=P.OfertaId AND O.Activo=1 WHERE P.Activo=1 ORDER BY P.Id")->fetchAll(PDO::FETCH_ASSOC);
    $Validas = [];
    foreach ($Periodos as $Periodo) {
        $Id=(int)$Periodo['Id']; $Entrada=is_array($Entradas[$Id]??null)?$Entradas[$Id]:[];
        $Apertura=trim((string)($Entrada['FechaApertura']??'')); $Cierre=trim((string)($Entrada['FechaCierre']??''));
        if ($Apertura==='' && $Cierre==='') { $Validas[$Id]=null; continue; }
        if (!SgceFechaYmdValida($Apertura) || !SgceFechaYmdValida($Cierre) || $Apertura>$Cierre) { throw new InvalidArgumentException('Cada periodo debe tener ambas fechas válidas, o ambas en blanco.'); }
        if ($Apertura<(string)$Periodo['FechaInicio'] || $Cierre>(string)$Periodo['FechaFin']) { throw new InvalidArgumentException('Las fechas deben estar dentro del ciclo escolar.'); }
        $Validas[$Id]=['CicloId'=>(int)$Periodo['CicloId'],'OfertaId'=>(int)$Periodo['OfertaId'],'PeriodoId'=>$Id,'FechaApertura'=>$Apertura,'FechaCierre'=>$Cierre,'ConfiguradoPor'=>$UsuarioId,'FechaActualizacion'=>date('Y-m-d H:i:s')];
    }
    $Lock=false;
    try {
        $Lock=(string)$Pdo->query("SELECT GET_LOCK('sgce:calificaciones:calendario', 5)")->fetchColumn()==='1';
        if(!$Lock)throw new RuntimeException('Otro administrador está modificando el calendario. Intenta nuevamente.');
        $Pdo->beginTransaction();
        $Config=SgceCalificacionesCalendarioConfiguracion($Pdo,true); $Ventanas=$Config['Ventanas'];
        foreach($Periodos as $Periodo){$Id=(int)$Periodo['Id'];$Clave=SgceCalificacionesVentanaClave((int)$Periodo['CicloId'],(int)$Periodo['OfertaId'],$Id);if($Validas[$Id]===null)unset($Ventanas[$Clave]);else $Ventanas[$Clave]=$Validas[$Id];}
        $Json=json_encode($Ventanas,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        SgceGuardarConfiguracion($Pdo,['CalendarioCalificacionesJson'=>$Json,'CalendarioCalificacionesActivo'=>$Activo?'1':'0']);
        $Pdo->commit();
        return ['Periodos'=>count($Periodos),'Configurados'=>count(array_filter($Validas)),'SinCalendario'=>count(array_filter($Validas,static fn($V)=>$V===null))];
    } catch(Throwable $E){if($Pdo->inTransaction())$Pdo->rollBack();throw $E;} finally {if($Lock){try{$Pdo->query("SELECT RELEASE_LOCK('sgce:calificaciones:calendario')");}catch(Throwable $Ignore){}}}
}
