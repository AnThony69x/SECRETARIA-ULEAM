// Asistente flotante: abre/cierra el panel, conversa con sugerencias que se renuevan y, si hay API, reenvía lo escrito al agente.
(function () {
  var cb = document.querySelector('.cb');
  if (!cb) return;
  var btn = cb.querySelector('.cb-btn'), panel = cb.querySelector('.cb-panel'), msgs = cb.querySelector('.cb-msgs');
  var form = cb.querySelector('.cb-form'), api = cb.dataset.api, datos = cb.querySelector('.cb-datos'), hist = [];
  var todas = [].map.call(datos.querySelectorAll('button'), function (b, i) { // sugerencias: enlace (data-u) o pregunta frecuente (respuesta en el div siguiente)
    return { i: i, html: b.innerHTML, t: b.textContent.trim(), u: b.dataset.u || '', ans: b.dataset.u ? '' : b.nextElementSibling.innerHTML };
  });
  var pool = todas.slice(), inicio = cb.dataset.ini || msgs.innerHTML, typing = '<span class="cb-typing" aria-label="Escribiendo"><i></i><i></i><i></i></span>';

  // Avatar: su gesto sigue al chat (saludo al abrir, pensando al esperar, respondiendo o error).
  var fig = cb.querySelector('.cb-figura'), tFig = 0;
  function gesto(e, ms) { // muestra la imagen del gesto e; con ms, vuelve a reposo al cabo de ese tiempo
    clearTimeout(tFig);
    fig.querySelectorAll('img').forEach(function (i) { i.classList.toggle('on', i.dataset.estado === e); }); // cruce suave entre gestos (CSS)
    if (ms) tFig = setTimeout(function () { gesto('reposo'); }, ms);
  }

  // La conversación vive en sessionStorage: sobrevive al cambiar de página y se borra al recargar (F5) o cerrar la pestaña.
  var CLAVE = 'cb_estado';
  function guardar() {
    try { sessionStorage.setItem(CLAVE, JSON.stringify({ h: msgs.innerHTML, p: pool.map(function (x) { return x.i; }), hist: hist, abierto: !panel.hidden })); } catch (e) {}
  }
  function abrir(v) {
    panel.hidden = !v;
    btn.setAttribute('aria-expanded', v);
    if (v) form.querySelector('input').focus();
    if (v) { fig.hidden = false; gesto('saludo', 2500); }
    else { gesto('reposo'); fig.hidden = true; } // al cerrar desaparece sin despedirse
    guardar();
  }
  function bajar() { msgs.scrollTo({ top: msgs.scrollHeight, behavior: 'smooth' }); }
  // Mensaje del asistente (con su ícono) o del usuario; devuelve la burbuja. html solo viene del servidor (ya filtrado con kses).
  function poner(cls, html, texto) {
    var m = document.createElement('div'), f = document.createElement('div');
    m.className = 'cb-m ' + cls;
    if (texto != null) m.textContent = texto; else m.innerHTML = html;
    f.className = 'cb-fila ' + cls;
    if (cls === 'bot') f.innerHTML = '<span class="cb-av2">' + panel.querySelector('.cb-av').innerHTML + '</span>';
    f.appendChild(m); msgs.appendChild(f); bajar();
    return m;
  }
  function quitar(m) { m.closest('.cb-fila').remove(); }
  function enlaces(lista) {
    var ul = document.createElement('ul'); ul.className = 'cb-docs';
    lista.forEach(function (d) {
      var li = document.createElement('li'), a = document.createElement('a');
      a.href = d.u; a.innerHTML = '<span></span>' + cb.dataset.flecha; a.firstChild.textContent = d.t; a.setAttribute('aria-label', d.t);
      if (a.host !== location.host) { a.target = '_blank'; a.rel = 'noopener'; } // los del mismo sitio se abren en la misma pestaña
      li.appendChild(a); ul.appendChild(li);
    });
    return ul;
  }
  // Archivos encontrados: icono del formato, nombre, órgano · periodo y los botones Ver y Descargar (solo textContent: nada del servidor entra como HTML).
  function archivos(lista) {
    var ul = document.createElement('ul'); ul.className = 'cb-arch';
    lista.forEach(function (d) {
      var li = document.createElement('li'), ic = document.createElement('span'), t = document.createElement('span'), acc = document.createElement('span');
      ic.className = 'arch'; ic.setAttribute('aria-hidden', 'true'); ic.dataset.ext = d.e || '';
      t.className = 'cb-arch-t'; t.innerHTML = '<b></b><small></small>';
      t.firstChild.textContent = d.t; t.lastChild.textContent = [d.et, d.g].filter(Boolean).join(' · ');
      acc.className = 'cb-arch-acc';
      [['btn pq', 'ver', 'ico-ver'], ['btn azul pq', 'bajar', 'ico-bajar']].forEach(function (b) {
        var a = document.createElement('a'); a.className = b[0]; a.href = d.u; a.setAttribute('aria-label', cb.dataset[b[1]] + ': ' + d.t);
        a.innerHTML = cb.dataset['ico' + (b[1] === 'ver' ? 'Ver' : 'Bajar')] + '<span></span>'; a.lastChild.textContent = cb.dataset[b[1]];
        if (b[1] === 'ver') { a.target = '_blank'; a.rel = 'noopener'; } else a.setAttribute('download', '');
        acc.appendChild(a);
      });
      li.appendChild(ic); li.appendChild(t); li.appendChild(acc); ul.appendChild(li);
    });
    return ul;
  }
  // Bloque de sugerencias al final de la conversación: reemplaza al anterior y muestra hasta 4 que aún no se usaron.
  function sugerir() {
    var v = msgs.querySelector('.cb-ir'); if (v) v.remove();
    if (!pool.length) return;
    var d = document.createElement('div'); d.className = 'cb-ir';
    d.innerHTML = '<small>' + datos.dataset.tit + '</small>';
    pool.slice(0, 4).forEach(function (s) {
      var b = document.createElement('button'); b.type = 'button'; b.innerHTML = s.html;
      b.dataset.i = s.i; // el clic se resuelve en msgs (delegado) para que siga vivo al restaurar la conversación
      d.appendChild(b);
    });
    msgs.appendChild(d); bajar();
  }
  // El asistente escribe, responde y vuelve a ofrecer opciones.
  function responder(fn) {
    var esp = poner('bot', typing);
    gesto('pensando');
    setTimeout(function () { quitar(esp); fn(); gesto('respondiendo', 2500); setTimeout(function () { poner('bot', '', datos.dataset.mas); sugerir(); }, 500); }, 700);
  }
  function elegir(s) {
    pool = pool.filter(function (x) { return x !== s; });
    var v = msgs.querySelector('.cb-ir'); if (v) v.remove();
    poner('yo', '', s.t);
    responder(function () {
      var m = poner('bot', s.u ? '' : s.ans, s.u ? datos.dataset.resp : null);
      if (s.u) m.appendChild(enlaces([{ t: s.t, u: s.u }]));
    });
  }
  msgs.addEventListener('click', function (e) {
    var b = e.target.closest('.cb-ir button');
    if (b && todas[+b.dataset.i]) elegir(todas[+b.dataset.i]);
  });
  cb.querySelector('.cb-rec').addEventListener('click', function () { // vuelve a empezar
    msgs.innerHTML = inicio; hist = []; pool = todas.slice();
    form.querySelector('input').value = ''; form.querySelector('input').focus(); sugerir();
  });
  btn.addEventListener('click', function () { abrir(panel.hidden); });
  var cab = cb.querySelector('.cb-cabeza'); // la cabeza junto al botón también abre el chat
  if (cab) cab.addEventListener('click', function () { btn.click(); });
  cb.querySelector('.cb-x').addEventListener('click', function () { abrir(false); btn.focus(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { abrir(false); btn.focus(); } });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var i = form.querySelector('input'), t = i.value.trim();
    if (!t) return;
    i.value = '';
    var v = msgs.querySelector('.cb-ir'); if (v) v.remove();
    poner('yo', '', t);
    var esp = poner('bot', typing);
    gesto('pensando');
    var mas = true; // «¿Te ayudo con algo más?» solo cuando aporta
    fetch(api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ message: t, history: hist }) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
      .then(function (j) {
        esp.innerHTML = j.reply; // html del servidor, ya filtrado con kses
        if (j.fin) mas = false;
        hist.push({ role: 'user', content: t }, { role: 'bot', content: esp.textContent });
        var rich = (j.docs || []).filter(function (d) { return d.e !== undefined; }), l = (j.docs || []).filter(function (d) { return d.e === undefined; }).concat(j.links || []);
        if (rich.length) esp.appendChild(archivos(rich));
        if (l.length) esp.appendChild(enlaces(l));
        gesto('respondiendo', 2500);
      })
      .catch(function (j) { esp.textContent = (j && j.message) || cb.dataset.error; gesto('error', 2500); mas = false; })
      .then(function () { setTimeout(function () { if (mas) poner('bot', '', datos.dataset.mas); sugerir(); }, 500); });
  });
  var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0], est = null;
  try {
    if (nav && nav.type === 'reload') sessionStorage.removeItem(CLAVE);
    else est = JSON.parse(sessionStorage.getItem(CLAVE));
  } catch (e) {}
  if (est && est.h) {
    cb.classList.add('cb-quieto'); // al volver de otra página no se repiten las animaciones de entrada
    setTimeout(function () { cb.classList.remove('cb-quieto'); }, 400);
    msgs.innerHTML = est.h;
    msgs.querySelectorAll('.cb-typing').forEach(function (t) { quitar(t.parentNode); }); // una respuesta a medias no se restaura
    pool = est.p.map(function (i) { return todas[i]; }).filter(Boolean); hist = est.hist || [];
    if (est.abierto) { panel.hidden = false; btn.setAttribute('aria-expanded', true); msgs.scrollTop = msgs.scrollHeight; }
  } else sugerir();
  fig.hidden = panel.hidden; gesto('reposo'); // al volver de otra página con el chat abierto, el avatar sigue ahí
  new MutationObserver(guardar).observe(msgs, { childList: true, subtree: true, characterData: true });
})();
