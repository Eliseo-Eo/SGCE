<?php
declare(strict_types=1);

if (!defined('SGCE_APP') && !defined('SGCE_INSTALLER') && PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

/**
 * Comprueba la cola de correo académico si ya existe. Una ausencia se puede
 * remediar con DDL aditivo; una definición incompatible requiere intervención.
 */
function SgceVerificarEsquemaAvisosAcademicos(PDO $Pdo): bool
{
    $Motor = $Pdo->query("SELECT ENGINE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'AvisosAcademicosCorreo'")->fetchColumn();
    if ($Motor === false) {
        return false;
    }
    if ($Motor !== 'InnoDB') {
        throw new RuntimeException('AvisosAcademicosCorreo debe usar el motor InnoDB.');
    }

    $Consulta = $Pdo->query("SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, CHARACTER_MAXIMUM_LENGTH,
        CHARACTER_SET_NAME, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'AvisosAcademicosCorreo'");
    $Columnas = [];
    foreach ($Consulta->fetchAll(PDO::FETCH_ASSOC) as $Columna) {
        $Columnas[$Columna['COLUMN_NAME']] = array_change_key_case($Columna, CASE_LOWER);
    }
    $Esperadas = [
        'Id' => ['data_type' => 'bigint', 'is_nullable' => 'NO', 'extra' => 'auto_increment'],
        'Evento' => ['data_type' => 'varchar', 'is_nullable' => 'NO', 'character_set_name' => 'ascii'],
        'UsuarioId' => ['data_type' => 'int', 'is_nullable' => 'NO'],
        'Destino' => ['column_type' => "enum('coordinacion','administracion','docente')", 'is_nullable' => 'NO'],
        'Asunto' => ['data_type' => 'varchar', 'is_nullable' => 'NO'],
        'Html' => ['data_type' => 'mediumtext', 'is_nullable' => 'YES'],
        'Texto' => ['data_type' => 'mediumtext', 'is_nullable' => 'YES'],
        'ReintentarEn' => ['data_type' => 'datetime', 'is_nullable' => 'NO'],
        'EnviadoEn' => ['data_type' => 'datetime', 'is_nullable' => 'YES'],
        'CerradoEn' => ['data_type' => 'datetime', 'is_nullable' => 'YES'],
    ];
    foreach ($Esperadas as $Nombre => $Atributos) {
        foreach ($Atributos as $Atributo => $Esperado) {
            if (($Columnas[$Nombre][$Atributo] ?? null) !== $Esperado) {
                throw new RuntimeException("La columna AvisosAcademicosCorreo.{$Nombre} no tiene la definición esperada.");
            }
        }
    }
    if (!str_contains($Columnas['Id']['column_type'], 'unsigned')
        || !str_contains($Columnas['UsuarioId']['column_type'], 'unsigned')
        || (int)$Columnas['Evento']['character_maximum_length'] < 96
        || (int)$Columnas['Asunto']['character_maximum_length'] < 255
        || !preg_match('/\Acurrent_timestamp(?:\(\d?\))?\z/i', (string)$Columnas['ReintentarEn']['column_default'])) {
        throw new RuntimeException('AvisosAcademicosCorreo tiene tipos, longitudes o valores predeterminados incompatibles.');
    }

    $Indices = $Pdo->query("SELECT INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS Columnas
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'AvisosAcademicosCorreo' AND INDEX_TYPE = 'BTREE'
        GROUP BY INDEX_NAME, NON_UNIQUE
        HAVING SUM(SUB_PART IS NOT NULL OR COLUMN_NAME IS NULL) = 0")->fetchAll(PDO::FETCH_ASSOC);
    $PorNombre = [];
    foreach ($Indices as $Indice) {
        $PorNombre[$Indice['INDEX_NAME']] = [(int)$Indice['NON_UNIQUE'], $Indice['Columnas']];
    }
    if (($PorNombre['PRIMARY'] ?? null) !== [0, 'Id']
        || !in_array([0, 'Evento,UsuarioId'], $PorNombre, true)
        || ($PorNombre['idx_aviso_academico_pendiente'][1] ?? null) !== 'CerradoEn,ReintentarEn,Id') {
        throw new RuntimeException('Faltan índices requeridos por AvisosAcademicosCorreo.');
    }
    $Pdo->query("EXPLAIN SELECT Id FROM AvisosAcademicosCorreo FORCE INDEX (idx_aviso_academico_pendiente)
        WHERE CerradoEn IS NULL AND ReintentarEn <= CURRENT_TIMESTAMP LIMIT 1")->closeCursor();

    return true;
}
