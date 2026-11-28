# Preferencias de diseño del SGCE

- Al trabajar en otra pantalla del SGCE, usa los botones de fila de **Avisos y comunicados** como referencia para sus acciones de tabla. Aplica el estilo conforme se revise cada pantalla y conserva las acciones que correspondan a su flujo.
- Coloca los botones uno junto al otro, con 8 px de separación, bordes de 1 px, esquinas de 8 px, icono y texto visible. Usa fondos lisos y claros, sin degradados ni sombras. Mantén una altura mínima de 36 px en escritorio y 44 px en móvil, con foco visible al navegar por teclado.
- Para **Editar**, usa fondo `#eff6ff`, borde `#bfdbfe` y texto e icono `#1e40af`. Para **Eliminar**, usa fondo `#fff1f2`, borde `#fecdd3` y texto e icono `#9f1239`. Si el borrado es permanente, pide confirmación.
- La referencia está en `assets/css/sgce-release.css`, en `.AccionesAviso`, `.BtnAvisoEditar` y `.BtnAvisoEliminar`. El marcado está en `views/admin/avisos/Index.php`.
