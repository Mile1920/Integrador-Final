/* Iconos locales para .material-icons (la fuente no existe en local y mostraba el texto). Generado por scratch/gen_icons.ps1 */
(function () {
  'use strict';
  var ICONOS = {
    'access_time': '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'assessment': '<path d="M18 20V10M12 20V4M6 20v-6"/>',
    'bar_chart': '<path d="M18 20V10M12 20V4M6 20v-6"/>',
    'clear': '<path d="M18 6L6 18M6 6l12 12"/>',
    'dark_mode': '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
    'date_range': '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'error': '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    'filter_list': '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
    'light_mode': '<circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>',
    'login': '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
    'logout': '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'notifications': '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
    'notifications_active': '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 0 1-3.46 0"/>',
    'people': '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'picture_as_pdf': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
    'pie_chart': '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
    'refresh': '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
    'table_chart': '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/>',
    'trending_up': '<path d="M23 6l-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
    'warning': '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>'
  };
  function pintar(el) {
    if (!el || el.querySelector('svg')) { return; }
    var nombre = (el.textContent || '').trim();
    if (!ICONOS[nombre]) { return; }
    el.setAttribute('aria-hidden', 'true');
    el.innerHTML = '<svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-0.16em">' + ICONOS[nombre] + '</svg>';
    el.classList.add('icono-listo');
  }
  function todos() {
    document.querySelectorAll('.material-icons').forEach(pintar);
  }
  function iniciar() {
    todos();
    // Algunos scripts cambian el texto del icono (p. ej. tema claro/oscuro): se vuelve a pintar.
    new MutationObserver(function (cambios) {
      cambios.forEach(function (c) {
        var el = c.target.nodeType === 3 ? c.target.parentElement : c.target;
        if (el && el.classList && el.classList.contains('material-icons')) {
          if (el.querySelector('svg') && c.type === 'characterData') { return; }
          pintar(el);
        }
      });
    }).observe(document.body, { childList: true, characterData: true, subtree: true });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', iniciar); } else { iniciar(); }
})();