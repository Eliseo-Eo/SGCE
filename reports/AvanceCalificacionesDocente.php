<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/SGCE_ServiceLoader.php';

$Usuario = VerificarSesionCookie($Pdo);
if (!$Usuario) { header('Location: index.php'); exit; }
SgceExigirPermiso($Usuario, 'reportes', 'No tienes permiso para consultar reportes.');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$CicloId = (int)($_GET['CicloId'] ?? 0);
$PeriodoId = (int)($_GET['PeriodoId'] ?? 0);
$MaestroId = (int)($_GET['MaestroId'] ?? 0);
$Formato = (string)($_GET['Formato'] ?? 'Ver');
if ($CicloId <= 0 || $PeriodoId <= 0 || $MaestroId <= 0 || !in_array($Formato, ['Ver', 'Excel', 'Pdf', 'Imprimir'], true)) {
    http_response_code(400); exit('Selecciona ciclo, periodo, docente y formato válidos.');
}
$PeriodoStmt = $Pdo->prepare('SELECT P.Nombre, P.OfertaId, C.Nombre AS Ciclo FROM PeriodosEvaluacion P JOIN CiclosEscolares C ON C.Id=P.CicloId WHERE P.Id=? AND P.CicloId=? AND P.Activo=1');
$PeriodoStmt->execute([$PeriodoId, $CicloId]);
$Periodo = $PeriodoStmt->fetch(PDO::FETCH_ASSOC);
$DocenteStmt = $Pdo->prepare("SELECT NombreCompleto FROM Usuarios WHERE Id=? AND Rol='maestro'");
$DocenteStmt->execute([$MaestroId]);
$Docente = $DocenteStmt->fetchColumn();
if (!$Periodo || $Docente === false) { http_response_code(400); exit('El periodo o el docente no son válidos para la consulta.'); }
$Stmt = $Pdo->prepare("SELECT A.Id, A.MateriaNombre, G.Grado, G.Grupo, G.Turno,
    COUNT(DISTINCT Al.Id) AS Esperados,
    COUNT(DISTINCT CASE WHEN C.Calificacion IS NOT NULL THEN Al.Id END) AS Capturados
    FROM Asignaciones A
    JOIN Grupos G ON G.Id=A.GrupoId AND G.CicloId=A.CicloId
    LEFT JOIN AlumnoInscripciones AI ON AI.CicloId=A.CicloId AND AI.GrupoId=G.Id AND AI.Estado='INSCRITO'
    LEFT JOIN Alumnos Al ON Al.Id=AI.AlumnoId AND Al.Activo=1
    LEFT JOIN Calificaciones C ON C.AlumnoId=Al.Id AND C.AsignacionId=A.Id AND C.PeriodoId=?
    WHERE A.CicloId=? AND A.MaestroId=? AND G.OfertaId=? AND A.Activo=1 AND G.Activo=1
    GROUP BY A.Id, A.MateriaNombre, G.Grado, G.Grupo, G.Turno
    ORDER BY G.Turno, G.Grado, G.Grupo, A.MateriaNombre, A.Id");
$Stmt->execute([$PeriodoId, $CicloId, $MaestroId, (int)$Periodo['OfertaId']]);
$Filas = [];
$Totales = ['Completo'=>0, 'Parcial'=>0, 'Sin capturar'=>0, 'Sin alumnos'=>0];
foreach ($Stmt->fetchAll(PDO::FETCH_ASSOC) as $R) {
    $Esperados = (int)$R['Esperados']; $Capturados = (int)$R['Capturados'];
    $Estado = $Esperados === 0 ? 'Sin alumnos' : ($Capturados === 0 ? 'Sin capturar' : ($Capturados >= $Esperados ? 'Completo' : 'Parcial'));
    $Totales[$Estado]++;
    $Filas[] = ['Grupo'=>trim($R['Grado'].' '.$R['Grupo'].' '.$R['Turno']), 'Materia'=>$R['MateriaNombre'], 'Esperados'=>$Esperados, 'Capturados'=>$Capturados, 'Faltantes'=>max(0, $Esperados-$Capturados), 'Estado'=>$Estado];
}
$Columnas = [
    ['key'=>'Grupo','label'=>'Grupo','pdf_width'=>110,'excel_width'=>22],
    ['key'=>'Materia','label'=>'Materia','pdf_width'=>180,'excel_width'=>32],
    ['key'=>'Esperados','label'=>'Alumnos','pdf_width'=>70,'excel_width'=>12],
    ['key'=>'Capturados','label'=>'Capturadas','pdf_width'=>80,'excel_width'=>14],
    ['key'=>'Faltantes','label'=>'Faltantes','pdf_width'=>75,'excel_width'=>12],
    ['key'=>'Estado','label'=>'Estado','pdf_width'=>95,'excel_width'=>18],
];
$Titulo = 'Avance de calificaciones por docente';
$Subtitulo = $Docente.' · '.$Periodo['Ciclo'].' · '.$Periodo['Nombre'].' · Completos: '.$Totales['Completo'].' · Parciales: '.$Totales['Parcial'].' · Sin capturar: '.$Totales['Sin capturar'].' · Sin alumnos: '.$Totales['Sin alumnos'];
if ($Formato !== 'Ver') {
    SgceReporteResponder($Pdo, $Usuario, $Formato, $Titulo, $Subtitulo, $Columnas, $Filas, 'SGCE_Avance_Calificaciones', 'L', 'Avance', 'AVANCE_CALIFICACIONES');
    exit;
}
$H = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $H($Titulo) ?></title><style nonce="<?= $H(function_exists('SgceCspNonce') ? SgceCspNonce() : '') ?>">body{font:15px Arial,sans-serif;color:#1e293b;background:#f4f6fa;margin:0;padding:24px}.reporte{max-width:1050px;margin:auto;background:white;padding:24px;border:1px solid #dbe3ed;border-radius:14px}h1{font-size:23px;margin:0 0 8px}p{line-height:1.5}.tabla{overflow-x:auto}table{border-collapse:collapse;width:100%}th,td{text-align:left;padding:10px;border-bottom:1px solid #e2e8f0}th{background:#f1f5f9}tbody tr:nth-child(even){background:#f8fafc}.resumen{color:#475569}.acciones{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.acciones a{border:1px solid #ddd6fe;background:#f5f3ff;color:#5b21b6;border-radius:8px;padding:10px 14px;text-decoration:none;font-weight:700}</style></head><body><main class="reporte"><h1><?= $H($Titulo) ?></h1><p class="resumen"><?= $H($Subtitulo) ?></p><p>Asignaciones y grupos activos de la oferta del periodo. La captura se calcula sobre alumnos activos inscritos actualmente.</p><nav class="acciones" aria-label="Exportar reporte"><?php foreach(['Excel'=>'Excel','Pdf'=>'PDF','Imprimir'=>'Imprimir'] as $Valor=>$Etiqueta): ?><a target="_blank" rel="noopener noreferrer" href="?<?= $H(http_build_query(['CicloId'=>$CicloId,'PeriodoId'=>$PeriodoId,'MaestroId'=>$MaestroId,'Formato'=>$Valor])) ?>"><?= $H($Etiqueta) ?></a><?php endforeach; ?></nav><div class="tabla"><table><thead><tr><?php foreach($Columnas as $Columna): ?><th><?= $H($Columna['label']) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($Filas as $Fila): ?><tr><?php foreach($Columnas as $Columna): ?><td><?= $H($Fila[$Columna['key']]) ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if(!$Filas): ?><tr><td colspan="6">Sin asignaciones activas para este docente y periodo.</td></tr><?php endif; ?></tbody></table></div></main></body></html>
