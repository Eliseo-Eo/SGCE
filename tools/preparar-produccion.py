#!/usr/bin/env python3
"""Prepara un árbol de producción de SGCE y su manifiesto SHA-256."""
import argparse
import hashlib
import os
import shutil
import subprocess
import tempfile
from pathlib import Path

RAIZ = Path(__file__).resolve().parents[1]
RAICES_PHP = {
    'ActivarCuenta.php', 'ActividadAdmin.php', 'ActividadPing.php', 'Admin.php',
    'Asistencia.php', 'AvanceAsistenciaDocente.php', 'AvanceCalificacionesDocente.php',
    'AvisosAdmin.php', 'Calificar.php', 'ConductaAdmin.php', 'ConfiguracionAdmin.php',
    'ConfirmarCorreo.php', 'ConsultaCalificaciones.php', 'ConsultaPadre.php',
    'DescargarPlaneacion.php', 'DescargarPlaneacionesZip.php', 'ExportarActividad.php',
    'ExportarAlumno.php', 'ExportarAsistencia.php', 'ExportarAsistenciaIndividual.php',
    'ExportarBoletaPublica.php', 'ExportarCalificaciones.php', 'ExportarCargaAcademica.php',
    'ExportarConducta.php', 'ExportarConductaAlumno.php', 'ExportarConsultaAsistencia.php',
    'ExportarDatosBD.php', 'ExportarErroresImportacion.php', 'ExportarHistorialAlumno.php',
    'ExportarKardexAlumno.php', 'ExportarListado.php', 'ExportarPlaneaciones.php',
    'HistorialAlumno.php', 'Importar.php', 'Instalar.php', 'Logout.php', 'Maestro.php',
    'MiCuenta.php', 'MigracionAdmin.php', 'PeriodosAdmin.php', 'Planeaciones.php',
    'PlaneacionesAdmin.php', 'RecuperarPassword.php', 'ReportesAdmin.php',
    'RespaldoBD.php', 'RespaldoCompleto.php', 'RestablecerPassword.php', 'RestaurarBD.php',
    'UsuariosAdmin.php', 'index.php',
}
RAICES_APLICACION = {'api', 'app', 'cron', 'includes', 'install', 'modules', 'public',
                     'reports', 'repositories', 'services', 'src', 'views'}
ASSETS = {
    '.css', '.js', '.woff', '.woff2', '.ttf', '.otf', '.eot',
    '.svg', '.png', '.jpg', '.jpeg', '.webp', '.gif', '.ico',
}
CONFIG = {'.htaccess', 'index.html', 'Conexion.php', 'Mysql.php', 'database.php', 'database.local.example.php'}
DOCS = {
    'docs/INSTALACION.md', 'docs/nginx/sgce-production.conf',
}
STORAGE = {'backups', 'locks', 'logs', 'planeaciones', 'tmp_uploads'}
PROTECCIONES = {'.htaccess', 'index.html'}


def incluir(ruta):
    partes = ruta.parts
    nombre = ruta.name
    carpeta = partes[0]
    if len(partes) == 1:
        return nombre in RAICES_PHP | {'.htaccess', '.user.ini', 'VERSION.txt', 'README.md'}
    if any(p.startswith('.') for p in partes[:-1]):
        return False
    if carpeta == 'config':
        return len(partes) == 2 and nombre in CONFIG
    if carpeta == 'docs':
        return ruta.as_posix() in DOCS
    if carpeta == 'tools':
        return len(partes) == 2 and nombre in PROTECCIONES
    if carpeta == 'storage':
        return nombre in PROTECCIONES and (len(partes) == 2 or (len(partes) == 3 and partes[1] in STORAGE))
    if carpeta == 'assets':
        return (partes[1] in {'css', 'js', 'media', 'vendor'}
                and not set(partes[1:-1]) & {'uploads', 'tmp', 'backups'}
                and (ruta.suffix in ASSETS or nombre in PROTECCIONES | {'LICENSE', 'LICENSE.txt', 'OFL.txt'}))
    if carpeta in RAICES_APLICACION:
        if carpeta == 'install' and partes[1].startswith('actualizador-web-'):
            return False
        return (not set(partes[1:-1]) & {'uploads', 'tmp', 'backups', 'logs', 'tests', 'dev'}
                and (nombre in PROTECCIONES or ruta.suffix == '.php' or ruta.as_posix() == 'install/SGCE.sql'))
    return False


def huella(archivo):
    suma = hashlib.sha256()
    with archivo.open('rb') as flujo:
        for bloque in iter(lambda: flujo.read(1024 * 1024), b''):
            suma.update(bloque)
    return suma.hexdigest()


def preparar(destino):
    if destino.exists() or destino.is_relative_to(RAIZ):
        raise ValueError('El destino debe ser nuevo y estar fuera del árbol de SGCE.')
    try:
        registrados = subprocess.run(['git', '-C', str(RAIZ), 'ls-files', '-z', '--cached'],
                                     check=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE).stdout
    except (OSError, subprocess.CalledProcessError) as error:
        raise ValueError('Prepara la distribución desde el repositorio Git de SGCE.') from error
    rutas = {Path(os.fsdecode(ruta)) for ruta in registrados.split(b'\0') if ruta}
    archivos = {ruta for ruta in rutas if incluir(ruta)}
    obligatorios = RAICES_PHP | DOCS | {
        'VERSION.txt', '.htaccess', '.user.ini', 'config/database.php', 'config/database.local.example.php', 'config/Mysql.php',
        'storage/.htaccess', 'tools/.htaccess', 'tools/index.html', 'install/SGCE.sql', 'install/SchemaAvisosAcademicos.php',
        'assets/css/sgce-release.css', 'assets/css/sgce-report-print.css', 'app/bootstrap.php',
    }
    faltantes = sorted(obligatorios - {p.as_posix() for p in archivos})
    if faltantes:
        raise ValueError('Faltan archivos de producción: '+', '.join(faltantes))
    if not destino.parent.is_dir():
        raise ValueError('La carpeta padre del destino debe existir.')
    with tempfile.TemporaryDirectory(prefix='.sgce-produccion-', dir=destino.parent) as temporal:
        arbol = Path(temporal)/'Produccion'
        arbol.mkdir()
        manifiesto = []
        for relativa in sorted(archivos,key=Path.as_posix):
            origen = RAIZ/relativa
            if origen.is_symlink() or any(p.is_symlink() for p in origen.parents if p != RAIZ and p.is_relative_to(RAIZ)):
                raise ValueError('Enlace simbólico inesperado: '+relativa.as_posix())
            if not origen.is_file():
                raise ValueError('Falta un archivo registrado: '+relativa.as_posix())
            copia = arbol/relativa
            copia.parent.mkdir(parents=True,exist_ok=True)
            shutil.copyfile(origen,copia)
            manifiesto.append(f'{huella(copia)}  {relativa.as_posix()}\n')
        (arbol/'CHECKSUMS.sha256').write_text(''.join(manifiesto),encoding='utf-8')
        arbol.rename(destino)
    return len(manifiesto)


def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('destino',type=Path,help='Carpeta nueva fuera del árbol fuente')
    args=parser.parse_args()
    try:
        cantidad=preparar(args.destino.resolve())
    except (OSError,ValueError) as error:
        parser.exit(1,f'{error}\n')
    print(f'{cantidad} archivos preparados; manifiesto: {args.destino}/CHECKSUMS.sha256')


if __name__ == '__main__':
    main()
