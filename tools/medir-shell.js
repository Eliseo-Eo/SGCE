(() => {
  const hero = document.querySelector('.SgceAdminShell > .SgceHero');
  if (!hero) return console.warn('No se encontró el encabezado del shell.');
  const medir = (elemento) => {
    const { top, left, width, height } = elemento.getBoundingClientRect();
    return { top, left, ancho: width, alto: height, viewport: innerWidth };
  };
  console.table({ encabezado: medir(hero), contenedor: medir(hero.parentElement) });
})();
