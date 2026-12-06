<?php
if (!defined('SGCE_APP')) { http_response_code(403); exit('Acceso directo no permitido.'); }
require_once dirname(__DIR__) . '/config/Conexion.php';
require_once dirname(__DIR__) . '/services/SGCE_ServiceLoader.php';

$UserSession = VerificarSesionCookie($Pdo);
if (!$UserSession) { header('Location: index.php'); exit; }

$Entidad = strtolower(trim((string)($_GET['Entidad'] ?? '')));
$Formato = SgceReporteFormato($_GET['Formato'] ?? 'Pdf');
$Permitidas = ['alumnos','docentes','grupos','materias','asignaciones','usuarios','bitacora'];
if (!in_array($Entidad, $Permitidas, true)) { http_response_code(400); exit('Reporte no válido.'); }
if ($Entidad === 'usuarios') { SgceExigirPermiso($UserSession, 'usuarios', 'Solo el administrador puede exportar usuarios.'); }
elseif ($Entidad === 'bitacora') { SgceExigirPermiso($UserSession, 'bitacora', 'Solo el administrador puede exportar la bitácora.'); }
else { SgceExigirPermiso($UserSession, 'reportes', 'No tienes permiso para exportar reportes administrativos.'); }
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$Ciclo = SgceCicloActivo($Pdo);
$CicloNombre = (string)($Ciclo['Nombre'] ?? '');
$Filas=[];$Columnas=[];$Titulo='';$Extra='';$Archivo='Reporte_SGCE';$Orientacion='L';$Hoja='Reporte';

