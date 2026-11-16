// InputRun theme choice: System (default, follows prefers-color-scheme), Light or Dark. The choice is kept in this browser only
// ('ir-theme' in localStorage). Self-hosted, no third-party code. It runs in <head> so the page never flashes the wrong theme.
(function () {
    var KEY = 'ir-theme';
    var root = document.documentElement;
    var ORDER = ['system', 'light', 'dark'];

    function stored() {
        try {
            var v = localStorage.getItem(KEY);
            return v === 'light' || v === 'dark' ? v : 'system';
        } catch (e) {
            return 'system';
        }
    }

    function apply(choice) {
        if (choice === 'light' || choice === 'dark') {
            root.setAttribute('data-theme', choice);
        } else {
            root.removeAttribute('data-theme');
        }
    }

    function label(button, choice) {
        button.textContent = button.getAttribute('data-label') + ': ' + button.getAttribute('data-' + choice);
    }

    apply(stored());

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-ir-theme-toggle]').forEach(function (button) {
            label(button, stored());
            button.addEventListener('click', function () {
                var next = ORDER[(ORDER.indexOf(stored()) + 1) % ORDER.length];
                try {
                    if (next === 'system') { localStorage.removeItem(KEY); } else { localStorage.setItem(KEY, next); }
                } catch (e) { /* private mode: the choice lasts for this page only */ }
                apply(next);
                document.querySelectorAll('[data-ir-theme-toggle]').forEach(function (b) { label(b, next); });
            });
        });
    });
})();
