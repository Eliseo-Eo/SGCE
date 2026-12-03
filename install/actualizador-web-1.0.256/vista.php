<?php
declare(strict_types=1);

if (!defined('SGCE256_ACTUALIZADOR')) { http_response_code(404); exit; }

function Sgce256Publico(?array $estado, ?array $admin, bool $registro = false): ?array
{
    if ($estado === null || $admin === null) { return null; }
    $actualizacion = [
        'corte' => 'Comprobar el mantenimiento',
        'respaldo_archivos' => 'Respaldar archivos',
        'respaldo_bd' => 'Respaldar la base de datos',
        'verificar_respaldo' => 'Verificar el respaldo',
        'respaldo_verificado' => 'Respaldo completo y verificado',
        'publicar_archivos' => 'Actualizar archivos',
        'publicar_bd' => 'Actualizar la versión de la base de datos',
        'verificar_nuevo' => 'Verificar archivos y datos',
        'pruebas_web' => 'Comprobar el acceso a las pantallas',
        'reapertura' => 'Reabrir el sitio',
        'completada' => 'Actualización verificada',
    ];
    $reversion = [
        'revertir_bd' => 'Recuperar la versión de la base de datos',
        'revertir_archivos' => 'Recuperar los archivos originales',
        'verificar_anterior' => 'Verificar la versión anterior',
        'reapertura_anterior' => 'Reabrir el sitio con la versión anterior',
        'revertida' => 'Versión anterior recuperada',
    ];
    $prepararReversion = [
        'corte_reversion' => 'Comprobar el mantenimiento de reversión',
        'respaldo_posterior_archivos' => 'Respaldar la versión actual',
        'respaldo_posterior_bd' => 'Respaldar los datos actuales',
        'verificar_posterior' => 'Verificar el respaldo reciente',
    ];
    $cancelacion = ['cancelar_reversion' => 'Reabrir el sitio con la versión actual', 'completada' => 'Actualización verificada'];
    $fase = $estado['fase'];
    $ruta = match (true) {
        isset($actualizacion[$fase]) => $actualizacion,
        $fase === 'cancelar_reversion' => $prepararReversion + $cancelacion,
        $estado['abierto'] => $prepararReversion + $reversion,
        default => $reversion,
    };
    $etapas = count($ruta) - 1;
    $hechas = (int)array_search($fase, array_keys($ruta), true);
    $titulo = $ruta[$fase] ?? 'Consultar el estado de la operación';
    $avance = $estado['bd'] ?? null;
    $detalle = sprintf('%d de %d etapas completadas', $hechas, $etapas);
    $porTablas = ['respaldo_bd', 'verificar_respaldo', 'verificar_nuevo', 'respaldo_posterior_bd', 'verificar_posterior', 'verificar_anterior'];
    if (in_array($fase, $porTablas, true) && is_array($avance) && isset($avance['total'], $avance['tabla'])) {
        $detalle .= sprintf(' · %d de %d tablas · %s filas en esta etapa', $avance['tabla'], $avance['total'], number_format($avance['filas']));
    } elseif (in_array($fase, ['respaldo_archivos', 'respaldo_posterior_archivos', 'publicar_archivos', 'revertir_archivos'], true)) {
        $total = match ($fase) {
            'respaldo_archivos' => $estado['archivos_origen'],
            'respaldo_posterior_archivos' => $estado['archivos_objetivo'],
            default => $estado['archivos_union'],
        };
        $detalle .= sprintf(' · %d de %d rutas revisadas', $estado['cursor'], $total);
    }
    $resultado = [
        'fase' => $fase, 'titulo' => $titulo, 'detalle' => $detalle,
        'progreso' => (int)floor(100 * $hechas / $etapas),
        'origen' => $estado['revision_origen'] ?? $estado['version_origen'],
        'perfil' => $estado['variante_origen'] ?? null, 'destino' => '1.0.256',
        'pantallas' => $estado['pantallas'] ?? [],
        'aviso_reversion' => $estado['aviso_reversion'] ?? null,
        'duracion_segundos' => $estado['duracion'] ?? null,
        'cambios' => $estado['cambios'] ?? [],
        'migracion' => $estado['cola_original'] ? 'Versión registrada y cola existente verificadas' : 'Cola de avisos creada y versión registrada',
        'requiere_corte' => !in_array($fase, ['completada', 'revertida', 'reapertura', 'reapertura_anterior', 'cancelar_reversion'], true),
    ];
    if ($registro) {
        return $resultado + ['operacion' => $estado['id'], 'huella_paquete' => $estado['paquete'], 'etapas' => $estado['historial'],
            'inicio' => date('c', $estado['inicio']), 'duracion_segundos' => $estado['duracion'] ?? null];
    }
    return $resultado + ['smoke' => $fase === 'pruebas_web' && $admin['sesion_sgce'] ? $estado['smoke'] : null];
}

