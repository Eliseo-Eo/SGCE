<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit; }

require_once __DIR__ . '/SGCE_Xlsx.php';
require_once __DIR__ . '/importacion/SGCE_ImportacionXlsx.php';

function SgceCapturaBloquearAsignacion(PDO $Pdo, array $Clase, ?string $FechaAsistencia = null): void {
    $Ciclo = $Pdo->prepare('SELECT FechaInicio, FechaFin FROM CiclosEscolares WHERE Id = ? AND Activo = 1 LOCK IN SHARE MODE');
    $Ciclo->execute([(int)$Clase['CicloId']]);
    $Vigencia = $Ciclo->fetch(PDO::FETCH_ASSOC);
    if (!$Vigencia) { throw new RuntimeException('El ciclo de captura dejó de estar activo.'); }
    if ($FechaAsistencia !== null && !empty($Vigencia['FechaInicio']) && !empty($Vigencia['FechaFin'])
        && ($FechaAsistencia < $Vigencia['FechaInicio'] || $FechaAsistencia > $Vigencia['FechaFin'])) {
        throw new RuntimeException('La fecha de asistencia ya no pertenece al ciclo activo.');
    }
    $Bloqueo = $Pdo->prepare('SELECT Id FROM Asignaciones WHERE Id = ? AND CicloId = ? AND GrupoId = ? AND MaestroId = ? AND Activo = 1 FOR UPDATE');
    $Bloqueo->execute([(int)$Clase['Id'], (int)$Clase['CicloId'], (int)$Clase['GrupoId'], (int)$Clase['MaestroId']]);
    if (!$Bloqueo->fetchColumn()) { throw new RuntimeException('La asignación cambió o dejó de estar disponible.'); }
}

function SgceCapturaHuellaWeb(array $Contexto, array $Padron, array $Conducta = []): string {
    ksort($Conducta, SORT_NUMERIC);
    return hash('sha256', serialize([$Contexto, $Padron, $Conducta]));
}

function SgceCapturaExigirHuellaWeb($Recibida, array $Contexto, array $Padron, array $Conducta = []): void {
    if (!is_string($Recibida) || !hash_equals(SgceCapturaHuellaWeb($Contexto, $Padron, $Conducta), $Recibida)) {
        throw new RuntimeException('El grupo o la captura cambió desde que abriste esta página. Revisa los datos antes de volver a guardar.');
    }
}

function SgceCapturaIdEnvioWeb(): ?string {
    $Id = $_SERVER['HTTP_X_SGCE_CAPTURA'] ?? '';
    return is_string($Id) && preg_match('/^[0-9a-f]{32}$/D', $Id) === 1 ? $Id : null;
}

function SgceCapturaRespuestaWeb(array $Respuesta, int $Codigo = 200): void {
    http_response_code($Codigo);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, no-store');
    echo json_encode($Respuesta, JSON_THROW_ON_ERROR);
    exit;
}

function SgceCapturaConfirmadaWeb(array $Contexto, string $Destino): void {
    $Clave = hash('sha256', serialize($Contexto));
    $_SESSION['SgceCapturaExito'] = $Clave;
    $Id = SgceCapturaIdEnvioWeb();
    if ($Id !== null) {
        // Recibos de commits de esta sesión. No contienen notas ni asistencias individuales.
        $_SESSION['SgceRecibosCaptura'][$Id] = [$Clave, $Destino];
        $_SESSION['SgceRecibosCaptura'] = array_slice($_SESSION['SgceRecibosCaptura'], -32, null, true);
        SgceCapturaRespuestaWeb(['estado' => 'guardado', 'destino' => $Destino]);
    }
    header('Location: ' . $Destino);
    exit;
}

function SgceCapturaVerificarWeb(array $Contexto, string $Huella): bool {
    $Clave = hash('sha256', serialize($Contexto));
    $Id = SgceCapturaIdEnvioWeb();
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $Id !== null) {
        $Recibo = $_SESSION['SgceRecibosCaptura'][$Id] ?? null;
        if ($Recibo && hash_equals($Clave, $Recibo[0])) {
            $_SESSION['SgceCapturaExito'] = $Clave;
            SgceCapturaRespuestaWeb(['estado' => 'guardado', 'destino' => $Recibo[1]]);
        }
        SgceCapturaRespuestaWeb(['estado' => 'sin_recibo', 'huella' => $Huella, 'csrf' => ObtenerCsrfToken()]);
    }
    $Exito = isset($_GET['Success']) && ($_SESSION['SgceCapturaExito'] ?? null) === $Clave;
    if ($Exito) { unset($_SESSION['SgceCapturaExito']); }
    return $Exito;
}

