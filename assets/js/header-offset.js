/**
 * Haelt Sprungziele unter dem sticky Header frei.
 *
 * Der Browser scrollt ein Ankerziel an den oberen Rand des Scrollbereichs.
 * Steht dort ein sticky Header, liegt die Ueberschrift darunter. Dieses
 * Skript misst die tatsaechliche Header-Hoehe (sie kann durch Logo,
 * Slogan oder umbrechende Menues stark schwanken) und legt sie als
 * --header-offset ab. site.css nutzt den Wert fuer scroll-padding-top.
 *
 * Auf schmalen Fenstern ist der Header nicht sticky (siehe site.css),
 * dann bleibt der Abstand 0.
 */
(function () {
    var header = document.querySelector('.site-header');
    var root = document.documentElement;
    if (!header) return;

    var mq = window.matchMedia ? window.matchMedia('(min-width: 721px)') : null;
    var isWide = function () { return mq ? mq.matches : window.innerWidth > 720; };

    var sync = function () {
        var sticky = isWide() && header.classList.contains('sticky');
        root.classList.toggle('hat-sticky-header', sticky);
        if (!sticky) {
            root.style.setProperty('--header-offset', '0px');
            return;
        }
        // Etwas Luft unter dem Kopf, damit die Ueberschrift nicht klebt.
        var height = Math.round(header.getBoundingClientRect().height) + 14;
        root.style.setProperty('--header-offset', height + 'px');
    };

    sync();
    window.addEventListener('load', sync);
    window.addEventListener('resize', sync);
    window.addEventListener('pageshow', sync);
    if (mq && mq.addEventListener) mq.addEventListener('change', sync);
    else if (mq && mq.addListener) mq.addListener(sync);

    if (typeof ResizeObserver === 'function') {
        new ResizeObserver(sync).observe(header);
    }

    // Ein Klick auf einen Anker im selben Dokument: Der Sprung passiert
    // erst nach dem Klick, die Hoehe steht zu diesem Zeitpunkt schon fest.
    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href^="#"]') : null;
        if (!link) return;
        var id = link.getAttribute('href').slice(1);
        if (!id || !document.getElementById(id)) return;
        sync();
    }, true);
})();
