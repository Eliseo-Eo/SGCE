<?php
namespace Sgce\Foundation;

final class Version
{
    public const CURRENT = '1.0.259';
    public const REVISION = 'R2';
    public const NAME = 'Instalación y actualización web';

    public static function current(): string
    {
        return self::CURRENT;
    }

    public static function assetUrl(string $ruta, string $version): string
    {
        $ruta = trim($ruta);
        if ($ruta === '' || preg_match('~^(?:https?:)?//~i', $ruta)) {
            return $ruta;
        }

        [$url, $fragmento] = array_pad(explode('#', $ruta, 2), 2, null);
        $rutaLocal = explode('?', $url, 2)[0];

        if (preg_match('~^assets/(?:[A-Za-z0-9_.-]+/)*[A-Za-z0-9_.-]+\.(?:css|js)$~D', $rutaLocal)
            && !preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $rutaLocal)) {
            $version .= '-' . self::REVISION;
            $archivo = dirname(__DIR__, 2) . '/' . $rutaLocal;
            $modificado = @filemtime($archivo);
            if ($modificado !== false) {
                $version .= '-' . $modificado;
            }
        }

        $separador = str_contains($url, '?') ? '&' : '?';
        return $url . $separador . 'v=' . rawurlencode($version)
            . ($fragmento === null ? '' : '#' . $fragmento);
    }

    public static function label(): string
    {
        return 'SGCE ' . self::CURRENT . ' - ' . self::NAME;
    }
}
