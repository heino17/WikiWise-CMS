(function () {
    'use strict';

    // Live-Vorschlaege fuer das Suchfeld im Kopf. Das Formular bleibt ein
    // normales GET-Formular: Ohne JavaScript (oder wenn die Abfrage
    // scheitert) wird wie bisher die Suchseite aufgerufen. Mit JavaScript
    // holt das Skript waehrend des Tippens die ersten Treffer als JSON
    // (/?format=json) und zeigt sie als Liste unter dem Feld.
    var forms = document.querySelectorAll('form.kopf-suche');
    if (!forms.length || typeof window.fetch !== 'function') {
        return;
    }

    Array.prototype.forEach.call(forms, function (form) {
        var input = form.querySelector('input[type="search"]');
        if (!input) {
            return;
        }
        var action = form.getAttribute('action') || '';
        if (!action) {
            return;
        }

        var wrapper = document.createElement('div');
        wrapper.className = 'kopf-suche-liste';
        wrapper.hidden = true;
        form.appendChild(wrapper);

        var baseId = 'kopf-suche-' + Math.random().toString(36).slice(2, 8);
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-haspopup', 'listbox');
        input.setAttribute('aria-controls', baseId + '-liste');

        var items = [];
        var activeIndex = -1;
        var timer = 0;
        var controller = null;
        var requestId = 0;
        var lastQuery = '';
        var lastData = null;

        function close() {
            wrapper.hidden = true;
            activeIndex = -1;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            items.forEach(function (item) {
                item.setAttribute('aria-selected', 'false');
                item.classList.remove('ist-aktiv');
            });
        }

        function setActive(index) {
            activeIndex = index;
            items.forEach(function (item, i) {
                var on = i === index;
                item.classList.toggle('ist-aktiv', on);
                item.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            if (index >= 0 && items[index]) {
                input.setAttribute('aria-activedescendant', items[index].id);
                if (typeof items[index].scrollIntoView === 'function') {
                    items[index].scrollIntoView({ block: 'nearest' });
                }
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        }

        function buildItem(result, index) {
            var link = document.createElement('a');
            link.className = 'kopf-suche-treffer';
            link.href = typeof result.url === 'string' && result.url !== '' ? result.url : '#';
            link.id = baseId + '-opt-' + index;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');
            link.tabIndex = -1;

            var title = document.createElement('span');
            title.className = 'kopf-suche-treffer-titel';
            title.textContent = typeof result.title === 'string' ? result.title : '';
            link.appendChild(title);

            if (typeof result.excerpt === 'string' && result.excerpt !== '') {
                var excerpt = document.createElement('span');
                excerpt.className = 'kopf-suche-treffer-auszug';
                // Der Ausschnitt kommt bereits escaped (mit <mark>) vom Server.
                excerpt.innerHTML = result.excerpt;
                link.appendChild(excerpt);
            }

            link.addEventListener('mouseenter', function () {
                setActive(index);
            });

            return link;
        }

        function render(data, query) {
            wrapper.textContent = '';
            items = [];

            var results = Array.isArray(data.results) ? data.results : [];
            if (results.length === 0) {
                var empty = document.createElement('div');
                empty.className = 'kopf-suche-leer';
                empty.textContent = typeof data.emptyLabel === 'string' && data.emptyLabel !== '' ? data.emptyLabel : 'No results';
                wrapper.appendChild(empty);
            } else {
                var listbox = document.createElement('div');
                listbox.className = 'kopf-suche-optionen';
                listbox.id = baseId + '-liste';
                listbox.setAttribute('role', 'listbox');
                results.forEach(function (result, index) {
                    var link = buildItem(result, index);
                    items.push(link);
                    listbox.appendChild(link);
                });
                wrapper.appendChild(listbox);
            }

            var allLink = document.createElement('a');
            allLink.className = 'kopf-suche-alle';
            allLink.href = typeof data.allUrl === 'string' && data.allUrl !== ''
                ? data.allUrl
                : action + (action.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(query);
            var allLabel = typeof data.allLabel === 'string' && data.allLabel !== '' ? data.allLabel : 'All results';
            var total = typeof data.total === 'number' ? data.total : 0;
            allLink.textContent = total > 0 ? allLabel + ' (' + total + ')' : allLabel;
            wrapper.appendChild(allLink);

            wrapper.hidden = false;
            activeIndex = -1;
            input.setAttribute('aria-expanded', 'true');
            input.removeAttribute('aria-activedescendant');
        }

        function suggest(query) {
            requestId++;
            var current = requestId;
            if (controller && typeof controller.abort === 'function') {
                controller.abort();
            }
            controller = typeof AbortController === 'function' ? new AbortController() : null;
            var url = action + (action.indexOf('?') === -1 ? '?' : '&')
                + 'q=' + encodeURIComponent(query) + '&format=json';
            fetch(url, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                signal: controller ? controller.signal : undefined
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            }).then(function (data) {
                if (current !== requestId) {
                    return;
                }
                lastQuery = query;
                lastData = data;
                render(data, query);
            }).catch(function () {
                // Abgebrochene oder fehlgeschlagene Abfragen still ignorieren:
                // das Formular funktioniert weiterhin ohne Vorschlaege.
            });
        }

        function schedule() {
            var query = input.value.trim();
            if (query.length < 2) {
                requestId++;
                if (controller && typeof controller.abort === 'function') {
                    controller.abort();
                }
                close();
                return;
            }
            clearTimeout(timer);
            timer = setTimeout(function () {
                suggest(query);
            }, 180);
        }

        input.addEventListener('input', schedule);

        input.addEventListener('focus', function () {
            var query = input.value.trim();
            if (query.length < 2) {
                return;
            }
            if (query === lastQuery && lastData) {
                render(lastData, query);
            } else {
                suggest(query);
            }
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (!wrapper.hidden) {
                    close();
                    event.preventDefault();
                }
                return;
            }
            if (wrapper.hidden || items.length === 0) {
                return;
            }
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive((activeIndex + 1) % items.length);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(activeIndex <= 0 ? items.length - 1 : activeIndex - 1);
            } else if (event.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
                event.preventDefault();
                window.location.href = items[activeIndex].href;
            }
        });

        document.addEventListener('click', function (event) {
            if (!wrapper.hidden && !form.contains(event.target)) {
                close();
            }
        });
    });
})();
