// Buscador del encabezado con resultados en vivo: al escribir 2 o más letras muestra los mejores archivos (con Ver y Descargar) y páginas.
// Enter sigue yendo a la página de resultados. Teclado: ↓ entra a la lista, ↑↓ se mueven, Esc cierra y vuelve al campo.
(function () {
  if (!window.fetch || !window.AbortController) return;
  document.querySelectorAll('form.buscar').forEach(vivo);

  function vivo(f) {
  var inp = f.querySelector('input[type=search]'), api = f.dataset.api, panel = document.createElement('div'), t = 0, ctl = null, ult = '';
  panel.id = 'bus-sug-' + (f.className.match(/buscar-\w+/) || ['x'])[0]; panel.className = 'bus-sug'; panel.hidden = true; panel.setAttribute('role', 'region'); panel.setAttribute('aria-label', 'Resultados sugeridos');
  var estado = document.createElement('p'); estado.className = 'sr'; estado.setAttribute('role', 'status'); estado.setAttribute('aria-live', 'polite'); // anuncia cuántos hay
  f.appendChild(panel); f.appendChild(estado);

  function abrir(v) {
    panel.hidden = !v; inp.setAttribute('aria-expanded', v ? 'true' : 'false');
    if (v && window.matchMedia('(max-width:860px)').matches) panel.style.top = (f.getBoundingClientRect().bottom + 8) + 'px'; // en el móvil el panel es fijo: se coloca bajo la barra
  }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }
  function titulo(txt) { return el('h2', 'bus-sug-t', txt); }

  function fila(d) { // todo con textContent: nada del servidor entra como HTML
    var li = el('li', 'bus-fila'), ic = el('span', 'arch'), tx = el('span', 'bus-fila-t'), ac = el('span', 'bus-fila-acc');
    ic.setAttribute('aria-hidden', 'true'); ic.dataset.ext = d.e || '';
    tx.appendChild(el('b', '', d.t)); tx.appendChild(el('small', '', [d.et, d.g].filter(Boolean).join(' · ')));
    [['btn pq', 'ver', 'Ver'], ['btn azul pq', 'bajar', 'Bajar']].forEach(function (b) {
      var a = el('a', b[0]); a.href = d.u; a.setAttribute('aria-label', f.dataset[b[1]] + ': ' + d.t);
      a.innerHTML = f.dataset['ico' + b[2]] + '<span></span>'; a.lastChild.textContent = f.dataset[b[1]];
      if (b[1] === 'ver') { a.target = '_blank'; a.rel = 'noopener'; } else a.setAttribute('download', '');
      ac.appendChild(a);
    });
    li.appendChild(ic); li.appendChild(tx); li.appendChild(ac);
    return li;
  }

  function pintar(j) {
    panel.textContent = '';
    if (j.docs.length) {
      panel.appendChild(titulo(f.dataset.docs + (j.total > j.docs.length ? ' (' + j.total + ')' : '')));
      var ul = el('ul', 'bus-filas'); j.docs.forEach(function (d) { ul.appendChild(fila(d)); }); panel.appendChild(ul);
    }
    if (j.paginas.length) {
      panel.appendChild(titulo(f.dataset.pags));
      var ul2 = el('ul', 'bus-pags');
      j.paginas.forEach(function (p) { var li = el('li'), a = el('a', '', p.t); a.href = p.u; li.appendChild(a); ul2.appendChild(li); });
      panel.appendChild(ul2);
    }
    if (!j.docs.length && !j.paginas.length) panel.appendChild(el('p', 'bus-vacio', 'No encontré resultados para «' + j.q + '». Prueba con otro año o con el nombre del órgano.'));
    var todos = el('a', 'bus-todos', 'Ver todos los resultados'); todos.href = j.url; panel.appendChild(todos);
    estado.textContent = j.docs.length + j.paginas.length ? (j.total || j.docs.length) + ' resultados sugeridos' : 'Sin resultados';
    abrir(true);
  }

  function buscar() {
    var q = inp.value.trim();
    if (q.length < 2) { abrir(false); estado.textContent = ''; return; }
    if (q === ult) { abrir(true); return; }
    ult = q;
    if (ctl) ctl.abort();
    ctl = new AbortController();
    fetch(api + (api.indexOf('?') > -1 ? '&' : '?') + 'q=' + encodeURIComponent(q), { signal: ctl.signal, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
      .then(pintar)
      .catch(function (e) { if (e && e.name === 'AbortError') return; abrir(false); ult = ''; }); // si falla, el campo sigue funcionando como búsqueda normal
  }
  inp.addEventListener('input', function () { clearTimeout(t); t = setTimeout(buscar, 250); });
  inp.addEventListener('focus', function () { if (inp.value.trim().length >= 2 && panel.childNodes.length) abrir(true); });

  // Teclado
  function enlaces() { return [].slice.call(panel.querySelectorAll('a')); }
  inp.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown' && !panel.hidden) { e.preventDefault(); var l = enlaces()[0]; if (l) l.focus(); } });
  panel.addEventListener('keydown', function (e) {
    var l = enlaces(), i = l.indexOf(document.activeElement);
    if (e.key === 'ArrowDown') { e.preventDefault(); (l[i + 1] || l[0]).focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (i <= 0) inp.focus(); else l[i - 1].focus(); }
  });
  f.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { abrir(false); inp.focus(); } });
  document.addEventListener('click', function (e) { if (!f.contains(e.target)) abrir(false); });
  f.addEventListener('focusout', function (e) { if (e.relatedTarget && !f.contains(e.relatedTarget)) abrir(false); });
  }
})();
