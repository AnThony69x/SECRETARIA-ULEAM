// Pantalla «Asistente» (inc/chatbot-admin.php): mensajes, preguntas frecuentes, avatar y opciones del chat en pestañas, con vista previa.
// Mismo patrón que el editor de la ficha: se lee por REST, se valida aquí y otra vez en el servidor, y se guarda con un botón propio.
(function (wp) {
  var el = wp.element.createElement, C = wp.components, useState = wp.element.useState, useEffect = wp.element.useEffect;
  var raiz = document.getElementById('uleam-asistente-app');
  if (!raiz) return;
  var PESTANAS = [
    { name: 'mensajes', title: 'Mensajes' }, { name: 'faqs', title: 'Preguntas frecuentes' }, { name: 'respuestas', title: 'Respuestas' }, { name: 'avatar', title: 'Avatar' },
    { name: 'opciones', title: 'Opciones' }, { name: 'vista', title: 'Vista previa' }
  ];
  var DONDE = { // dónde se ve cada imagen del avatar
    saludo: 'Al abrir el chat', reposo: 'Mientras espera una pregunta', pensando: 'Mientras busca la respuesta', respondiendo: 'Mientras responde', error: 'Si algo falla'
  };
  function clon(o) { return JSON.parse(JSON.stringify(o)); }
  function cuerpoDe(d) {
    var c = { activo: d.activo, textos: {}, gestos: {}, cabeza: { modo: d.cabeza.modo, url: d.cabeza.url }, faqs: d.faqs.map(function (f) { return { id: f.id, t: f.t, c: f.c }; }) };
    Object.keys(d.textos).forEach(function (k) { c.textos[k] = d.textos[k].valor; });
    Object.keys(d.gestos).forEach(function (k) { c.gestos[k] = d.gestos[k].propio ? d.gestos[k].url : ''; });
    if (d.puede_api) c.api = { url: d.api.url, clave: d.api.clave || '', borrar_clave: !!d.api.borrar_clave };
    return c;
  }
  function errores(d) { // mismas reglas que el servidor, para avisar antes de enviar
    var e = [];
    d.faqs.forEach(function (f, i) { if ((f.t || '').trim().length < 3 || (f.c || '').trim().length < 3) e.push('Pregunta ' + (i + 1) + ': escribe la pregunta y su respuesta.'); });
    if (d.puede_api && d.api.url && !/^https?:\/\/[^\s]+\.[^\s]+/i.test(d.api.url)) e.push('API del agente: escribe una dirección https:// válida.');
    if (d.cabeza.modo === 'propia' && !d.cabeza.url) e.push('Imagen junto al botón: elige una imagen.');
    return e;
  }
  function elegirImagen(titulo, alElegir) {
    if (!wp.media) { window.alert('No se pudo abrir la biblioteca de medios. Recarga la página.'); return; }
    var m = wp.media({ title: titulo, button: { text: 'Usar esta imagen' }, library: { type: 'image' }, multiple: false });
    m.on('select', function () { alElegir(m.state().get('selection').first().toJSON().url); });
    m.open();
  }

  /* ---------- Mensajes ---------- */
  function Campo(p) {
    var c = p.campo, cambiado = c.valor !== c.defecto, id = 'cb-' + p.clave;
    return el('div', { className: 'uleam-asis-campo' },
      el('label', { htmlFor: id }, c.etiqueta),
      c.largo ? el('textarea', { id: id, value: c.valor, rows: Math.min(6, Math.max(2, Math.ceil(c.valor.length / 60))), maxLength: 400, onChange: function (e) { p.poner(p.clave, e.target.value); } })
              : el('input', { id: id, type: 'text', value: c.valor, maxLength: 400, onChange: function (e) { p.poner(p.clave, e.target.value); } }),
      el('div', { className: 'uleam-asis-pie-campo' }, el('span', null, c.valor.length + ' / 400'),
        cambiado ? el('button', { type: 'button', className: 'uleam-asis-link', onClick: function () { p.poner(p.clave, c.defecto); } }, 'Restaurar el texto original') : el('span', null, 'Texto original')));
  }
  function Mensajes(p) {
    var d = p.datos;
    function poner(k, v) { var t = clon(d.textos); t[k].valor = v; p.cambiar({ textos: t }); }
    return el('div', null, Object.keys(d.grupos).map(function (g) {
      return el('section', { key: g, className: 'uleam-asis-grupo' }, el('h3', null, g),
        el('div', { className: 'uleam-ficha-rejilla' }, d.grupos[g].map(function (k) { return el(Campo, { key: k, clave: k, campo: d.textos[k], poner: poner }); })));
    }));
  }

  /* ---------- Preguntas frecuentes ---------- */
  function Faqs(p) {
    var d = p.datos, f = useState(''), filtro = f[0], setF = f[1], ref = wp.element.useRef(null);
    function fila(i, c) { var a = d.faqs.slice(); a[i] = Object.assign({}, a[i], c); p.cambiar({ faqs: a }); }
    function mover(i, s) { var a = d.faqs.slice(); a.splice(i + s, 0, a.splice(i, 1)[0]); p.cambiar({ faqs: a }); }
    function anadir() {
      p.cambiar({ faqs: d.faqs.concat({ id: 0, t: '', c: '' }) }); setF('');
      setTimeout(function () { var i = ref.current && ref.current.querySelectorAll('.uleam-asis-faq input'); if (i && i.length) { i[i.length - 1].focus({ preventScroll: true }); i[i.length - 1].scrollIntoView({ block: 'center' }); } }, 60);
    }
    var q = filtro.trim().toLowerCase(), n = 0;
    var tarjetas = d.faqs.map(function (x, i) {
      if (q && (x.t + ' ' + x.c).toLowerCase().indexOf(q) < 0) return null;
      n++;
      var mal = (x.t || '').trim().length < 3 || (x.c || '').trim().length < 3;
      return el('div', { key: i, className: 'uleam-asis-faq' + (mal ? ' mal' : '') },
        el('span', { className: 'uleam-ficha-n', 'aria-hidden': true }, i + 1),
        el('div', { className: 'uleam-asis-faq-campos' },
          el('input', { type: 'text', value: x.t, maxLength: 200, placeholder: 'Pregunta (por ejemplo: ¿Cuánto tarda mi trámite?)', 'aria-label': 'Pregunta ' + (i + 1), onChange: function (e) { fila(i, { t: e.target.value }); } }),
          el('textarea', { value: x.c, rows: 3, maxLength: 3000, placeholder: 'Respuesta', 'aria-label': 'Respuesta ' + (i + 1), onChange: function (e) { fila(i, { c: e.target.value }); } })),
        el('span', { className: 'uleam-ficha-acc' },
          el(C.Button, { icon: 'arrow-up-alt2', label: 'Subir', disabled: !i, onClick: function () { mover(i, -1); } }),
          el(C.Button, { icon: 'arrow-down-alt2', label: 'Bajar', disabled: i === d.faqs.length - 1, onClick: function () { mover(i, 1); } }),
          el(C.Button, { icon: 'trash', label: 'Quitar la pregunta ' + (i + 1), isDestructive: true, onClick: function () { p.cambiar({ faqs: d.faqs.filter(function (_, k) { return k !== i; }) }); } })));
    });
    return el('div', { ref: ref },
      el('div', { className: 'uleam-ficha-barra' },
        el('label', { className: 'uleam-ficha-buscar' }, el('span', { className: 'sr-solo' }, 'Buscar pregunta'), el('input', { type: 'search', value: filtro, placeholder: 'Buscar pregunta…', onChange: function (e) { setF(e.target.value); } })),
        el('p', { className: 'uleam-ficha-resumen' }, el('b', null, d.faqs.length), ' preguntas. Aparecen como botones de sugerencia en el chat, en este orden.'),
        el(C.Button, { variant: 'primary', className: 'uleam-ficha-add', onClick: anadir }, '+ Añadir pregunta')),
      tarjetas, q && !n ? el('p', { className: 'uleam-ficha-vacio' }, 'Ninguna pregunta coincide con «' + filtro + '».') : null,
      !d.faqs.length ? el('p', { className: 'uleam-ficha-vacio' }, 'Aún no hay preguntas frecuentes. El asistente igual responde con el contenido del sitio (mira la pestaña «Respuestas»). Añade aquí las que la gente pregunta más: se ofrecen como botones y tienen prioridad.') : null,
      el('p', { className: 'uleam-ficha-ayuda' }, 'Escribe la respuesta en texto sencillo; una línea en blanco separa los párrafos. Al quitar una pregunta va a la papelera y se puede recuperar.'));
  }

  /* ---------- Respuestas: probar el asistente y ver todo lo que sabe ---------- */
  function Prueba() {
    var t = useState(''), texto = t[0], setTexto = t[1], r = useState(null), res = r[0], setRes = r[1], c = useState(false), cargando = c[0], setCargando = c[1], e = useState(''), error = e[0], setError = e[1];
    function probar(ev) {
      if (ev) ev.preventDefault();
      if (texto.trim().length < 2) return;
      setCargando(true); setError('');
      wp.apiFetch({ path: '/uleam/v1/asistente-probar', method: 'POST', data: { message: texto.trim() } })
        .then(function (j) { setRes(j); }).catch(function (er) { setRes(null); setError((er && er.message) || 'No se pudo probar.'); }).then(function () { setCargando(false); });
    }
    var ejemplos = ['¿Cuánto cuesta el certificado de matrícula?', '¿A qué hora atienden?', 'Actas del consejo de postgrado 2018', '¿Quién eres?'];
    return el('section', { className: 'uleam-asis-grupo' }, el('h3', null, 'Probar el asistente'),
      el('p', { className: 'uleam-ficha-ayuda' }, 'Escribe una pregunta y mira la respuesta tal como la vería un visitante (con lo que está guardado en el sitio).'),
      el('form', { className: 'uleam-asis-prueba', onSubmit: probar },
        el('input', { type: 'text', value: texto, maxLength: 500, placeholder: 'Escribe una pregunta…', 'aria-label': 'Pregunta de prueba', onChange: function (x) { setTexto(x.target.value); } }),
        el(C.Button, { variant: 'primary', type: 'submit', isBusy: cargando, disabled: cargando || texto.trim().length < 2 }, 'Probar')),
      el('div', { className: 'uleam-asis-ejemplos' }, ejemplos.map(function (x) { return el('button', { key: x, type: 'button', onClick: function () { setTexto(x); } }, x); })),
      error ? el('div', { className: 'uleam-ficha-err', role: 'alert' }, el('p', null, error)) : null,
      res ? el('div', { className: 'uleam-asis-resp', 'aria-live': 'polite' },
        el('div', { className: 'uleam-asis-m bot', dangerouslySetInnerHTML: { __html: res.reply } }), // HTML ya filtrado en el servidor (kses)
        (res.docs || []).length ? el('ul', { className: 'uleam-asis-resp-docs' }, res.docs.map(function (d, i) {
          return el('li', { key: i }, el('span', { className: 'uleam-asis-ext', 'aria-hidden': true }, d.e || 'DOC'), el('span', null, el('b', null, d.t), el('small', null, [d.et, d.g].filter(Boolean).join(' · '))), el('a', { href: d.u, target: '_blank', rel: 'noopener' }, 'Abrir'));
        })) : null,
        (res.links || []).length ? el('div', { className: 'uleam-asis-resp-links' }, res.links.map(function (l, i) { return el('a', { key: i, href: l.u, target: '_blank', rel: 'noopener' }, l.t); })) : null) : null);
  }
  function Sabe(p) {
    var s = useState(null), datos = s[0], setDatos = s[1], f = useState(''), filtro = f[0], setFiltro = f[1], o = useState(''), origen = o[0], setOrigen = o[1], m = useState(40), cuantas = m[0], setCuantas = m[1], a = useState(''), aviso = a[0], setAviso = a[1]; // todos los hooks antes de cualquier return
    useEffect(function () { wp.apiFetch({ path: '/uleam/v1/asistente-saber' }).then(setDatos).catch(function () { setDatos({ error: true }); }); }, []);
    if (!datos) return el('p', { className: 'uleam-ficha-carga' }, 'Cargando lo que sabe el asistente…');
    if (datos.error) return el('p', { className: 'uleam-ficha-err' }, 'No se pudo cargar. Recarga la página.');
    var q = filtro.trim().toLowerCase(), lista = datos.filas.filter(function (x) { return (!origen || x.f === origen) && (!q || (x.t + ' ' + x.x).toLowerCase().indexOf(q) > -1); });
    function comoPregunta(x) { p.cambiar({ faqs: p.datos.faqs.concat({ id: 0, t: x.t, c: x.x }) }); setAviso(x.t); }
    return el('section', { className: 'uleam-asis-grupo' }, el('h3', null, 'Todo lo que sabe responder'),
      el('p', { className: 'uleam-ficha-ayuda' }, 'El asistente responde con lo que ya está publicado en el sitio, y con las preguntas frecuentes. Si algo está mal o falta, se corrige en su origen (enlace «Editar»): aquí se actualiza solo.'),
      el('div', { className: 'uleam-asis-fuentes' },
        datos.fuentes.map(function (u) {
          return el('div', { key: u.nombre, className: 'uleam-asis-fuente' + (origen === u.nombre ? ' on' : '') },
            el('button', { type: 'button', 'aria-pressed': origen === u.nombre, onClick: function () { setOrigen(origen === u.nombre ? '' : u.nombre); setCuantas(40); } }, el('b', null, u.n), el('span', null, u.nombre)),
            el('a', { href: u.editar, target: '_blank', rel: 'noopener' }, 'Editar'));
        }),
        el('div', { className: 'uleam-asis-fuente fija' }, el('b', null, datos.archivos), el('span', null, 'documentos (se buscan y se ofrecen para ver o descargar)')),
        el('div', { className: 'uleam-asis-fuente fija' }, el('b', null, p.datos.faqs.length), el('span', null, 'preguntas frecuentes (pestaña anterior)'))),
      el('div', { className: 'uleam-ficha-barra' },
        el('label', { className: 'uleam-ficha-buscar' }, el('span', { className: 'sr-solo' }, 'Buscar en las respuestas'), el('input', { type: 'search', value: filtro, placeholder: 'Buscar en las respuestas…', onChange: function (e) { setFiltro(e.target.value); setCuantas(40); } })),
        el('p', { className: 'uleam-ficha-resumen' }, el('b', null, lista.length), origen ? ' de «' + origen + '»' : ' respuestas', q ? ' que coinciden' : '')),
      aviso ? el('p', { className: 'uleam-ficha-msg ok', role: 'status' }, '«' + aviso + '» se añadió a Preguntas frecuentes (sin guardar). Revísala y pulsa «Guardar cambios».') : null,
      el('div', { className: 'uleam-asis-saber' }, lista.slice(0, cuantas).map(function (x, i) {
        return el('div', { key: i, className: 'uleam-asis-sab' },
          el('span', { className: 'uleam-asis-etq' }, x.f),
          el('div', { className: 'uleam-asis-sab-t' }, el('b', null, x.t), el('p', null, x.x)),
          el('span', { className: 'uleam-asis-sab-acc' }, el('a', { href: x.u, target: '_blank', rel: 'noopener' }, 'Ver en el sitio'), el(C.Button, { variant: 'tertiary', onClick: function () { comoPregunta(x); } }, 'Añadir como pregunta')));
      })),
      !lista.length ? el('p', { className: 'uleam-ficha-vacio' }, 'Ninguna respuesta coincide con tu búsqueda.') : null,
      lista.length > cuantas ? el(C.Button, { variant: 'secondary', className: 'uleam-ficha-mas', onClick: function () { setCuantas(cuantas + 40); } }, 'Ver más (' + (lista.length - cuantas) + ')') : null);
  }
  function Respuestas(p) { return el('div', null, el(Prueba), el(Sabe, p)); }

  /* ---------- Avatar ---------- */
  function Tarjeta(p) {
    return el('div', { className: 'uleam-asis-av' },
      el('div', { className: 'uleam-asis-av-img' }, p.url ? el('img', { src: p.url, alt: '' }) : el('span', null, 'Sin imagen')),
      el('b', null, p.titulo), el('small', null, p.donde),
      el('div', { className: 'uleam-asis-av-acc' }, p.botones),
      p.estado ? el('em', null, p.estado) : null);
  }
  function Avatar(p) {
    var d = p.datos;
    function gesto(k, c) { var g = clon(d.gestos); Object.assign(g[k], c); p.cambiar({ gestos: g }); }
    var tarjetas = Object.keys(d.gestos).map(function (k) {
      var g = d.gestos[k];
      return el(Tarjeta, { key: k, url: g.url, titulo: g.etiqueta, donde: DONDE[k] || '', estado: g.propio ? 'Imagen propia' : 'Imagen original',
        botones: [
          el(C.Button, { key: 'c', variant: 'secondary', onClick: function () { elegirImagen('Imagen del avatar: ' + g.etiqueta, function (u) { gesto(k, { url: u, propio: true }); }); } }, 'Cambiar imagen'),
          g.propio ? el(C.Button, { key: 'o', variant: 'tertiary', onClick: function () { gesto(k, { url: g.defecto, propio: false }); } }, 'Usar la original') : null] });
    });
    var c = d.cabeza;
    tarjetas.push(el(Tarjeta, { key: 'cabeza', url: c.modo === 'ninguna' ? '' : c.url, titulo: 'Cabeza junto al botón', donde: 'Se asoma junto a «' + (d.textos.cb_boton || {}).valor + '» con el chat cerrado',
      estado: c.modo === 'ninguna' ? 'Sin imagen' : c.modo === 'propia' ? 'Imagen propia' : 'Imagen original',
      botones: [
        el(C.Button, { key: 'c', variant: 'secondary', onClick: function () { elegirImagen('Imagen junto al botón', function (u) { p.cambiar({ cabeza: Object.assign({}, c, { modo: 'propia', url: u }) }); }); } }, 'Cambiar imagen'),
        c.modo !== 'original' ? el(C.Button, { key: 'o', variant: 'tertiary', onClick: function () { p.cambiar({ cabeza: Object.assign({}, c, { modo: 'original', url: c.defecto }) }); } }, 'Usar la original') : null,
        c.modo !== 'ninguna' ? el(C.Button, { key: 'n', variant: 'tertiary', onClick: function () { p.cambiar({ cabeza: Object.assign({}, c, { modo: 'ninguna' }) }); } }, 'Quitar imagen') : null] }));
    return el('div', null,
      el('p', { className: 'uleam-ficha-ayuda' }, 'Elige o sube las imágenes desde la biblioteca de medios. Lo mejor: PNG o WebP con fondo transparente, de unos 454 × 680 px y menos de 300 KB, todas con el mismo tamaño y encuadre para que el cambio entre gestos sea suave.'),
      el('div', { className: 'uleam-asis-avs' }, tarjetas));
  }

  /* ---------- Opciones ---------- */
  function Opciones(p) {
    var d = p.datos, a = d.api;
    function api(c) { p.cambiar({ api: Object.assign({}, a, c) }); }
    return el('div', { className: 'uleam-asis-opciones' },
      el(C.ToggleControl, { label: 'Mostrar el asistente en el sitio', help: d.activo ? 'El botón flotante «' + d.textos.cb_boton.valor + '» aparece en todas las páginas.' : 'El asistente está oculto para los visitantes.', checked: d.activo, onChange: function (v) { p.cambiar({ activo: v }); }, __nextHasNoMarginBottom: true }),
      d.puede_api ? el('section', { className: 'uleam-asis-grupo' }, el('h3', null, 'Conexión con un agente externo (opcional)'),
        el('p', { className: 'uleam-ficha-ayuda' }, 'Sin conexión, el asistente responde con las preguntas frecuentes y el contenido del sitio. Si conecta un agente, este responde primero. Se envía POST JSON {"message", "history"} y se espera {"reply"}.'),
        el('div', { className: 'uleam-ficha-rejilla' },
          el(C.TextControl, { label: 'Dirección del agente (https://…)', type: 'url', value: a.url, onChange: function (v) { api({ url: v }); }, __nextHasNoMarginBottom: true }),
          a.clave_en_config ? el('p', { className: 'uleam-ficha-ayuda' }, 'La clave está definida en el servidor (wp-config.php) y tiene prioridad.')
            : el(C.TextControl, { label: 'Clave de la API', type: 'password', autoComplete: 'new-password', value: a.clave || '', placeholder: a.clave_guardada && !a.borrar_clave ? '•••••••• (guardada; escribe otra para cambiarla)' : '', help: 'Nunca se muestra ni llega al navegador de los visitantes.', onChange: function (v) { api({ clave: v }); }, __nextHasNoMarginBottom: true }),
          a.clave_guardada && !a.clave_en_config ? el(C.CheckboxControl, { label: 'Borrar la clave guardada', checked: !!a.borrar_clave, onChange: function (v) { api({ borrar_clave: v }); }, __nextHasNoMarginBottom: true }) : null))
        : el('p', { className: 'uleam-ficha-ayuda' }, 'La conexión con un agente externo la gestiona el administrador del sitio.'));
  }

  /* ---------- Vista previa ---------- */
  function Vista(p) {
    var d = p.datos, t = function (k) { return d.textos[k].valor; }, av = d.gestos.saludo.url, cab = d.cabeza.modo === 'ninguna' ? '' : d.cabeza.url;
    function burbuja(cls, txt) { return el('div', { className: 'uleam-asis-m ' + cls }, txt); }
    return el('div', { className: 'uleam-asis-vista' },
      el('p', { className: 'uleam-ficha-ayuda' }, 'Así se verá la conversación con lo que hay en esta pantalla (aunque aún no esté guardado).'),
      el('div', { className: 'uleam-asis-escena' },
        el('img', { className: 'uleam-asis-escena-av', src: av, alt: '' }),
        el('div', { className: 'uleam-asis-chat' },
          el('div', { className: 'uleam-asis-chat-cab' }, el('b', null, t('cb_titulo'))),
          el('div', { className: 'uleam-asis-chat-cuerpo' }, burbuja('bot', t('cb_saludo')), burbuja('yo', 'hola'), burbuja('bot', t('cb_hola')), burbuja('yo', '¿quién eres?'), burbuja('bot', t('cb_quien')),
            d.faqs.length ? el('div', { className: 'uleam-asis-sug' }, el('small', null, t('cb_arch')), d.faqs.slice(0, 3).map(function (f, i) { return el('span', { key: i }, f.t || '(pregunta sin escribir)'); })) : null),
          el('div', { className: 'uleam-asis-chat-campo' }, t('cb_campo'))),
        el('div', { className: 'uleam-asis-boton' }, cab ? el('img', { src: cab, alt: '' }) : null, el('span', null, t('cb_boton')))));
  }

  /* ---------- Aplicación ---------- */
  function App() {
    var s = useState(null), datos = s[0], setDatos = s[1], o = useState(''), orig = o[0], setOrig = o[1], m = useState({ t: '', ok: true }), msg = m[0], setMsg = m[1], g = useState(false), guardando = g[0], setGuardando = g[1];
    useEffect(function () {
      wp.apiFetch({ path: '/uleam/v1/asistente-config' }).then(function (j) { if (j.api) j.api.clave = ''; setDatos(j); setOrig(JSON.stringify(j)); }).catch(function () { setMsg({ t: 'No se pudo cargar el asistente. Recarga la página.', ok: false }); });
    }, []);
    var sucio = !!datos && JSON.stringify(datos) !== orig, err = datos ? errores(datos) : [];
    useEffect(function () { // aviso del navegador si se sale con cambios sin guardar
      var f = function (e) { if (sucio) { e.preventDefault(); e.returnValue = ''; } };
      window.addEventListener('beforeunload', f); return function () { window.removeEventListener('beforeunload', f); };
    }, [sucio]);
    function cambiar(c) { setDatos(Object.assign({}, datos, c)); setMsg({ t: '', ok: true }); }
    function guardar() {
      if (err.length) return;
      setGuardando(true);
      wp.apiFetch({ path: '/uleam/v1/asistente-config', method: 'POST', data: cuerpoDe(datos) })
        .then(function (j) { if (j.api) j.api.clave = ''; setDatos(j); setOrig(JSON.stringify(j)); setMsg({ t: 'Guardado. El sitio ya usa los cambios.', ok: true }); })
        .catch(function (e) { setMsg({ t: (e && e.message) || 'No se pudo guardar. Revisa los datos.', ok: false }); })
        .then(function () { setGuardando(false); });
    }
    if (!datos) return el('p', { className: 'uleam-ficha-carga' }, msg.t || 'Cargando el asistente…');
    var tabs = PESTANAS.map(function (t) { return t.name === 'faqs' ? { name: t.name, title: t.title + ' (' + datos.faqs.length + ')' } : t; });
    return el('div', { className: 'uleam-asis-app', onKeyDown: function (e) { if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) { e.preventDefault(); if (sucio && !err.length && !guardando) guardar(); } } },
      el('div', { className: 'uleam-asis-cab' }, el('h1', null, 'Asistente virtual'), el('p', null, 'Mensajes, preguntas frecuentes y avatar del chat de «' + datos.nombre + '». Los cambios se aplican al sitio al pulsar «Guardar cambios».')),
      el('div', { className: 'uleam-asis-cuerpo' },
        el(C.TabPanel, { tabs: tabs, className: 'uleam-ficha-tabs' }, function (t) {
          var p = { datos: datos, cambiar: cambiar, key: t.name };
          return t.name === 'mensajes' ? el(Mensajes, p) : t.name === 'faqs' ? el(Faqs, p) : t.name === 'respuestas' ? el(Respuestas, p) : t.name === 'avatar' ? el(Avatar, p) : t.name === 'opciones' ? el(Opciones, p) : el(Vista, p);
        })),
      el('div', { className: 'uleam-ficha-pie' },
        el('div', { className: 'uleam-ficha-estado' },
          err.length ? el('div', { className: 'uleam-ficha-err', role: 'alert' }, err.slice(0, 3).map(function (x, i) { return el('p', { key: i }, x); })) : null,
          msg.t ? el('p', { className: 'uleam-ficha-msg ' + (msg.ok ? 'ok' : 'mal'), role: 'status' }, msg.t) : (!err.length ? el('p', { className: 'uleam-ficha-cambios' + (sucio ? ' sucio' : '') }, sucio ? '● Cambios sin guardar (Ctrl+S para guardar)' : '✓ Todo guardado') : null)),
        el('div', { className: 'uleam-ficha-botones' }, el(C.Button, { variant: 'primary', isBusy: guardando, disabled: guardando || !sucio || err.length > 0, onClick: guardar }, 'Guardar cambios'))));
  }
  wp.element.render(el(App), raiz);
})(window.wp);
