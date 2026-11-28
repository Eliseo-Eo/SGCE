<?php
if (!defined('SGCE_APP') && php_sapi_name() !== 'cli') { http_response_code(403); exit('Acceso directo no permitido.'); }

/**
 * Correo de SGCE.
 *
 * SGCE NO almacena credenciales SMTP. En servidores HestiaCP/Exim, mail()
 * entrega el mensaje al MTA local y Exim aplica el relay configurado por el
 * administrador del servidor (por ejemplo, IONOS).
 *
 * Las partes MIME se codifican en Base64 y se pliegan a 76 caracteres para
 * evitar líneas excesivamente largas y transportar con seguridad los enlaces.
 */

function SgceCorreoLimpiarCabecera(string $Valor): string {
    return trim(str_replace(["\r", "\n", "\0"], '', $Valor));
}

function SgceCorreoRemitente(PDO $Pdo): string {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    foreach (['CorreoSistema', 'CorreoEscuela'] as $Clave) {
        $Correo = trim((string)($Cfg[$Clave] ?? ''));
        if (filter_var($Correo, FILTER_VALIDATE_EMAIL)) { return strtolower($Correo); }
    }
    return '';
}

function SgceCorreoNombreRemitente(PDO $Pdo): string {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Nombre = trim((string)($Cfg['NombreEscuela'] ?? 'SGCE'));
    if ($Nombre === '') { $Nombre = 'SGCE'; }
    return SgceCorreoLimpiarCabecera($Nombre . ' - SGCE');
}

function SgceCorreoDisponible(PDO $Pdo, string &$Motivo = ''): bool {
    if (!function_exists('mail')) {
        $Motivo = 'La función PHP mail() no está disponible en este servidor.';
        return false;
    }
    if (SgceCorreoRemitente($Pdo) === '') {
        $Motivo = 'No hay un correo técnico válido configurado como remitente del SGCE.';
        return false;
    }
    $Motivo = '';
    return true;
}

function SgceCorreoCodificarCabecera(string $Texto): string {
    $Texto = SgceCorreoLimpiarCabecera($Texto);
    if (function_exists('mb_encode_mimeheader')) {
        return mb_encode_mimeheader($Texto, 'UTF-8', 'B', "\r\n");
    }
    // Fallback RFC 2047 para servidores sin mbstring. Se trocea el texto
    // original en límites UTF-8 seguros antes de codificar cada encoded-word.
    if (preg_match('/[^\x20-\x7E]/', $Texto) || strlen($Texto) > 70) {
        $Caracteres = preg_split('//u', $Texto, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($Caracteres)) { $Caracteres = str_split($Texto); }
        $Partes = [];
        $Actual = '';
        foreach ($Caracteres as $Caracter) {
            if ($Actual !== '' && strlen($Actual . $Caracter) > 30) {
                $Partes[] = $Actual;
                $Actual = '';
            }
            $Actual .= $Caracter;
        }
        if ($Actual !== '') { $Partes[] = $Actual; }
        return implode("\r\n ", array_map(static fn($P) => '=?UTF-8?B?' . base64_encode($P) . '?=', $Partes));
    }
    return $Texto;
}

