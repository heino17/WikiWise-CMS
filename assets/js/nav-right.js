(function () {
    var root = document.documentElement;
    var btn = document.querySelector('[data-nav-right-toggle]');
    if (!btn) return;

    var mq = window.matchMedia ? window.matchMedia('(max-width: 720px)') : null;
    var isNarrow = function () { return mq ? mq.matches : window.innerWidth <= 720; };
    var keyFor = function (narrow) {
        return narrow ? 'ww-nav-right-collapsed-narrow' : 'ww-nav-right-collapsed';
    };

    var autoOpen = btn.getAttribute('data-nav-right-auto-open') !== '0';

    var syncAria = function () {
        var open = !root.classList.contains('nav-right-collapsed');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    var applyStored = function () {
        var narrow = isNarrow();
        var stored = null;
        try { stored = localStorage.getItem(keyFor(narrow)); } catch (e) {}
        if (narrow) {
            root.classList.toggle('nav-right-collapsed', stored !== '0');
        } else if (stored === '1') {
            root.classList.toggle('nav-right-collapsed', true);
        } else if (stored === '0') {
            root.classList.toggle('nav-right-collapsed', false);
        } else {
            root.classList.toggle('nav-right-collapsed', !autoOpen);
        }
        syncAria();
    };

    btn.addEventListener('click', function () {
        var collapsed = root.classList.toggle('nav-right-collapsed');
        try { localStorage.setItem(keyFor(isNarrow()), collapsed ? '1' : '0'); } catch (e) {}
        syncAria();
        try { window.dispatchEvent(new Event('resize')); } catch (e) {}
    });

    if (mq) {
        if (mq.addEventListener) mq.addEventListener('change', applyStored);
        else if (mq.addListener) mq.addListener(applyStored);
    }
    syncAria();
})();