switch ($Entidad) {
    case 'alumnos':
        RegistrarBitacora($Pdo, $UserSession, 'EXPORTAR_REPORTE', 'ALUMNOS', null, strtoupper($Formato) . ' · Padrón de alumnos');
        $Pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $Pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
        $TotalAlumnos = SgceRepoAlumnoContar($Pdo, SgceRepoAlumnoFiltros($_GET));
        $Filas = SgceRepoReporteAlumnos($Pdo, $_GET);
        $Columnas=[['key'=>'Matricula','label'=>'Matrícula','pdf_width'=>95,'excel_width'=>18],['key'=>'Alumno','label'=>'Alumno','pdf_width'=>300,'excel_width'=>42],['key'=>'Etapa','label'=>'Etapa','pdf_width'=>110,'excel_width'=>18],['key'=>'Grupo','label'=>'Grupo','pdf_width'=>80,'excel_width'=>12],['key'=>'Turno','label'=>'Turno','pdf_width'=>135,'excel_width'=>18]];
        $Titulo='PADRÓN DE ALUMNOS';$Archivo='SGCE_Alumnos';$Hoja='Alumnos';$Extra=$TotalAlumnos.' alumno(s)';
        break;
    case 'docentes':
        $Data=SgceRepoReporteDocentes($Pdo,$_GET);
        foreach($Data as $R){$Filas[]=['Docente'=>(string)$R['NombreCompleto'],'Usuario'=>(string)$R['Username'],'Asignaciones'=>(int)$R['Asignaciones'],'Horas'=>(float)$R['HorasSemana']];}
        $Columnas=[['key'=>'Docente','label'=>'Docente','pdf_width'=>360,'excel_width'=>42],['key'=>'Usuario','label'=>'Usuario','pdf_width'=>180,'excel_width'=>24],['key'=>'Asignaciones','label'=>'Asignaciones','pdf_width'=>90,'excel_width'=>14],['key'=>'Horas','label'=>'Horas/semana','pdf_width'=>90,'excel_width'=>14]];
        $Titulo='DOCENTES REGISTRADOS';$Archivo='SGCE_Docentes';$Hoja='Docentes';$Extra=count($Filas).' docente(s)';
        break;
    case 'grupos':
        $Data=SgceRepoReporteGrupos($Pdo,$_GET);
        foreach($Data as $R){$Filas[]=['Etapa'=>(string)($R['EtapaNombre']?:$R['Grado']),'Grupo'=>(string)$R['Grupo'],'Turno'=>(string)$R['Turno'],'Alumnos'=>(int)$R['Alumnos'],'Materias'=>(int)$R['Materias'],'Horas'=>(float)$R['Horas']];}
        $Columnas=[['key'=>'Etapa','label'=>'Etapa','pdf_width'=>170,'excel_width'=>20],['key'=>'Grupo','label'=>'Grupo','pdf_width'=>90,'excel_width'=>12],['key'=>'Turno','label'=>'Turno','pdf_width'=>150,'excel_width'=>18],['key'=>'Alumnos','label'=>'Alumnos','pdf_width'=>100,'excel_width'=>12],['key'=>'Materias','label'=>'Materias','pdf_width'=>100,'excel_width'=>12],['key'=>'Horas','label'=>'Horas','pdf_width'=>110,'excel_width'=>12]];
        $Titulo='GRUPOS';$Archivo='SGCE_Grupos';$Hoja='Grupos';$Extra=count($Filas).' grupo(s)';
        break;
    case 'materias':
        $Data=SgceRepoReporteMaterias($Pdo,$_GET);
        foreach($Data as $R){$Filas[]=['Materia'=>(string)$R['MateriaNombre'],'Etapa'=>(string)($R['EtapaNombre']?:$R['Grado']),'Grupo'=>(string)$R['Grupo'],'Turno'=>(string)$R['Turno'],'Horas'=>(float)$R['HorasSemana'],'Estado'=>(string)$R['Estado'],'Docente'=>(string)$R['Docente']];}
        $Columnas=[['key'=>'Materia','label'=>'Materia','pdf_width'=>190,'excel_width'=>30],['key'=>'Etapa','label'=>'Etapa','pdf_width'=>90,'excel_width'=>15],['key'=>'Grupo','label'=>'Grupo','pdf_width'=>55,'excel_width'=>10],['key'=>'Turno','label'=>'Turno','pdf_width'=>90,'excel_width'=>16],['key'=>'Horas','label'=>'Horas','pdf_width'=>55,'excel_width'=>10],['key'=>'Estado','label'=>'Estado','pdf_width'=>80,'excel_width'=>14],['key'=>'Docente','label'=>'Docente','pdf_width'=>160,'excel_width'=>35]];
        $Titulo='MATERIAS POR GRUPO';$Archivo='SGCE_Materias';$Hoja='Materias';$Extra=count($Filas).' materia(s)-grupo';
        break;
    case 'asignaciones':
        $Data=SgceRepoReporteAsignaciones($Pdo,$_GET);
        $Horas=0;
        foreach($Data as $R){$Horas+=(float)$R['HorasSemana'];$Filas[]=['Docente'=>(string)$R['Maestro'],'Usuario'=>(string)$R['Username'],'Materia'=>(string)$R['MateriaNombre'],'Etapa'=>(string)($R['EtapaNombre']?:$R['Grado']),'Grupo'=>(string)$R['Grupo'],'Turno'=>(string)$R['Turno'],'Horas'=>(float)$R['HorasSemana']];}
        $Columnas=[['key'=>'Docente','label'=>'Docente','pdf_width'=>185,'excel_width'=>38],['key'=>'Usuario','label'=>'Usuario','pdf_width'=>100,'excel_width'=>22],['key'=>'Materia','label'=>'Materia','pdf_width'=>150,'excel_width'=>28],['key'=>'Etapa','label'=>'Etapa','pdf_width'=>70,'excel_width'=>14],['key'=>'Grupo','label'=>'Grupo','pdf_width'=>50,'excel_width'=>10],['key'=>'Turno','label'=>'Turno','pdf_width'=>85,'excel_width'=>16],['key'=>'Horas','label'=>'Horas','pdf_width'=>80,'excel_width'=>10]];
        $Titulo='ASIGNACIONES ACADÉMICAS';$Archivo='SGCE_Asignaciones';$Hoja='Asignaciones';$Extra=count($Filas).' asignación(es) · '.rtrim(rtrim(number_format($Horas,1,'.',''),'0'),'.').' h/semana';
        break;
    case 'usuarios':
        $Data=SgceRepoReporteUsuarios($Pdo,$_GET);
        foreach($Data as $R){$Correo=!empty($R['Correo'])?(function_exists('SgceCuentaCorreoMascara')?SgceCuentaCorreoMascara((string)$R['Correo']):'VERIFICADO'):'—';$Seg=!empty($R['CorreoVerificadoEn'])?'VERIFICADO':((int)($R['DebeCompletarCuenta']??0)===1?'ACTIVACIÓN PENDIENTE':'SIN CORREO');$Filas[]=['Nombre'=>(string)$R['NombreCompleto'],'Usuario'=>(string)$R['Username'],'Rol'=>strtoupper((string)$R['Rol']),'Correo'=>$Correo,'Seguridad'=>$Seg,'Estado'=>(int)$R['Activo']===1?'ACTIVO':'INACTIVO'];}
        $Columnas=[['key'=>'Nombre','label'=>'Nombre','pdf_width'=>205,'excel_width'=>38],['key'=>'Usuario','label'=>'Usuario','pdf_width'=>115,'excel_width'=>24],['key'=>'Rol','label'=>'Rol','pdf_width'=>90,'excel_width'=>18],['key'=>'Correo','label'=>'Correo','pdf_width'=>130,'excel_width'=>28],['key'=>'Seguridad','label'=>'Seguridad','pdf_width'=>110,'excel_width'=>22],['key'=>'Estado','label'=>'Estado','pdf_width'=>70,'excel_width'=>14]];
        $Titulo='USUARIOS Y ROLES';$Archivo='SGCE_Usuarios';$Hoja='Usuarios';$Extra=count($Filas).' cuenta(s) · correos enmascarados';
        break;
    case 'bitacora':
        $TopeId = (string)$Pdo->query('SELECT COALESCE(MAX(Id), 0) FROM BitacoraMovimientos')->fetchColumn();
        RegistrarBitacora($Pdo, $UserSession, 'EXPORTAR_REPORTE', 'BITACORA', null, strtoupper($Formato) . ' · Bitácora de movimientos');
        $Pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $Pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
        $FiltrosBitacora = SgceRepoBitacoraFiltros($Pdo, $_GET);
        $TotalBitacora = SgceRepoBitacoraContar($Pdo, $FiltrosBitacora, $TopeId);
        $Filas = (static function () use ($Pdo, $FiltrosBitacora, $TopeId): Generator {
            $Cursor = null;
            do {
                $Lote = SgceRepoReporteBitacora($Pdo, $FiltrosBitacora, $TopeId, $Cursor);
                foreach ($Lote as $R) {
                    $Cursor = ['fecha' => (string)$R['FechaRegistro'], 'id' => (string)$R['Id']];
                    yield ['Fecha'=>date('d/m/Y H:i', strtotime((string)$R['FechaRegistro'])),
                        'Usuario'=>(string)$R['Usuario'], 'Rol'=>strtoupper((string)$R['Rol']), 'Accion'=>(string)$R['Accion'],
                        'Tabla'=>(string)$R['TablaAfectada'], 'Registro'=>(string)$R['RegistroId'],
                        'Detalle'=>(string)$R['Detalle'], 'IP'=>(string)$R['Ip']];
                }
            } while (count($Lote) === 500);
        })();
        $Columnas=[['key'=>'Fecha','label'=>'Fecha','pdf_width'=>80,'excel_width'=>19],['key'=>'Usuario','label'=>'Usuario','pdf_width'=>109,'excel_width'=>29],['key'=>'Rol','label'=>'Rol','pdf_width'=>56,'excel_width'=>14],['key'=>'Accion','label'=>'Acción','pdf_width'=>115,'excel_width'=>26],['key'=>'Tabla','label'=>'Tabla','pdf_width'=>73,'excel_width'=>18],['key'=>'Registro','label'=>'Registro','pdf_width'=>48,'excel_width'=>12],['key'=>'Detalle','label'=>'Detalle','pdf_width'=>168,'excel_width'=>43],['key'=>'IP','label'=>'IP','pdf_width'=>71,'excel_width'=>19]];
        $Titulo='BITÁCORA DE MOVIMIENTOS';$Archivo='SGCE_Bitacora';$Hoja='Bitacora';$Extra=$TotalBitacora.' movimiento(s)';
        break;
}

$CicloSubId=max(0,(int)($_GET['CicloIdFiltro']??0));
$Sub=SgceReporteSubtituloCiclo($Pdo,$Extra,$CicloSubId);
SgceReporteResponder($Pdo,$UserSession,$Formato,$Titulo,$Sub,$Columnas,$Filas,$Archivo,$Orientacion,$Hoja,strtoupper($Entidad), Total: $TotalAlumnos ?? $TotalBitacora ?? null);