function SgceCapturaExcelFirma(array $Contexto, array $Padron): string {
    $Clave = defined('SGCE_BACKUP_SIGNING_KEY') ? SGCE_BACKUP_SIGNING_KEY : '';
    if ($Clave === '' && function_exists('SgceLeerBackupSigningKeyPersistida')) {
        $Clave = SgceLeerBackupSigningKeyPersistida();
    }
    if ($Clave === '') { throw new RuntimeException('Falta configurar la clave de firma de SGCE.'); }
    return hash_hmac('sha256', json_encode(['captura-excel-v1', $Contexto, $Padron], JSON_THROW_ON_ERROR), $Clave);
}

function SgceCapturaExcelPadron(array $Alumnos, array $Estados, bool $Califica): array {
    return array_map(static function (array $Alumno) use ($Estados, $Califica): array {
        $Id = (int)($Califica ? $Alumno['AlumnoId'] : $Alumno['Id']);
        return [(string)$Id, (string)($Alumno['Matricula'] ?? ''), (string)$Alumno['NombreCompleto'],
            (string)($Califica ? ($Alumno['Calificacion'] ?? '') : ($Estados[$Id] ?? ''))];
    }, $Alumnos);
}

function SgceCapturaExcelCambios(array $Filas, array $Padron, array $Cabecera, string $Subtitulo, callable $Normalizar): array {
    if (($Filas[1] ?? []) !== [$Subtitulo]) {
        throw new RuntimeException('La plantilla no corresponde a esta captura o la lista y los valores cambiaron. Descarga una nueva para este grupo, materia y periodo o fecha.');
    }
    if (($Filas[3] ?? []) !== $Cabecera || count($Filas) !== count($Padron) + 4) {
        throw new RuntimeException('El encabezado o la cantidad de alumnos no coincide con la plantilla.');
    }
    $Cambios = [];
    foreach ($Padron as $I => [$Id, $Matricula, $Nombre, $Anterior]) {
        $Fila = $Filas[$I + 4];
        $Numero = $I + 6;
        if (count($Fila) > 4 || array_slice($Fila, 0, 3) !== [$Id, $Matricula, $Nombre]) {
            throw new RuntimeException('La fila ' . $Numero . ' no coincide con el orden, matrícula o nombre de la lista original.');
        }
        $Entrada = $Fila[3] ?? '';
        if ($Entrada === '') { continue; }
        $Nuevo = $Normalizar($Entrada);
        if ($Nuevo === null) {
            throw new RuntimeException('El valor de la fila ' . $Numero . ' no es válido.');
        }
        $Coincide = is_float($Nuevo) ? ($Anterior !== '' && (float)$Anterior === $Nuevo) : $Anterior === $Nuevo;
        if (!$Coincide) { $Cambios[(int)$Id] = $Nuevo; }
    }
    return $Cambios;
}