function Sgce256Html(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function Sgce256Tamanio(?int $numero): string
{
    if ($numero === null) { return 'Sin lectura'; }
    return number_format($numero / 1024 ** 2, 0) . ' MiB';
}

function Sgce256Vista(string $nonce, ?array $admin, ?array $estado, ?array $diag, ?string $error, bool $simular): void
{
    header('Content-Type: text/html; charset=UTF-8');
    $csrf = (string)($_SESSION['csrf'] ?? '');
    $publico = Sgce256Publico($estado, $admin);
    $enCurso = $estado !== null && !in_array($estado['fase'], ['completada', 'revertida'], true);
    $codificar = static fn($x) => json_encode($x, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    $n = Sgce256Html($nonce);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Actualizador SGCE · 1.0.256</title>
<style nonce="<?= $n ?>">
:root{color-scheme:light;--guinda:#780e30;--vino:#4f1029;--texto:#18263b;--muted:#4d5f78;--borde:#dce4ee;--fondo:#f2f5f9;--azul:#244b7a;--verde:#126142}
*{box-sizing:border-box}
[hidden]{display:none!important}
body{margin:0;background:linear-gradient(140deg,#f4eaf0 0,#f4f6fa 39%,#edf3fb 100%);color:var(--texto);font:1rem/1.5 system-ui,-apple-system,Arial,sans-serif;min-height:100vh}
main{width:min(100% - 2rem,66rem);margin:2.5rem auto 4rem;display:grid;gap:1rem}
a{color:inherit}h1,h2,p{margin:0}h1{font-size:clamp(1.75rem,3.6vw,2.6rem);line-height:1.17;letter-spacing:-.025em}h2{font-size:1.23rem;line-height:1.3}
p{color:var(--muted);margin-top:.36rem}
.brand{color:var(--vino);letter-spacing:.1em;font-weight:800;font-size:.85rem}
.hero{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:1rem;align-items:center;background:linear-gradient(110deg,var(--vino),#8a2046);border-radius:1.15rem;padding:clamp(1.1rem,3.8vw,2.1rem);color:white;box-shadow:0 13px 27px #49172c1c}
.hero p{color:#fae3ed}.icon{display:grid;place-items:center;width:3.15rem;height:3.15rem;font-size:1.6rem;border:1px solid #ffffff45;background:#ffffff1a;border-radius:.75rem}.version{padding:.6rem .85rem;border:1px solid #ffffff45;border-radius:.7rem;color:#fff4f9;font-weight:750;white-space:nowrap}
.card{background:#fff;border:1px solid var(--borde);border-radius:1rem;padding:clamp(1rem,3vw,1.6rem);box-shadow:0 9px 23px #273b5810;min-width:0}
.card.error{border-top:3px solid #ac2b41;background:#fff8f9}
.card.success{border-top:3px solid var(--verde)}
.meta{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.65rem;margin:1rem 0}
.meta div{padding:.7rem .85rem;background:#f5f8fc;border:1px solid var(--borde);border-radius:.65rem;min-width:0}
.meta dt,.status{color:var(--muted);font-size:.86rem}.meta dd{margin:.15rem 0 0;font-weight:680;overflow-wrap:anywhere}
.links,.acciones{display:flex;flex-wrap:wrap;align-items:center;gap:.65rem;margin-top:1.1rem}
button,.boton{display:inline-flex;justify-content:center;align-items:center;min-height:2.75rem;padding:.55rem .95rem;gap:.5rem;border:1px solid var(--guinda);border-radius:.55rem;background:var(--guinda);color:white;font:650 .92rem/1.25 system-ui,sans-serif;text-decoration:none;cursor:pointer}
button:hover,.boton:hover{background:#631129}button:disabled{opacity:.5;cursor:default}button.secundario,.boton.secundario{background:#f3f7fc;color:var(--azul);border-color:#ccdcec}button.secundario:hover,.boton.secundario:hover{background:#e5effa}
button.peligro{background:#fff3f6;color:var(--vino);border-color:#e9c6d3}button.peligro:hover{background:#f7e5eb}
*:focus-visible{outline:3px solid #367fd2;outline-offset:3px}label.check{display:flex;align-items:flex-start;gap:.55rem;color:var(--texto);margin-top:1rem;cursor:pointer}
input[type=checkbox]{accent-color:var(--guinda);width:1.15rem;height:1.15rem;flex-shrink:0;margin:.18rem 0 0}
.campo{margin-top:1rem;display:grid;gap:.25rem;font-size:.92rem;max-width:32rem}
input[type=text],input[type=password]{min-height:2.75rem;border:1px solid #bac9da;border-radius:.55rem;padding:.5rem .75rem;font:inherit;width:100%}
progress{width:100%;height:.75rem;appearance:none;border:0;border-radius:1rem;overflow:hidden;background:#ecf0f6;margin:.95rem 0 .3rem}
progress::-webkit-progress-bar{background:#ecf0f6}progress::-webkit-progress-value{background:var(--verde)}progress::-moz-progress-bar{background:var(--verde)}
.fase{display:flex;align-items:center;gap:.55rem}
.espera{display:inline-block;flex:none;width:1rem;height:1rem;border:2px solid #d4e0ec;border-top-color:var(--guinda);border-radius:50%;animation:girar .85s linear infinite}
@keyframes girar{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.espera{animation:none}}
.aviso{padding:.7rem .85rem;background:#fef8ec;border:1px solid #f1dcaf;border-radius:.55rem;color:#714715;margin-top:1rem}
.aviso.error{background:#fff3f6;border-color:#e8bdcd;color:#781835}details{margin-top:.8rem}summary{cursor:pointer;color:var(--azul);font-weight:620}ul{margin:.55rem 0;padding-inline-start:1.35rem}li{overflow-wrap:anywhere}code{font-size:.83rem;overflow-wrap:anywhere}
.detalles{display:grid;gap:.75rem;max-height:25rem;overflow:auto;padding:.2rem .5rem;margin-top:.5rem}.detalles h3{margin:.4rem 0 0;font-size:.98rem}
@media(max-width:46rem){main{margin-top:1.2rem}.hero{grid-template-columns:auto minmax(0,1fr)}.version{grid-column:2;justify-self:start}.meta{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:25rem){main{width:calc(100% - 1rem)}.meta{grid-template-columns:1fr}.icon{width:2.45rem;height:2.45rem}.links>*{flex:1 0 100%}}
</style>
</head>
<body>
<main>
<div class="brand">SGCE</div>
<header class="hero">
    <span class="icon" aria-hidden="true">⟳</span>
    <div><h1>Actualizar SGCE</h1><p>Respaldo, actualización y recuperación desde el navegador</p></div>
    <span class="version">Destino 1.0.256</span>
</header>
<?php if ($error !== null): ?>
<section class="card error" role="alert"><h2>Actualización detenida</h2><p><?= Sgce256Html($error) ?></p></section>
<?php endif; ?>
<?php if ($admin === null): ?>
<section class="card" aria-labelledby="acceso">
<h2 id="acceso"><?= $enCurso ? 'Recuperar una operación' : 'Acceso de administrador' ?></h2>
<?php if ($enCurso): ?>
<p>Para continuar durante el mantenimiento, confirma tu cuenta de administrador.</p>
<form method="post">
<input type="hidden" name="accion" value="sesion">
<input type="hidden" name="csrf" value="<?= Sgce256Html($csrf) ?>">
<label class="campo">Usuario <input type="text" name="usuario" autocomplete="username" maxlength="80" required></label>
<label class="campo">Contraseña <input type="password" name="clave" autocomplete="current-password" maxlength="1024" required></label>
<div class="acciones"><button type="submit">Recuperar acceso</button></div>
</form>
<?php else: ?>
<p>Abre este actualizador desde una sesión administradora de SGCE.</p>
<div class="acciones"><a class="boton" href="index.php">Iniciar sesión en SGCE</a></div>
<?php endif; ?>
</section>
<?php else: ?>
<?php if ($diag !== null): ?>
<section class="card" id="diagnostico" aria-labelledby="diagnostico-titulo">
<h2 id="diagnostico-titulo"><?= $simular ? 'Simulación de la actualización' : 'Diagnóstico previo' ?></h2>
<p>Versión registrada, integridad del paquete y espacio para el respaldo.</p>
<dl class="meta">
<div><dt>Base de datos</dt><dd><?= Sgce256Html($diag['version_base']) ?> · <?= Sgce256Html($diag['motor']) ?></dd></div>
<div><dt>Archivos instalados</dt><dd><?= Sgce256Html($diag['version_archivos'] ?: 'Sin versión') ?></dd></div>
<div><dt>Origen verificado</dt><dd><?= Sgce256Html($diag['origen'] ?? 'Sin coincidencia') ?><?= $diag['perfil'] ? ' · ' . Sgce256Html($diag['perfil']) : '' ?></dd></div>
<div><dt>Versión de PHP</dt><dd><?= Sgce256Html($diag['php']) ?></dd></div>
<div><dt>Espacio disponible</dt><dd><?= Sgce256Tamanio($diag['espacio']) ?> · requiere <?= Sgce256Tamanio($diag['requerido']) ?></dd></div>
<div><dt>Permisos de escritura</dt><dd><?= $diag['escribible'] ? 'Disponibles' : 'Incompletos' ?></dd></div>
<div><dt>Instalación</dt><dd><?= $diag['pendiente'] ? 'Interrumpida' : ($diag['marca'] ? 'Verificada' : 'Origen sin marca local') ?></dd></div>
<div><dt>Mantenimiento</dt><dd><?= $diag['mantenimiento'] ? 'Activo' : 'Inactivo' ?></dd></div>
<div><dt>Integridad del paquete</dt><dd>Huella SHA-256 verificada</dd></div>
</dl>
<details><summary>Extensiones e integridad</summary>
<p>PHP 8.1 o posterior, PDO MySQL, ZIP y zlib. Espacio estimado a partir del tamaño de las tablas y los archivos del paquete. Se consideran el respaldo, las verificaciones y la copia previa a la reversión.</p>
<p><code><?= Sgce256Html($diag['huella']) ?></code></p>
</details>
<?php if ($diag['pendiente']): ?><p class="aviso">Hay una instalación sin terminar. Recupérala antes de actualizar.</p><?php endif; ?>
<?php if ($diag['mantenimiento']): ?><p class="aviso">Concluye el mantenimiento o la restauración que ya está en curso.</p><?php endif; ?>
<?php if ($diag['origen'] !== null && !$diag['publicable']): ?><p class="aviso">La publicación requiere permisos de escritura en los directorios afectados y una carpeta privada de respaldos en el mismo dispositivo que esos directorios.</p><?php endif; ?>
<?php if (!$diag['puede_iniciar'] && !$diag['pendiente']): ?><p class="aviso">Resuelve los requisitos pendientes antes de iniciar. La simulación muestra las diferencias detectadas.</p><?php endif; ?>
<?php if ($simular): ?>
<details open><summary>Cambios previstos por archivo</summary>
<div class="detalles">
<?php foreach (['agregar' => 'Agregar', 'modificar' => 'Actualizar', 'retirar' => 'Retirar', 'conservar' => 'Conservar por perfil'] as $clave => $etiqueta): ?>
<div><h3><?= $etiqueta ?> (<?= count($diag['cambios'][$clave]) ?>)</h3>
<?php if ($diag['cambios'][$clave]): ?><ul><?php foreach ($diag['cambios'][$clave] as $ruta): ?><li><code><?= Sgce256Html($ruta) ?></code></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endforeach; ?>
<?php if ($diag['variaciones']): ?><div><h3>Diferencias del origen más próximo</h3>
<?php if (in_array('.htaccess', $diag['variaciones']['modificados'] ?? [], true)): ?>
<p class="aviso">Revisa el archivo .htaccess. Se admiten reglas locales añadidas al final de una configuración oficial intacta. Si se editó el bloque oficial, la actualización requiere revisión previa.</p>
<?php endif; ?>
<ul><?php foreach ($diag['variaciones'] as $clave => $rutas): ?><?php foreach ($rutas as $ruta): ?><li><?= Sgce256Html(ucfirst($clave)) ?> · <code><?= Sgce256Html($ruta) ?></code></li><?php endforeach; ?><?php endforeach; ?></ul></div><?php endif; ?>
</div></details>
<p><?= $diag['cola'] ? 'La tabla AvisosAcademicosCorreo y sus índices se conservan.' : 'Se crean la tabla AvisosAcademicosCorreo y sus índices.' ?> La versión registrada se cambia a 1.0.256. Se conservan las configuraciones locales y el almacenamiento.</p>
<?php else: ?>
<div class="links"><a class="boton secundario" href="?simular=1">Verificar y simular actualización</a></div>
<?php endif; ?>
<?php if ($diag['puede_iniciar']): ?>
<form id="preparar">
<label class="check"><input type="checkbox" name="crons" value="1" required> <span>Pausé los cinco crons de SGCE en el panel del servidor y esperé a que terminaran las tareas activas.</span></label>
<p class="status">El sitio entrará en mantenimiento mientras se comprueba el respaldo. La publicación se confirma en el siguiente paso.</p>
<div class="acciones"><button type="submit">Preparar respaldo</button></div>
</form>
<?php endif; ?>
</section>
<?php endif; ?>
<section class="card<?= $estado && $estado['fase'] === 'completada' ? ' success' : '' ?>" id="operacion" aria-labelledby="fase"<?= $publico ? '' : ' hidden' ?>>
<div class="fase"><span class="espera" id="espera" aria-hidden="true" hidden></span><h2 id="fase"><?= Sgce256Html($publico['titulo'] ?? '') ?></h2></div>
<p id="versiones"><?= $publico ? Sgce256Html($publico['origen']) . ' → 1.0.256' : '' ?></p>
<progress id="progreso" max="100" value="<?= (int)($publico['progreso'] ?? 0) ?>" aria-label="Avance de la operación"></progress>
<p id="info-paso" class="status" aria-live="polite"><?= Sgce256Html($publico['detalle'] ?? '') ?></p>
<p class="aviso" id="aviso" role="status" hidden></p>
<dl class="meta" id="resumen-final" hidden>
<div><dt>Duración</dt><dd id="duracion"></dd></div>
<div><dt>Archivos gestionados</dt><dd id="cambios-archivos"></dd></div>
<div><dt>Verificación de base de datos</dt><dd id="resultado-bd"></dd></div>
</dl>
<div class="acciones">
    <button type="button" id="continuar" hidden>Continuar</button>
    <button type="button" id="reponer-corte" class="secundario" hidden>Preparar mantenimiento de nuevo</button>
    <button type="button" id="aplicar" hidden>Aplicar actualización 1.0.256</button>
    <a class="boton secundario" href="?registro=1" id="registro"<?= $publico ? '' : ' hidden' ?>>Descargar registro</a>
    <a class="boton secundario" href="Admin.php?Tab=inicio" id="volver" hidden>Volver al panel</a>
</div>
<form id="restaurar" hidden>
<label class="campo">Escribe RESTAURAR VERSION <input type="text" name="confirmacion" required autocomplete="off" spellcheck="false"></label>
<label class="check" id="pausa-restaurar" hidden><input type="checkbox" name="crons" value="1"> <span>Volví a pausar los cinco crons y esperé a que terminaran las tareas activas.</span></label>
<div class="acciones"><button class="peligro" type="submit">Restaurar versión anterior</button></div>
</form>
</section>
<p id="error-solicitud" class="aviso error" role="alert" hidden></p>
<noscript><p class="aviso">Activa JavaScript para comprobar el mantenimiento y continuar las etapas desde el navegador.</p></noscript>
<script nonce="<?= $n ?>">
(() => {
    'use strict';
    const csrf = <?= $codificar($csrf) ?>;
    const el = id => document.getElementById(id);
    const finalizadas = ['completada', 'revertida'];
    const reversibles = ['corte', 'respaldo_archivos', 'respaldo_bd', 'verificar_respaldo', 'respaldo_verificado',
        'publicar_archivos', 'publicar_bd', 'verificar_nuevo', 'pruebas_web', 'completada'];
    const reversiblesSinCorte = ['corte', 'respaldo_archivos', 'respaldo_bd', 'verificar_respaldo', 'respaldo_verificado', 'completada'];
    const pruebas = [
        ['login', 'index.php', /name="Password"/i],
        ['inicio', 'Admin.php?Tab=inicio', /SGCE\s*\|\s*Administrador/i],
        ['reportes', 'ReportesAdmin.php', /Centro de reportes/i],
        ['migracion', 'MigracionAdmin.php', /Migraci[oó]n de ciclo escolar/i],
        ['configuracion', 'ConfiguracionAdmin.php', /Configuraci[oó]n general/i],
        ['actividad', 'ActividadAdmin.php', /Actividad y cumplimiento/i],
    ];
    let estado = <?= $codificar($publico) ?>;
    let ocupado = false;
    let programado = 0;
    let continuar = false;
    const url = new URL(location.href);
    url.search = '';
    url.hash = '';
    const pantalla = ruta => new URL(ruta, url);
    const mostrar = (id, visible) => { if (el(id)) { el(id).hidden = !visible; } };
    function presentar() {
        mostrar('operacion', Boolean(estado));
        if (!estado) { return; }
        const fase = estado.fase;
        mostrar('diagnostico', fase === 'revertida');
        el('fase').textContent = estado.titulo;
        el('versiones').textContent = estado.origen + ' → ' + estado.destino;
        el('progreso').value = estado.progreso;
        el('info-paso').textContent = estado.detalle || estado.progreso + ' %';
        mostrar('registro', true);
        mostrar('volver', finalizadas.includes(fase));
        mostrar('continuar', !finalizadas.includes(fase) && fase !== 'respaldo_verificado' && !continuar);
        mostrar('espera', ocupado || (continuar && !finalizadas.includes(fase) && fase !== 'respaldo_verificado'));
        mostrar('reponer-corte', ['corte', 'corte_reversion'].includes(fase) && !el('error-solicitud').hidden);
        mostrar('resumen-final', fase === 'completada' && estado.duracion_segundos !== null);
        if (fase === 'completada') {
            el('duracion').textContent = Math.floor(estado.duracion_segundos / 60) + ' min ' + (estado.duracion_segundos % 60) + ' s';
            const {agregados, actualizados, retirados} = estado.cambios;
            el('cambios-archivos').textContent = agregados + ' nuevos · ' + actualizados + ' actualizados · ' + retirados + ' retirados';
            el('resultado-bd').textContent = estado.migracion;
        }
        mostrar('aplicar', fase === 'respaldo_verificado');
        mostrar('restaurar', reversibles.includes(fase));
        mostrar('pausa-restaurar', fase === 'completada');
        el('pausa-restaurar').querySelector('input').required = fase === 'completada';
        for (const boton of document.querySelectorAll('button')) { boton.disabled = ocupado; }
        const textos = {
            respaldo_verificado: 'El respaldo de archivos, configuración y base de datos fue verificado. Puedes aplicar la actualización o salir del mantenimiento recuperando la versión anterior.',
            pruebas_web: estado.smoke ? 'Se revisará la pantalla de acceso y cinco módulos con la sesión de administrador.'
                : 'La sesión de SGCE expiró. Para volver a entrar, recupera la versión anterior y abre una nueva sesión.',
            completada: 'Los archivos y los datos coinciden con el resultado esperado. Se comprobaron seis pantallas. Reactiva los crons pausados en el panel del servidor.',
            revertida: 'El sitio se abrió con la versión anterior. Reactiva los crons pausados si concluiste el mantenimiento.',
        };
        el('aviso').textContent = estado.aviso_reversion || textos[fase] || 'El sitio está en mantenimiento. Puedes cerrar la pestaña y volver a abrir el actualizador para continuar.';
        el('aviso').hidden = !fase;
        if (fase === 'pruebas_web' && !estado.smoke) { mostrar('continuar', false); }
    }
    async function fetchConLimite(objetivo, opciones, segundos = 30) {
        const controlador = new AbortController();
        const limite = setTimeout(() => controlador.abort(), segundos * 1000);
        try {
            const respuesta = await fetch(objetivo, {cache: 'no-store', signal: controlador.signal, ...opciones});
            return {respuesta, texto: await respuesta.text()};
        } finally { clearTimeout(limite); }
    }
    async function corte() {
        const {respuesta} = await fetchConLimite(pantalla('index.php'), {credentials: 'omit', redirect: 'manual'});
        const atestacion = respuesta.headers.get('X-SGCE-Corte');
        if (respuesta.status !== 503 || !atestacion) {
            throw new Error('El sitio aún no responde con el mantenimiento esperado. Espera e intenta continuar.');
        }
        return atestacion;
    }
    async function comprobarPantallas(token) {
        if (!token) { throw new Error('Se necesita una sesión activa de SGCE para verificar las pantallas.'); }
        const confirmadas = [];
        for (const [nombre, ruta, patron] of pruebas) {
            el('info-paso').textContent = 'Comprobando ' + nombre + ' (' + (confirmadas.length + 1) + '/6)';
            const {respuesta, texto} = await fetchConLimite(pantalla(ruta), {
                credentials: nombre === 'login' ? 'omit' : 'same-origin',
                redirect: 'manual',
                headers: {'X-SGCE-Prueba': token},
            }, 45);
            if (respuesta.status !== 200 || respuesta.headers.get('X-SGCE-Prueba-Lectura') !== '1' || !patron.test(texto)) {
                throw new Error('SGCE no pudo verificar la pantalla de ' + nombre + '. El mantenimiento sigue activo.');
            }
            confirmadas.push(nombre);
        }
        return confirmadas.join(',');
    }
    function agendar() {
        clearTimeout(programado);
        if (!estado || !continuar || finalizadas.includes(estado.fase) || estado.fase === 'respaldo_verificado') { return; }
        if (estado.fase === 'pruebas_web' && !estado.smoke) { return; }
        programado = setTimeout(() => ejecutar(estado.fase === 'pruebas_web' ? 'finalizar' : 'avanzar'), 130);
    }
    async function ejecutar(accion, campos = {}) {
        if (ocupado) { return; }
        ocupado = true;
        clearTimeout(programado);
        mostrar('error-solicitud', false);
        presentar();
        for (const boton of document.querySelectorAll('button')) { boton.disabled = true; }
        const datos = new URLSearchParams(campos);
        datos.set('accion', accion);
        datos.set('csrf', csrf);
        try {
            if (estado?.requiere_corte && accion !== 'reponer_corte' && !(accion === 'restaurar' && reversiblesSinCorte.includes(estado.fase))) {
                datos.set('corte', await corte());
            }
            if (accion === 'finalizar') { datos.set('comprobaciones', await comprobarPantallas(estado.smoke)); }
            const {respuesta, texto} = await fetchConLimite(url, {
                method: 'POST', credentials: 'same-origin', redirect: 'manual', body: datos,
                headers: {'X-SGCE-Actualizador': '1'},
            }, 65);
            if (!respuesta.headers.get('Content-Type')?.includes('application/json')) {
                throw new Error('El servidor no devolvió un estado. Recarga el actualizador antes de continuar.');
            }
            const resultado = JSON.parse(texto);
            if (resultado.estado) { estado = resultado.estado; }
            if (!respuesta.ok) { throw new Error(resultado.error || 'El servidor interrumpió la comprobación.'); }
            if (resultado.estado?.fase === 'revertida') { location.reload(); return; }
            continuar = true;
        } catch (error) {
            continuar = false;
            el('error-solicitud').textContent = error.name === 'AbortError'
                ? 'El servidor demoró en responder. Consulta el estado actual antes de volver a intentar.'
                : error.message;
            mostrar('error-solicitud', true);
        } finally {
            ocupado = false;
            presentar();
            for (const boton of document.querySelectorAll('button')) { boton.disabled = false; }
            agendar();
        }
    }
    el('preparar')?.addEventListener('submit', e => {
        e.preventDefault();
        ejecutar('preparar', new FormData(e.currentTarget));
    });
    el('restaurar').addEventListener('submit', e => {
        e.preventDefault();
        ejecutar('restaurar', new FormData(e.currentTarget));
    });
    el('continuar').addEventListener('click', () => ejecutar(estado.fase === 'pruebas_web' ? 'finalizar' : 'avanzar'));
    el('reponer-corte').addEventListener('click', () => ejecutar('reponer_corte'));
    el('aplicar').addEventListener('click', () => ejecutar('aplicar'));
    presentar();
})();
</script>
<?php endif; ?>
</main>
</body>
</html>
<?php
}
