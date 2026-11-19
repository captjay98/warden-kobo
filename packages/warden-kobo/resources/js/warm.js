// EDGE-R3: wakes the database before a visitor signs up. One same-origin call to /health/warm on page load and, at most once a
// minute, when a [data-warm] link is hovered or touched. The call is fire and forget: a failure is swallowed and never shown.
(function () {
    'use strict';

    var last = 0;

    function warm() {
        var now = Date.now();
        if (last !== 0 && now - last < 60000) {
            return;
        }
        last = now;
        try {
            fetch('/health/warm', { keepalive: true, credentials: 'omit' }).catch(function () {});
        } catch (e) {
            // an old browser without fetch or keepalive: nothing to do
        }
    }

    function bind() {
        warm();
        var links = document.querySelectorAll('[data-warm]');
        for (var i = 0; i < links.length; i++) {
            links[i].addEventListener('pointerenter', warm, { passive: true });
            links[i].addEventListener('touchstart', warm, { passive: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }
})();
