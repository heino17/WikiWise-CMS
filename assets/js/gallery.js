/* Bildergalerie im Frontend.
 *
 * Ohne dieses Skript bleibt die Galerie benutzbar: Das Raster zeigt alle
 * Bilder, die Slideshow laesst sich seitlich wischen. Das Skript ergaenzt
 * Pfeile, Punkte, die Automatik und die grosse Ansicht – und nur das.
 *
 * Die Bilder stehen als normales HTML in der Seite (div.ww-gallery mit
 * figure/img). Es gibt keine zweite Datenquelle, die auseinanderlaufen kann.
 */
(function () {
    'use strict';

    var galleries = document.querySelectorAll('.ww-gallery');

    var translations = {};
    var i18nNode = document.getElementById('ww-gallery-i18n');
    if (i18nNode) {
        try {
            translations = JSON.parse(i18nNode.textContent || '{}');
        } catch (error) {
            translations = {};
        }
    }

    var fallback = {
        title: 'Bildergalerie',
        open: 'Groß ansehen',
        prev: 'Vorheriges Bild',
        next: 'Nächstes Bild',
        close: 'Schließen',
        counter: '{current} von {total}',
        start: 'Automatik starten',
        stop: 'Automatik anhalten',
        dots: 'Bilder',
        fullscreen: 'Vollbild',
        fullscreen_exit: 'Vollbild verlassen'
    };

    function t(key) {
        return translations[key] || fallback[key] || key;
    }

    function reduceMotion() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    function scrollBehavior() {
        return reduceMotion() ? 'auto' : 'smooth';
    }

    function captionOf(item) {
        var caption = item.querySelector('figcaption');
        return caption ? caption.textContent.trim() : '';
    }

    /* ------------------------------------------------------------- Lightbox */

    var lightbox = null;

    function buildLightbox() {
        var dialog = document.createElement('dialog');
        dialog.className = 'ww-lightbox';
        dialog.setAttribute('aria-label', t('title'));
        dialog.innerHTML =
            '<div class="ww-lightbox-inner">' +
            '<div class="ww-lightbox-bar">' +
            '<span class="ww-lightbox-count" data-lb-count></span>' +
            '<span class="ww-lightbox-nav">' +
            '<button type="button" class="ww-lightbox-btn" data-lb-fullscreen aria-label="' + t('fullscreen') + '" title="' + t('fullscreen') + '">⛶</button>' +
            '<button type="button" class="ww-lightbox-btn" data-lb-prev aria-label="' + t('prev') + '">‹</button>' +
            '<button type="button" class="ww-lightbox-btn" data-lb-next aria-label="' + t('next') + '">›</button>' +
            '<button type="button" class="ww-lightbox-btn" data-lb-close aria-label="' + t('close') + '">×</button>' +
            '</span>' +
            '</div>' +
            '<figure class="ww-lightbox-figure"><img alt=""><figcaption class="ww-lightbox-caption"></figcaption></figure>' +
            '</div>';
        document.body.appendChild(dialog);

        var image = dialog.querySelector('img');
        var caption = dialog.querySelector('.ww-lightbox-caption');
        var counter = dialog.querySelector('[data-lb-count]');
        var prev = dialog.querySelector('[data-lb-prev]');
        var next = dialog.querySelector('[data-lb-next]');
        var fullscreenBtn = dialog.querySelector('[data-lb-fullscreen]');
        var state = { items: [], index: 0, opener: null };

        // Nachbarbild vorladen, damit ein Wisch nicht auf das Netz warten muss.
        function preload(index) {
            var figure = state.items[index];
            var img = figure ? figure.querySelector('img') : null;
            var src = img ? (img.currentSrc || img.src) : '';
            if (!src) {
                return;
            }
            var early = new Image();
            early.decoding = 'async';
            early.src = src;
        }

        function show(index) {
            var total = state.items.length;
            if (!total) {
                return;
            }
            state.index = Math.max(0, Math.min(total - 1, index));
            var figure = state.items[state.index];
            var img = figure.querySelector('img');
            if (img) {
                image.src = img.currentSrc || img.src;
                image.alt = img.getAttribute('alt') || '';
            }
            // Reste eines Wischers nicht in den naechsten Schritt tragen.
            clearImageStyle();
            // Die Nachbarn schon holen: Dann sitzt das naechste Bild beim
            // Wischen bereit und erscheint ohne Nachladen.
            preload(state.index - 1);
            preload(state.index + 1);
            var text = captionOf(figure);
            caption.textContent = text;
            caption.hidden = text === '';
            counter.textContent = t('counter')
                .replace('{current}', String(state.index + 1))
                .replace('{total}', String(total));
            prev.disabled = state.index === 0;
            next.disabled = state.index === total - 1;
        }

        // Weiches Oeffnen/Schliessen: Beim Schliessen erst kurz ausblenden
        // (CSS-Klasse is-closing), dann das native dialog.close() ausloesen.
        // Bei reduzierter Bewegung oder ohne Transition sofort schliessen.
        var closeTimer = null;
        function requestClose() {
            if (!dialog.open) return;
            if (reduceMotion()) { dialog.close(); return; }
            if (dialog.classList.contains('is-closing')) return;
            dialog.classList.add('is-closing');
            closeTimer = window.setTimeout(function () {
                closeTimer = null;
                dialog.classList.remove('is-closing');
                if (dialog.open) dialog.close();
            }, 200);
        }
        dialog.addEventListener('cancel', function (event) {
            // Esc: weich schliessen statt sofort (natives cancel abfangen).
            if (dialog.open && !reduceMotion()) {
                event.preventDefault();
                requestClose();
            }
        });

        // Vollbild wie F11: Natives Fullscreen auf dem Dialog (das Bild
        // fuellt dann den Bildschirm). Erneuter Klick, Esc oder das
        // Schliessen der Ansicht beendet es wieder. Browser ohne die API
        // (oder in einem iframe ohne Erlaubnis) bekommen den Knopf gar
        // nicht zu sehen.
        function syncFullscreenBtn() {
            if (!fullscreenBtn) return;
            var active = !!document.fullscreenElement;
            fullscreenBtn.textContent = active ? '⛶' : '⛶';
            fullscreenBtn.setAttribute('aria-label', active ? t('fullscreen_exit') : t('fullscreen'));
            fullscreenBtn.title = active ? t('fullscreen_exit') : t('fullscreen');
            fullscreenBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
        }
        function toggleFullscreen() {
            try {
                if (document.fullscreenElement) {
                    var p = document.exitFullscreen();
                    if (p && p.catch) p.catch(function () {});
                } else if (dialog.requestFullscreen) {
                    // Ziel ist die innere Flaeche, nicht der <dialog> selbst:
                    // manche Browser lehnen Fullscreen auf Dialogen ab.
                    var fsTarget = dialog.querySelector('.ww-lightbox-inner') || dialog;
                    var q = (fsTarget.requestFullscreen || dialog.requestFullscreen).call(fsTarget);
                    if (q && q.catch) q.catch(function () {});
                }
            } catch (error) {
                // Still: manche Browser verweigern Vollbild ohne Geste.
            }
        }
        if (fullscreenBtn) {
            if (!(dialog.requestFullscreen || dialog.webkitRequestFullscreen || (dialog.querySelector('.ww-lightbox-inner')||{}).requestFullscreen)) {
                fullscreenBtn.hidden = true;
            }
            document.addEventListener('fullscreenchange', syncFullscreenBtn);
            document.addEventListener('webkitfullscreenchange', syncFullscreenBtn);
            syncFullscreenBtn();
        }

        dialog.addEventListener('click', function (event) {
            // Direkt nach einem Wisch nicht als Klick auf den Hintergrund
            // deuten – sonst schliesst die Ansicht beim Loslassen.
            if (Date.now() - dragEndedAt < 350) {
                return;
            }
            if (event.target.closest('[data-lb-fullscreen]')) {
                toggleFullscreen();
                return;
            }
            if (event.target.closest('[data-lb-prev]')) {
                transitionTo(state.index - 1, -1);
                return;
            }
            if (event.target.closest('[data-lb-next]')) {
                transitionTo(state.index + 1, 1);
                return;
            }
            // Schliessen per Klick: aufs Bild, auf die Flaeche daneben im
            // Fenster, auf den dunklen Hintergrund (target === dialog)
            // oder auf den x-Knopf. Knoepfe oben bleiben ausgenommen.
            if (event.target === dialog ||
                event.target.closest('[data-lb-close]') ||
                !event.target.closest('button, a')) {
                requestClose();
            }
        });

        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                transitionTo(state.index - 1, -1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                transitionTo(state.index + 1, 1);
            }
        });

        /* ------------------------------------------------------------ Wischen */

        // Mit Maus, Finger oder Stift laesst sich das Bild zur Seite ziehen:
        // nach links = naechstes Bild, nach rechts = vorheriges. Das ist
        // derselbe Schritt wie mit den Pfeilen, nur ohne Zielen. Senkrechte
        // Bewegungen bleiben der Seite ueberlassen.
        var drag = null;
        var animToken = 0;
        var animTimer = 0;
        // Zeitpunkt des letzten Wischers: Der Klick, der auf ein Ziehen folgt,
        // darf die grosse Ansicht nicht schliessen.
        var dragEndedAt = 0;

        function clearImageStyle() {
            image.style.transition = '';
            image.style.transform = '';
            image.style.opacity = '';
            image.style.willChange = '';
        }

        // Das gezogene Bild sanft wieder in die Mitte zurueckfedern lassen.
        function snapBack() {
            var token = ++animToken;
            window.clearTimeout(animTimer);
            if (reduceMotion()) {
                clearImageStyle();
                return;
            }
            image.style.willChange = 'transform, opacity';
            image.style.transition = 'transform .24s cubic-bezier(0.22, 1, 0.36, 1), opacity .2s ease-out';
            image.style.transform = 'translate3d(0, 0, 0) scale(1)';
            image.style.opacity = '1';
            animTimer = window.setTimeout(function () {
                if (token === animToken) {
                    clearImageStyle();
                }
            }, 260);
        }

        // Zweistufiger Schwung-Uebergang: erst gleitet das aktuelle Bild in
        // Wischrichtung aus dem Bild, danach schwebt das neue von der
        // Gegenseite weich ein. Ohne Bewegungsfreude sofortiger Wechsel.
        function transitionTo(targetIndex, dir) {
            var total = state.items.length;
            if (!total) {
                return;
            }
            var clamped = Math.max(0, Math.min(total - 1, targetIndex));
            if (clamped === state.index) {
                snapBack();
                return;
            }
            var token = ++animToken;
            window.clearTimeout(animTimer);
            if (reduceMotion()) {
                show(clamped);
                return;
            }
            var width = dialog.clientWidth || 600;
            var exitX = -dir * Math.min(220, Math.max(110, width * 0.22));
            var enterX = dir * Math.min(140, Math.max(70, width * 0.14));

            image.style.willChange = 'transform, opacity';
            image.style.transition = 'transform .13s cubic-bezier(0.4, 0, 1, 1), opacity .12s ease-in';
            image.style.transform = 'translate3d(' + exitX.toFixed(1) + 'px, 0, 0) scale(0.95)';
            image.style.opacity = '0';

            animTimer = window.setTimeout(function () {
                if (token !== animToken) {
                    return;
                }
                show(clamped);
                // Startlage ohne Transition setzen und Reflow erzwingen, damit
                // das neue Bild sauber von der Gegenseite einschwebt.
                image.style.willChange = 'transform, opacity';
                image.style.transition = 'none';
                image.style.transform = 'translate3d(' + enterX.toFixed(1) + 'px, 0, 0) scale(0.965)';
                image.style.opacity = '0';
                void image.offsetWidth;

                image.style.transition = 'transform .25s cubic-bezier(0.22, 1, 0.36, 1), opacity .22s ease-out';
                image.style.transform = 'translate3d(0, 0, 0) scale(1)';
                image.style.opacity = '1';

                animTimer = window.setTimeout(function () {
                    if (token === animToken) {
                        clearImageStyle();
                    }
                }, 270);
            }, 130);
        }

        // Wie weit folgt das Bild dem Zeiger? Auf freien Strecken fast direkt,
        // am Anfang und am Ende mit kurzem Gummiband-Widerstand.
        function followFactor(dx) {
            var atStart = dx > 0 && state.index === 0;
            var atEnd = dx < 0 && state.index === state.items.length - 1;
            return atStart || atEnd ? 0.18 : 0.85;
        }

        dialog.addEventListener('pointerdown', function (event) {
            if (drag || event.button !== 0 || state.items.length < 2) {
                return;
            }
            // Knoepfe und Links bleiben normale Klicks.
            if (event.target.closest('button, a')) {
                return;
            }
            drag = {
                id: event.pointerId,
                x: event.clientX,
                y: event.clientY,
                dx: 0,
                pulled: false,
                time: Date.now()
            };
        });

        dialog.addEventListener('pointermove', function (event) {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            var dx = event.clientX - drag.x;
            var dy = event.clientY - drag.y;
            if (!drag.pulled) {
                if (Math.abs(dx) < 8 && Math.abs(dy) < 8) {
                    return;
                }
                if (Math.abs(dy) > Math.abs(dx)) {
                    // Eher hoch/runter: kein Wisch.
                    drag = null;
                    return;
                }
                drag.pulled = true;
                animToken++;
                window.clearTimeout(animTimer);
                dialog.classList.add('is-dragging');
                try {
                    dialog.setPointerCapture(event.pointerId);
                } catch (error) {
                    // Ohne Zeigerfang endet der Zug eben, sobald der Zeiger
                    // den Dialog verlaesst – auch gut.
                }
            }
            if (event.cancelable) {
                event.preventDefault();
            }
            drag.dx = dx;
            var offset = dx * followFactor(dx);
            var span = Math.max(180, (dialog.clientWidth || 600) * 0.45);
            var progress = Math.min(1, Math.abs(offset) / span);
            var scale = 1 - progress * 0.04;
            var opacity = 1 - progress * 0.35;
            image.style.willChange = 'transform, opacity';
            image.style.transition = 'none';
            image.style.transform = 'translate3d(' + offset.toFixed(1) + 'px, 0, 0) scale(' + scale.toFixed(3) + ')';
            image.style.opacity = opacity.toFixed(3);
        });

        function endDrag(event) {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            var dx = drag.dx;
            var pulled = drag.pulled;
            // Ein kurzer Schwung zaehlt weniger weit als ein langes Ziehen.
            var threshold = Date.now() - drag.time < 260 ? 34 : 70;
            drag = null;
            dialog.classList.remove('is-dragging');
            if (!pulled) {
                return;
            }
            dragEndedAt = Date.now();
            var target = null;
            var dir = 0;
            if (dx <= -threshold) {
                target = state.index + 1;
                dir = 1;
            } else if (dx >= threshold) {
                target = state.index - 1;
                dir = -1;
            }
            if (target !== null && target >= 0 && target < state.items.length) {
                transitionTo(target, dir);
            } else {
                snapBack();
            }
        }

        dialog.addEventListener('pointerup', endDrag);
        dialog.addEventListener('pointercancel', function (event) {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            drag = null;
            dialog.classList.remove('is-dragging');
            snapBack();
        });

        // Das native Ziehen eines <img> wuerde den Zug abwuergen.
        image.addEventListener('dragstart', function (event) {
            event.preventDefault();
        });

        dialog.addEventListener('close', function () {
            // Ansicht zu: Vollbild sicher mit beenden, damit nichts
            // Schwarzes uebrig bleibt.
            if (document.fullscreenElement) {
                try { var pf = document.exitFullscreen(); if (pf && pf.catch) pf.catch(function () {}); } catch (error) {}
            }
            if (closeTimer) { window.clearTimeout(closeTimer); closeTimer = null; }
            dialog.classList.remove('is-closing');
            image.removeAttribute('src');
            clearImageStyle();
            dialog.classList.remove('is-dragging');
            drag = null;
            animToken++;
            window.clearTimeout(animTimer);
            if (state.opener && state.opener.focus) {
                state.opener.focus();
            }
            state.opener = null;
        });

        lightbox = {
            open: function (figures, index, opener) {
                state.items = figures;
                state.opener = opener || null;
                if (closeTimer) { window.clearTimeout(closeTimer); closeTimer = null; }
                dialog.classList.remove('is-closing');
                show(index);
                if (typeof dialog.showModal === 'function' && !dialog.open) {
                    dialog.showModal();
                    if (!reduceMotion()) {
                        dialog.classList.remove('is-opening');
                        void dialog.offsetWidth;
                        dialog.classList.add('is-opening');
                        window.setTimeout(function () { dialog.classList.remove('is-opening'); }, 260);
                    }
                }
            }
        };
    }

    function openLightbox(figures, index, opener) {
        if (!lightbox) {
            buildLightbox();
        }
        lightbox.open(figures, index, opener);
    }

    /* ------------------------------------------------------------ Slideshow */

    function enhanceSlider(gallery) {
        var items = Array.prototype.slice.call(gallery.querySelectorAll('.ww-gallery-item'));
        if (items.length < 2) {
            // Ein einzelnes Bild braucht keine Steuerung – aber die grosse
            // Ansicht bleibt sinnvoll.
            return items;
        }

        var track = document.createElement('div');
        track.className = 'ww-gallery-track';
        items.forEach(function (item) {
            track.appendChild(item);
        });
        gallery.insertBefore(track, gallery.firstChild);
        gallery.classList.add('is-enhanced');

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'ww-gallery-nav prev';
        prev.textContent = '‹';
        prev.setAttribute('aria-label', t('prev'));

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'ww-gallery-nav next';
        next.textContent = '›';
        next.setAttribute('aria-label', t('next'));

        gallery.appendChild(prev);
        gallery.appendChild(next);

        var dots = document.createElement('ol');
        dots.className = 'ww-gallery-dots';
        dots.setAttribute('aria-label', t('dots'));
        gallery.appendChild(dots);

        var buttons = items.map(function (item, index) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'ww-gallery-dot';
            dot.setAttribute('aria-label', t('counter')
                .replace('{current}', String(index + 1))
                .replace('{total}', String(items.length)));
            dot.addEventListener('click', function () {
                goTo(index);
            });
            var li = document.createElement('li');
            li.appendChild(dot);
            dots.appendChild(li);
            return dot;
        });

        var interval = Number(gallery.getAttribute('data-interval') || 0) * 1000;
        var playButton = null;
        var timer = null;
        var paused = reduceMotion();
        var current = 0;

        function updateControls() {
            buttons.forEach(function (dot, index) {
                dot.setAttribute('aria-current', index === current ? 'true' : 'false');
            });
            prev.disabled = current === 0;
            next.disabled = current === items.length - 1;
            if (playButton) {
                playButton.textContent = paused ? t('start') : t('stop');
                playButton.setAttribute('aria-pressed', paused ? 'false' : 'true');
            }
        }

        function goTo(index) {
            current = Math.max(0, Math.min(items.length - 1, index));
            track.scrollTo({ left: items[current].offsetLeft - track.offsetLeft, behavior: scrollBehavior() });
            updateControls();
        }

        function step() {
            goTo(current >= items.length - 1 ? 0 : current + 1);
        }

        function stopTimer() {
            if (timer) {
                window.clearInterval(timer);
                timer = null;
            }
        }

        function startTimer() {
            stopTimer();
            if (!interval || paused) {
                return;
            }
            timer = window.setInterval(step, interval);
        }

        if (interval > 0 && !reduceMotion()) {
            playButton = document.createElement('button');
            playButton.type = 'button';
            playButton.className = 'ww-gallery-play';
            gallery.appendChild(playButton);
            playButton.addEventListener('click', function () {
                paused = !paused;
                if (paused) {
                    stopTimer();
                } else {
                    startTimer();
                }
                updateControls();
            });
        }

        prev.addEventListener('click', function () { goTo(current - 1); pauseForUser(); });
        next.addEventListener('click', function () { goTo(current + 1); pauseForUser(); });

        // Automatik pausiert, sobald jemand selbst eingreift oder die Maus
        // darueber steht – sonst blaettert die Seite unter der Hand weiter.
        function pauseForUser() {
            if (interval && !paused) {
                stopTimer();
                window.setTimeout(startTimer, interval * 2);
            }
        }

        gallery.addEventListener('pointerenter', stopTimer);
        gallery.addEventListener('pointerleave', startTimer);
        gallery.addEventListener('focusin', stopTimer);
        gallery.addEventListener('focusout', startTimer);
        gallery.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goTo(current - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goTo(current + 1);
            }
        });

        // Beim Wischen von Hand muss die Anzeige nachziehen.
        var scrollTick = false;
        track.addEventListener('scroll', function () {
            if (scrollTick) {
                return;
            }
            scrollTick = true;
            window.requestAnimationFrame(function () {
                scrollTick = false;
                var best = 0;
                var bestDistance = Infinity;
                items.forEach(function (item, index) {
                    var distance = Math.abs(item.offsetLeft - track.offsetLeft - track.scrollLeft);
                    if (distance < bestDistance) {
                        bestDistance = distance;
                        best = index;
                    }
                });
                if (best !== current) {
                    current = best;
                    updateControls();
                }
            });
        });

        updateControls();
        startTimer();
        return items;
    }

    /* ---------------------------------------------------------------- Start */

    galleries.forEach(function (gallery) {
        var mode = (gallery.getAttribute('data-mode') || 'grid') === 'slider' ? 'slider' : 'grid';
        var figures = Array.prototype.slice.call(gallery.querySelectorAll('.ww-gallery-item'));

        if (mode === 'slider') {
            enhanceSlider(gallery);
        }

        if (!figures.length) {
            return;
        }

        // Grosse Ansicht: Jedes Bild ist ein Link auf die Bilddatei. Im
        // gespeicherten HTML steht dieser Link schon (ohne Skript oeffnet er
        // das Bild); aeltere Galerien ohne Link bekommen ihn hier.
        figures.forEach(function (figure, index) {
            var image = figure.querySelector('img');
            if (!image) {
                return;
            }
            var link = figure.querySelector('a.ww-gallery-open');
            if (!link) {
                link = document.createElement('a');
                link.className = 'ww-gallery-open';
                image.parentNode.insertBefore(link, image);
                link.appendChild(image);
            }
            link.href = image.currentSrc || image.src;
            link.setAttribute('aria-label', captionOf(figure) || t('open'));
            link.addEventListener('click', function (event) {
                event.preventDefault();
                openLightbox(figures, index, link);
            });
        });
    });

    /* ------------------------------------------------- Lose Bilder (kein Galerie-Pfad)
     * Bilder ausserhalb einer .ww-gallery (z. B. einzeln eingefuegte
     * Screenshots oder ein von Hand kopiertes Bilder-Gitter) bekommen die
     * gleiche grosse Ansicht. Voraussetzung: Schalter an
     * (#ww-lightbox-i18n loose:true, Standard an), Bild nicht in einer
     * Galerie, nicht schon in einem Link, nicht class=no-lightbox.
     * Zusammenhaengende lose Bilder (nur durch Leerraum/<br> getrennt,
     * auch in Tabellen-Zellen) bilden ein Set mit Pfeilen; ein einzelnes
     * Bild oeffnet ohne Navigation. Ohne JS bleibt die Seite unveraendert. */
    (function looseImages() {
        var cfg = null;
        var cfgNode = document.getElementById('ww-lightbox-i18n');
        if (cfgNode) { try { cfg = JSON.parse(cfgNode.textContent || '{}'); } catch (e) { cfg = null; } }
        if (cfg && cfg.loose === false) return;
        var scopes = document.querySelectorAll('.page-content');
        if (!scopes.length) return;
        function isLoose(img) {
            if (img.classList && img.classList.contains('no-lightbox')) return false;
            if (img.closest && img.closest('.ww-gallery')) return false;
            if (img.closest && img.closest('a')) return false;
            var src = img.getAttribute('src') || '';
            if (!src) return false;
            if (/^(data:|blob:)/i.test(src)) return false;
            return true;
        }
        function figureFor(img) {
            var fig = img.closest ? img.closest('figure') : null;
            var wrap = {
                querySelector: function (sel) {
                    if (sel !== 'figcaption') return null;
                    if (fig) { var c = fig.querySelector('figcaption'); if (c) return c; }
                    return null;
                },
                querySelectorAll: function () { return []; }
            };
            // captionOf() nutzt querySelector('figcaption'); fuer lose Bilder
            // faellt die Unterschrift auf alt zurueck (siehe unten).
            wrap._img = img; wrap._fig = fig;
            return wrap;
        }
        function captionFor(img) {
            var fig = img.closest ? img.closest('figure') : null;
            var cap = '';
            if (fig) { var c = fig.querySelector('figcaption'); cap = c ? c.textContent.trim() : ''; }
            if (!cap) cap = (img.getAttribute('alt') || '').trim();
            return cap;
        }
        function setCloseTogether(a, b) {
            // Direkte Nachbarn in Dokumentreihenfolge: gleiches Elternelement
            // (oder naechstes Geschwister-Paar) und nur Text/Br dazwischen.
            var el = a;
            while (el && el !== b) {
                var n = el.nextSibling;
                if (!n) return false;
                if (n === b) return true;
                if (n.nodeType === 3 && n.textContent.trim() === '') { el = n; continue; }
                if (n.nodeType === 1 && n.tagName === 'BR') { el = n; continue; }
                return false;
            }
            return false;
        }
        function sameRow(a, b) {
            // Bilder in nebeneinander liegenden Tabellen-Zellen einer Zeile
            // oder Geschwister-<figure>/<p>-Kinden gelten als zusammen.
            var ra = a.closest ? a.closest('tr') : null;
            var rb = b.closest ? b.closest('tr') : null;
            if (ra && rb && ra === rb) return true;
            return setCloseTogether(a, b);
        }
        scopes.forEach(function (scope) {
            var imgs = Array.prototype.slice.call(scope.querySelectorAll('img')).filter(isLoose);
            if (!imgs.length) return;
            // Sets bilden: aufeinanderfolgende lose Bilder, die zusammenhaengen.
            var sets = [];
            imgs.forEach(function (img, idx) {
                if (idx === 0) { sets.push([img]); return; }
                var prev = imgs[idx - 1];
                var cur = sets[sets.length - 1];
                if (sameRow(prev, img)) cur.push(img); else sets.push([img]);
            });
            sets.forEach(function (setImgs) {
                var figures = setImgs.map(figureFor);
                // captionOf() fuer lose Wrapper patchen: alt als Unterschrift.
                figures.forEach(function (w) {
                    var img = w._img;
                    w.querySelector = function (sel) {
                        if (sel === 'figcaption') {
                            var cap = captionFor(img);
                            if (!cap) return null;
                            return { textContent: cap };
                        }
                        if (sel === 'img') return img;
                        return null;
                    };
                });
                setImgs.forEach(function (img, index) {
                    img.classList.add('ww-loose-open');
                    if (!img.hasAttribute('tabindex')) img.setAttribute('tabindex', '0');
                    img.setAttribute('role', 'button');
                    var cap = captionFor(img);
                    img.setAttribute('aria-label', cap || t('open'));
                    img.setAttribute('title', t('open'));
                    function open(ev) {
                        if (ev) ev.preventDefault();
                        openLightbox(figures, index, img);
                    }
                    img.addEventListener('click', open);
                    img.addEventListener('keydown', function (ev) {
                        if (ev.key === 'Enter' || ev.key === ' ' || ev.key === 'Spacebar') open(ev);
                    });
                });
            });
        });
    })();
})();
