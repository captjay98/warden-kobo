// Motion and haptics, one small file, same origin, no library. Everything here follows a direct user action or a change the user
// asked for; nothing runs on load. Under prefers-reduced-motion no class is added and nothing vibrates.
(function () {
    'use strict';
    var reduced = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : { matches: false };
    var acted = 0;      // when the visitor last pressed, tapped or typed; 0 once a result has been answered
    var seen = {};      // one answer per kind inside 600 ms
    var CODE = 'input[inputmode="numeric"][maxlength],input[autocomplete="one-time-code"]';
    var DONE = '.wk-chip--release,.wk-chip--done,.wk-chip--paid';

    // The one haptics helper: supported, after a direct action (last 10 s), and never under reduced motion.
    function buzz(pattern) {
        if (reduced.matches || !acted || Date.now() - acted > 10000 || typeof navigator.vibrate !== 'function') return;
        try { navigator.vibrate(pattern); } catch (e) { /* a refused vibration is not an error */ }
    }
    window.wkHaptic = { tap: function () { buzz(10); }, wrong: function () { buzz([30, 40, 30]); }, ok: function () { buzz(20); } };

    // Run a one-shot CSS animation class again, then remove it.
    function play(el, cls) {
        if (!el || reduced.matches) return;
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
        el.addEventListener('animationend', function done() { el.classList.remove(cls); el.removeEventListener('animationend', done); });
    }
    function once(kind) {
        var now = Date.now();
        if (seen[kind] && now - seen[kind] < 600) return false;
        seen[kind] = now;
        return true;
    }

    ['pointerdown', 'keydown', 'submit', 'click'].forEach(function (type) {
        document.addEventListener(type, function () { acted = Date.now(); }, true);
    });

    // Keypad: each digit pops the code box and gives a 10 ms tap.
    document.addEventListener('click', function (event) {
        var key = event.target.closest && event.target.closest('.wb-keypad button, .ir-keypad button');
        if (!key || !/^\d$/.test(key.textContent.trim())) return;
        window.wkHaptic.tap();
        play(document.querySelector(CODE), 'wk-pop');
    });

    function within(node, selector) {
        var el = node.nodeType === 1 ? node : node.parentElement;
        return el ? (el.closest(selector) || el.querySelector(selector)) : null;
    }

    new MutationObserver(function (list) {
        list.forEach(function (m) {
            var nodes = [m.target].concat(Array.prototype.slice.call(m.addedNodes));
            nodes.forEach(function (node) {
                var tick = within(node, '.wk-heist__count,[data-heist-total]');
                if (tick) play(tick, 'wk-tick');
                if (!acted) return;
                var alert = within(node, '[role="alert"]');
                var input = alert && alert.closest('form') && alert.closest('form').querySelector(CODE);
                if (input && once('wrong')) {
                    play(input.closest('.wk-field,.wb-field,.ir-field') || input, 'wk-shake');   // the text error stays on screen
                    window.wkHaptic.wrong();
                    return;
                }
                var live = within(node, '[aria-live="polite"],[role="status"],[data-wk-success]');
                var ok = live && (live.matches('[data-wk-success]') ? live : live.querySelector(DONE));
                if (ok && once('ok')) {
                    play(ok, 'wk-check');
                    window.wkHaptic.ok();
                    acted = 0;
                }
            });
        });
    }).observe(document.documentElement, { childList: true, subtree: true, characterData: true });
})();