function SgceCapturaExcelProcesar(PDO $Pdo, array $Usuario, array $Clase, int|string $PeriodoFecha,
    string $ContextoVisible, string $Url, bool $Permitida, callable $LeerPadron, callable $Guardar): array {
    $Califica = is_int($PeriodoFecha);
    $Campo = $Califica ? 'Calificación' : 'Asistencia';
    $Contexto = [(int)$Usuario['Id'], (int)$Clase['Id'], (int)$Clase['CicloId'],
        (int)$Clase['GrupoId'], (int)$Clase['MaestroId'], $PeriodoFecha];
    $Cabecera = ['ID SGCE', 'Matrícula', 'Alumno', $Campo];
    $Accion = $_POST['CapturaExcel'] ?? ($_GET['CapturaExcel'] ?? '');
    $Resultado = ['mensaje' => '', 'error' => false, 'vista' => [], 'token' => ''];
    if ($Accion === '') { return $Resultado; }

    try {
        if (!$Permitida) { throw new RuntimeException('La captura se encuentra cerrada.'); }
        if ($Accion !== 'descargar') {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') { throw new RuntimeException('Acción de captura inválida.'); }
            RequerirCsrfPost();
        }
        if ($Accion === 'confirmar') {
            $Previo = $_SESSION['SgceCapturaExcelPrevia'] ?? null;
            $Token = $_POST['TokenExcel'] ?? '';
            if (!$Previo || !is_string($Token) || !hash_equals($Previo['token'], $Token)
                || $Previo['vence'] < time() || $Previo['contexto'] !== $Contexto) {
                throw new RuntimeException('La vista previa ya no es válida. Importa de nuevo el Excel en la captura correcta.');
            }

            $Pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
            $Pdo->beginTransaction();
            if ($Califica) { SgceCalificacionesExigirCaptura($Pdo, $PeriodoFecha, (int)$Clase['CicloId'], true); }
            SgceCapturaBloquearAsignacion($Pdo, $Clase, $Califica ? null : $PeriodoFecha);
            if (!hash_equals($Previo['firma'], SgceCapturaExcelFirma($Contexto, $LeerPadron()))) {
                throw new RuntimeException('La asignación, el padrón o la captura cambió. Descarga una plantilla nueva.');
            }
            $Guardar($Previo['cambios']);
            $Pdo->commit();
            unset($_SESSION['SgceCapturaExcelPrevia']);
            RegistrarBitacora($Pdo, $Usuario, $Califica ? 'IMPORTAR_CALIFICACIONES' : 'IMPORTAR_ASISTENCIA',
                $Califica ? 'Calificaciones' : 'Asistencias', (int)$Clase['Id'],
                'CAPTURA DESDE EXCEL · ' . $PeriodoFecha . ' · ' . count($Previo['cambios']) . ' CAMBIOS');
            $_SESSION['SgceCapturaExcelMensaje'] = [$Contexto, count($Previo['cambios'])];
            header('Location: ' . $Url, true, 303);
            exit;
        }

        $Padron = $LeerPadron();
        if (!$Padron) { throw new RuntimeException('El grupo no tiene alumnos inscritos.'); }
        $Firma = SgceCapturaExcelFirma($Contexto, $Padron);
        $Subtitulo = $ContextoVisible . ' | Firma SGCE: ' . $Firma;
        if ($Accion === 'descargar') {
            $Columnas = [];
            foreach ($Cabecera as $I => $Etiqueta) {
                $Columnas[] = ['key' => $I, 'label' => $Etiqueta, 'excel_width' => [12, 20, 85, 18][$I]];
            }
            SgceXlsxRespuestaTabla($Campo . ' · Plantilla de captura', $Subtitulo, $Columnas, $Padron,
                ($Califica ? 'Calificaciones' : 'Asistencia') . '_' . $Clase['Id'] . '_' . $PeriodoFecha, 'Captura');
        }
        if ($Accion !== 'vista-previa') { throw new RuntimeException('Acción de captura inválida.'); }

        unset($_SESSION['SgceCapturaExcelPrevia']);
        $Archivo = $_FILES['ArchivoCapturaExcel'] ?? [];
        if (($Archivo['error'] ?? null) !== UPLOAD_ERR_OK || ($Archivo['size'] ?? 0) > 2 * 1024 * 1024
            || !is_uploaded_file($Archivo['tmp_name'] ?? '') || !preg_match('/\.xlsx$/i', $Archivo['name'] ?? '')) {
            throw new RuntimeException('Selecciona la plantilla .xlsx de SGCE, de hasta 2 MiB.');
        }
        $Filas = LeerFilasXlsx($Archivo['tmp_name'], ['Captura'], RechazarFormulas: true);
        $Normalizar = $Califica
            ? static fn(string $Valor): ?float => SgceCalificacionNormalizar($Pdo, $Valor)
            : static function (string $Valor): ?string {
                $Estados = ['A'=>'A', 'F'=>'F', 'R'=>'R', 'J'=>'J', 'ASISTENCIA'=>'A', 'PRESENTE'=>'A',
                    'FALTA'=>'F', 'RETARDO'=>'R', 'JUSTIFICADA'=>'J'];
                return $Estados[mb_strtoupper($Valor, 'UTF-8')] ?? null;
            };
        $Cambios = SgceCapturaExcelCambios($Filas, $Padron, $Cabecera, $Subtitulo, $Normalizar);
        if (!$Cambios) { return array_replace($Resultado, ['mensaje' => 'No hay cambios para guardar.']); }

        $Token = bin2hex(random_bytes(24));
        $_SESSION['SgceCapturaExcelPrevia'] = [
            'token' => $Token, 'firma' => $Firma, 'contexto' => $Contexto,
            'cambios' => $Cambios, 'vence' => time() + 900,
        ];
        $Vista = [];
        foreach ($Padron as [$Id, $Matricula, $Nombre, $Anterior]) {
            if (isset($Cambios[(int)$Id])) { $Vista[] = [$Nombre, $Anterior, $Cambios[(int)$Id]]; }
        }
        return array_replace($Resultado, ['vista' => $Vista, 'token' => $Token]);
    } catch (RuntimeException $Error) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        return array_replace($Resultado, ['error' => true,
            'mensaje' => $Error instanceof PDOException ? 'No se pudo procesar el Excel.' : $Error->getMessage()]);
    } catch (Throwable $Error) {
        if ($Pdo->inTransaction()) { $Pdo->rollBack(); }
        if (function_exists('SgceRegistrarErrorTecnico')) { SgceRegistrarErrorTecnico('CAPTURA_EXCEL', $Error); }
        return array_replace($Resultado, ['error' => true, 'mensaje' => 'No se pudo procesar el Excel.']);
    }
}
