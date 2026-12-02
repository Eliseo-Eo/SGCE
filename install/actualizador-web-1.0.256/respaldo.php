<?php
declare(strict_types=1);

if (!defined('SGCE_WEB_256')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/validar-cola.php';
require_once __DIR__ . '/validar-esquema.php';

const SGCE_WEB256_DB_LOTE = 2000;
const SGCE_WEB256_DB_COLA = 'AvisosAcademicosCorreo';

function SgceWeb256DbIdentificador(string $nombre): string
{
    return '`' . str_replace('`', '``', $nombre) . '`';
}

function SgceWeb256DbVersion(PDO $pdo): string
{
    $version = $pdo->query("SELECT Valor FROM ConfiguracionSistema WHERE Clave='VersionSistema'")->fetchColumn();
    if (!in_array($version, ['1.0.253', '1.0.254', '1.0.255', '1.0.256'], true)) {
        throw new RuntimeException('La versión registrada en la base de datos no es compatible.');
    }
    return $version;
}

function SgceWeb256DbEstado(PDO $pdo): array
{
    SgceVerificarEsquemaOrigen($pdo);
    $motor = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
    if (stripos($motor, 'MariaDB') === false || version_compare(explode('-', $motor, 2)[0], '10.6', '<')) {
        throw new RuntimeException('Se requiere MariaDB 10.6 o posterior.');
    }
    $bytes = $pdo->query('SELECT COALESCE(SUM(DATA_LENGTH + INDEX_LENGTH), 0) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn();
    return [
        'version' => SgceWeb256DbVersion($pdo),
        'motor' => $motor,
        'cola' => SgceVerificarEsquemaAvisosAcademicos($pdo),
        'bytes' => (int)$bytes,
    ];
}

function SgceWeb256DbSesion(PDO $pdo): void
{
    $pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
    $pdo->exec("SET SESSION time_zone='+00:00'");
}

function SgceWeb256DbEstructura(PDO $pdo): array
{
    $objetos = ['tablas' => [], 'vistas' => [], 'rutinas' => [], 'disparadores' => [], 'eventos' => []];
    $tablas = $pdo->query('SELECT TABLE_NAME, TABLE_TYPE, ENGINE
        FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
        ORDER BY BINARY TABLE_NAME')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($tablas as $tabla) {
        $nombre = $tabla['TABLE_NAME'];
        $identificador = SgceWeb256DbIdentificador($nombre);
        if ($tabla['TABLE_TYPE'] === 'VIEW') {
            $definicion = $pdo->query("SHOW CREATE VIEW $identificador")->fetch(PDO::FETCH_ASSOC);
            $objetos['vistas'][$nombre] = $definicion;
            continue;
        }
        if ($tabla['TABLE_TYPE'] !== 'BASE TABLE' || $tabla['ENGINE'] !== 'InnoDB') {
            throw new RuntimeException('La base contiene un tipo de tabla ajeno al respaldo consistente de SGCE.');
        }
        $indices = $pdo->query("SHOW INDEX FROM $identificador WHERE Key_name='PRIMARY'")->fetchAll(PDO::FETCH_ASSOC);
        usort($indices, static fn(array $a, array $b): int => (int)$a['Seq_in_index'] <=> (int)$b['Seq_in_index']);
        $clave = array_column($indices, 'Column_name');
        if (!$clave) {
            throw new RuntimeException("La tabla $nombre necesita una clave primaria para respaldarse por lotes.");
        }
        $columnas = $pdo->query("SHOW COLUMNS FROM $identificador")->fetchAll(PDO::FETCH_ASSOC);
        $columnas = array_filter($columnas, static fn(array $c): bool => !preg_match('/(?:VIRTUAL|STORED|PERSISTENT) GENERATED/i', $c['Extra']));
        $tipos = [];
        foreach ($columnas as $columna) {
            if (preg_match('/^(?:geometry|point|linestring|polygon|multi(?:point|linestring|polygon)|geometrycollection)\b/i', $columna['Type'])) {
                throw new RuntimeException("La tabla $nombre contiene columnas espaciales fuera del esquema respaldable.");
            }
            $tipos[$columna['Field']] = $columna['Type'];
        }
        if (array_diff($clave, array_keys($tipos))) {
            throw new RuntimeException("La tabla $nombre utiliza una clave primaria generada.");
        }
        $definicion = $pdo->query("SHOW CREATE TABLE $identificador")->fetch(PDO::FETCH_ASSOC);
        $objetos['tablas'][$nombre] = ['sql' => $definicion['Create Table'], 'clave' => $clave, 'tipos' => $tipos];
    }

    $rutinas = $pdo->query('SELECT ROUTINE_TYPE, ROUTINE_NAME FROM information_schema.ROUTINES
        WHERE ROUTINE_SCHEMA=DATABASE() ORDER BY ROUTINE_TYPE, BINARY ROUTINE_NAME')->fetchAll(PDO::FETCH_NUM);
    foreach ($rutinas as [$tipo, $nombre]) {
        $tipo = $tipo === 'FUNCTION' ? 'FUNCTION' : 'PROCEDURE';
        $definicion = $pdo->query("SHOW CREATE $tipo " . SgceWeb256DbIdentificador($nombre))->fetch(PDO::FETCH_ASSOC);
        if (empty($definicion['Create ' . ucfirst(strtolower($tipo))])) {
            throw new RuntimeException('El usuario de base de datos no puede respaldar la definición de una rutina.');
        }
        $objetos['rutinas'][$tipo . ' ' . $nombre] = $definicion;
    }

    foreach (['TRIGGER' => 'disparadores', 'EVENT' => 'eventos'] as $tipo => $seccion) {
        $columna = $tipo === 'TRIGGER' ? 'Trigger' : 'Name';
        $nombres = array_column($pdo->query('SHOW ' . $tipo . 'S')->fetchAll(PDO::FETCH_ASSOC), $columna);
        sort($nombres, SORT_STRING);
        foreach ($nombres as $nombre) {
            $definicion = $pdo->query("SHOW CREATE $tipo " . SgceWeb256DbIdentificador($nombre))->fetch(PDO::FETCH_ASSOC);
            if ($tipo === 'EVENT' && strtoupper((string)$pdo->query(
                'SELECT STATUS FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE() AND EVENT_NAME=' . $pdo->quote($nombre)
            )->fetchColumn()) === 'ENABLED') {
                throw new RuntimeException('Pausa los eventos programados activos de MariaDB antes de respaldar la base.');
            }
            $objetos[$seccion][$nombre] = $definicion;
        }
    }
    return $objetos;
}

function SgceWeb256DbLeerLote(PDO $pdo, string $tabla, array $esquema, ?array $cursor): array
{
    $identificador = SgceWeb256DbIdentificador($tabla);
    $columnas = array_map('SgceWeb256DbIdentificador', array_keys($esquema['tipos']));
    $claves = array_map('SgceWeb256DbIdentificador', $esquema['clave']);
    $orden = implode(', ', $claves);
    $filtro = '';
    $parametros = [];
    if ($cursor !== null) {
        $alternativas = [];
        $iguales = [];
        foreach ($claves as $i => $clave) {
            $alternativas[] = '(' . implode(' AND ', [...$iguales, "$clave > ?"]) . ')';
            for ($j = 0; $j <= $i; $j++) {
                $parametros[] = base64_decode($cursor[$j], true);
            }
            $iguales[] = "$clave = ?";
        }
        $filtro = ' WHERE ' . implode(' OR ', $alternativas);
    }
    $consulta = $pdo->prepare('SELECT ' . implode(', ', $columnas) . " FROM $identificador$filtro ORDER BY $orden LIMIT " . SGCE_WEB256_DB_LOTE);
    $atributo = class_exists(\Pdo\Mysql::class) ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
    $buffer = $pdo->getAttribute($atributo);
    $pdo->setAttribute($atributo, false);
    $filas = [];
    $bytes = 0;
    $cursorFinal = null;
    try {
        $consulta->execute($parametros);
        while (($fila = $consulta->fetch(PDO::FETCH_ASSOC)) !== false) {
            $filas[] = $fila;
            $bytes += array_sum(array_map(static fn($v): int => strlen((string)$v), $fila));
            if ($bytes >= 2 * 1024 * 1024) {
                break;
            }
        }
        if ($filas) {
            $ultima = $filas[array_key_last($filas)];
            $cursorFinal = array_map(static fn(string $clave): string => base64_encode((string)$ultima[$clave]), $esquema['clave']);
        }
    } finally {
        $consulta->closeCursor();
        $pdo->setAttribute($atributo, $buffer);
    }
    return [$filas, $cursorFinal];
}

function SgceWeb256DbSqlFilas(string $tabla, array $tipos, array $filas, bool $normalizar): string
{
    $prefijo = 'INSERT INTO ' . SgceWeb256DbIdentificador($tabla)
        . ' (' . implode(',', array_map('SgceWeb256DbIdentificador', array_keys($tipos))) . ") VALUES ";
    $sql = '';
    $registros = [];
    $bytes = 0;
    foreach ($filas as $fila) {
        if ($normalizar && $tabla === 'ConfiguracionSistema' && $fila['Clave'] === 'VersionSistema') {
            $fila['Valor'] = 'SGCE_VERSION_CONTROLADA';
        }
        $valores = [];
        foreach ($tipos as $nombre => $tipo) {
            $valor = $fila[$nombre];
            if ($valor === null) {
                $valores[] = 'NULL';
            } elseif (preg_match('/^(?:tinyint|smallint|mediumint|int|bigint|decimal|float|double|real|year)\b/i', $tipo)
                && preg_match('/\A-?\d+(?:\.\d+)?(?:[Ee][+-]?\d+)?\z/D', (string)$valor)) {
                $valores[] = (string)$valor;
            } elseif (preg_match('/^bit\b/i', $tipo) && preg_match('/\A\d+\z/D', (string)$valor)) {
                $valores[] = (string)$valor;
            } else {
                $valores[] = "X'" . bin2hex((string)$valor) . "'";
            }
        }
        $registro = '(' . implode(',', $valores) . ')';
        $registros[] = $registro;
        $bytes += strlen($registro) + 1;
        if (count($registros) === 100 || $bytes >= 256 * 1024) {
            $sql .= $prefijo . implode(",\n", $registros) . ";\n";
            $registros = [];
            $bytes = 0;
        }
    }
    if ($registros) {
        $sql .= $prefijo . implode(",\n", $registros) . ";\n";
    }
    return $sql;
}

function SgceWeb256DbGuardar(string $ruta, string $datos): void
{
    $temporal = $ruta . '.' . bin2hex(random_bytes(8)) . '.tmp';
    $archivo = fopen($temporal, 'xb');
    if (!$archivo) {
        throw new RuntimeException('No se pudo abrir un archivo privado del respaldo.');
    }
    try {
        if (!chmod($temporal, 0600) || fwrite($archivo, $datos) !== strlen($datos)
            || !fflush($archivo) || !fsync($archivo)) {
            throw new RuntimeException('No se pudo guardar el respaldo completo.');
        }
        fclose($archivo);
        $archivo = null;
        if (!rename($temporal, $ruta)) {
            throw new RuntimeException('No se pudo confirmar un archivo del respaldo.');
        }
    } finally {
        if (is_resource($archivo)) {
            fclose($archivo);
        }
        if (is_file($temporal)) {
            unlink($temporal);
        }
    }
}

function SgceWeb256DbJson(string $ruta, ?array $escritura = null): array
{
    if ($escritura !== null) {
        SgceWeb256DbGuardar($ruta, json_encode($escritura, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        return $escritura;
    }
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        throw new RuntimeException('Falta un manifiesto del respaldo de base de datos.');
    }
    return json_decode($contenido, true, 512, JSON_THROW_ON_ERROR);
}

function SgceWeb256DbPaths(string $dir, int $tabla, int $lote): array
{
    $prefijo = sprintf('%s/bd-%04d-%08d', $dir, $tabla, $lote);
    return [$prefijo . '.sql.gz', $prefijo . '.json'];
}

function SgceWeb256DbRespaldar(PDO $pdo, string $dir, ?array $avance): array
{
    SgceWeb256DbSesion($pdo);
    if ($avance === null) {
        $estructura = SgceWeb256DbEstructura($pdo);
        SgceWeb256DbJson($dir . '/bd-esquema.json', $estructura);
        $avance = ['tabla' => 0, 'lote' => 0, 'cursor' => null, 'filas' => 0, 'total' => count($estructura['tablas'])];
        return ['avance' => $avance, 'verificado' => false];
    }
    $tablas = SgceWeb256DbJson($dir . '/bd-esquema.json')['tablas'];
    $nombre = array_keys($tablas)[$avance['tabla']] ?? null;
    if ($nombre === null) {
        return ['avance' => $avance, 'verificado' => true];
    }
    [$ruta, $manifiesto] = SgceWeb256DbPaths($dir, $avance['tabla'], $avance['lote']);
    [$filas, $cursor] = SgceWeb256DbLeerLote($pdo, $nombre, $tablas[$nombre], $avance['cursor']);
    $huellas = ['filas' => count($filas), 'cursor' => $cursor];
    if ($filas) {
        $tipos = $tablas[$nombre]['tipos'];
        $sql = SgceWeb256DbSqlFilas($nombre, $tipos, $filas, false);
        $datos = gzencode($sql, 3);
        if ($datos === false) {
            throw new RuntimeException('No se pudo comprimir el lote SQL.');
        }
        $huellas['archivo'] = hash('sha256', $datos);
        $huellas['contenido'] = hash('sha256', SgceWeb256DbSqlFilas($nombre, $tipos, $filas, true));
        SgceWeb256DbGuardar($ruta, $datos);
        if (!hash_equals($huellas['archivo'], (string)hash_file('sha256', $ruta))) {
            throw new RuntimeException('La relectura del respaldo SQL no coincide.');
        }
        $avance['cursor'] = $cursor;
        $avance['lote']++;
        $avance['filas'] += count($filas);
    } else {
        $avance['tabla']++;
        $avance['lote'] = 0;
        $avance['cursor'] = null;
    }
    SgceWeb256DbJson($manifiesto, $huellas);
    return ['avance' => $avance, 'verificado' => false];
}

function SgceWeb256DbVerificar(PDO $pdo, string $version, bool $cola, string $dir): void
{
    if (SgceWeb256DbVersion($pdo) !== $version || SgceVerificarEsquemaAvisosAcademicos($pdo) !== $cola) {
        throw new RuntimeException('La base de datos no coincide con el estado esperado.');
    }
    SgceVerificarEsquemaOrigen($pdo);
    $original = SgceWeb256DbJson($dir . '/bd-esquema.json');
    $actual = SgceWeb256DbEstructura($pdo);
    if (!isset($original['tablas'][SGCE_WEB256_DB_COLA]) && $cola) {
        unset($actual['tablas'][SGCE_WEB256_DB_COLA]);
        if ($pdo->query('SELECT Id FROM AvisosAcademicosCorreo LIMIT 1')->fetchColumn() !== false) {
            throw new RuntimeException('La cola recién creada recibió avisos durante el mantenimiento.');
        }
    }
    if (isset($original['tablas'][SGCE_WEB256_DB_COLA]) && !$cola) {
        $indice = array_search(SGCE_WEB256_DB_COLA, array_keys($original['tablas']), true);
        [, $manifiesto] = SgceWeb256DbPaths($dir, $indice, 0);
        if (SgceWeb256DbJson($manifiesto)['filas'] !== 0) {
            throw new RuntimeException('El respaldo de la cola contiene avisos que se deben conservar.');
        }
        unset($original['tablas'][SGCE_WEB256_DB_COLA]);
    }
    if ($original !== $actual) {
        throw new RuntimeException('El esquema actual difiere de la estructura respaldada.');
    }
}

function SgceWeb256DbComprobar(PDO $pdo, string $dir, ?array $avance, string $version, bool $cola): array
{
    SgceWeb256DbSesion($pdo);
    $tablas = SgceWeb256DbJson($dir . '/bd-esquema.json')['tablas'];
    if ($avance === null) {
        SgceWeb256DbVerificar($pdo, $version, $cola, $dir);
        $avance = ['tabla' => 0, 'lote' => 0, 'cursor' => null, 'filas' => 0, 'total' => count($tablas)];
        return ['avance' => $avance, 'verificado' => false];
    }
    $nombre = array_keys($tablas)[$avance['tabla']] ?? null;
    if ($nombre === null) {
        SgceWeb256DbVerificar($pdo, $version, $cola, $dir);
        return ['avance' => $avance, 'verificado' => true];
    }
    if ($nombre === SGCE_WEB256_DB_COLA && !$cola) {
        $avance['tabla']++;
        return ['avance' => $avance, 'verificado' => false];
    }
    [$ruta, $manifiesto] = SgceWeb256DbPaths($dir, $avance['tabla'], $avance['lote']);
    $huellas = SgceWeb256DbJson($manifiesto);
    [$filas, $cursor] = SgceWeb256DbLeerLote($pdo, $nombre, $tablas[$nombre], $avance['cursor']);
    if ($huellas['filas'] !== count($filas) || $huellas['cursor'] !== $cursor) {
        throw new RuntimeException("Los límites del respaldo de $nombre cambiaron durante la comprobación.");
    }
    if ($filas) {
        $actual = hash('sha256', SgceWeb256DbSqlFilas($nombre, $tablas[$nombre]['tipos'], $filas, true));
        if (!hash_equals($huellas['archivo'], (string)hash_file('sha256', $ruta)) || !hash_equals($huellas['contenido'], $actual)) {
            throw new RuntimeException("Los datos de $nombre o su copia cambiaron durante la comprobación.");
        }
        $avance['cursor'] = $cursor;
        $avance['lote']++;
        $avance['filas'] += count($filas);
    } else {
        $avance['tabla']++;
        $avance['lote'] = 0;
        $avance['cursor'] = null;
    }
    return ['avance' => $avance, 'verificado' => false];
}

function SgceWeb256DbCambiarVersion(PDO $pdo, string $origen, string $destino): void
{
    if (SgceWeb256DbVersion($pdo) === $destino) {
        return;
    }
    $stmt = $pdo->prepare("UPDATE ConfiguracionSistema SET Valor=?, FechaActualizacion=FechaActualizacion
        WHERE Clave='VersionSistema' AND Valor=?");
    $stmt->execute([$destino, $origen]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('La versión registrada cambió fuera del actualizador.');
    }
}

function SgceWeb256DbAplicar(PDO $pdo, string $origen, string $operacion, string $sql): void
{
    if (!in_array(SgceWeb256DbVersion($pdo), [$origen, '1.0.256'], true)) {
        throw new RuntimeException('La base cambió a una versión incompatible.');
    }
    if (!SgceVerificarEsquemaAvisosAcademicos($pdo)) {
        $pdo->exec($sql);
    }
    if (!SgceVerificarEsquemaAvisosAcademicos($pdo)) {
        throw new RuntimeException('No se pudo verificar la estructura de la cola.');
    }
    SgceWeb256DbCambiarVersion($pdo, $origen, '1.0.256');
}

function SgceWeb256DbRevertir(PDO $pdo, string $origen, bool $colaOriginal, string $operacion, string $dir): void
{
    if (!in_array(SgceWeb256DbVersion($pdo), [$origen, '1.0.256'], true)) {
        throw new RuntimeException('La base cambió a una versión incompatible.');
    }
    if (!$colaOriginal && SgceVerificarEsquemaAvisosAcademicos($pdo)) {
        $pdo->exec('LOCK TABLES AvisosAcademicosCorreo WRITE');
        try {
            if ($pdo->query('SELECT Id FROM AvisosAcademicosCorreo LIMIT 1')->fetchColumn() !== false) {
                throw new RuntimeException('La cola contiene nuevos avisos. Se necesitan conciliar antes de retirar la tabla.');
            }
            $pdo->exec('DROP TABLE AvisosAcademicosCorreo');
        } finally {
            $pdo->exec('UNLOCK TABLES');
        }
    }
    SgceWeb256DbCambiarVersion($pdo, '1.0.256', $origen);
    SgceWeb256DbVerificar($pdo, $origen, $colaOriginal, $dir);
}
