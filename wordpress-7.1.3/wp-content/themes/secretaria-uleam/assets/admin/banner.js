// Banner de la página dentro del editor (inc/pagina-banner.php): subtítulo y etiquetas editables sobre el propio banner,
// y los mismos campos con elección de icono en el panel lateral.
(function (wp) {
  var el = wp.element.createElement, usar = wp.data.useSelect, C = wp.components;
  var PORDEFECTO = ['target', 'shield', 'star'];

  function useBanner() {
    var d = usar(function (s) {
      var e = s('core/editor');
      return { sub: e.getEditedPostAttribute('excerpt') || '', meta: e.getEditedPostAttribute('meta') || {} };
    }, []);
    var tags = String(d.meta.etiquetas || '').split(','), ics = String(d.meta.etiquetas_iconos || '').split(',');
    var tres = [0, 1, 2].map(function (i) { return { t: (tags[i] || '').replace(/^\s+/, ''), ic: (ics[i] || '').trim() }; });
    function guardar(n, cambio) {
      var l = tres.map(function (x, i) { return i === n ? Object.assign({}, x, cambio) : x; });
      var hay = l.some(function (x) { return x.t || x.ic; });
      wp.data.dispatch('core/editor').editPost({ meta: {
        etiquetas: hay ? l.map(function (x) { return x.t.replace(/,/g, ''); }).join(',') : '',
        etiquetas_iconos: hay ? l.map(function (x) { return x.ic; }).join(',') : '' } });
    }
    return { sub: d.sub, ponerSub: function (v) { wp.data.dispatch('core/editor').editPost({ excerpt: v }); }, tags: tres, guardar: guardar };
  }

  function icono(nombre) {
    var i = window.uleamIconosDatos.lista.filter(function (x) { return x.value === nombre; })[0];
    return i ? window.uleamIconos.dibujo(i.trazo) : null;
  }

  // Lienzo: se inserta debajo del título, dentro del banner azul.
  function useHueco() {
    var estado = wp.element.useState(null), nodo = estado[0], poner = estado[1];
    wp.element.useEffect(function () {
      var t = setInterval(function () {
        var f = document.querySelector('iframe[name="editor-canvas"]');
        var doc = f ? f.contentDocument : document;
        var caja = doc && doc.querySelector('.editor-visual-editor__post-title-wrapper, .edit-post-visual-editor__post-title-wrapper');
        if (!caja) return;
        var h = caja.querySelector(':scope > .uleam-banner');
        if (!h) { h = doc.createElement('div'); h.className = 'uleam-banner'; caja.appendChild(h); }
        poner(h);
      }, 700);
      return function () { clearInterval(t); };
    }, []);
    return nodo && nodo.isConnected ? nodo : null;
  }

  function Banner() {
    var b = useBanner(), hueco = useHueco();
    var lienzo = hueco ? wp.element.createPortal(el('div', { className: 'uleam-banner-caja' },
      el('input', { className: 'uleam-sub', value: b.sub, placeholder: 'Escriba el subtítulo de la página', 'aria-label': 'Subtítulo del banner', onChange: function (e) { b.ponerSub(e.target.value); } }),
      el('div', { className: 'uleam-chips' }, b.tags.map(function (x, i) {
        return el('label', { key: i, className: x.t ? '' : 'vacio' }, icono(x.ic || PORDEFECTO[i]),
          el('input', { value: x.t, size: Math.max(10, x.t.length + 1), placeholder: 'Etiqueta ' + (i + 1), 'aria-label': 'Etiqueta ' + (i + 1), onChange: function (e) { b.guardar(i, { t: e.target.value }); } }));
      }))), hueco) : null;
    return el(wp.element.Fragment, null, lienzo,
      el(wp.editor.PluginDocumentSettingPanel, { name: 'uleam-banner', title: 'Banner de la página', initialOpen: true },
        el(C.TextareaControl, { label: 'Subtítulo', value: b.sub, onChange: b.ponerSub }),
        b.tags.map(function (x, i) {
          return el('div', { key: i, className: 'uleam-pestana' },
            el(C.TextControl, { label: 'Etiqueta ' + (i + 1), value: x.t, onChange: function (v) { b.guardar(i, { t: v }); } }),
            el('details', null, el('summary', null, 'Icono de la etiqueta ' + (i + 1)),
              el(window.uleamIconos.Selector, { valor: x.ic || PORDEFECTO[i], cambiar: function (v) { b.guardar(i, { ic: v }); } })));
        })));
  }

  wp.plugins.registerPlugin('uleam-banner', { render: Banner });
  // El extracto y la caja de etiquetas ya están en el banner: se oculta el panel repetido de WordPress.
  wp.domReady(function () { wp.data.dispatch('core/editor').removeEditorPanel('post-excerpt'); });
})(window.wp);
