<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }

require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/includes/SGCE_Progreso.php';
$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }
SgceExigirPermiso($UserSession, 'respaldos', 'Solo el administrador puede descargar respaldos de la base de datos.');

RegistrarBitacora($Pdo, $UserSession, 'GENERAR_RESPALDO_DATOS', 'BASE_DE_DATOS', null, 'RESPALDO SOLO DATOS DESCARGADO');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

function QTablaDatos($Tabla) {
    return '`' . str_replace('`', '``', $Tabla) . '`';
}

function ColumnasInsertablesDatos($Pdo, $Tabla) {
    $Stmt = $Pdo->query('SHOW COLUMNS FROM ' . QTablaDatos($Tabla));
    $Columnas = [];
    while ($Col = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        $Extra = strtolower((string)($Col['Extra'] ?? ''));
        if (strpos($Extra, 'generated') !== false) {
            continue;
        }
        $Columnas[] = $Col['Field'];
    }
    return $Columnas;
}

function ValorSqlDatos($Pdo, $Tabla, $Columna, $Valor) {
    if ($Tabla === 'Usuarios' && in_array($Columna, ['SessionToken','SessionTokenExpira'], true)) {
        return 'NULL';
    }
    if ($Valor === null) {
        return 'NULL';
    }
    return $Pdo->quote((string)$Valor);
}

function LlavePrimariaDatos($Pdo, $Tabla) {
    $Stmt = $Pdo->query('SHOW KEYS FROM ' . QTablaDatos($Tabla) . " WHERE Key_name = 'PRIMARY'");
    $Pk = [];
    while ($Row = $Stmt->fetch(PDO::FETCH_ASSOC)) {
        $Pk[] = $Row['Column_name'];
    }
    return $Pk;
}

$TablasExistentes = $Pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$Tablas = array_intersect(SgceTablasRespaldoSoloDatos(), $TablasExistentes);
$TablasExternas = array_diff($TablasExistentes, $Tablas, ['UsuariosTokensSeguridad']);

$NombreArchivo = 'Datos_SGCE_' . date('Ymd_His') . '.sql';
$RutaTemporal = tempnam(sys_get_temp_dir(), 'sgce_sql_');
if ($RutaTemporal === false) { http_response_code(500); exit('No se pudo preparar el respaldo temporal.'); }
$HandleSql = fopen($RutaTemporal, 'wb');
if (!$HandleSql) { @unlink($RutaTemporal); http_response_code(500); exit('No se pudo escribir el respaldo temporal.'); }
function EscribirSqlExport($Texto) { global $HandleSql; SgceEscribirRespaldo($HandleSql, (string)$Texto); }

$LecturaPropia = false;
$AtributoBuffer = class_exists(\Pdo\Mysql::class)
    ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
