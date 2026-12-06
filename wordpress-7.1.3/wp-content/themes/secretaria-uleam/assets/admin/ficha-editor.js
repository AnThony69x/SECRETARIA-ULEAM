// Edición de la ficha desde el editor de páginas: el botón «Editar la ficha» (en la barra del bloque [ficha] y en su panel lateral) abre una
// ventana con pestañas: documentos y valores, cuentas de pago, correos, textos y encabezado. Guarda en los mismos ajustes de Personalizar
// mediante /uleam/v1/ficha-config (inc/ficha-admin.php); el servidor vuelve a validar todo.
(function (wp) {
  var el = wp.element.createElement, C = wp.components, useState = wp.element.useState;
  var PESTANAS = [
    { name: 'docs', title: 'Documentos y valores' },
    { name: 'pagos', title: 'Cuentas de pago' },
    { name: 'correos', title: 'Correos del flujo' },
    { name: 'textos', title: 'Textos de la ficha' },
    { name: 'encabezado', title: 'Encabezado del documento' },
    { name: 'web', title: 'Vista previa de la ficha' },
    { name: 'vista', title: 'Vista previa del PDF' }
  ];
  var GRUPOS = { // pestaña → claves de FICHA_CAMPOS
    correos: ['ficha_correo_fin', 'ficha_correo_cc', 'ficha_flujo', 'ficha_disc_aviso'],
    textos: ['ficha_titulo', 'ficha_subtitulo', 'ficha_nota', 'ficha_aviso', 'ficha_ok', 'ficha_visibles', 'ficha_pago_intro', 'ficha_pago_nota', 'ficha_requisitos'],
    encabezado: ['ficha_nombre', 'ficha_codigo', 'ficha_proc', 'ficha_revision', 'ficha_inst']
  };
  var PROTEGIDAS = ['ficha_correo_fin', 'ficha_correo_cc', 'ficha_flujo', 'ficha_disc_aviso', 'ficha_pago_intro', 'ficha_pago_nota']; // solo el administrador (igual que en el servidor)
  function notaAdmin() { return el('p', { className: 'uleam-ficha-nota-admin', role: 'note' }, 'Solo el administrador puede cambiar lo relacionado con el pago (cuentas, correos y textos del flujo). Aquí puedes verlo.'); }
  var CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function clon(o) { return JSON.parse(JSON.stringify(o)); }
  function cuerpoDe(datos) { // lo que se envía al servidor (guardar o vista previa)
    var c = { docs: datos.docs.map(function (x) { return { n: x.n, v: x.v === null ? '' : x.v, est: x.est, beca: x.beca }; }), pagos: datos.pagos, textos: {} };
    Object.keys(datos.textos).forEach(function (k) { c.textos[k] = datos.textos[k].valor; });
    return c;
  }
  var EJEMPLOS = [
    { value: 'graduado_tramite', label: 'Graduado · Trámite externo (con valor)' },
    { value: 'estudiante_beca', label: 'Estudiante · Beca (sin valor en algunos)' },
    { value: 'externo_discapacidad', label: 'Persona externa · Discapacidad (todo sin valor)' }
  ];
  function errores(d) { // mismas reglas que el servidor, para avisar antes de enviar
    var e = [], vistos = {};
    d.docs.forEach(function (x, i) {
      var n = (x.n || '').trim();
      if (n.length < 3) e.push('Documento ' + (i + 1) + ': escribe el nombre.');
      else if (vistos[n.toLowerCase()]) e.push('«' + n + '» está repetido.');
      vistos[n.toLowerCase()] = 1;
      if (x.v !== '' && x.v !== null && (isNaN(x.v) || +x.v < 0 || +x.v > 1000)) e.push('«' + n + '»: el valor debe estar entre 0 y 1000.');
    });
    if (!d.docs.length) e.push('Debe haber al menos un documento.');
    d.pagos.forEach(function (p) { if ((p.banco || p.titular || p.cuenta) && (!p.banco || !/^[0-9A-Za-z][0-9A-Za-z\- ]{2,29}$/.test(p.cuenta || ''))) e.push('Cuenta de pago: banco y número válidos (letras, números y guiones).'); });
    ['ficha_correo_fin', 'ficha_correo_cc'].forEach(function (k) { var v = (d.textos[k] || {}).valor; if (v && !CORREO.test(v)) e.push('Escribe un correo válido en «' + d.textos[k].etiqueta.split(' (')[0] + '».'); });
    var mxv = (d.textos.ficha_max_cant || {}).valor; if (mxv !== undefined && !(/^\d+$/.test(mxv) && +mxv >= 1 && +mxv <= 50)) e.push('Máximo por documento: un número entre 1 y 50.');
    var vis = (d.textos.ficha_visibles || {}).valor; if (vis !== undefined && !(/^\d+$/.test(vis) && +vis >= 1 && +vis <= 50)) e.push('Documentos visibles al inicio: un número entre 1 y 50.');
    return e.filter(function (x, i, a) { return a.indexOf(x) === i; });
  }

  // Índices de documentos con problema (nombre corto o repetido, valor fuera de rango): se marcan en rojo en la tabla.
  function filasMalas(d) {
    var m = {}, vistos = {};
    d.docs.forEach(function (x, i) {
      var n = (x.n || '').trim().toLowerCase();
      if (n.length < 3 || vistos[n] !== undefined) m[i] = 1;
      if (vistos[n] !== undefined) m[vistos[n]] = 1;
      if (n) vistos[n] = i;
      if (x.v !== '' && x.v !== null && (isNaN(x.v) || +x.v < 0 || +x.v > 1000)) m[i] = 1;
    });
    return m;
  }

  function Docs(p) {
    var d = p.datos, set = p.cambiar, f = useState(''), filtro = f[0], setF = f[1], ref = wp.element.useRef(null), malas = filasMalas(d);
    function fila(i, c) { var docs = d.docs.slice(); docs[i] = Object.assign({}, docs[i], c); set({ docs: docs }); }
    function mover(i, s) { var docs = d.docs.slice(); docs.splice(i + s, 0, docs.splice(i, 1)[0]); set({ docs: docs }); }
    function anadir() { // la fila nueva queda a la vista y lista para escribir
      set({ docs: d.docs.concat({ n: '', v: '', est: false, beca: false }) }); setF('');
      setTimeout(function () { var ins = ref.current && ref.current.querySelectorAll('.uleam-ficha-fila input[type=text]'); if (ins && ins.length) { var cu = ref.current.closest('.uleam-ficha-cuerpo'); ins[ins.length - 1].focus({ preventScroll: true }); if (cu) cu.scrollTop = cu.scrollHeight; } }, 60); // solo se desplaza la tabla, no la ventana
    }
    var q = filtro.trim().toLowerCase(), est = d.docs.filter(function (x) { return x.est; }).length, bec = d.docs.filter(function (x) { return x.beca; }).length, visibles = 0;
    var filas = d.docs.map(function (x, i) {
      if (q && (x.n || '').toLowerCase().indexOf(q) < 0) return null;
      visibles++;
      var mal = !!malas[i];
      return el('div', { className: 'uleam-ficha-fila' + (mal ? ' mal' : ''), role: 'row', key: i },
        el('span', { className: 'uleam-ficha-n', 'aria-hidden': true }, i + 1),
        el('input', { type: 'text', value: x.n, maxLength: 150, placeholder: 'Nombre del documento', 'aria-invalid': mal && (x.n || '').trim().length < 3 ? 'true' : 'false', 'aria-label': 'Nombre del documento ' + (i + 1), onChange: function (e) { fila(i, { n: e.target.value }); } }),
        el('span', { className: 'uleam-ficha-usd' }, el('i', { 'aria-hidden': true }, '$'),
          el('input', { type: 'number', min: 0, max: 1000, step: '0.01', inputMode: 'decimal', placeholder: '—', value: x.v === null ? '' : x.v, 'aria-label': 'Valor en USD de ' + x.n, onChange: function (e) { fila(i, { v: e.target.value }); } })),
        el('label', { className: 'uleam-ficha-si' }, el('input', { type: 'checkbox', checked: !!x.est, onChange: function (e) { fila(i, { est: e.target.checked }); } }), el('span', null, 'No cobrar'), el('b', { className: 'sr-solo' }, 'a estudiantes: ' + x.n)),
        el('label', { className: 'uleam-ficha-si' }, el('input', { type: 'checkbox', checked: !!x.beca, onChange: function (e) { fila(i, { beca: e.target.checked }); } }), el('span', null, 'No cobrar'), el('b', { className: 'sr-solo' }, 'con beca: ' + x.n)),
        el('span', { className: 'uleam-ficha-acc' },
          el(C.Button, { icon: 'arrow-up-alt2', label: 'Subir', disabled: !i, onClick: function () { mover(i, -1); } }),
          el(C.Button, { icon: 'arrow-down-alt2', label: 'Bajar', disabled: i === d.docs.length - 1, onClick: function () { mover(i, 1); } }),
          el(C.Button, { icon: 'trash', label: 'Quitar ' + (x.n || 'documento'), isDestructive: true, onClick: function () { set({ docs: d.docs.filter(function (_, k) { return k !== i; }) }); } })));
    });
    var mx = d.textos.ficha_max_cant;
    function poner(v) { var t = Object.assign({}, d.textos); t.ficha_max_cant = Object.assign({}, mx, { valor: v.replace(/\D/g, '').slice(0, 2) }); set({ textos: t }); }
    return el('div', { ref: ref },
      mx ? el('div', { className: 'uleam-ficha-maxcant' },
        el(C.TextControl, { label: 'Máximo por documento', type: 'text', inputMode: 'numeric', value: mx.valor, onChange: poner, 'aria-describedby': 'uleam-maxcant-ayuda', __nextHasNoMarginBottom: true }),
        el('p', { id: 'uleam-maxcant-ayuda' }, 'Cuántas unidades de cada documento puede pedir una persona en una misma ficha (de 1 a 50). Si piden más, el formulario lo corrige solo.')) : null,
      el('div', { className: 'uleam-ficha-barra' },
        el('label', { className: 'uleam-ficha-buscar' }, el('span', { className: 'sr-solo' }, 'Buscar documento'), el('input', { type: 'search', value: filtro, placeholder: 'Buscar documento…', onChange: function (e) { setF(e.target.value); } })),
        el('p', { className: 'uleam-ficha-resumen' }, el('b', null, d.docs.length), ' documentos · ', el('b', null, est), ' sin cobro a estudiantes · ', el('b', null, bec), ' sin cobro con beca'),
        el(C.Button, { variant: 'primary', className: 'uleam-ficha-add', onClick: anadir }, '+ Añadir documento')),
      el('div', { className: 'uleam-ficha-tabla', role: 'table', 'aria-label': 'Documentos de la ficha' },
        el('div', { className: 'uleam-ficha-cab', role: 'row' }, el('span', null, '#'), el('span', null, 'Documento'), el('span', null, 'Valor (USD)'), el('span', null, 'Estudiantes'), el('span', null, 'Beca'), el('span', null, 'Orden')),
        filas,
        q && !visibles ? el('p', { className: 'uleam-ficha-vacio' }, 'Ningún documento coincide con «' + filtro + '».') : null),
      el('p', { className: 'uleam-ficha-ayuda' }, 'Valor vacío = sin valor definido. Con discapacidad nunca se cobra. Los cambios se aplican a la web al pulsar «Guardar ficha».'));
  }

  // Vista previa de la página pública de la ficha tal como la verá la gente, con lo escrito aquí (aunque no esté guardado). Se puede probar el formulario.
  var ANCHOS = [['Escritorio', '100%'], ['Tableta', '768px'], ['Móvil', '390px']];
  function VistaWeb(p) {
    var u = useState(''), url = u[0], setUrl = u[1], l = useState(true), cargando = l[0], setCargando = l[1], e = useState(''), error = e[0], setError = e[1], w = useState(0), ancho = w[0], setAncho = w[1];
    function generar() {
      setCargando(true); setError('');
      wp.apiFetch({ path: '/uleam/v1/ficha-config/borrador', method: 'POST', data: cuerpoDe(p.datos) })
        .then(function (j) { setUrl(j.url); })
        .catch(function (er) { setError((er && er.message) || 'No se pudo generar la vista previa.'); setUrl(''); setCargando(false); });
    }
    wp.element.useEffect(function () { generar(); }, []);
    return el('div', { className: 'uleam-ficha-vista' },
      el('div', { className: 'uleam-ficha-barra' },
        el('div', { className: 'uleam-ficha-anchos', role: 'group', 'aria-label': 'Tamaño de pantalla' }, ANCHOS.map(function (a, i) {
          return el(C.Button, { key: a[0], variant: i === ancho ? 'primary' : 'secondary', 'aria-pressed': i === ancho, onClick: function () { setAncho(i); } }, a[0]);
        })),
        el(C.Button, { variant: 'secondary', className: 'uleam-ficha-add', isBusy: cargando, onClick: generar }, 'Actualizar vista previa'),
        url ? el('a', { className: 'uleam-ficha-abrir', href: url, target: '_blank', rel: 'noopener' }, 'Abrir en otra pestaña') : null),
      el('p', { className: 'uleam-ficha-ayuda' }, 'Así verá la gente la ficha, con los documentos, valores y textos de esta pantalla aunque aún no estén guardados. Puedes elegir tipo y razón para ver los valores; no se envía ninguna solicitud.'),
      error ? el('div', { className: 'uleam-ficha-err', role: 'alert' }, el('p', null, error)) : null,
      cargando ? el('p', { className: 'uleam-ficha-carga' }, 'Preparando la vista previa…') : null,
      url ? el('iframe', { className: 'uleam-ficha-web', src: url, title: 'Vista previa de la ficha', style: { width: ANCHOS[ancho][1] }, onLoad: function () { setCargando(false); } }) : null);
  }

  // Vista previa del PDF tal como se descargaría, con lo escrito en la ventana (aunque no esté guardado) y datos de ejemplo.
  function Vista(p) {
    var u = useState(''), url = u[0], setUrl = u[1], l = useState(true), cargando = l[0], setCargando = l[1], e = useState(''), error = e[0], setError = e[1], x = useState('graduado_tramite'), ej = x[0], setEj = x[1];
    var ult = wp.element.useRef('');
    function generar(caso) {
      setCargando(true); setError('');
      var c = cuerpoDe(p.datos); c.ej = caso || ej;
      wp.apiFetch({ path: '/uleam/v1/ficha-config/vista', method: 'POST', data: c }).then(function (j) {
        var b = atob(j.pdf), a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i);
        if (ult.current) URL.revokeObjectURL(ult.current);
        ult.current = URL.createObjectURL(new Blob([a], { type: 'application/pdf' })); setUrl(ult.current);
      }).catch(function (er) { setError((er && er.message) || 'No se pudo generar la vista previa.'); setUrl(''); }).then(function () { setCargando(false); });
    }
    wp.element.useEffect(function () { generar(); return function () { if (ult.current) URL.revokeObjectURL(ult.current); }; }, []);
    return el('div', { className: 'uleam-ficha-vista' },
      el('div', { className: 'uleam-ficha-barra' },
        el(C.SelectControl, { label: 'Ejemplo', value: ej, options: EJEMPLOS, onChange: function (v) { setEj(v); generar(v); }, __nextHasNoMarginBottom: true }),
        el(C.Button, { variant: 'secondary', className: 'uleam-ficha-add', isBusy: cargando, onClick: function () { generar(); } }, 'Actualizar vista previa'),
        url ? el('a', { className: 'uleam-ficha-abrir', href: url, target: '_blank', rel: 'noopener' }, 'Abrir en otra pestaña') : null),
      el('p', { className: 'uleam-ficha-ayuda' }, 'Así se descargaría el PDF (2 hojas). Usa los cambios de esta ventana aunque aún no estén guardados; los datos del solicitante son de ejemplo.'),
      error ? el('div', { className: 'uleam-ficha-err', role: 'alert' }, el('p', null, error)) : null,
      cargando && !url ? el('p', { className: 'uleam-ficha-carga' }, 'Generando la vista previa…') : null,
      url ? el('iframe', { className: 'uleam-ficha-pdf', src: url + '#toolbar=0&navpanes=0&view=FitH', title: 'Vista previa del PDF de la ficha' }) : null);
  }

  function Pagos(p) {
    var d = p.datos;
    function pago(i, c) { var a = d.pagos.slice(); a[i] = Object.assign({}, a[i], c); p.cambiar({ pagos: a }); }
    return el('fieldset', { disabled: !d.admin, className: 'uleam-ficha-solo' }, !d.admin ? notaAdmin() : null,
      el('p', { className: 'uleam-ficha-ayuda' }, 'Cuentas que aparecen en la ficha y en el PDF para hacer el pago.'),
      d.pagos.map(function (x, i) {
        return el('div', { key: i, className: 'uleam-ficha-pago' },
          el(C.TextControl, { label: 'Banco', value: x.banco, onChange: function (v) { pago(i, { banco: v }); }, __nextHasNoMarginBottom: true }),
          el(C.TextControl, { label: 'Titular', value: x.titular, onChange: function (v) { pago(i, { titular: v }); }, __nextHasNoMarginBottom: true }),
          el(C.TextControl, { label: 'N.º de cuenta', value: x.cuenta, onChange: function (v) { pago(i, { cuenta: v }); }, __nextHasNoMarginBottom: true }),
          el(C.Button, { icon: 'trash', label: 'Quitar cuenta', isDestructive: true, onClick: function () { p.cambiar({ pagos: d.pagos.filter(function (_, k) { return k !== i; }) }); } }));
      }),
      d.pagos.length < 10 ? el(C.Button, { variant: 'secondary', className: 'uleam-ficha-mas', onClick: function () { p.cambiar({ pagos: d.pagos.concat({ banco: '', titular: '', cuenta: '' }) }); } }, '+ Añadir cuenta') : null);
  }

  function Textos(p) {
    var bloqueada = function (k) { return !p.datos.admin && PROTEGIDAS.indexOf(k) >= 0; };
    return el('div', { className: 'uleam-ficha-rejilla' }, (!p.datos.admin && GRUPOS[p.clave].some(bloqueada)) ? el('div', { className: 'ancho' }, notaAdmin()) : null, GRUPOS[p.clave].map(function (k) {
      var c = p.datos.textos[k]; if (!c) return null;
      function poner(v) { var t = clon(p.datos.textos); t[k].valor = v; p.cambiar({ textos: t }); }
      return c.tipo === 'textarea'
        ? el(C.TextareaControl, { key: k, className: 'ancho', label: c.etiqueta, value: c.valor, rows: 5, disabled: bloqueada(k), onChange: poner, __nextHasNoMarginBottom: true })
        : el(C.TextControl, { key: k, label: c.etiqueta, type: c.tipo === 'email' ? 'email' : 'text', value: c.valor, disabled: bloqueada(k), onChange: poner, __nextHasNoMarginBottom: true });
    }));
  }

  // Editor de la ficha: ocupa su pantalla del menú «Ficha» (inc/ficha-admin.php). Es el único lugar donde se edita.
  function Editor(props) {
    var d = useState(null), datos = d[0], setDatos = d[1], o = useState(''), orig = o[0], setOrig = o[1];
    var m = useState({ t: '', ok: true }), msg = m[0], setMsg = m[1], g = useState(false), guardando = g[0], setGuardando = g[1];
    wp.element.useEffect(function () { abrir(); }, []); // carga lo último guardado al entrar
    function abrir() { // se lee al abrir: siempre lo último guardado
      setDatos(null); setMsg({ t: '', ok: true });
      wp.apiFetch({ path: '/uleam/v1/ficha-config' }).then(function (j) { setDatos(j); setOrig(JSON.stringify(j)); }).catch(function () { setMsg({ t: 'No se pudo cargar la ficha. Recarga la página.', ok: false }); });
    }
    function cambiar(c) { setDatos(Object.assign({}, datos, c)); setMsg({ t: '', ok: true }); }
    var sucio = datos && JSON.stringify(datos) !== orig, err = datos ? errores(datos) : [];
    wp.element.useEffect(function () {
      if (!sucio) return;
      function av(e) { e.preventDefault(); e.returnValue = ''; }
      window.addEventListener('beforeunload', av); return function () { window.removeEventListener('beforeunload', av); };
    }, [sucio]);
    function guardar() {
      if (err.length) return;
      setGuardando(true);
      wp.apiFetch({ path: '/uleam/v1/ficha-config', method: 'POST', data: cuerpoDe(datos) })
        .then(function (j) { setDatos(j); setOrig(JSON.stringify(j)); setMsg({ t: 'Guardado. La web ya muestra los cambios.', ok: true }); window.dispatchEvent(new Event('uleam-ficha-guardada')); })
        .catch(function (e) { setMsg({ t: (e && e.message) || 'No se pudo guardar. Revisa los datos.', ok: false }); })
        .then(function () { setGuardando(false); });
    }
    if (!datos && !msg.t) return el('div', { className: 'uleam-asis' }, el('p', { className: 'uleam-ficha-carga' }, 'Cargando la ficha…'));
    var tabs = PESTANAS.map(function (t) { return !datos ? t : t.name === 'docs' ? { name: t.name, title: t.title + ' (' + datos.docs.length + ')' } : t.name === 'pagos' ? { name: t.name, title: t.title + ' (' + datos.pagos.length + ')' } : t; });
    var marco =
        el('div', { className: 'uleam-ficha-marco', onKeyDown: function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); if (sucio && !err.length && !guardando) guardar(); } } },
          el('div', { className: 'uleam-asis-cuerpo' },
            !datos ? el('p', { className: 'uleam-ficha-carga' }, msg.t || 'Cargando la ficha…') :
              el(C.TabPanel, { tabs: tabs, className: 'uleam-ficha-tabs' }, function (t) {
                // Cada pestaña es un componente propio (Docs usa estado): llamarlas como funciones rompía los hooks al cambiar de pestaña.
                var p = { datos: datos, cambiar: cambiar, clave: t.name, key: t.name };
                return t.name === 'docs' ? el(Docs, p) : t.name === 'pagos' ? el(Pagos, p) : t.name === 'vista' ? el(Vista, p) : t.name === 'web' ? el(VistaWeb, p) : el(Textos, p);
              })),
          datos ? el('div', { className: 'uleam-ficha-pie' },
            el('div', { className: 'uleam-ficha-estado' },
              err.length ? el('div', { className: 'uleam-ficha-err', role: 'alert' }, err.slice(0, 3).map(function (x, i) { return el('p', { key: i }, x); })) : null,
              msg.t ? el('p', { className: 'uleam-ficha-msg ' + (msg.ok ? 'ok' : 'mal'), role: 'status' }, msg.t) : (!err.length ? el('p', { className: 'uleam-ficha-cambios' + (sucio ? ' sucio' : '') }, sucio ? '● Cambios sin guardar (Ctrl+S para guardar)' : '✓ Todo guardado') : null)),
            el('div', { className: 'uleam-ficha-botones' },
              el(C.Button, { variant: 'primary', isBusy: guardando, disabled: guardando || !sucio || err.length > 0, onClick: guardar }, 'Guardar ficha'))) : null);
    var sol = props.solicitudes ? el('a', { href: props.solicitudes, className: 'uleam-ficha-sol' }, 'Ver las solicitudes recibidas') : null;
    return el('div', { className: 'uleam-asis' },
      el('div', { className: 'uleam-asis-cab' }, el('h1', null, 'Ficha de requerimiento'), el('p', null, 'Documentos y valores, cuentas de pago, correos del flujo, textos y vista previa del PDF. Los cambios se aplican a la web al pulsar «Guardar ficha». ', sol)),
      marco);
  }
  var raiz = document.getElementById('uleam-ficha-app'); // pantalla «Ficha» del menú
  if (raiz) wp.element.render(el(Editor, { solicitudes: raiz.getAttribute('data-solicitudes') || '' }), raiz);
})(window.wp);
