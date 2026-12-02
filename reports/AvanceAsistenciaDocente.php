<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/SGCE_ServiceLoader.php';
$Usuario = VerificarSesionCookie($Pdo);
if (!$Usuario) { header('Location: index.php'); exit; }
SgceExigirPermiso($Usuario, 'reportes', 'No tienes permiso para consultar reportes.');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }
$CicloId = (int)($_GET['CicloId'] ?? 0);
$MaestroId = (int)($_GET['MaestroId'] ?? 0);
$Desde = trim((string)($_GET['FechaInicio'] ?? ''));
$Hasta = trim((string)($_GET['FechaFin'] ?? ''));
$Formato = (string)($_GET['Formato'] ?? 'Ver');
if ($CicloId <= 0 || $MaestroId <= 0 || !SgceValidarRangoFechaYmd($Desde, $Hasta, 370) || !in_array($Formato, ['Ver','Excel','Pdf','Imprimir'], true)) {
    http_response_code(400); exit('Selecciona docente, ciclo y fechas válidas, con un rango máximo de 370 días.');
}
$CicloStmt = $Pdo->prepare('SELECT Nombre FROM CiclosEscolares WHERE Id=?');
$CicloStmt->execute([$CicloId]);
$Ciclo = $CicloStmt->fetchColumn();
$DocenteStmt = $Pdo->prepare("SELECT NombreCompleto FROM Usuarios WHERE Id=? AND Rol='maestro'");
$DocenteStmt->execute([$MaestroId]);
$Docente = $DocenteStmt->fetchColumn();
if ($Ciclo === false || $Docente === false) { http_response_code(400); exit('El ciclo o el docente no son válidos.'); }
$Tabla = SgceAsistenciaOrigenLectura($Pdo, $CicloId, Desde: $Desde, Hasta: $Hasta);
$Stmt = $Pdo->prepare("SELECT A.Id, A.MateriaNombre, G.Grado, G.Grupo, G.Turno, COUNT(DISTINCT S.FechaDia) AS Dias, MAX(S.FechaDia) AS Ultima
    FROM Asignaciones A JOIN Grupos G ON G.Id=A.GrupoId AND G.CicloId=A.CicloId
    LEFT JOIN {$Tabla} S ON S.CicloId=A.CicloId AND S.AsignacionId=A.Id AND S.FechaDia BETWEEN ? AND ?
    WHERE A.CicloId=? AND A.MaestroId=? AND A.Activo=1 AND G.Activo=1
    GROUP BY A.Id,A.MateriaNombre,G.Grado,G.Grupo,G.Turno ORDER BY G.Turno,G.Grado,G.Grupo,A.MateriaNombre,A.Id");
$Stmt->execute([$Desde,$Hasta,$CicloId,$MaestroId]);
$Filas=[]; $ConPases=0; $SinPases=0;
foreach ($Stmt->fetchAll(PDO::FETCH_ASSOC) as $R) {
    $Dias=(int)$R['Dias'];
    if ($Dias > 0) { $ConPases++; } else { $SinPases++; }
    $Filas[]=['Grupo'=>trim($R['Grado'].' '.$R['Grupo'].' '.$R['Turno']), 'Materia'=>$R['MateriaNombre'], 'Dias'=>$Dias, 'Ultima'=>$R['Ultima'] ?: 'Sin registro', 'Estado'=>$Dias ? 'Con registros' : 'Sin registros'];
}
$Columnas=[['key'=>'Grupo','label'=>'Grupo','pdf_width'=>110,'excel_width'=>22],['key'=>'Materia','label'=>'Materia','pdf_width'=>190,'excel_width'=>32],['key'=>'Dias','label'=>'Días registrados','pdf_width'=>100,'excel_width'=>20],['key'=>'Ultima','label'=>'Último pase','pdf_width'=>100,'excel_width'=>18],['key'=>'Estado','label'=>'Estado','pdf_width'=>110,'excel_width'=>20]];
$Titulo='Avance de asistencia por docente';
$Subtitulo=$Docente.' · '.$Ciclo.' · '.$Desde.' a '.$Hasta.' · Con registros: '.$ConPases.' · Sin registros: '.$SinPases;
$Nota='Asignaciones activas actualmente vinculadas al docente. Los registros pertenecen a la asignación y no identifican quién capturó cada pase. Sin registros no implica clases omitidas.';
if ($Formato !== 'Ver') { SgceReporteResponder($Pdo,$Usuario,$Formato,$Titulo,$Subtitulo.' · '.$Nota,$Columnas,$Filas,'SGCE_Avance_Asistencia','L','Asistencia','AVANCE_ASISTENCIA'); exit; }
$H=static fn($V)=>htmlspecialchars((string)$V,ENT_QUOTES,'UTF-8');
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $H($Titulo) ?></title><style nonce="<?= $H(function_exists('SgceCspNonce') ? SgceCspNonce() : '') ?>">body{font:15px Arial,sans-serif;color:#1e293b;background:#f4f6fa;margin:0;padding:24px}.reporte{max-width:1050px;margin:auto;background:white;padding:24px;border:1px solid #dbe3ed;border-radius:14px}h1{font-size:23px;margin:0 0 8px}p{line-height:1.5}.tabla{overflow-x:auto}table{border-collapse:collapse;width:100%}th,td{text-align:left;padding:10px;border-bottom:1px solid #e2e8f0}th{background:#f1f5f9}tbody tr:nth-child(even){background:#f8fafc}.resumen{color:#475569}.acciones{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}.acciones a{border:1px solid #ddd6fe;background:#f5f3ff;color:#5b21b6;border-radius:8px;padding:10px 14px;text-decoration:none;font-weight:700}</style></head><body><main class="reporte"><h1><?= $H($Titulo) ?></h1><p class="resumen"><?= $H($Subtitulo) ?></p><p><?= $H($Nota) ?></p><nav class="acciones" aria-label="Exportar reporte"><?php foreach(['Excel'=>'Excel','Pdf'=>'PDF','Imprimir'=>'Imprimir'] as $Valor=>$Etiqueta): ?><a target="_blank" rel="noopener noreferrer" href="?<?= $H(http_build_query(['CicloId'=>$CicloId,'MaestroId'=>$MaestroId,'FechaInicio'=>$Desde,'FechaFin'=>$Hasta,'Formato'=>$Valor])) ?>"><?= $H($Etiqueta) ?></a><?php endforeach; ?></nav><div class="tabla"><table><thead><tr><?php foreach($Columnas as $Columna): ?><th><?= $H($Columna['label']) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($Filas as $Fila): ?><tr><?php foreach($Columnas as $Columna): ?><td><?= $H($Fila[$Columna['key']]) ?></td><?php endforeach; ?></tr><?php endforeach; ?><?php if(!$Filas): ?><tr><td colspan="5">Sin asignaciones activas para este docente y ciclo.</td></tr><?php endif; ?></tbody></table></div></main></body></html>
