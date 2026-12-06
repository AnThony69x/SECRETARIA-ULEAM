// Personalizar → Colores: aviso cuando un color elegido no daría contraste tal cual, y vuelta a los colores institucionales.
(function (api) {
  function luz(hex) {
    var h = hex.replace('#', ''); if (h.length === 3) h = h.replace(/./g, '$&$&');
    var l = [0, 2, 4].map(function (i) { var v = parseInt(h.substr(i, 2), 16) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
    return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
  }
  ['uleam_color_principal', 'uleam_color_acento'].forEach(function (id) {
    api(id, function (s) {
      function revisar(v) {
        var mal = v && (1.05 / (luz(v) + 0.05)) < 4.5;
        s.notifications.remove('contraste');
        if (mal) s.notifications.add(new api.Notification('contraste', { type: 'warning', message: 'Ese color es muy claro para escribir encima o con él: se usará su mismo tono, más oscuro.' }));
      }
      s.bind(revisar); revisar(s.get());
    });
  });
  // Elegir una paleta deja sin efecto los ajustes sueltos, para que se vea tal como en la muestra.
  api('uleam_paleta', function (s) { s.bind(function () { api('uleam_color_principal').set(''); api('uleam_color_acento').set(''); }); });
  document.addEventListener('click', function (e) {
    if (!e.target.closest || !e.target.closest('[data-uleam-institucional]')) return;
    api('uleam_paleta').set('institucional'); api('uleam_color_principal').set(''); api('uleam_color_acento').set('');
  });
})(window.wp.customize);
