#!/usr/bin/env python3
import csv
from pathlib import Path

base = Path(__file__).resolve().parent / 'reportes'
origin = base / 'selectores-clases-ids.tsv'
prefixes = (
    'SgceCronCard--', 'SgceInstallerCheck', 'SgceReportExport',
    'SgceStats', 'DashboardStatusPill', 'DashboardKpiCard',
    'DashboardRisk', 'SgceConductaFilaEstado', 'SgceCaptureStatus',
)
values = {
    'StatusNeutral', 'StatusWarning', 'StatusOk',
    'KpiGold', 'KpiGreen', 'KpiCyan', 'KpiBlue', 'KpiAttendance', 'KpiSoftRed',
    'bg-warning', 'text-dark', 'bg-danger', 'bg-info',
    'text-success', 'fw-bold', 'text-muted',
    'IsCORRECTO', 'IsFALLO', 'IsEJECUTANDO', 'IsATRASADO', 'IsSIN_EJECUCIONES',
    'SgceCalendarUnset', 'SgceCalendarUpcoming', 'SgceCalendarOpen',
    'SgceCalendarClosed', 'SgceCalendarDisabled',
    'page-item', 'page-link', 'active', 'disabled', 'SgcePagerDots',
}
with origin.open(newline='', encoding='utf-8') as handle:
    reader = csv.DictReader(handle, delimiter='\t')
    fields = reader.fieldnames
    rows = list(reader)

protected = []
remaining = []
for row in rows:
    name = row['selector'][1:]
    matches = [prefix for prefix in prefixes if prefix in name]
    if name in values:
        matches.append('valor de variable o paginación')
    if matches:
        protected.append({**row, 'motivo de protección': ', '.join(matches)})
    elif row['clasificación'] == 'SIN USO PROBABLE':
        remaining.append(row)

def write(name, columns, items):
    with (base / name).open('w', newline='', encoding='utf-8') as handle:
        writer = csv.DictWriter(handle, fieldnames=columns, delimiter='\t', lineterminator='\n')
        writer.writeheader()
        writer.writerows(items)

write('selectores-dudosos-protegidos.tsv', fields + ['motivo de protección'], protected)
write('selectores-sin-uso-revisado.tsv', fields, remaining)
print('Protegidos únicos:', len({r['selector'] for r in protected}))
print('Protegidos antes considerados sin uso:', len({r['selector'] for r in protected if r['clasificación'] == 'SIN USO PROBABLE'}))
print('Candidatos restantes únicos:', len({r['selector'] for r in remaining}))
