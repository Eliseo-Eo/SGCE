#!/usr/bin/env python3
"""Aplica o revierte el código de un paquete SGCE con respaldo verificable."""
import argparse
from contextlib import contextmanager
import fcntl
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import shutil
import stat
import tempfile


def ruta_segura(raiz, nombre):
    relativa = PurePosixPath(nombre)
    if relativa.is_absolute() or not relativa.parts or '..' in relativa.parts:
        raise ValueError(f'Ruta inválida: {nombre}')
    destino = raiz.joinpath(*relativa.parts)
    if destino.is_symlink() or any(p.is_symlink() for p in destino.parents if p.is_relative_to(raiz)):
        raise ValueError(f'Enlace simbólico inesperado: {nombre}')
    if destino.exists() and not destino.is_file():
        raise ValueError(f'La ruta no es un archivo: {nombre}')
    return destino


def huella(archivo):
    if not archivo.exists():
        return None
    with archivo.open('rb') as flujo:
        return hashlib.file_digest(flujo, 'sha256').hexdigest()


@contextmanager
def bloquear_sitio(destino):
    descriptor = os.open(destino, os.O_RDONLY | os.O_DIRECTORY)
    try:
        try:
            fcntl.flock(descriptor, fcntl.LOCK_EX | fcntl.LOCK_NB)
        except BlockingIOError as error:
            raise ValueError('Hay otro parche o comprobación en curso sobre esta instalación.') from error
        yield
    finally:
        os.close(descriptor)


def sincronizar_directorio(directorio):
    descriptor = os.open(directorio, os.O_RDONLY | os.O_DIRECTORY)
    try:
        os.fsync(descriptor)
    finally:
        os.close(descriptor)


def copiar(origen, destino, modo):
    destino.parent.mkdir(parents=True, exist_ok=True)
    nombre = None
    try:
        with tempfile.NamedTemporaryFile(dir=destino.parent, delete=False) as temporal:
            nombre = Path(temporal.name)
            with origen.open('rb') as entrada:
                shutil.copyfileobj(entrada, temporal)
            temporal.flush()
            os.fchmod(temporal.fileno(), modo)
            os.fsync(temporal.fileno())
        nombre.replace(destino)
        sincronizar_directorio(destino.parent)
    finally:
        if nombre is not None:
            nombre.unlink(missing_ok=True)


def cargar_paquete(paquete):
    archivo = paquete / 'CAMBIOS.json'
    plan = json.loads(archivo.read_text(encoding='utf-8'))
    for ruta, cambio in plan['archivos'].items():
        if cambio['despues'] is not None:
            origen = ruta_segura(paquete / 'Produccion', ruta)
            if huella(origen) != cambio['despues']:
                raise ValueError(f'El paquete no coincide con su manifiesto: {ruta}')
    manifiesto = ruta_segura(paquete / 'Produccion', 'CHECKSUMS.sha256')
    invariantes = {}
    for linea in manifiesto.read_text(encoding='utf-8').splitlines():
        suma, nombre = linea.split('  ', 1)
        if nombre not in plan['archivos'] and not nombre.startswith('storage/'):
            invariantes[nombre] = suma
    plan['invariantes'] = invariantes
    return plan, huella(archivo)


def comprobar_destino(destino, plan, permitir_parcial):
    distintos = [nombre for nombre, suma in plan['invariantes'].items()
                 if huella(ruta_segura(destino, nombre)) != suma]
    for nombre, cambio in plan['archivos'].items():
        actual = huella(ruta_segura(destino, nombre))
        admitidos = {cambio['antes']}
        if permitir_parcial or cambio['antes'] is None:
            admitidos.add(cambio['despues'])
        if actual not in admitidos:
            distintos.append(nombre)
    if distintos:
        raise ValueError('El sitio tiene archivos distintos de la base admitida: ' + ', '.join(distintos))


def verificar_respaldo(respaldo, plan, estado):
    for nombre, cambio in plan['archivos'].items():
        anterior = estado['previos'][nombre]
        if anterior not in {cambio['antes'], cambio['despues']} or (
            cambio['antes'] is not None and anterior != cambio['antes']
        ):
            raise ValueError(f'El respaldo contiene una huella no admitida: {nombre}')
        if anterior is None:
            continue
        if huella(ruta_segura(respaldo / 'archivos', nombre)) != anterior:
            raise ValueError(f'El respaldo no coincide con la huella original: {nombre}')
        if nombre not in estado['modos']:
            raise ValueError(f'Faltan los permisos registrados: {nombre}')


