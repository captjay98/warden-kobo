// EDGE-R3: wakes the database before a visitor signs up. One same-origin call to /health/warm on page load and, at most once a
// minute, when a [data-warm] link is hovered or touched. The call is fire and forget: a failure is swallowed and never shown.
// It also guards the plain sign-up and sign-in forms ([data-wk-wake]): on submit the button is disabled (no double submit) and,
// if no response has come after 1.5 s, the form's reserved [data-wk-wake-line] is shown ("waking up the database").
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

    function guard(event) {
        var form = event.target;
        if (!form || !form.hasAttribute || !form.hasAttribute('data-wk-wake') || event.defaultPrevented) {
            return;
        }
        if (form.getAttribute('data-wk-busy') === '1') {
            event.preventDefault();
            return;
        }
        form.setAttribute('data-wk-busy', '1');
        var buttons = form.querySelectorAll('button[type="submit"], button:not([type])');
        var line = form.querySelector('[data-wk-wake-line]');
        // Disable after the browser has taken the form data and started the request.
        setTimeout(function () {
            for (var i = 0; i < buttons.length; i++) {
                buttons[i].disabled = true;
            }
        }, 0);
        setTimeout(function () {
            if (line && form.getAttribute('data-wk-busy') === '1') {
                line.classList.add('wk-wake--on');
            }
        }, 1500);
    }

    function reset() {
        var forms = document.querySelectorAll('form[data-wk-wake]');
        for (var i = 0; i < forms.length; i++) {
            forms[i].removeAttribute('data-wk-busy');
            var buttons = forms[i].querySelectorAll('button[type="submit"], button:not([type])');
            for (var j = 0; j < buttons.length; j++) {
                buttons[j].disabled = false;
            }
            var line = forms[i].querySelector('[data-wk-wake-line]');
            if (line) {
                line.classList.remove('wk-wake--on');
            }
        }
    }

    // Delegated, so it works whenever this async script arrives; a page restored from the back button starts clean.
    document.addEventListener('submit', guard);
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            reset();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bind);
    } else {
        bind();
    }
})();
