<?php
declare(strict_types=1);

if (!defined('SGCE_APP') && !defined('SGCE_INSTALLER') && PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

/**
 * Construye el DSN que comparten la aplicación, el diagnóstico y la migración.
 * El socket Unix, cuando se indica, toma prioridad sobre host y puerto.
 */
function SgceMysqlDsn(array $Config, bool $RequiereBase = true): string
{
    $Base = $Config['database'] ?? '';
    $Charset = $Config['charset'] ?? 'utf8mb4';
    $Socket = $Config['unix_socket'] ?? '';
    $ComponenteValido = static fn($Valor): bool => is_string($Valor)
        && !preg_match('/[;\x00-\x1F\x7F]/', $Valor);
    if (!$ComponenteValido($Base) || ($RequiereBase && trim($Base) === '')
        || !is_string($Charset) || preg_match('/\A[A-Za-z0-9_]+\z/', $Charset) !== 1
        || !$ComponenteValido($Socket)) {
        throw new RuntimeException('La configuración de la base es incompleta o inválida.');
    }

    if ($Socket !== '') {
        $Servidor = 'unix_socket=' . $Socket;
    } else {
        $Host = $Config['host'] ?? 'localhost';
        $Puerto = filter_var($Config['port'] ?? 3306, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 65535],
        ]);
        if (!$ComponenteValido($Host) || trim($Host) === '' || $Puerto === false) {
            throw new RuntimeException('El host o puerto MySQL es inválido.');
        }
        $Servidor = 'host=' . trim($Host) . ';port=' . $Puerto;
    }

    return 'mysql:' . $Servidor . ($Base !== '' ? ';dbname=' . $Base : '') . ';charset=' . $Charset;
}
