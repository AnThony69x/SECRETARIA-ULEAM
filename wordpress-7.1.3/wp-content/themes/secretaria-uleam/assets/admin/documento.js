// Admin de Documentos: elegir archivo, sugerir periodo y título desde la fecha, validar antes de guardar y subir varios.
(function () {
  var dx = document.getElementById('dx');
  var masivo = document.getElementById('dx-masivo');
  if (!dx && !masivo) return;
  var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

  function elegir(multiple, alElegir) {
    var m = wp.media({ multiple: multiple ? 'add' : false, title: multiple ? 'Elija los archivos' : 'Elija el archivo' });
    m.on('select', function () { alElegir(m.state().get('selection').toJSON()); });
    m.open();
  }

  // --- Subir varios ---
  if (masivo) {
    var ids = document.getElementById('dx-ids'), lista = document.getElementById('dx-lista'), crear = document.getElementById('dx-crear');
    document.getElementById('dx-elegir').addEventListener('click', function () {
      elegir(true, function (as) {
        ids.value = as.map(function (a) { return a.id; }).join(',');
        lista.innerHTML = '';
        as.forEach(function (a) { var li = document.createElement('li'); li.textContent = a.filename; lista.appendChild(li); });
        crear.disabled = !as.length;
        crear.textContent = as.length ? 'Crear ' + as.length + (as.length === 1 ? ' documento' : ' documentos') : 'Crear documentos';
      });
    });
    masivo.addEventListener('submit', function (e) {
      if (!masivo.querySelector('#dx-seccion').value) { e.preventDefault(); alert('Elija primero dónde se mostrarán los documentos.'); }
    });
    return;
  }

  // --- Formulario de un documento ---
  var $ = function (id) { return document.getElementById(id); };
  var sec = $('dx-seccion'), fecha = $('dx-fecha'), grupo = $('dx-grupo'), tipo = $('dx-tipo'), titulo = $('title'),
      pdf = $('pdf_id'), url = $('pdf_url'), err = $('dx-error'), vista = $('dx-vista'), sugerido = '';
  var nuevo = dx.dataset.nuevo === '1', manual = !nuevo; // en un documento existente no se pisa nada solo

  function fechaLarga(v) { var p = v.split('-'); return p.length === 3 ? p[2] + ' de ' + MESES[+p[1] - 1] + ' de ' + p[0] : ''; }

  // Las sesiones llevan la fecha en el título: así la web las ordena por fecha (más reciente primero).
  function sugerir() {
    var op = sec.options[sec.selectedIndex], slug = sec.value, f = fecha.value;
    if (!f) return;
    if (!manual && !/miembros/.test(slug)) grupo.value = 'Año ' + f.slice(0, 4);
    var ses = /sesiones-ordinarias/.test(slug) ? 'Ordinaria' : /sesiones-extraordinarias/.test(slug) ? 'Extraordinaria' : '';
    if (ses && (!titulo.value || titulo.value === sugerido)) {
      sugerido = 'Sesión ' + ses + ' del ' + fechaLarga(f) + '; ' + (tipo.value === 'acta' ? 'Acta ' : 'Resolución ');
      titulo.value = sugerido;
      var p = $('title-prompt-text'); if (p) p.classList.add('screen-reader-text');
    }
    pintar();
  }

  function pintar() {
    var s = sec.value ? sec.options[sec.selectedIndex].text : '';
    vista.textContent = s && grupo.value ? 'Se mostrará en «' + s + '», dentro de «' + grupo.value + '».' : '';
  }

  $('pdf_btn').addEventListener('click', function () {
    elegir(false, function (as) {
      var a = as[0]; if (!a) return;
      pdf.value = a.id; url.value = '';
      $('pdf_nombre').textContent = a.filename;
      $('pdf_btn').textContent = 'Cambiar archivo';
      if (!titulo.value) { // título provisional con el nombre del archivo
        titulo.value = sugerido = a.filename.replace(/\.[^.]+$/, '').replace(/[_]+/g, ' ');
        var p = $('title-prompt-text'); if (p) p.classList.add('screen-reader-text');
      }
    });
  });

  grupo.addEventListener('input', function () { manual = true; pintar(); });
  [sec, fecha, tipo].forEach(function (c) { c.addEventListener('change', sugerir); });
  sugerir(); pintar();

  // Avisar con un mensaje claro en vez de guardar un documento incompleto.
  var form = $('post');
  form.addEventListener('submit', function (e) {
    var falta = !sec.value ? 'Elija dónde se mostrará el documento (paso 1).'
      : (!pdf.value && !url.value) ? 'Suba o elija el archivo (paso 2).'
      : !titulo.value.trim() ? 'Escriba el nombre del documento.' : '';
    if (!falta) { err.hidden = true; return; }
    e.preventDefault();
    err.textContent = falta; err.hidden = false; err.scrollIntoView({ behavior: 'smooth', block: 'center' });
    var b = document.getElementById('publish'); if (b) b.classList.remove('disabled'); // WordPress lo bloquea al enviar
    var sp = document.getElementById('spinner'); if (sp) sp.classList.remove('is-active');
  });
})();
