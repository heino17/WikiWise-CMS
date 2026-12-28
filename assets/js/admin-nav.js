// Phone-Adminmenue einklappbar: bis 670 px startet es eingeklappt
// (gespeicherte Wahl gewinnt), der Knopf (☰) klappt es auf/zu.
// Am Desktop (>= 671 px) wird der Panel immer gezeigt, Knopf ist versteckt.
(function () {
    var btn = document.querySelector('[data-admin-nav-toggle]');
    if (!btn) return;
    var panel = document.getElementById('admin-nav-panel');
    if (!panel) return;
    var KEY = 'ww-admin-nav-open';
    var mq = window.matchMedia ? window.matchMedia('(max-width: 670px)') : null;
    var isPhone = function () { return mq ? mq.matches : window.innerWidth <= 670; };
    var sync = function () {
        var phone = isPhone();
        var open = phone ? !panel.classList.contains('admin-nav-collapsed') : true;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    var applyStored = function () {
        if (!isPhone()) { panel.classList.remove('admin-nav-collapsed'); sync(); return; }
        var stored = null;
        try { stored = localStorage.getItem(KEY); } catch (e) {}
        panel.classList.toggle('admin-nav-collapsed', stored !== '1');
        sync();
    };
    btn.addEventListener('click', function () {
        var collapsed = panel.classList.toggle('admin-nav-collapsed');
        try { localStorage.setItem(KEY, collapsed ? '0' : '1'); } catch (e) {}
        sync();
    });
    panel.addEventListener('click', function (ev) {
        // Tippen auf einen Menue-Link klappt auf dem Phone wieder zu,
        // damit man nach dem Wechsel gleich den Inhalt sieht.
        if (!isPhone() || panel.classList.contains('admin-nav-collapsed')) return;
        var a = ev.target && ev.target.closest ? ev.target.closest('a') : null;
        if (!a) return;
        panel.classList.add('admin-nav-collapsed');
        try { localStorage.setItem(KEY, '0'); } catch (e) {}
        sync();
    });
    if (mq) {
        if (mq.addEventListener) mq.addEventListener('change', applyStored);
        else if (mq.addListener) mq.addListener(applyStored);
    }
    applyStored();
})();
