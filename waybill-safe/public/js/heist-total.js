// The landing's optional live total (HEIST-R5.4): "N heists tried, ₦0 stolen" once a heist has been tried, else just "₦0 stolen". One same-origin GET after the page has loaded.
// The element already holds a static fallback line of the same height, so nothing shifts; any failure leaves the fallback as it is.
(function () {
    'use strict';

    function naira(kobo) {
        var whole = Math.floor(kobo / 100);
        var cents = kobo % 100;
        var text = String(whole).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return '\u20A6' + text + (cents === 0 ? '' : '.' + (cents < 10 ? '0' : '') + cents);
    }

    function run() {
        var el = document.querySelector('[data-heist-total]');
        if (!el || typeof fetch !== 'function') {
            return;
        }
        fetch('/wk/heist-total', { credentials: 'omit', headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : Promise.reject(new Error('status')); })
            .then(function (d) {
                if (!d || !Number.isSafeInteger(d.tried) || !Number.isSafeInteger(d.stolen_minor)) {
                    return;
                }
                var stolen = naira(d.stolen_minor) + ' stolen';
                el.textContent = d.tried > 0 ? d.tried + (d.tried === 1 ? ' heist tried, ' : ' heists tried, ') + stolen : stolen;
            })
            .catch(function () {});
    }

    if (document.readyState === 'complete') {
        run();
    } else {
        window.addEventListener('load', run, { once: true });
    }
})();
