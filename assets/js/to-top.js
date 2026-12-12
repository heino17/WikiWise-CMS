/* „Nach oben“-Knopf: erscheint, sobald die Seite ein Stück gescrollt ist, und
   springt mit einem Klick an den Seitenanfang. Der Rand des Knopfes ist ein
   Fortschrittsring: Er füllt sich von 12 Uhr aus im Uhrzeigersinn, bis die
   Seite ganz durchgescrollt ist. Ohne JavaScript bleibt der Knopf unsichtbar
   (hidden-Attribut im Markup), damit keine tote Schaltfläche steht. */
(function () {
    var btn = document.querySelector('[data-to-top]');
    if (!btn) {
        return;
    }

    // Ab dieser Scrollhöhe wird der Knopf eingeblendet. Er soll nicht bei jeder
    // kurzen Seite auftauchen, sondern erst, wenn man wirklich unterwegs ist.
    var SHOW_AFTER = 320;

    var ring = btn.querySelector('.to-top-progress');
    var radius = ring ? parseFloat(ring.getAttribute('r')) : 0;
    var circumference = radius ? 2 * Math.PI * radius : 0;

    var threshold = SHOW_AFTER;
    var ticking = false;

    // Ohne das hidden-Attribut übernimmt die Sichtbarkeit die Klasse
    // „is-visible“; so kann das Ein- und Ausblenden weich laufen.
    btn.hidden = false;

    if (ring && circumference) {
        // Grundstellung: leerer Ring. Der Umfang steht hier, damit das Skript
        // nur noch den Versatz schieben muss.
        ring.style.strokeDasharray = circumference.toFixed(3);
        ring.style.strokeDashoffset = circumference.toFixed(3);
    }

    // Bei aktivierter Bewegungsreduzierung wird nicht animiert, sondern direkt
    // gesprungen.
    function smooth() {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        return !reduce && 'scrollBehavior' in document.documentElement.style;
    }

    function scrollTop() {
        return window.pageYOffset || document.documentElement.scrollTop || 0;
    }

    // Wie weit die Seite durchgescrollt ist: 0 = oben, 1 = ganz unten. Die
    // Strecke zwischen oberem Rand und letzter Bildschirmhöhe ist der Nenner,
    // damit der Ring bei 100 % wirklich voll ist.
    function progress() {
        var doc = document.documentElement;
        var max = Math.max(
            (doc.scrollHeight || 0) - window.innerHeight,
            (document.body ? document.body.scrollHeight : 0) - window.innerHeight,
            1
        );
        var value = scrollTop() / max;
        return value < 0 ? 0 : (value > 1 ? 1 : value);
    }

    function refresh() {
        var y = scrollTop();
        if (ring && circumference) {
            var percent = progress();
            ring.style.strokeDashoffset = (circumference * (1 - percent)).toFixed(3);
        }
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
    // Bilder und Schriften können die Seitenhöhe nach dem ersten Zeichnen noch
    // verändern; dann stimmt der Ring erst nach einer neuen Messung.
    window.addEventListener('load', measure);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(measure);
    }
    measure();
})();
