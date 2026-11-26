// Site header menu (header v3). Below 900px a Menu button ([data-wk-menu-button], aria-controls the panel) opens a full-screen panel
// with the nav. The button carries aria-expanded; opening moves focus to the panel's first link and makes everything else inert, and
// Tab wraps inside; Esc, a [data-wk-menu-close] button or any link closes it, and focus returns to the button unless a link was
// followed. From 900px the panel never shows. Same origin, no inline script; each app copies this file with `composer css`.
(function () {
    var button = document.querySelector('[data-wk-menu-button]');
    if (!button) return;
    var panel = document.getElementById(button.getAttribute('aria-controls'));
    if (!panel) return;
    var wide = window.matchMedia('(min-width: 900px)');
    var inerted = [];

    function setInert(on) {
        if (!on) {
            inerted.forEach(function (el) { el.inert = false; });
            inerted = [];
            return;
        }
        for (var node = panel; node && node.parentElement && node !== document.body; node = node.parentElement) {
            var siblings = node.parentElement.children;
            for (var i = 0; i < siblings.length; i++) {
                var el = siblings[i];
                if (el !== node && !el.inert && el.tagName !== 'SCRIPT') {
                    el.inert = true;
                    inerted.push(el);
                }
            }
        }
    }

    var leaving = null;
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function open() {
        clearTimeout(leaving);
        panel.removeAttribute('data-leaving');
        panel.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        document.documentElement.setAttribute('data-wk-menu-open', '');
        setInert(true);
        var first = panel.querySelector('nav a[href]') || panel.querySelector('a[href], button');
        if (first) first.focus();
    }

    function close(returnFocus) {
        if (panel.hidden || panel.hasAttribute('data-leaving')) return;
        // The panel slides out in 200 ms (wk-motion.css) before it is hidden; with reduced motion it hides at once.
        if (calm.matches) { panel.hidden = true; } else {
            panel.setAttribute('data-leaving', '');
            leaving = setTimeout(function () { panel.hidden = true; panel.removeAttribute('data-leaving'); }, 200);
        }
        button.setAttribute('aria-expanded', 'false');
        document.documentElement.removeAttribute('data-wk-menu-open');
        setInert(false);
        if (returnFocus) button.focus();
    }

    button.addEventListener('click', function () {
        if (panel.hidden) open(); else close(true);
    });
    panel.addEventListener('click', function (event) {
        var target = event.target.closest('a[href], [data-wk-menu-close]');
        if (!target) return;
        close(!target.matches('a[href]'));
    });
    document.addEventListener('keydown', function (event) {
        if (panel.hidden) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);
            return;
        }
        // Tab wraps inside the open panel, so focus never leaves it for the page or the browser's own controls.
        if (event.key !== 'Tab') return;
        var items = panel.querySelectorAll('a[href], button:not([disabled])');
        if (items.length === 0) return;
        var first = items[0];
        var last = items[items.length - 1];
        var inside = panel.contains(document.activeElement);
        if (event.shiftKey && (document.activeElement === first || !inside)) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !inside)) {
            event.preventDefault();
            first.focus();
        }
    });
    var onWide = function (event) { if (event.matches) close(false); };
    if (wide.addEventListener) wide.addEventListener('change', onWide); else wide.addListener(onWide);
})();
