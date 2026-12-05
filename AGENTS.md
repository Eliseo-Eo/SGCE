# Preferencias de diseño del SGCE

- Al trabajar en otra pantalla del SGCE, usa los botones de fila de **Avisos y comunicados** como referencia para sus acciones de tabla. Aplica el estilo conforme se revise cada pantalla y conserva las acciones que correspondan a su flujo.
- Coloca los botones uno junto al otro, con 8 px de separación, bordes de 1 px, esquinas de 8 px, icono y texto visible. Usa fondos lisos y claros, sin degradados ni sombras. Mantén una altura mínima de 36 px en escritorio y 44 px en móvil, con foco visible al navegar por teclado.
- Para **Editar**, usa fondo `#eff6ff`, borde `#bfdbfe` y texto e icono `#1e40af`. Para **Eliminar**, usa fondo `#fff1f2`, borde `#fecdd3` y texto e icono `#9f1239`. Si el borrado es permanente, pide confirmación.
- La referencia está en `assets/css/sgce-release.css`, en `.AccionesAviso`, `.BtnAvisoEditar` y `.BtnAvisoEliminar`. El marcado está en `views/admin/avisos/Index.php`.

## Referencia visual para los próximos paneles

- Usa Avisos y comunicados como referencia conforme se revise cada pantalla. El encabezado guinda reúne el icono, el título, una descripción breve y el botón claro «Volver al inicio» a la derecha.
- Cuando haya formulario y listado, coloca el formulario a la izquierda y reserva más ancho para la tabla. En escritorio ambas tarjetas blancas terminan a la misma altura. El campo de mensaje aprovecha el espacio disponible y la acción principal queda al pie. En móvil las tarjetas se apilan.
- Usa texto de 14 px y peso normal en los datos de tabla, divisores suaves y paginación centrada con el intervalo de registros visible.
- En los selectores de público y en la tabla, identifica Todos en verde, Maestros en azul y Padres en naranja. Usa etiquetas de tamaño uniforme en la tabla y un desplegable de fondo claro con foco y selección visibles.
- Publicar lleva verde. En las modales, recupera el degradado metálico azul para editar y rojo para eliminar. Centra los botones con Cancelar neutro a la izquierda y la confirmación a la derecha, azul para Guardar cambios en edición y roja para Eliminar.
Para trabajo visual, revisa primero la hoja activa del módulo y los estilos compartidos en `assets/css/sgce-design-system.css` y `assets/css/sgce-release.css`. Confirma cualquier eliminación de selectores dinámicos en la interfaz.

## Panel principal fijado por el usuario

- Conserva el diseño restaurado de **Accesos rápidos** y **Resumen general** en el panel principal. Incluye icono centrado, título y subtítulo en los accesos, seis por fila en escritorio amplio y contador de módulos. El resumen lleva la fecha y el estado del día en la primera tarjeta, a la izquierda de Promedio general, en dos filas de cuatro en escritorio.
- Cambia estos dos paneles únicamente cuando el usuario lo pida expresamente. Para cualquier otro ajuste en Inicio, delimita los cambios por componente.
