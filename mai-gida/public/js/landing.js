// The landing's two small switchers: the state rule pack and the heist attack. Each button group
// ([data-tabs]) shows the panel with the same key. Without this script the first panel shows and the
// buttons do nothing, so the page still reads in full.
(function () {
    'use strict';

    document.querySelectorAll('[data-tabs]').forEach(function (group) {
        var kind = group.getAttribute('data-tabs') === 'state' ? 'state' : 'attack';
        var buttons = group.querySelectorAll('[data-tab]');
        var panels = document.querySelectorAll('[data-panel="' + kind + '"]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var key = button.getAttribute('data-tab');
                buttons.forEach(function (b) { b.setAttribute('aria-pressed', b === button ? 'true' : 'false'); });
                panels.forEach(function (p) {
                    if (p.getAttribute('data-key') === key) { p.removeAttribute('data-off'); } else { p.setAttribute('data-off', ''); }
                });
            });
        });
    });
})();
