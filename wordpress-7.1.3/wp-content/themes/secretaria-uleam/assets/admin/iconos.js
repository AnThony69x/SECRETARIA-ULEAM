// Selector visual de iconos en el editor (inc/iconos.php): para las pestañas y para las tarjetas de contenido.
(function (wp, D) {
  var el = wp.element.createElement;

  function dibujo(trazo) {
    return el('svg', { viewBox: '0 0 24 24', 'aria-hidden': true, dangerouslySetInnerHTML: { __html: trazo } });
  }
  function Selector(props) {
    return el('div', { className: 'u-ico-rejilla', role: 'group', 'aria-label': 'Icono' }, D.lista.map(function (i) {
      return el('button', { key: i.value, type: 'button', className: props.valor === i.value ? 'elegido' : '', 'aria-pressed': props.valor === i.value, title: i.label,
        onClick: function () { props.cambiar(i.value); } }, dibujo(i.trazo), el('span', null, i.label));
    }));
  }
  window.uleamIconos = { Selector: Selector, dibujo: dibujo };

  // Tarjetas (grupos "obj" y "mv-tarjeta"): el icono se guarda como clase ico-nombre.
  wp.hooks.addFilter('editor.BlockEdit', 'uleam/icono-tarjeta', wp.compose.createHigherOrderComponent(function (Original) {
    return function (props) {
      var clases = (props.attributes.className || '').split(/\s+/).filter(Boolean);
      if (props.name !== 'core/group' || !(clases.indexOf('obj') > -1 || clases.indexOf('mv-tarjeta') > -1)) return el(Original, props);
      var actual = '';
      clases.forEach(function (c) { if (c.indexOf('ico-') === 0) actual = D.alias[c.slice(4)] || c.slice(4); });
      return el(wp.element.Fragment, null, el(Original, props),
        el(wp.blockEditor.InspectorControls, null, el(wp.components.PanelBody, { title: 'Icono de la tarjeta' },
          el(Selector, { valor: actual, cambiar: function (v) {
            props.setAttributes({ className: clases.filter(function (c) { return c.indexOf('ico-') !== 0; }).concat('ico-' + v).join(' ') });
          } }))));
    };
  }, 'uleamIconoTarjeta'));
})(window.wp, window.uleamIconosDatos);
