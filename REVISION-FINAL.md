# Revisión CSS: avance estático

**Alcance incompleto.** Este documento reúne un primer inventario automatizado; no acredita homologación en todas las pantallas ni autoriza eliminar código. No se abrió navegador ni se modificaron archivos de aplicación. Las listas anteriores pueden estar desactualizadas.

## Cifras de este barrido

- 9 hojas CSS editables y 179 archivos de código candidatos; 5044 apariciones de `!important` en hojas editables.
- 151 clases literales sin selector propio literal detectado (incluye Bootstrap y otros proveedores); 46 con coincidencia en JavaScript. No son candidatos de borrado automático.
- 272 archivos candidatos de respaldo, documentación o herramientas inventariados, sin prejuzgar su distribución.

La línea base detallada está en `tools/reportes/base-antes.txt`; el inventario de archivos y tamaños en `tools/reportes/revision-archivos-candidatos.tsv`. El inventario de archivos no verifica referencias ni determina si los SQL contienen datos.

## Estándar y límites

`assets/css/sgce-release.css:852` define guardar verde #dcfce7/#86efac/#166534; `:859` editar azul #eff6ff/#bfdbfe/#1e40af; `:866` variante de peligro #fff1f2/#fecdd3/#9f1239. Acciones de fila alrededor de :1043; exportación :1329; limpiar :1499; modal compartida desde :3570. Los números de línea pueden variar: comprobar antes de intervenir. La coincidencia de clases no prueba estilo calculado.

## Cobertura por pantalla

La matriz detallada por componente con evidencia aún no está terminada. Todas las pantallas siguientes quedan **SIN VERIFICAR**, no se presume que cumplan o desvíen:

- [ ] Panel principal: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Maestros: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Grupos: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Materias: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Alumnos: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Expedientes: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Asignaciones: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Bitácora: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Avisos: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Periodos: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Conducta: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Reportes: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Actividad: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Planeaciones administración: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Usuarios y roles: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Respaldos: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Migración: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Configuración: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Portal docente: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Asistencia: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Calificaciones: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Planeaciones docente: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Mi cuenta: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Activar cuenta: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Confirmar correo: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Recuperar contraseña: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Restablecer contraseña: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Login: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Consulta de asistencia: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Consulta de calificaciones: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Instalador: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Errores y acceso denegado: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.
- [ ] Modales: comprobar encabezado, botones, formularios, tabla, estados, móvil y modales aplicables.

## Riesgos y hallazgos

- **ALTO:** selectores dinámicos, Bootstrap, ganchos JS y la lista `tools/reportes/selectores-dudosos-protegidos.tsv` están protegidos. El barrido inverso no distingue todos los casos dinámicos o clases de terceros.
- **ALTO:** las hojas minificadas son fuentes activas sin reconstrucción completa documentada (`CSS-AUDITORIA.md`); no editar ni eliminar por esta revisión.
- **MEDIO:** clases históricas y reglas repetidas pueden convivir intencionalmente por cascada o viewport. Ver inventarios históricos en `tools/reportes/`, sujetos a actualización.
- **BAJO:** respaldos y notas internas son candidatos a exclusión de un paquete de producción solo después de verificar dependencias y política de distribución; no se ha realizado esa verificación.
- `CHECKSUMS.sha256` y `VERSION.txt`: uso y efectos de cambiarlos pendientes de comprobación; no alterar.

## Lotes propuestos (pendientes de validación)

1. **Bajo:** inventariar y revisar comentarios/documentos y exclusiones de empaquetado; sin borrar.
2. **Medio:** analizar duplicados y reglas sin uso con contexto, carga y referencias dinámicas; comparar pantallas afectadas.
3. **Alto:** homologar por pantalla, conservando funcionalidades y comprobando formularios, responsive y estados.
4. **Alto:** revisar bundles, instalación, integridad y generación reproducible antes de cualquier retiro.

## Pruebas manuales

Para cada pantalla listada: abrir en escritorio y móvil; comprobar botones, campos, búsqueda y estados vacíos; abrir modales y cerrar con teclado; verificar visualmente y ejecutar acciones sobre datos de prueba. Para asistencia y calificaciones comprobar cambios y guardado; para planeaciones comprobar subida, historial, permisos y prórroga; en login y cuenta probar acceso, recuperación y cambio de color. No ejecutar restauración, migración o borrado sobre datos reales.
