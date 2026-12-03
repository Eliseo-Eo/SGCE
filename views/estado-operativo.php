<?php
if (!defined('SGCE_APP') && !defined('SGCE_INSTALLER')) {
    http_response_code(404);
    exit;
}
$Escapar = static fn(string $Valor): string => htmlspecialchars($Valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= $Escapar($titulo) ?> | SGCE</title>
    <?php if ($estilo !== null): ?>
        <link rel="stylesheet" href="<?= $Escapar($estilo) ?>?v=<?= $Escapar(\Sgce\Foundation\Version::current()) ?>">
    <?php endif; ?>
</head>
<body class="SgceEstado">
<main class="SgceEstadoMain">
    <header class="SgceEstadoEncabezado">
        <span class="SgceEstadoMarca">SGCE</span>
        <h1><?= $Escapar($titulo) ?></h1>
    </header>
    <section class="SgceEstadoContenido">
        <p><?= $Escapar($mensaje) ?></p>
        <?php if ($estado === \Sgce\Foundation\EstadoInstalacion::MANTENIMIENTO): ?>
            <p class="SgceEstadoEspera"><span aria-hidden="true">◷</span> Servicio temporalmente suspendido</p>
        <?php endif; ?>
        <?php if ($estado === \Sgce\Foundation\EstadoInstalacion::REPARACION): ?>
            <?php if (isset($recuperacion['csrf'])): ?>
                <p>Restaura la configuración y la base desde una copia verificada si faltan datos. Esta pantalla comprueba la base y recupera la marca de una instalación completa.</p>
                <p>Desde el administrador de archivos de HestiaCP, crea la carpeta <code>sgce_private</code> al mismo nivel que la carpeta pública del dominio. Dentro, crea <code>recuperar-instalacion.txt</code> con una clave de un solo uso de 32 a 128 letras, números, guiones o guiones bajos. Usa una clave aleatoria generada por tu gestor de contraseñas.</p>
                <?php if ($recuperacion['mensaje'] !== ''): ?>
                    <p role="alert" class="SgceEstadoAlerta"><?= $Escapar($recuperacion['mensaje']) ?></p>
                <?php endif; ?>
                <form class="SgceEstadoFormulario" method="post" action="<?= $Escapar($instalador ?? 'Instalar.php') ?>">
                    <input type="hidden" name="InstalarCsrfToken" value="<?= $Escapar($recuperacion['csrf']) ?>">
                    <label for="SgceClaveRecuperacion">Clave privada de recuperación</label>
                    <input id="SgceClaveRecuperacion" name="ClaveRecuperacion" type="password" minlength="32" maxlength="128" autocomplete="off" required>
                    <button class="SgceEstadoAccion" type="submit">Comprobar y recuperar acceso</button>
                </form>
            <?php elseif ($instalador !== null): ?>
                <a class="SgceEstadoAccion" href="<?= $Escapar($instalador) ?>">Abrir recuperación web</a>
            <?php else: ?>
                <p>Restaura la configuración privada desde una copia verificada en el panel del alojamiento y vuelve a comprobar el acceso.</p>
            <?php endif; ?>
        <?php elseif ($estado === \Sgce\Foundation\EstadoInstalacion::ACTUALIZACION): ?>
            <?php if ($actualizador !== null): ?>
                <a class="SgceEstadoAccion" href="<?= $Escapar($actualizador) ?>">Abrir actualizador web</a>
            <?php else: ?>
                <p>Coloca el actualizador oficial desde el administrador de archivos del alojamiento. Cuando esté disponible, esta pantalla ofrecerá acceso al asistente web.</p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($inicio !== null && in_array($estado, [
            \Sgce\Foundation\EstadoInstalacion::SIN_BASE,
            \Sgce\Foundation\EstadoInstalacion::MANTENIMIENTO,
            \Sgce\Foundation\EstadoInstalacion::INSTALADA,
        ], true)): ?>
            <a class="SgceEstadoAccion" href="<?= $Escapar($inicio) ?>"><?= $estado === \Sgce\Foundation\EstadoInstalacion::INSTALADA ? 'Ir al acceso' : 'Reintentar acceso' ?></a>
        <?php endif; ?>
        <?php if ($accesoAdministrativo !== null): ?>
            <p class="SgceEstadoAccesoAdmin"><a href="<?= $Escapar($accesoAdministrativo) ?>">Acceso administrativo</a></p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
