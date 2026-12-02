<?php
if (!defined('SGCE_INSTALLER')) { http_response_code(403); exit('Acceso directo no permitido.'); }

class InstalarMensajeUsuario extends Exception {}
class InstalarErrorSql extends Exception {}

function HInst($Texto) { return htmlspecialchars((string)$Texto, ENT_QUOTES, 'UTF-8'); }

function InstalarCadenaMayusculas($Texto) {
    $Texto = (string)$Texto;
    if (function_exists('mb_strtoupper')) { return mb_strtoupper($Texto, 'UTF-8'); }
    $Texto = strtr($Texto, ['á'=>'Á','é'=>'É','í'=>'Í','ó'=>'Ó','ú'=>'Ú','ü'=>'Ü','ñ'=>'Ñ']);
    return strtoupper($Texto);
}

function InstalarNormalizarMayusculas($Texto) {
    $Texto = trim(preg_replace('/\s+/u', ' ', (string)$Texto));
    return InstalarCadenaMayusculas($Texto);
}

function InstalarTurnosTextoSeguro($Texto) {
    $Turnos = [];
    foreach (preg_split('/[,;\n]+/u', (string)$Texto) as $Turno) {
        $Turno = InstalarNormalizarMayusculas($Turno);
        if ($Turno !== '' && preg_match('/^[0-9A-ZÁÉÍÓÚÜÑ ._\-\/]{1,40}$/u', $Turno) && !in_array($Turno, $Turnos, true)) {
            $Turnos[] = $Turno;
        }
    }
    return implode(PHP_EOL, $Turnos ?: ['MATUTINO','VESPERTINO']);
}


function InstalarCsrfTokenValidoFormato($Token) {
    return is_string($Token) && preg_match('/^[a-f0-9]{64}$/i', $Token) === 1;
}

function InstalarCsrfToken(): string {
    if (!InstalarCsrfTokenValidoFormato($_SESSION['InstalarCsrfToken'] ?? null)) {
        $_SESSION['InstalarCsrfToken'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['InstalarCsrfToken'];
}

function InstalarCampoCsrf(): string {
    return '<input type="hidden" name="InstalarCsrfToken" value="' . HInst(InstalarCsrfToken()) . '">';
}

function InstalarValidarCsrf($Token): bool {
    $Esperado = $_SESSION['InstalarCsrfToken'] ?? null;
    return InstalarCsrfTokenValidoFormato($Token) && is_string($Esperado) && hash_equals($Esperado, $Token);
}
