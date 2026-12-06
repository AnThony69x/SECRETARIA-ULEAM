// Bloques automáticos en el editor (inc/editor-bloques.php): vista real del contenido y controles en lugar de [código].
(function (wp, D) {
  var el = wp.element.createElement, Fragment = wp.element.Fragment, C = wp.components, BE = wp.blockEditor;
  var Vista = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

  // La vista previa necesita el bloque registrado también aquí; no aparece en el insertador ni se guarda nunca.
  wp.blocks.registerBlockType('uleam/vista', { apiVersion: 3, title: 'Vista previa', category: 'uleam', attributes: { codigo: { type: 'string', default: '' } }, supports: { inserter: false }, edit: function () { return null; }, save: function () { return null; } });

  function leer(texto) {
    var m = /^\s*\[([a-z]+)\b[^\[\]]*\]\s*$/.exec(texto || '');
    if (!m || !D.nombres[m[1]]) return null;
    var s = wp.shortcode.next(m[1], texto);
    return s ? { tag: m[1], a: s.shortcode.attrs.named } : null;
  }
  function escribir(tag, a) {
    return '[' + tag + Object.keys(a).filter(function (k) { return String(a[k]) !== ''; }).map(function (k) {
      return ' ' + k + '="' + String(a[k]).replace(/["\[\]]/g, '') + '"';
    }).join('') + ']';
  }
  function lista(v) { return v ? String(v).split(',').map(function (x) { return x.trim(); }) : []; }

  function casillas(titulo, opciones, valor, cambiar) {
    var marcadas = lista(valor);
    return el('fieldset', null, el('legend', null, titulo), opciones.map(function (o) {
      return el(C.CheckboxControl, { key: o.value, label: o.label, checked: marcadas.indexOf(o.value) > -1, onChange: function (si) {
        cambiar(si ? marcadas.concat(o.value).join(',') : marcadas.filter(function (x) { return x !== o.value; }).join(','));
      } });
    }));
  }
  function elegir(titulo, opciones, valor, cambiar, vacio) {
    return el(C.SelectControl, { label: titulo, value: valor || '', options: [{ value: '', label: vacio }].concat(opciones), onChange: cambiar });
  }
  function texto(titulo, valor, cambiar, ayuda) {
    return el(C.TextControl, { label: titulo, value: valor || '', onChange: cambiar, help: ayuda });
  }

  function controles(tag, a, poner) {
    function uno(k) { return function (v) { var o = {}; o[k] = v; poner(o); }; }
    if (tag === 'equipo') return casillas('Áreas que se muestran (ninguna = todas)', D.areas, a.areas, uno('areas'));
    if (tag === 'enlaces') return elegir('Menú con los enlaces', D.menus, a.menu, uno('menu'), 'Elegir menú…');
    if (tag === 'accesos') return texto('Texto del botón de cada tarjeta', a.texto, uno('texto'), 'Vacío = Ingresar');
    if (tag === 'consejo') return el(Fragment, null,
      casillas('Secciones de documentos (ninguna = todas)', D.secciones, a.secciones, uno('secciones')),
      elegir('Qué años', [{ value: 'historico', label: 'Solo años anteriores' }, { value: 'todo', label: 'Todos' }], a.vista, uno('vista'), 'Los recientes'));
    if (tag === 'biblioteca') return el(Fragment, null,
      texto('Título', a.titulo, uno('titulo')),
      elegir('Página que abre el enlace', D.paginas, a.pagina, uno('pagina'), 'Ninguna'),
      texto('Texto del enlace', a.enlace, uno('enlace')),
      texto('Texto de ayuda del buscador', a.buscar, uno('buscar')),
      texto('Texto del botón', a.boton, uno('boton')),
      texto('Cuántos documentos recientes', a.recientes, uno('recientes'), 'Vacío = 8'));
    if (tag === 'rendicion') return elegir('Sección de documentos con los informes', D.secciones, a.seccion, uno('seccion'), 'Informes anuales (por defecto)');
    return null;
  }

  function Automatico(props) {
    var s = leer(props.attributes.text), g = D.guia[s.tag] || { ayuda: '', acciones: [] };
    var ver = wp.element.useState(0), recarga = ver[1]; // al guardar la ficha, el bloque se vuelve a dibujar con los datos nuevos
    wp.element.useEffect(function () { var f = function () { recarga(function (n) { return n + 1; }); }; window.addEventListener('uleam-ficha-guardada', f); return function () { window.removeEventListener('uleam-ficha-guardada', f); }; }, []);
    function poner(cambios) {
      var a = Object.assign({}, s.a, cambios);
      props.setAttributes({ text: escribir(s.tag, a) });
    }
    return el(Fragment, null,
      el(BE.InspectorControls, null,
        el(C.PanelBody, { title: D.nombres[s.tag] }, el('p', null, g.ayuda),
          g.acciones.map(function (x) { return el(C.Button, { key: x.url, variant: 'secondary', href: x.url, target: '_blank' }, x.texto); }),
          controles(s.tag, s.a, poner))),
      el('div', BE.useBlockProps({ className: 'uleam-vista' }),
        el('p', { className: 'uleam-vista-nombre' }, D.nombres[s.tag] + ' · se llena solo. Haga clic para ver sus opciones a la derecha.'),
        g.acciones.length ? el('p', { className: 'uleam-vista-acciones' }, el('span', null, 'Agregar contenido:'), g.acciones.map(function (x) {
          return el('a', { key: x.url, href: x.url, target: '_blank', rel: 'noopener', className: 'uleam-subir' }, x.texto);
        })) : null,
        el(C.Disabled, null, el(Vista, { key: ver[0], block: 'uleam/vista', attributes: { codigo: props.attributes.text } }))));
  }

  wp.hooks.addFilter('editor.BlockEdit', 'uleam/automaticos', wp.compose.createHigherOrderComponent(function (Original) {
    return function (props) {
      return props.name === 'core/shortcode' && leer(props.attributes.text) ? el(Automatico, props) : el(Original, props);
    };
  }, 'uleamAutomaticos'));

  // Cada bloque automático se puede insertar por su nombre.
  Object.keys(D.nombres).forEach(function (tag) {
    wp.blocks.registerBlockVariation('core/shortcode', { name: 'uleam-' + tag, title: D.nombres[tag], category: 'uleam', icon: 'screenoptions',
      description: 'Se llena solo con el contenido del sitio.', attributes: { text: '[' + tag + ']' }, scope: ['inserter'] });
  });
})(window.wp, window.uleamBloques);
