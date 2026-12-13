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
    if (!galleries.length) {
        return;
    }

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
        dots: 'Bilder'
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
            image.style.transition = '';
            image.style.transform = '';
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

        dialog.addEventListener('click', function (event) {
            // Direkt nach einem Wisch nicht als Klick auf den Hintergrund
            // deuten – sonst schliesst die Ansicht beim Loslassen.
            if (Date.now() - dragEndedAt < 350) {
                return;
            }
            if (event.target === dialog) {
                dialog.close();
            }
            if (event.target.closest('[data-lb-close]')) {
                dialog.close();
            }
            if (event.target.closest('[data-lb-prev]')) {
                show(state.index - 1);
            }
            if (event.target.closest('[data-lb-next]')) {
                show(state.index + 1);
            }
        });

        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                show(state.index - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                show(state.index + 1);
            }
        });

        /* ------------------------------------------------------------ Wischen */

        // Mit Maus, Finger oder Stift laesst sich das Bild zur Seite ziehen:
        // nach links = naechstes Bild, nach rechts = vorheriges. Das ist
        // derselbe Schritt wie mit den Pfeilen, nur ohne Zielen. Senkrechte
        // Bewegungen bleiben der Seite ueberlassen.
        var drag = null;
        var styleToken = 0;
        // Zeitpunkt des letzten Wischers: Der Klick, der auf ein Ziehen folgt,
        // darf die grosse Ansicht nicht schliessen.
        var dragEndedAt = 0;

        function clearImageStyle() {
            image.style.transition = '';
            image.style.transform = '';
        }

        // Das Bild aus der gezogenen Lage zurueckfuehren – oder die neue
        // Fassung sanft an ihren Platz setzen. Ohne Bewegungsfreude passiert
        // das sofort.
        function settleImage(from, to) {
            var token = ++styleToken;
            if (reduceMotion()) {
                clearImageStyle();
                return;
            }
            image.style.transition = 'transform .18s ease-out';
            image.style.transform = 'translateX(' + from + 'px)';
            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    if (token === styleToken) {
                        image.style.transform = 'translateX(' + to + 'px)';
                    }
                });
            });
            window.setTimeout(function () {
                if (token === styleToken) {
                    clearImageStyle();
                }
            }, 220);
        }

        // Wie weit folgt das Bild dem Zeiger? Am Anfang und am Ende gibt es
        // kein weiteres Bild – dort nur ein kurzes Nachgeben.
        function followFactor(dx) {
            var atStart = dx > 0 && state.index === 0;
            var atEnd = dx < 0 && state.index === state.items.length - 1;
            return atStart || atEnd ? 0.14 : 0.34;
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
            image.style.transition = '';
            image.style.transform = 'translateX(' + (dx * followFactor(dx)).toFixed(1) + 'px)';
        });

        function endDrag(event) {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            var dx = drag.dx;
            var pulled = drag.pulled;
            // Ein kurzer Schwung zaehlt weniger weit als ein langes Ziehen.
            var threshold = Date.now() - drag.time < 260 ? 34 : 70;
            var offset = dx * followFactor(dx);
            drag = null;
            dialog.classList.remove('is-dragging');
            if (!pulled) {
                return;
            }
            dragEndedAt = Date.now();
            var target = null;
            if (dx <= -threshold) {
                target = state.index + 1;
            } else if (dx >= threshold) {
                target = state.index - 1;
            }
            if (target !== null && target >= 0 && target < state.items.length) {
                show(target);
                settleImage(dx < 0 ? 26 : -26, 0);
            } else {
                settleImage(offset, 0);
            }
        }

        dialog.addEventListener('pointerup', endDrag);
        dialog.addEventListener('pointercancel', function (event) {
            if (!drag || event.pointerId !== drag.id) {
                return;
            }
            var offset = drag.dx * followFactor(drag.dx);
            drag = null;
            dialog.classList.remove('is-dragging');
            settleImage(offset, 0);
        });

        // Das native Ziehen eines <img> wuerde den Zug abwuergen.
        image.addEventListener('dragstart', function (event) {
            event.preventDefault();
        });

        dialog.addEventListener('close', function () {
            image.removeAttribute('src');
            image.style.transition = '';
            image.style.transform = '';
            dialog.classList.remove('is-dragging');
            drag = null;
            styleToken++;
            if (state.opener && state.opener.focus) {
                state.opener.focus();
            }
            state.opener = null;
        });

        lightbox = {
            open: function (figures, index, opener) {
                state.items = figures;
                state.opener = opener || null;
                show(index);
                if (typeof dialog.showModal === 'function') {
                    dialog.showModal();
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
})();
