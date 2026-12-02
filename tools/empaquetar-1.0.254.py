#!/usr/bin/env python3
"""Genera la edición limpia SGCE 1.0.254 y el delta verificable desde 1.0.253."""
from pathlib import Path
import argparse
import hashlib
import io
import json
import runpy
import shutil
import tempfile
from zipfile import ZipFile, ZIP_DEFLATED

RAIZ = Path(__file__).resolve().parents[1]
REGLAS = runpy.run_path(str(RAIZ / 'tools/preparar-produccion.py'))
NOMBRE_LIMPIO = 'SGCE_v1.0.254_instalacion_limpia'
NOMBRE_PARCHE = 'SGCE_migracion_1.0.253_a_1.0.254'
NOMBRES_ZIP = ('SGCE_1.0.254_INSTALACION_LIMPIA.zip', 'SGCE_1.0.254_ACTUALIZACION_DESDE_1.0.253.zip')
FORMATO_INTERNO = b'<?php http_response_code(404); exit; __halt_compiler();'
BLOQUEO_FIJO = b'''<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^Instalar[.]php(?:/|$) - [F,L,NC]
</IfModule>

'''
ARCHIVOS_INSTALADOR = {'Instalar.php', 'install/SGCE.sql'}
RECURSOS_INSTALADOR = {'assets/js/Instalar.js', 'assets/css/sgce-installer-release.css',
                       'assets/css/sgce-installer.min.css'}
EXTRAS = {'docs/MIGRACION-1.0.254.md', 'tools/production-healthcheck.php'}
ANTIGUOS = {'install/actualizar-1.0.251.php', 'install/actualizar-1.0.253.php',
            'install/20261130-indice-historial-conducta.php'}


def hash_bytes(data):
    return hashlib.sha256(data).hexdigest()


def hash_archivo(path):
    return REGLAS['huella'](path)


def leer_base(zip_origen):
    with ZipFile(zip_origen) as exterior:
        candidatas = [n for n in exterior.namelist() if n.endswith('/actualizador-web-1.0.253/paquete.php')]
        if len(candidatas) != 1:
            raise ValueError('El ZIP de referencia no contiene el actualizador web 1.0.253 esperado.')
        contenido = exterior.read(candidatas[0])
    if not contenido.startswith(FORMATO_INTERNO):
        raise ValueError('El contenedor del ZIP de referencia no coincide.')
    with ZipFile(io.BytesIO(contenido[len(FORMATO_INTERNO):])) as interno:
        if interno.read('Produccion/VERSION.txt').strip() != b'1.0.253':
            raise ValueError('El código de referencia debe ser 1.0.253.')
        manifiesto = interno.read('Produccion/CHECKSUMS.sha256')
        filas = manifiesto.decode().splitlines()
        base = {}
        for fila in filas:
            huella, nombre = fila.split('  ', 1)
            if hash_bytes(interno.read('Produccion/' + nombre)) != huella:
                raise ValueError(f'Contenido histórico con huella diferente: {nombre}')
            if nombre in base:
                raise ValueError(f'Ruta repetida en el manifiesto histórico: {nombre}')
            base[nombre] = huella
    return base, hash_bytes(manifiesto)


def fuentes():
    candidatos = list(RAIZ.iterdir()) + [RAIZ / nombre for nombre in sorted(EXTRAS)]
    carpetas = REGLAS['RAICES_APLICACION'] | {'assets', 'config', 'docs'}
    for dir_nombre in carpetas:
        candidatos.extend((RAIZ / dir_nombre).rglob('*'))
    for subdir in ('', *REGLAS['STORAGE']):
        carpeta = RAIZ / 'storage' / subdir
        candidatos.extend(carpeta / archivo for archivo in REGLAS['PROTECCIONES'])
    resultado = {}
    for archivo in candidatos:
        if not archivo.is_file():
            continue
        ruta = archivo.relative_to(RAIZ)
        nombre = ruta.as_posix()
        if nombre not in EXTRAS and not REGLAS['incluir'](ruta):
            continue
        if nombre.startswith('install/actualizador-web-') or nombre in ANTIGUOS:
            continue
        if nombre in ('docs/ACTUALIZACION.md', 'assets/vendor/jquery/jquery.min.js'):
            continue
        if archivo.is_symlink() or any(p.is_symlink() for p in archivo.parents if p.is_relative_to(RAIZ)):
            raise ValueError(f'Enlace inesperado en el árbol de producción: {nombre}')
        resultado[nombre] = archivo
    obligatorios = EXTRAS | ARCHIVOS_INSTALADOR | {
        'install/installer/InstallerLoader.php', 'install/actualizar-1.0.254.php',
        'index.php', '.htaccess', 'VERSION.txt', 'src/Foundation/Version.php',
        'config/database.local.example.php', 'storage/.htaccess',
    }
    faltantes = obligatorios - resultado.keys()
    if faltantes:
        raise ValueError(f'Faltan archivos de producción: {", ".join(sorted(faltantes))}')
    if resultado['VERSION.txt'].read_text().strip() != '1.0.254':
        raise ValueError('La versión del código fuente debe ser 1.0.254.')
    return resultado


