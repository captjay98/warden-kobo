// The marketing bar gains a border once the page scrolls (data-scrolled). Same origin, no inline script on guest pages.
(function () {
    var bar = document.querySelector('[data-ir-topbar]');
    if (!bar) return;
    var onScroll = function () {
        bar.setAttribute('data-scrolled', window.scrollY > 12 ? 'true' : 'false');
    };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
})();
