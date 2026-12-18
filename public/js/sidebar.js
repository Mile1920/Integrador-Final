/*
 * Barra lateral contraíble de Mina Porco.
 * - Escritorio (>= 992px): alterna la clase "sidebar-mini" en <html> (solo iconos) y la recuerda.
 * - Móvil (< 992px): abre/cierra el cajón con la clase "nav-open" y una capa para cerrarlo.
 * No depende de material-dashboard.js; controla el botón #sidebarToggle.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'mina-porco-sidebar';
    var DESKTOP_MIN = 992;
    var html = document.documentElement;
    var overlay = null;
    var floatingTooltip = null;

    function isDesktop() {
        return window.matchMedia('(min-width: ' + DESKTOP_MIN + 'px)').matches;
    }

    function isMini() {
        return html.classList.contains('sidebar-mini');
    }

    function hideTooltip() {
        if (floatingTooltip) {
            floatingTooltip.classList.remove('is-visible');
        }
    }

    function showTooltip(link) {
        if (!isDesktop() || !isMini()) {
            hideTooltip();
            return;
        }
        var label = link.getAttribute('data-tooltip') || link.getAttribute('title');
        if (!label) return;

        if (!floatingTooltip) {
            floatingTooltip = document.createElement('div');
            floatingTooltip.className = 'sidebar-floating-tooltip';
            floatingTooltip.setAttribute('role', 'tooltip');
            document.body.appendChild(floatingTooltip);
        }

        var rect = link.getBoundingClientRect();
        floatingTooltip.textContent = label;
        floatingTooltip.style.left = (rect.right + 10) + 'px';
        floatingTooltip.style.top = (rect.top + (rect.height / 2)) + 'px';
        floatingTooltip.style.transform = 'translateY(-50%)';
        floatingTooltip.classList.add('is-visible');
    }

    function updateAria() {
        var btn = document.getElementById('sidebarToggle');
        if (!btn) {
            return;
        }
        var expanded = isDesktop()
            ? !isMini()
            : html.classList.contains('nav-open');
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    function setMini(on) {
        html.classList.toggle('sidebar-mini', on);
        hideTooltip();
        try {
            localStorage.setItem(STORAGE_KEY, on ? 'mini' : 'full');
        } catch (e) {}
        updateAria();
    }

    function getOverlay() {
        if (overlay) {
            return overlay;
        }
        overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        overlay.addEventListener('click', closeDrawer);
        document.body.appendChild(overlay);
        return overlay;
    }

    function openDrawer() {
        var layer = getOverlay();
        // Fuerza un reflujo para que la transición de entrada se reproduzca
        void layer.offsetWidth;
        html.classList.add('nav-open');
        updateAria();
    }

    function closeDrawer() {
        html.classList.remove('nav-open');
        updateAria();
    }

    function toggle() {
        if (isDesktop()) {
            setMini(!isMini());
        } else if (html.classList.contains('nav-open')) {
            closeDrawer();
        } else {
            openDrawer();
        }
    }

    function onReady() {
        var btn = document.getElementById('sidebarToggle');
        if (btn) {
            btn.addEventListener('click', function (event) {
                event.preventDefault();
                toggle();
            });
        }

        // En móvil, al seleccionar una opción se cierra el cajón.
        // En escritorio contraído, muestra un tooltip flotante al pasar el cursor.
        var menu = document.getElementById('sidebarMenu');
        if (menu) {
            menu.addEventListener('click', function (event) {
                if (isDesktop()) {
                    return;
                }
                var target = event.target;
                while (target && target !== menu) {
                    if (target.tagName === 'A' && target.classList.contains('nav-link')) {
                        closeDrawer();
                        return;
                    }
                    target = target.parentNode;
                }
            });

            menu.addEventListener('mouseover', function (event) {
                var link = event.target.closest ? event.target.closest('a.sidebar-link') : null;
                if (link) showTooltip(link);
            });

            menu.addEventListener('mouseout', function (event) {
                var link = event.target.closest ? event.target.closest('a.sidebar-link') : null;
                if (link && (!event.relatedTarget || !link.contains(event.relatedTarget))) {
                    hideTooltip();
                }
            });

            menu.addEventListener('focusin', function (event) {
                var link = event.target.closest ? event.target.closest('a.sidebar-link') : null;
                if (link) showTooltip(link);
            });

            menu.addEventListener('focusout', hideTooltip);

            var wrapper = menu.querySelector('.sidebar-wrapper');
            if (wrapper) {
                wrapper.addEventListener('scroll', hideTooltip, { passive: true });
            }
        }

        var closeMobileBtn = document.getElementById('sidebarCloseMobile');
        if (closeMobileBtn) {
            closeMobileBtn.addEventListener('click', function (event) {
                event.preventDefault();
                closeDrawer();
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !isDesktop() && html.classList.contains('nav-open')) {
                closeDrawer();
            }
        });

        // Al pasar a escritorio se cierra el cajón y se conserva el estado contraído
        window.addEventListener('resize', function () {
            hideTooltip();
            if (isDesktop() && html.classList.contains('nav-open')) {
                closeDrawer();
            }
            updateAria();
        });

        updateAria();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady);
    } else {
        onReady();
    }
})();