def cambiar(paquete, destino, respaldo, plan, estado, revertir):
    cambios = plan['archivos']
    orden = [ruta for ruta in cambios if ruta != 'VERSION.txt'] + ['VERSION.txt']
    for nombre in orden:
        esperado = estado['previos'][nombre] if revertir else cambios[nombre]['despues']
        archivo = ruta_segura(destino, nombre)
        if huella(archivo) == esperado:
            continue
        if esperado is None:
            archivo.unlink()
            sincronizar_directorio(archivo.parent)
        else:
            raiz = respaldo / 'archivos' if revertir else paquete / 'Produccion'
            copiar(ruta_segura(raiz, nombre), archivo, estado['modos'].get(nombre, 0o644))
        if huella(archivo) != esperado:
            raise ValueError(f'La verificación posterior falló: {nombre}')


def operar(paquete, destino, respaldo, verificar, revertir):
    plan, huella_plan = cargar_paquete(paquete)
    if not destino.is_dir() or not (destino / 'VERSION.txt').is_file():
        raise ValueError('Indica la raíz de una instalación SGCE existente.')
    if respaldo.is_relative_to(destino) or destino.is_relative_to(respaldo) or respaldo.is_relative_to(paquete):
        raise ValueError('El respaldo debe quedar en una ruta privada externa al sitio y al paquete.')
    with bloquear_sitio(destino):
        return operar_bajo_bloqueo(paquete, destino, respaldo, verificar, revertir, plan, huella_plan)


def operar_bajo_bloqueo(paquete, destino, respaldo, verificar, revertir, plan, huella_plan):
    if verificar and not respaldo.exists():
        comprobar_destino(destino, plan, False)
        return 'Código 1.0.253 compatible con esta base del parche.'
    if revertir and not respaldo.is_dir():
        raise ValueError('Falta el respaldo creado por la aplicación del parche.')
    respaldo.mkdir(mode=0o700, parents=False, exist_ok=True)
    if stat.S_IMODE(respaldo.stat().st_mode) & 0o077:
        raise ValueError('La carpeta del respaldo debe tener permisos 0700.')
    with (respaldo / '.bloqueo').open('a') as bloqueo:
        fcntl.flock(bloqueo, fcntl.LOCK_EX | fcntl.LOCK_NB)
        ficha = respaldo / 'estado.json'
        if ficha.is_file():
            estado = json.loads(ficha.read_text(encoding='utf-8'))
            if estado['destino'] != str(destino) or estado['plan'] != huella_plan:
                raise ValueError('El respaldo pertenece a un sitio o a un parche diferente.')
            comprobar_destino(destino, plan, True)
        else:
            comprobar_destino(destino, plan, False)
            if verificar or revertir:
                if verificar:
                    return 'Código 1.0.253 compatible con esta base del parche.'
                raise ValueError('El respaldo no tiene un estado verificable.')
            estado = {'destino': str(destino), 'plan': huella_plan, 'modos': {}, 'previos': {}}
            for nombre in plan['archivos']:
                original = ruta_segura(destino, nombre)
                estado['previos'][nombre] = huella(original)
                if estado['previos'][nombre] is None:
                    continue
                estado['modos'][nombre] = stat.S_IMODE(original.stat().st_mode) & 0o777
                copia = ruta_segura(respaldo / 'archivos', nombre)
                copiar(original, copia, 0o600)
            verificar_respaldo(respaldo, plan, estado)
            temporal = respaldo / 'estado.tmp'
            with temporal.open('w', encoding='utf-8') as flujo:
                flujo.write(json.dumps(estado, ensure_ascii=False) + '\n')
                flujo.flush()
                os.fchmod(flujo.fileno(), 0o600)
                os.fsync(flujo.fileno())
            temporal.replace(ficha)
            sincronizar_directorio(respaldo)
        verificar_respaldo(respaldo, plan, estado)
        if verificar:
            return 'Código y respaldo compatibles con este parche.'
        cambiar(paquete, destino, respaldo, plan, estado, revertir)
        return 'Archivos 1.0.253 restaurados.' if revertir else 'Archivos 1.0.254 verificados.'


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('destino', type=Path)
    parser.add_argument('respaldo', type=Path)
    modos = parser.add_mutually_exclusive_group()
    modos.add_argument('--verificar', action='store_true')
    modos.add_argument('--revertir', action='store_true')
    args = parser.parse_args()
    try:
        print(operar(Path(__file__).resolve().parent, args.destino.resolve(), args.respaldo.resolve(),
                     args.verificar, args.revertir))
    except (OSError, ValueError, KeyError) as error:
        parser.exit(1, f'{error}\n')


if __name__ == '__main__':
    main()
