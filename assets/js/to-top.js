/* „Nach oben“-Knopf: erscheint, sobald die Seite ein Stück gescrollt ist, und
   springt mit einem Klick an den Seitenanfang. Ohne JavaScript bleibt der Knopf
   unsichtbar (hidden-Attribut im Markup), damit keine tote Schaltfläche steht. */
(function () {
    var btn = document.querySelector('[data-to-top]');
    if (!btn) {
        return;
    }

    // Ab dieser Scrollhöhe wird der Knopf eingeblendet. Er soll nicht bei jeder
    // kurzen Seite auftauchen, sondern erst, wenn man wirklich unterwegs ist.
    var SHOW_AFTER = 320;

    var threshold = SHOW_AFTER;
    var ticking = false;

    // Ohne das hidden-Attribut übernimmt die Sichtbarkeit die Klasse
    // „is-visible“; so kann das Ein- und Ausblenden weich laufen.
    btn.hidden = false;

    // Bei aktivierter Bewegungsreduzierung wird nicht animiert, sondern direkt
    // gesprungen.
    function smooth() {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        return !reduce && 'scrollBehavior' in document.documentElement.style;
    }

    function refresh() {
        var y = window.pageYOffset || document.documentElement.scrollTop || 0;
        btn.classList.toggle('is-visible', y > threshold);
    }

    function onScroll() {
        if (ticking) {
            return;
        }
        ticking = true;
        window.requestAnimationFrame(function () {
            ticking = false;
            refresh();
        });
    }

    btn.addEventListener('click', function () {
        if (smooth()) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            window.scrollTo(0, 0);
        }
        // Nach dem Sprung soll der Fokus wieder am Anfang der Seite stehen –
        // sonst landet die Tastaturbedienung weiter am Seitenende.
        var heading = document.querySelector('main h1, .page-content h1, h1');
        if (heading) {
            heading.setAttribute('tabindex', '-1');
            heading.focus({ preventScroll: true });
        }
    });

    // Kurze Seiten brauchen keinen Knopf: dort gibt es nichts zu scrollen.
    function measure() {
        var height = Math.max(
            document.body ? document.body.scrollHeight : 0,
            document.documentElement.scrollHeight
        );
        threshold = height > window.innerHeight + SHOW_AFTER ? SHOW_AFTER : height;
        refresh();
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', measure);
    measure();
})();
