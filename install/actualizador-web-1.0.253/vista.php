<?php
declare(strict_types=1);

if (!defined('SGCE_APP')) {
    http_response_code(404);
    exit;
}

$webEscalar = static fn(string $valor): string => htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$webModo = $pantalla['modo'];
[$webTitulo, $webIcono, $webTono] = match ($webModo) {
    'listo' => ['Listo para actualizar', 'fa-circle-check', 'ok'],
    'exito' => ['Actualización completada', 'fa-circle-check', 'ok'],
    'error' => ['Revisa la actualización', 'fa-circle-exclamation', 'error'],
    'recuperacion' => ['Recupera la instalación', 'fa-shield-halved', 'warning'],
    default => ['Comprueba el paquete', 'fa-list-check', 'neutral'],
};
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualización del sistema | SGCE</title>
    <link rel="icon" href="assets/media/img/favicon.ico">
    <?= SgceCss('assets/vendor/poppins/5.0.8/poppins-local.css') ?>
    <?= SgceCss('assets/vendor/fontawesome/6.5.2/css/all.min.css') ?>
    <style nonce="<?= $webEscalar(SgceCspNonce()) ?>">
        :root {
            color-scheme: light;
            --web-guinda: #781737;
            --web-profundo: #4b142d;
            --web-tinta: #20283a;
            --web-texto: #4c5970;
            --web-linea: #dee5ee;
            --web-base: #f3f5f9;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-width: 0;
            min-height: 100vh;
            color: var(--web-tinta);
            background: radial-gradient(ellipse at 7% 0%, #ede7ef, transparent 30rem), var(--web-base);
            font: .925rem/1.6 Poppins, system-ui, sans-serif;
        }
        a { color: inherit; }
        .web {
            width: min(100%, 65rem);
            margin-inline: auto;
            padding: clamp(1rem, 3.2vw, 2rem) clamp(.75rem, 3vw, 2rem) 2.75rem;
        }
        .web-nav {
            min-height: 2.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: .25rem .75rem;
            margin-bottom: .9rem;
        }
        .web-marca, .web-enlace, .web-boton {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            min-height: 2.75rem;
            text-decoration: none;
            font-weight: 700;
        }
        .web-marca { color: var(--web-profundo); letter-spacing: .06em; }
        .web-enlace { color: var(--web-guinda); padding: .375rem .55rem; border-radius: .5rem; }
        .web-enlace:hover { background: #f5e8ee; }
        .web-hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: clamp(1rem, 3vw, 2rem);
            overflow: hidden;
            padding: clamp(1rem, 4vw, 2.15rem);
            border: 1px solid #441329;
            border-radius: 1.25rem;
            color: white;
            background: radial-gradient(ellipse at 100% 0%, #ffffff23, transparent 48%),
                        linear-gradient(118deg, var(--web-profundo), var(--web-guinda) 92%);
            box-shadow: 0 16px 32px #55152e24;
        }
        .web-hero-texto { display: flex; align-items: center; gap: clamp(.65rem, 2.5vw, 1.1rem); }
        .web-hero-icono, .web-estado-icono {
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            aspect-ratio: 1;
            border-radius: .85rem;
        }
        .web-hero-icono {
            width: clamp(2.25rem, 6vw, 3.45rem);
            border: 1px solid #ffffff4d;
            background: #ffffff26;
            font-size: clamp(1rem, 2vw, 1.35rem);
        }
        .web-hero h1 {
            margin: 0;
            font-size: clamp(1.25rem, 4vw, 2.12rem);
            font-weight: 750;
            line-height: 1.2;
            letter-spacing: -.025em;
            overflow-wrap: anywhere;
        }
        .web-hero p { margin: .3rem 0 0; color: #f9e9f1; font-size: .82rem; }
        .web-versiones {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: clamp(.55rem, 2.2vw, 1.15rem);
            margin: 0;
            padding: .65rem clamp(.65rem, 2.4vw, 1rem);
            border: 1px solid #ffffff4d;
            border-radius: .75rem;
            background: #3d0f254d;
        }
        .web-versiones dl { margin: 0; }
        .web-versiones dt { color: #fde2ed; line-height: 1.35; font-size: .7rem; }
        .web-versiones dd { margin: .15rem 0 0; font-size: 1.1rem; font-weight: 750; line-height: 1.2; }
        .web-versiones > div { min-width: 0; overflow-wrap: anywhere; }
        .web-destino dd { color: #fff; }
        .web-flecha { font-size: .78rem; color: #fde2ed; }
        .web-panel {
            --tono: #644668;
            --fondo-tono: #f3ebf5;
            margin-top: clamp(.8rem, 2vw, 1.25rem);
            padding: clamp(1rem, 3.4vw, 1.9rem);
            border: 1px solid var(--web-linea);
            border-top: 3px solid var(--tono);
            border-radius: 1.05rem;
            background: #fff;
            box-shadow: 0 12px 24px #1d27420b;
        }
        .web-panel[data-tono="ok"] { --tono: #14613c; --fondo-tono: #e8f6ee; }
        .web-panel[data-tono="error"] { --tono: #a02042; --fondo-tono: #fcecf1; }
        .web-panel[data-tono="warning"] { --tono: #825015; --fondo-tono: #fff2d8; }
        .web-estado {
            display: flex;
            align-items: flex-start;
            gap: .72rem;
        }
        .web-estado-icono { width: 2.35rem; color: var(--tono); background: var(--fondo-tono); }
        .web-estado-contenido { min-width: 0; }
        .web-estado h2 { margin: 0; color: var(--tono); font-size: clamp(1rem, 3.6vw, 1.3rem); line-height: 1.4; }
        .web-estado p { margin: .22rem 0 0; color: var(--web-texto); overflow-wrap: anywhere; }
        .web-revision, .web-respaldo, .web-confirmar { margin-top: 1rem; }
        .web-revision h3 { margin: 0 0 .55rem; font-size: .92rem; }
        .web-revision ul {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 15rem), 1fr));
            gap: .55rem;
            padding: 0;
            margin: 0;
            list-style: none;
        }
        .web-revision li {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            align-items: start;
            gap: .55rem;
            min-width: 0;
            padding: .68rem .75rem;
            border: 1px solid var(--web-linea);
            border-radius: .65rem;
            background: #f8f9fc;
            overflow-wrap: anywhere;
        }
        .web-revision li strong { display: block; line-height: 1.3; font-size: .84rem; }
        .web-revision li small { display: block; color: var(--web-texto); margin-top: .12rem; font-size: .74rem; }
        .web-revision i { margin-top: .2rem; color: #14613c; }
        .web-revision .web-revisar i { color: #a02042; }
        .web-respaldo, .web-confirmar {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr);
            align-items: start;
            gap: .6rem;
            padding: .78rem .85rem;
            border: 1px solid #dce4ee;
            border-radius: .65rem;
            background: #f7f9fc;
            color: var(--web-texto);
            font-size: .83rem;
            overflow-wrap: anywhere;
        }
        .web-respaldo i { margin-top: .2rem; color: #525b78; }
        .web-confirmar {
            align-items: center;
            min-height: 2.75rem;
            cursor: pointer;
        }
        .web-confirmar input { width: 1.12rem; height: 1.12rem; margin: 0; accent-color: var(--web-guinda); }
        .web-confirmar strong { color: var(--web-tinta); }
        .web-acciones {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .5rem;
            margin-top: 1.05rem;
            padding-top: .85rem;
            border-top: 1px solid var(--web-linea);
        }
        .web-boton {
            border: 1px solid transparent;
            border-radius: .6rem;
            padding: .55rem .95rem;
            cursor: pointer;
            text-align: center;
            font: inherit;
            font-weight: 700;
        }
        .web-boton-principal { color: #fff; background: var(--web-guinda); }
        .web-boton-principal:hover { background: var(--web-profundo); }
        .web-boton-aplicar { color: #fff; background: #186044; }
        .web-boton-aplicar:hover { background: #134b36; }
        .web-boton-recuperar { color: #fff; background: #79461a; }
        .web-boton-recuperar:hover { background: #603613; }
        .web-boton-secundario { color: var(--web-guinda); border-color: #dcc8d3; background: #fff; }
        .web-boton-secundario:hover { background: #fbf4f7; }
        .web :focus-visible { outline: 3px solid #176ba6; outline-offset: 3px; }
        .web-solo-lector {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip-path: inset(50%);
            white-space: nowrap;
        }
        @media (max-width: 690px) {
            .web-hero { grid-template-columns: 1fr; }
            .web-versiones { justify-content: space-around; }
        }
        @media (max-width: 420px) {
            .web-acciones { display: grid; }
            .web-boton { width: 100%; }
        }
    </style>
</head>
<body>
    <main class="web">
        <nav class="web-nav" aria-label="Navegación de actualización">
            <span class="web-marca"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> SGCE</span>
            <?php if ($webModo !== 'recuperacion' && $webModo !== 'exito'): ?>
                <a class="web-enlace" href="Admin.php?Tab=inicio"><i class="fa-solid fa-house" aria-hidden="true"></i> Volver al panel</a>
            <?php endif; ?>
        </nav>

        <header class="web-hero">
            <div class="web-hero-texto">
                <span class="web-hero-icono" aria-hidden="true"><i class="fa-solid fa-arrows-rotate"></i></span>
                <div>
                    <h1>Actualización del sistema</h1>
                    <p>Administración de SGCE</p>
                </div>
            </div>
            <div class="web-versiones" role="group" aria-label="Versiones">
                <?php if ($webModo === 'exito'): ?>
                    <dl class="web-destino"><dt>Versión instalada</dt><dd><?= $webEscalar($pantalla['destino']) ?></dd></dl>
                <?php else: ?>
                    <dl><dt>Versión actual</dt><dd><?= $webEscalar($pantalla['actual']) ?></dd></dl>
                    <div class="web-flecha" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></div>
                    <dl class="web-destino"><dt>Nueva versión</dt><dd><?= $webEscalar($pantalla['destino']) ?></dd></dl>
                <?php endif; ?>
            </div>
        </header>

        <section class="web-panel" data-tono="<?= $webEscalar($webTono) ?>" aria-labelledby="web-estado-titulo">
            <div class="web-estado" <?= in_array($webModo, ['error', 'recuperacion'], true) ? 'role="alert"' : '' ?>>
                <span class="web-estado-icono" aria-hidden="true"><i class="fa-solid <?= $webEscalar($webIcono) ?>"></i></span>
                <div class="web-estado-contenido">
                    <h2 id="web-estado-titulo"><?= $webEscalar($webTitulo) ?></h2>
                    <p><?= $webEscalar($pantalla['mensaje']) ?></p>
                </div>
            </div>

            <?php if ($pantalla['revision']): ?>
                <section class="web-revision" aria-labelledby="web-revision-titulo">
                    <h3 id="web-revision-titulo">Verificaciones</h3>
                    <ul>
                        <?php foreach ($pantalla['revision'] as $webRevision): ?>
                            <li class="<?= $webRevision['estado'] ? 'web-correcto' : 'web-revisar' ?>">
                                <i class="fa-solid <?= $webRevision['estado'] ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" aria-hidden="true"></i>
                                <div>
                                    <strong><?= $webEscalar($webRevision['nombre']) ?></strong>
                                    <span class="web-solo-lector"><?= $webRevision['estado'] ? 'Correcto.' : 'Revisar.' ?></span>
                                    <small><?= $webEscalar($webRevision['detalle']) ?></small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <?php if ($pantalla['respaldo']): ?>
                <p class="web-respaldo">
                    <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                    <span><strong>Copia de recuperación</strong><br><?= $webEscalar($pantalla['respaldo']) ?></span>
                </p>
            <?php endif; ?>

            <?php if ($webModo === 'exito'): ?>
                <div class="web-acciones">
                    <a class="web-boton web-boton-principal" href="Admin.php?Tab=inicio"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i> Volver al panel</a>
                </div>
            <?php else: ?>
                <form method="post" action="ActualizarSGCE.php">
                    <?php if ($pantalla['csrf'] !== ''): ?>
                        <input type="hidden" name="CsrfToken" value="<?= $webEscalar($pantalla['csrf']) ?>">
                    <?php endif; ?>
                    <?php if ($pantalla['operacion'] !== ''): ?>
                        <input type="hidden" name="Operacion" value="<?= $webEscalar($pantalla['operacion']) ?>">
                    <?php endif; ?>

                    <?php if ($webModo === 'listo'): ?>
                        <label class="web-confirmar">
                            <input type="checkbox" name="Confirmar" value="1" required>
                            <span><strong>Confirmo que el sitio está en pausa y que tengo un respaldo comprobado.</strong> El asistente aplicará el parche al continuar.</span>
                        </label>
                    <?php endif; ?>

                    <div class="web-acciones">
                        <?php if ($webModo === 'listo'): ?>
                            <button class="web-boton web-boton-secundario" name="Accion" value="verificar" type="submit" formnovalidate>
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Verificar otra vez
                            </button>
                            <button class="web-boton web-boton-aplicar" name="Accion" value="aplicar" type="submit">
                                <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i> Actualizar a <?= $webEscalar($pantalla['destino']) ?>
                            </button>
                        <?php elseif ($webModo === 'recuperacion'): ?>
                            <button class="web-boton web-boton-recuperar" name="Accion" value="recuperar" type="submit">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i> Recuperar instalación
                            </button>
                        <?php else: ?>
                            <button class="web-boton web-boton-principal" name="Accion" value="verificar" type="submit">
                                <i class="fa-solid fa-list-check" aria-hidden="true"></i> Verificar compatibilidad
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