try {
    $LecturaPropia = SgceIniciarLecturaRespaldo($Pdo);
    $PresupuestoLote = SgcePresupuestoLoteRespaldo($Pdo);
    EscribirSqlExport("-- ============================================================\n");
    EscribirSqlExport("-- RESPALDO SGCE SOLO DATOS\n");
    EscribirSqlExport("-- GENERADO: " . date('Y-m-d H:i:s') . "\n");
    EscribirSqlExport("-- RestaurarBD.php permite fusionar o reemplazar datos con este archivo.\n");
    if ($TablasExternas) {
        EscribirSqlExport("-- Las tablas ajenas a SGCE se incluyen únicamente en el respaldo completo.\n");
    }
    EscribirSqlExport("-- NOTA: NO SE RESPALDAN TOKENS DE SESIÓN NI ENLACES DE SEGURIDAD ACTIVOS.\n");
    EscribirSqlExport("-- ============================================================\n\n");
    EscribirSqlExport("-- NOTA: LAS CONTRASEÑAS SE RESPALDAN COMO HASH SEGURO, NO EN TEXTO PLANO.\n");
    EscribirSqlExport("SET FOREIGN_KEY_CHECKS=0;\n");
    EscribirSqlExport("SET NAMES utf8mb4;\n\n");

    $TotalTablas = count($Tablas);
    $NumeroTabla = 0;
    SgcePublicarProgreso('Preparando tablas del respaldo…');
    foreach ($Tablas as $Tabla) {
        $NumeroTabla++;
        $Etapa = "Generando SQL · tabla {$NumeroTabla} de {$TotalTablas}";
        SgcePublicarProgreso($Etapa, $NumeroTabla - 1, $TotalTablas);
        $Columnas = ColumnasInsertablesDatos($Pdo, $Tabla);
        if (!$Columnas) { continue; }

        $Pk = LlavePrimariaDatos($Pdo, $Tabla);
        $ColumnasSql = array_map(function($Col){ return '`' . str_replace('`', '``', $Col) . '`'; }, $Columnas);
        $ColumnasSelect = implode(',', $ColumnasSql);

        EscribirSqlExport("-- ------------------------------------------------------------\n");
        EscribirSqlExport("-- DATOS: `" . str_replace('`','``',$Tabla) . "`\n");
        EscribirSqlExport("-- ------------------------------------------------------------\n");

        // Se informa el avance por tablas para evitar una segunda lectura de las tablas grandes.
        $TablaSql = QTablaDatos($Tabla);
        $Actualizaciones = [];
        foreach ($Columnas as $I => $Columna) {
            if (in_array($Columna, $Pk, true)) { continue; }
            $ColSql = $ColumnasSql[$I];
            $Actualizaciones[] = $Tabla === 'Usuarios' && in_array($Columna, ['SessionToken','SessionTokenExpira'], true)
                ? $ColSql . '=NULL'
                : $ColSql . '=VALUES(' . $ColSql . ')';
        }
        $Prefijo = 'INSERT INTO ' . QTablaDatos($Tabla) . ' (' . $ColumnasSelect . ') VALUES ';
        $Sufijo = ($Actualizaciones ? ' ON DUPLICATE KEY UPDATE ' . implode(',', $Actualizaciones) : '') . ";\n";
        // Los lotes evitan repetir cabeceras SQL y reducen las consultas al restaurar.
        $BaseBytes = strlen($Prefijo) + strlen($Sufijo);
        $Bytes = $BaseBytes;
        $Lote = [];
        $BufferOriginal = $Pdo->getAttribute($AtributoBuffer);
        $Pdo->setAttribute($AtributoBuffer, false);
        $StmtDatos = null;
        try {
            $StmtDatos = $Pdo->query('SELECT ' . $ColumnasSelect . ' FROM ' . $TablaSql);
            while ($Fila = $StmtDatos->fetch(PDO::FETCH_ASSOC)) {
                $Valores = [];
                foreach ($Columnas as $Columna) {
                    $Valores[] = ValorSqlDatos($Pdo, $Tabla, $Columna, $Fila[$Columna] ?? null);
                }
                $Tupla = '(' . implode(',', $Valores) . ')';
                $Largo = strlen($Tupla);
                if ($Lote && (count($Lote) >= 200 || $Bytes + 1 + $Largo > $PresupuestoLote)) {
                    EscribirSqlExport($Prefijo . implode(',', $Lote) . $Sufijo);
                    $Lote = [];
                    $Bytes = $BaseBytes;
                }
                $Bytes += $Largo + ($Lote ? 1 : 0);
                $Lote[] = $Tupla;
            }
            if ($Lote) {
                EscribirSqlExport($Prefijo . implode(',', $Lote) . $Sufijo);
            }
        } finally {
            if ($StmtDatos instanceof PDOStatement) { $StmtDatos->closeCursor(); }
            $Pdo->setAttribute($AtributoBuffer, $BufferOriginal);
        }
        SgcePublicarProgreso($Etapa, $NumeroTabla, $TotalTablas);
        EscribirSqlExport("\n");
    }

    EscribirSqlExport("SET FOREIGN_KEY_CHECKS=1;\n");
    if (!fflush($HandleSql)) { throw new RuntimeException('No se pudo completar el SQL temporal.'); }
    fclose($HandleSql);
    $HandleSql = null;
    if ($LecturaPropia) { $Pdo->commit(); }
    SgcePublicarProgreso('Firmando el archivo SQL…');
    SgceEnviarArchivoSqlFirmado($RutaTemporal, $NombreArchivo, 'SgcePublicarProgreso');
} finally {
    if (is_resource($HandleSql)) { fclose($HandleSql); }
    if ($LecturaPropia && $Pdo->inTransaction()) { $Pdo->rollBack(); }
    @unlink($RutaTemporal);
}
exit;
