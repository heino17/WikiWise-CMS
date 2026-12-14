// Tier-Raetsel (3x3 Emoji-Auswahl) fuer Login & Kontaktformular.
// Ohne JS funktionieren alle Kacheln bereits als normale Checkboxen; dieses
// Skript ergaenzt Live-Zaehler, Neu-Laden ohne Seitenwechsel und Schuettle-Feedback.
(function () {
    'use strict';

    var widgets = document.querySelectorAll('[data-ww-puzzle]');
    if (!widgets.length) {
        return;
    }

    widgets.forEach(function (root) {
        var needed = Number(root.getAttribute('data-needed') || 3);
        var refreshUrl = String(root.getAttribute('data-refresh-url') || '');
        var msgProgress = String(root.getAttribute('data-msg-progress') || '{n} / {total}');
        var msgReady = String(root.getAttribute('data-msg-ready') || '✓');
        var msgIncomplete = String(root.getAttribute('data-msg-incomplete') || '');

        var tokenInput = root.querySelector('[data-puzzle-token]');
        var grid = root.querySelector('[data-puzzle-grid]');
        var status = root.querySelector('[data-puzzle-status]');
        var refreshBtn = root.querySelector('[data-puzzle-refresh]');
        var form = root.closest('form');
        var busy = false;

        function getChecks() {
            return Array.prototype.slice.call(root.querySelectorAll('[data-puzzle-pick]'));
        }

        function selectedCount() {
            return getChecks().filter(function (cb) { return cb.checked; }).length;
        }

        function syncState() {
            var checks = getChecks();
            var count = 0;
            checks.forEach(function (cb) {
                var tile = cb.closest('.ww-puzzle-tile');
                if (cb.checked) {
                    count++;
                }
                if (tile) {
                    tile.classList.toggle('is-selected', cb.checked);
                }
            });
            root.classList.toggle('is-ready', count === needed);
            if (count > 0) {
                root.classList.remove('is-invalid');
            }
            if (status) {
                status.textContent = count === needed
                    ? msgReady
                    : msgProgress.replace('{n}', String(count)).replace('{total}', String(needed));
            }
        }

        function shake(message) {
            root.classList.remove('is-shaking');
            void root.offsetWidth;
            root.classList.add('is-invalid', 'is-shaking');
            if (status && message) {
                status.textContent = message;
            }
        }

        if (grid) {
            grid.addEventListener('change', function (event) {
                var cb = event.target;
                if (!cb || !cb.matches('[data-puzzle-pick]')) {
                    return;
                }
                if (cb.checked && selectedCount() > needed) {
                    cb.checked = false;
                }
                syncState();
            });
        }

        if (refreshBtn && refreshUrl) {
            refreshBtn.addEventListener('click', async function () {
                if (busy) {
                    return;
                }
                busy = true;
                refreshBtn.disabled = true;
                try {
                    var res = await fetch(refreshUrl, {
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'fetch' }
                    });
                    if (!res.ok) {
                        return;
                    }
                    var data = await res.json();
                    if (!data || !data.token || !Array.isArray(data.tiles) || !grid) {
                        return;
                    }
                    if (tokenInput) {
                        tokenInput.value = String(data.token);
                    }
                    grid.innerHTML = '';
                    data.tiles.forEach(function (tile) {
                        var label = document.createElement('label');
                        label.className = 'ww-puzzle-tile';
                        var cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.name = 'puzzle_picks[]';
                        cb.value = String(tile.index);
                        cb.setAttribute('data-puzzle-pick', '');
                        var span = document.createElement('span');
                        span.className = 'ww-puzzle-emoji';
                        span.setAttribute('aria-hidden', 'true');
                        span.textContent = String(tile.emoji || '');
                        label.appendChild(cb);
                        label.appendChild(span);
                        grid.appendChild(label);
                    });
                    root.classList.remove('is-invalid', 'is-shaking');
                    syncState();
                } catch (e) {
                    /* ohne Netzwerk bleibt das aktuelle Brett einfach nutzbar */
                } finally {
                    busy = false;
                    refreshBtn.disabled = false;
                }
            });
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                if (selectedCount() !== needed) {
                    event.preventDefault();
                    shake(msgIncomplete);
                }
            });
        }

        syncState();
    });
})();
