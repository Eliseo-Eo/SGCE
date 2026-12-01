<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

function SgceCronCatalogo(): array {
    return [
        'metricas_sistema' => [
            'Clave' => 'CronMetricasEstadoJson',
            'Nombre' => 'Métricas del sistema',
            'Descripcion' => 'Registra usuarios simultáneos, CPU, RAM, disco y conexiones de base de datos.',
            'Horario' => 'Cada minuto (configurar en Hestia)',
            'MaxSegundos' => 180,
            'Icono' => 'fa-gauge-high',
        ],
        'recordatorios' => [
            'Clave' => 'CronRecordatoriosEstadoJson',
            'Nombre' => 'Recordatorios académicos',
            'Descripcion' => 'Recordatorios de vencimiento y reintentos de avisos académicos.',
            'Horario' => 'Cada hora, minuto 10',
            'MaxSegundos' => 7200,
            'Icono' => 'fa-envelope-circle-check',
        ],
        'backup_diario' => [
            'Clave' => 'CronBackupDiarioEstadoJson',
            'Nombre' => 'Respaldo diario',
            'Descripcion' => 'Genera y verifica el respaldo automático diario.',
            'Horario' => 'Todos los días, 01:00',
            'MaxSegundos' => 93600,
            'Icono' => 'fa-database',
        ],
        'mantenimiento_diario' => [
            'Clave' => 'CronMantenimientoEstadoJson',
            'Nombre' => 'Mantenimiento diario',
            'Descripcion' => 'Depura temporales y conserva saludable el almacenamiento.',
            'Horario' => 'Todos los días, 02:00',
            'MaxSegundos' => 93600,
            'Icono' => 'fa-screwdriver-wrench',
        ],
        'backup_semanal' => [
            'Clave' => 'CronBackupSemanalEstadoJson',
            'Nombre' => 'Respaldo semanal',
            'Descripcion' => 'Genera y verifica el respaldo de conservación semanal.',
            'Horario' => 'Domingos, 03:00',
            'MaxSegundos' => 691200,
            'Icono' => 'fa-box-archive',
        ],
    ];
}

function SgceCronEstadoLeerValor($Valor): array {
    $Estado = json_decode((string)$Valor, true);
    return is_array($Estado) ? $Estado : [];
}

function SgceCronEstadoGuardar(PDO $Pdo, string $Proceso, array $Estado): void {
    $Catalogo = SgceCronCatalogo();
    if (!isset($Catalogo[$Proceso])) { return; }
    try {
        $Json = json_encode($Estado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($Json)) { return; }
        SgceGuardarConfiguracion($Pdo, [$Catalogo[$Proceso]['Clave'] => $Json]);
    } catch (Throwable $E) {
        // El monitoreo nunca debe convertir una tarea exitosa en fallida.
    }
}

function SgceCronEstadoIniciar(PDO $Pdo, string $Proceso): array {
    $Contexto = ['Inicio' => date('Y-m-d H:i:s'), 'MarcaTiempo' => microtime(true)];
    SgceCronEstadoGuardar($Pdo, $Proceso, [
        'Estado' => 'EJECUTANDO',
        'Inicio' => $Contexto['Inicio'],
        'Fin' => null,
        'DuracionMs' => null,
        'Resumen' => null,
        'Mensaje' => 'Proceso iniciado.',
    ]);
    return $Contexto;
}

function SgceCronEstadoFinalizar(PDO $Pdo, string $Proceso, array $Contexto, bool $Exitoso, $Resumen = null, string $Mensaje = ''): void {
    $InicioEpoch = isset($Contexto['MarcaTiempo']) && is_numeric($Contexto['MarcaTiempo']) ? (float)$Contexto['MarcaTiempo'] : microtime(true);
    SgceCronEstadoGuardar($Pdo, $Proceso, [
        'Estado' => $Exitoso ? 'CORRECTO' : 'FALLO',
        'Inicio' => (string)($Contexto['Inicio'] ?? date('Y-m-d H:i:s')),
        'Fin' => date('Y-m-d H:i:s'),
        'DuracionMs' => max(0, (int)round((microtime(true) - $InicioEpoch) * 1000)),
        'Resumen' => $Resumen,
        'Mensaje' => $Mensaje,
    ]);
}

function SgceCronEstadosPanel(PDO $Pdo): array {
    $Config = SgceObtenerConfiguracion($Pdo, true);
    $Ahora = time();
    $Salida = [];
    foreach (SgceCronCatalogo() as $Id => $Meta) {
        $Datos = SgceCronEstadoLeerValor($Config[$Meta['Clave']] ?? '{}');
        if ($Id === 'recordatorios' && !$Datos && !empty($Config['RecordatoriosUltimaEjecucionEn'])) {
            $ResumenAnterior = json_decode((string)($Config['RecordatoriosUltimoResultadoJson'] ?? '{}'), true);
            $Datos = [
                'Estado' => ((int)($ResumenAnterior['Fallidos'] ?? 0) > 0) ? 'FALLO' : 'CORRECTO',
                'Inicio' => (string)$Config['RecordatoriosUltimaEjecucionEn'],
                'Fin' => (string)$Config['RecordatoriosUltimaEjecucionEn'],
                'DuracionMs' => null,
                'Resumen' => is_array($ResumenAnterior) ? $ResumenAnterior : [],
                'Mensaje' => 'Última ejecución registrada antes del tablero de automatización.',
            ];
        }
        $EstadoOriginal = strtoupper((string)($Datos['Estado'] ?? 'SIN_EJECUCIONES'));
        $Referencia = (string)($Datos['Fin'] ?? $Datos['Inicio'] ?? '');
        $ReferenciaEpoch = $Referencia !== '' ? strtotime($Referencia) : false;
        $Atrasado = $ReferenciaEpoch !== false && ($Ahora - $ReferenciaEpoch) > (int)$Meta['MaxSegundos'];
        $EstadoVisual = $Atrasado && $EstadoOriginal !== 'FALLO' ? 'ATRASADO' : $EstadoOriginal;
        if (!in_array($EstadoVisual, ['CORRECTO','FALLO','EJECUTANDO','ATRASADO'], true)) { $EstadoVisual = 'SIN_EJECUCIONES'; }
        $Salida[$Id] = array_merge($Meta, ['Id' => $Id, 'EstadoVisual' => $EstadoVisual, 'Datos' => $Datos]);
    }
    return $Salida;
}