function SgceCorreoTextoPlanoDesdeHtml(string $Html): string {
    $Texto = preg_replace('/<br\s*\/?>/i', "\n", $Html);
    $Texto = preg_replace('/<\/p>/i', "\n\n", (string)$Texto);
    $Texto = html_entity_decode(strip_tags((string)$Texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $Texto = preg_replace("/\n{3,}/", "\n\n", (string)$Texto);
    return trim((string)$Texto);
}

function SgceCorreoPlantilla(PDO $Pdo, string $Titulo, string $ContenidoHtml): string {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Escuela = HGlobal((string)($Cfg['NombreEscuela'] ?? 'SGCE'));
    $TituloSeguro = HGlobal($Titulo);
    $Anio = date('Y');
    return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>' .
        '<body style="margin:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#202633">' .
        '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f6f9;padding:28px 12px"><tr><td align="center">' .
        '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #e7e9ee">' .
        '<tr><td style="background:#97051e;color:#fff;padding:24px 30px"><div style="font-size:13px;opacity:.9;font-weight:700;letter-spacing:.08em">SGCE · SEGURIDAD DE CUENTA</div><div style="font-size:24px;font-weight:800;margin-top:6px">' . $TituloSeguro . '</div></td></tr>' .
        '<tr><td style="padding:30px;font-size:15px;line-height:1.65">' . $ContenidoHtml . '</td></tr>' .
        '<tr><td style="padding:18px 30px;background:#fafafa;border-top:1px solid #eceef2;color:#697386;font-size:12px">' . $Escuela . ' · SGCE · ' . $Anio . '<br>Si no solicitaste este mensaje, puedes ignorarlo.</td></tr>' .
        '</table></td></tr></table></body></html>';
}

function SgceCorreoBoton(string $Url, string $Texto): string {
    $UrlSeguro = HGlobal($Url);
    $TextoSeguro = HGlobal($Texto);
    return '<p style="margin:26px 0"><a href="' . $UrlSeguro . '" style="display:inline-block;background:#97051e;color:#fff;text-decoration:none;padding:13px 22px;border-radius:10px;font-weight:800">' . $TextoSeguro . '</a></p>' .
        '<p style="font-size:12px;color:#697386;word-break:break-all">Si el botón no abre, copia este enlace:<br>' . $UrlSeguro . '</p>';
}

/**
 * Codifica una parte MIME en Base64 respetando RFC 2045 (máximo 76 caracteres
 * por línea). No se usa wordwrap() sobre HTML porque podría romper URLs o tags.
 */
function SgceCorreoCodificarParteBase64(string $Contenido): string {
    $Codificado = base64_encode($Contenido);
    if ($Codificado === '') { return "\r\n"; }
    return rtrim(chunk_split($Codificado, 76, "\r\n"), "\r\n") . "\r\n";
}

function SgceCorreoConstruirCuerpoMime(string $Boundary, string $TextoPlano, string $Html): string {
    $Boundary = preg_replace('/[^A-Za-z0-9_.-]/', '', $Boundary);
    if ($Boundary === '') { throw new InvalidArgumentException('Boundary MIME inválido.'); }
    return "--{$Boundary}\r\n" .
        "Content-Type: text/plain; charset=UTF-8\r\n" .
        "Content-Transfer-Encoding: base64\r\n\r\n" .
        SgceCorreoCodificarParteBase64($TextoPlano) . "\r\n" .
        "--{$Boundary}\r\n" .
        "Content-Type: text/html; charset=UTF-8\r\n" .
        "Content-Transfer-Encoding: base64\r\n\r\n" .
        SgceCorreoCodificarParteBase64($Html) . "\r\n" .
        "--{$Boundary}--\r\n";
}

/** Devuelve la línea más larga de un mensaje; útil para autopruebas. */
function SgceCorreoLongitudMaximaLinea(string $Mensaje): int {
    $Max = 0;
    foreach (preg_split('/\r\n|\r|\n/', $Mensaje) as $Linea) {
        $Max = max($Max, strlen((string)$Linea));
    }
    return $Max;
}

function SgceCorreoEnviar(PDO $Pdo, string $Para, string $Asunto, string $Html, ?string $TextoPlano = null): bool {
    $Para = trim($Para);
    if (!filter_var($Para, FILTER_VALIDATE_EMAIL)) { throw new InvalidArgumentException('El destinatario de correo no es válido.'); }

    $Motivo = '';
    if (!SgceCorreoDisponible($Pdo, $Motivo)) { throw new RuntimeException($Motivo); }

    $Remitente = SgceCorreoRemitente($Pdo);
    $Nombre = SgceCorreoNombreRemitente($Pdo);
    $Asunto = SgceCorreoLimpiarCabecera($Asunto);
    $TextoPlano = $TextoPlano ?? SgceCorreoTextoPlanoDesdeHtml($Html);

    $Boundary = 'sgce_' . bin2hex(random_bytes(12));
    $DominioMensaje = substr(strrchr($Remitente, '@') ?: '@localhost', 1) ?: 'localhost';
    $MessageId = '<sgce.' . bin2hex(random_bytes(12)) . '@' . preg_replace('/[^A-Za-z0-9.-]/', '', $DominioMensaje) . '>';
    $Headers = [
        'MIME-Version: 1.0',
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: ' . $MessageId,
        'From: ' . SgceCorreoCodificarCabecera($Nombre) . ' <' . $Remitente . '>',
        'Reply-To: ' . $Remitente,
        'Content-Type: multipart/alternative; boundary="' . $Boundary . '"',
        'X-Mailer: SGCE/' . (defined('SGCE_VERSION') ? SGCE_VERSION : '1.0'),
    ];

    $Cuerpo = SgceCorreoConstruirCuerpoMime($Boundary, $TextoPlano, $Html);
    if (SgceCorreoLongitudMaximaLinea($Cuerpo) > 998) {
        throw new RuntimeException('SGCE detectó una línea MIME demasiado larga antes de entregar el correo.');
    }

    $AsuntoCodificado = SgceCorreoCodificarCabecera($Asunto);
    $Cabeceras = implode("\r\n", $Headers);

    // -f fija el envelope sender. En Hestia/Exim queda alineado con la cuenta
    // utilizada por el relay SMTP (IONOS). Si un hosting no permite -f, se
    // reintenta sin ese parámetro para conservar compatibilidad.
    $Ok = @mail($Para, $AsuntoCodificado, $Cuerpo, $Cabeceras, '-f' . $Remitente);
    if (!$Ok) { $Ok = @mail($Para, $AsuntoCodificado, $Cuerpo, $Cabeceras); }
    if (!$Ok) {
        throw new RuntimeException('El servidor de correo local no aceptó el mensaje. Revisa Exim/HestiaCP y el relay configurado.');
    }
    return true;
}

function SgceUrlBaseAbsoluta(PDO $Pdo): string {
    $Cfg = SgceObtenerConfiguracion($Pdo);
    $Candidatas = [
        (string)($Cfg['UrlBaseSistema'] ?? ''),
        defined('SGCE_BASE_URL') ? (string)SGCE_BASE_URL : '',
    ];
    foreach ($Candidatas as $Base) {
        $Base = SgceNormalizarUrlBaseSistema($Base);
        if ($Base !== '' && preg_match('#^https?://#i', $Base)) { return rtrim($Base, '/') . '/'; }
    }

    $Https = EsHttps();
    $Host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($Host === '') { throw new RuntimeException('No fue posible construir la URL pública de SGCE. Configura UrlBaseSistema.'); }
    $Script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    $Dir = dirname($Script);
    if (basename($Dir) === 'public' || basename($Dir) === 'modules' || basename($Dir) === 'reports') { $Dir = dirname($Dir); }
    $Dir = trim(str_replace('\\', '/', $Dir), '/');
    return ($Https ? 'https' : 'http') . '://' . $Host . ($Dir !== '' ? '/' . $Dir : '') . '/';
}

function SgceUrlSistema(PDO $Pdo, string $Ruta, array $Query = []): string {
    $Url = SgceUrlBaseAbsoluta($Pdo) . ltrim($Ruta, '/');
    if ($Query) { $Url .= '?' . http_build_query($Query, '', '&', PHP_QUERY_RFC3986); }
    return $Url;
}