def copiar(origen, destino):
    destino.parent.mkdir(parents=True, exist_ok=True)
    shutil.copyfile(origen, destino)


def escribir_manifiesto(raiz):
    with (raiz / 'CHECKSUMS.sha256').open('w', encoding='utf-8') as manifiesto:
        for archivo in sorted(raiz.rglob('*')):
            if archivo.is_file() and archivo != raiz / 'CHECKSUMS.sha256':
                manifiesto.write(f'{hash_archivo(archivo)}  {archivo.relative_to(raiz).as_posix()}\n')


def generar(destino, zip_origen):
    base, manifiesto_base = leer_base(zip_origen)
    archivos = fuentes()
    if destino.exists():
        raise ValueError('El directorio de salida ya existe. Usa una ruta nueva.')
    with tempfile.TemporaryDirectory(prefix='.sgce254-', dir=destino.parent) as temporal:
        entrega = Path(temporal) / 'entrega'
        entrega.mkdir(mode=0o700)
        (entrega / '.htaccess').write_text('Require all denied\n', encoding='utf-8')
        limpio = entrega / NOMBRE_LIMPIO
        parche = entrega / NOMBRE_PARCHE
        for nombre, origen in archivos.items():
            if nombre == 'install/actualizar-1.0.254.php':
                continue
            copiar(origen, limpio / nombre)
        rewrite = limpio / '.htaccess'
        datos = rewrite.read_bytes()
        if not datos.startswith(BLOQUEO_FIJO):
            raise ValueError('No se reconoció el bloqueo de instalación del sitio activo.')
        rewrite.write_bytes(datos[len(BLOQUEO_FIJO):])
        escribir_manifiesto(limpio)

        objetivo = {n: hash_archivo(p) for n, p in archivos.items()
                    if n not in ARCHIVOS_INSTALADOR | RECURSOS_INSTALADOR and not n.startswith('install/installer/')}
        cambios = {}
        for nombre in sorted(base.keys() | objetivo.keys()):
            if nombre.startswith('storage/'):
                continue
            antes, despues = base.get(nombre), objetivo.get(nombre)
            if antes == despues:
                continue
            cambios[nombre] = {'antes': antes, 'despues': despues}
            if despues is not None:
                copiar(archivos[nombre], parche / 'Produccion' / nombre)
        manifiesto_parche = parche / 'Produccion/CHECKSUMS.sha256'
        archivos_finales = {n: h for n, h in objetivo.items() if not n.startswith('storage/')}
        archivos_finales.update({n: h for n, h in base.items() if n.startswith('storage/')})
        manifiesto_parche.write_text(''.join(f'{h}  {n}\n' for n, h in sorted(archivos_finales.items())),
                                     encoding='utf-8')
        cambios['CHECKSUMS.sha256'] = {'antes': manifiesto_base, 'despues': hash_archivo(manifiesto_parche)}
        copiar(RAIZ / 'docs/MIGRACION-1.0.254.md', parche / 'MIGRACION.md')
        copiar(RAIZ / 'tools/aplicar-parche-produccion.py', parche / 'aplicar-archivos.py')
        (parche / 'CAMBIOS.json').write_text(json.dumps(
            {'origen': '1.0.253', 'destino': '1.0.254', 'referencia_sha256': hash_archivo(zip_origen),
             'archivos': cambios}, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
        escribir_manifiesto(parche)
        for carpeta, zip_nombre in zip((limpio, parche), NOMBRES_ZIP):
            ruta_zip = entrega / zip_nombre
            with ZipFile(ruta_zip, 'w', compression=ZIP_DEFLATED, compresslevel=9) as z:
                for archivo in sorted(carpeta.rglob('*')):
                    if archivo.is_file():
                        z.write(archivo, archivo.relative_to(entrega))
            with ZipFile(ruta_zip) as z:
                if z.testzip() is not None:
                    raise ValueError(f'Integridad ZIP incorrecta: {zip_nombre}')
        (entrega / 'SHA256SUMS.txt').write_text(''.join(f'{hash_archivo(entrega / n)}  {n}\n'
                                                       for n in NOMBRES_ZIP), encoding='utf-8')
        entrega.rename(destino)
    print(f'Paquetes generados. {len(cambios)} cambios de ruta en el parche.')


if __name__ == '__main__':
    cli = argparse.ArgumentParser(description=__doc__)
    cli.add_argument('destino', type=Path)
    cli.add_argument('--referencia', type=Path, default=RAIZ / 'SGCE_1.0.253_ACTUALIZACION_WEB.zip')
    args = cli.parse_args()
    try:
        generar(args.destino.resolve(), args.referencia.resolve())
    except (OSError, KeyError, ValueError) as error:
        cli.exit(1, f'{error}\n')
