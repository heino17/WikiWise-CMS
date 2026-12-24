/* Gemeinsamer Baum-Editor für Seitenstruktur.
   Die Liste ist flach und in Tiefensuche-Reihenfolge; die Einrückung kommt
   aus --ebene. Ziehen am ⠿: oben/unten = gleiche Ebene wie die Zielzeile,
   Mitte = gezogene Seite wird Unterseite der Zielzeile. Der ganze Unterbaum
   wandert mit. Alt + Pfeile tut dasselbe per Tastatur. */
(function () {
    'use strict';

    function init(root) {
        if (!root || root.dataset.treeReady === '1') return;
        root.dataset.treeReady = '1';
        var isAdmin = root.getAttribute('data-admin') === '1';
        var dragSlug = null;
        var dropInfo = { slug: '', art: '' };
        var collapsed = Object.create(null);
        var activeLang = '';

        function matchesLang(row) {
            if (!activeLang) return true;
            return (row.getAttribute('data-lang') || '') === activeLang;
        }

        function rows() {
            return Array.prototype.slice.call(root.querySelectorAll(':scope > .tree-row'));
        }
        function parentOf(row) {
            return row ? (row.getAttribute('data-parent') || '') : '';
        }
        function findRow(slug) {
            return rows().filter(function (r) { return r.dataset.slug === slug; })[0] || null;
        }
        function indexOf(slug) {
            var list = rows();
            for (var i = 0; i < list.length; i++) {
                if (list[i].dataset.slug === slug) return i;
            }
            return -1;
        }
        function isDescendant(slug, ancestor) {
            var seen = Object.create(null);
            var row = findRow(slug);
            var guard = rows().length + 1;
            while (row && guard-- > 0) {
                var p = parentOf(row);
                if (p === ancestor) return true;
                if (!p || seen[p]) return false;
                seen[p] = true;
                row = findRow(p);
            }
            return false;
        }
        function subtreeEnd(idx) {
            var list = rows();
            if (idx < 0 || idx >= list.length) return idx + 1;
            var slug = list[idx].dataset.slug;
            var end = idx + 1;
            while (end < list.length && isDescendant(list[end].dataset.slug, slug)) end++;
            return end;
        }
        function depthOf(row) {
            var depth = 0;
            var seen = Object.create(null);
            var p = parentOf(row);
            var guard = rows().length + 1;
            while (p && !seen[p] && guard-- > 0) {
                seen[p] = true;
                depth++;
                p = parentOf(findRow(p));
            }
            return depth;
        }
        function hiddenByCollapse(row) {
            var seen = Object.create(null);
            var p = parentOf(row);
            var guard = rows().length + 1;
            while (p && !seen[p] && guard-- > 0) {
                if (collapsed[p]) return true;
                seen[p] = true;
                p = parentOf(findRow(p));
            }
            return false;
        }
        function refresh() {
            rows().forEach(function (row) {
                row.style.setProperty('--ebene', String(depthOf(row)));
                row.classList.toggle('has-children', rows().some(function (r) {
                    return parentOf(r) === row.dataset.slug;
                }));
                row.classList.toggle('versteckt', hiddenByCollapse(row));
                row.classList.toggle('sprach-versteckt', !matchesLang(row));
                var toggle = row.querySelector('.tree-toggle');
                if (toggle && toggle.tagName === 'BUTTON') {
                    var zu = !!collapsed[row.dataset.slug];
                    toggle.textContent = zu ? '▸' : '▾';
                    // Screenreader sollen den Zustand mithoeren, auch wenn der
                    // Knopf selbst kein Tab-Stopp mehr ist.
                    toggle.setAttribute('aria-expanded', zu ? 'false' : 'true');
                    row.classList.toggle('zugeklappt', zu);
                }
            });
            document.querySelectorAll('[data-menu-lang-row]').forEach(function (tr) {
                var hide = !!activeLang && (tr.getAttribute('data-lang') || '') !== activeLang;
                tr.classList.toggle('sprach-versteckt', hide);
            });
        }
        function clearDrop() {
            rows().forEach(function (r) {
                r.classList.remove('einfuegen-oben', 'einfuegen-unten', 'einfuegen-kind');
            });
        }
        function finishDrag() {
            if (dragSlug) {
                var row = findRow(dragSlug);
                if (row) row.classList.remove('wird-gezogen');
            }
            dragSlug = null;
            dropInfo = { slug: '', art: '' };
            clearDrop();
        }
        function status(text, ok) {
            var el = root.parentElement ? root.parentElement.querySelector('[data-tree-status]') : null;
            if (!el) return;
            el.textContent = text || '';
            el.className = 'tree-status ' + (ok ? 'ok' : 'error');
        }
        function persist() {
            if (!isAdmin) return;
            var list = rows();
            var data = new FormData();
            list.forEach(function (r) { data.append('order[]', r.dataset.slug); });
            list.forEach(function (r) {
                data.append('parent[' + r.dataset.slug + ']', r.getAttribute('data-parent') || '');
            });
            data.append('csrf', window.WW_CSRF || '');
            fetch((window.WW_BASE || '') + '/admin/page-tree', {
                method: 'POST',
                body: data,
                credentials: 'same-origin'
            }).then(function (r) {
                if (!r.ok) throw new Error('http');
                return r.json();
            }).then(function (json) {
                if (json && json.ok) {
                    status(root.getAttribute('data-saved-text'), true);
                } else {
                    status(root.getAttribute('data-failed-text'), false);
                }
            }).catch(function () {
                status(root.getAttribute('data-failed-text'), false);
            });
        }
        function moveBlock(fromSlug, targetSlug, art) {
            var list = rows();
            var from = indexOf(fromSlug);
            var target = indexOf(targetSlug);
            if (from < 0 || target < 0 || from === target) return false;
            var end = subtreeEnd(from);
            var width = end - from;
            var oldParent = parentOf(list[from]);
            var newParent;
            if (art === 'kind') {
                newParent = targetSlug;
            } else if (art === 'oben' || art === 'unten') {
                newParent = parentOf(list[target]);
                // Nicht in den eigenen Unterbaum ziehen.
                if (newParent === fromSlug || isDescendant(newParent, fromSlug)) {
                    newParent = oldParent;
                }
            } else {
                return false;
            }
            var insert;
            if (art === 'kind') {
                insert = subtreeEnd(target);
            } else if (art === 'oben') {
                insert = target;
            } else {
                insert = subtreeEnd(target);
            }
            if (from < insert) insert -= width;
            insert = Math.max(0, Math.min(insert, list.length - width));
            list[from].setAttribute('data-parent', newParent);
            if (insert !== from) {
                var block = list.slice(from, from + width);
                var frag = document.createDocumentFragment();
                block.forEach(function (r) { frag.appendChild(r); });
                var ref = null;
                var restIndex = 0;
                for (var i = 0; i < list.length; i++) {
                    if (block.indexOf(list[i]) !== -1) continue;
                    if (restIndex === insert) {
                        ref = list[i];
                        break;
                    }
                    restIndex++;
                }
                root.insertBefore(frag, ref);
            }
            refresh();
            persist();
            return true;
        }
        function focusSlug(slug) {
            var row = findRow(slug);
            if (row) row.focus();
        }

        root.addEventListener('dragstart', function (e) {
            if (!isAdmin) return;
            var grip = e.target.closest ? e.target.closest('.tree-grip') : null;
            if (!grip) {
                e.preventDefault();
                return;
            }
            var row = grip.closest('.tree-row');
            if (!row || !root.contains(row)) return;
            dragSlug = row.dataset.slug;
            row.classList.add('wird-gezogen');
            e.dataTransfer.effectAllowed = 'move';
            try { e.dataTransfer.setData('text/plain', dragSlug); } catch (err) { /* Firefox */ }
        });
        root.addEventListener('dragover', function (e) {
            if (!dragSlug) return;
            var row = e.target.closest ? e.target.closest('.tree-row') : null;
            if (!row || !root.contains(row)) return;
            e.preventDefault();
            var from = indexOf(dragSlug);
            var target = indexOf(row.dataset.slug);
            if (from < 0 || target < 0) return;
            if (target >= from && target < subtreeEnd(from)) {
                clearDrop();
                dropInfo = { slug: '', art: '' };
                return;
            }
            var box = row.getBoundingClientRect();
            var part = (e.clientY - box.top) / Math.max(1, box.height);
            var art = part < 1 / 3 ? 'oben' : (part > 2 / 3 ? 'unten' : 'kind');
            clearDrop();
            row.classList.add('einfuegen-' + art);
            dropInfo = { slug: row.dataset.slug, art: art };
        });
        root.addEventListener('drop', function (e) {
            if (!dragSlug) return;
            e.preventDefault();
            if (dropInfo.slug && dropInfo.art) {
                moveBlock(dragSlug, dropInfo.slug, dropInfo.art);
            }
            finishDrag();
        });
        root.addEventListener('dragend', finishDrag);
        root.addEventListener('click', function (e) {
            var toggle = e.target.closest ? e.target.closest('.tree-toggle') : null;
            if (toggle && toggle.tagName === 'BUTTON') {
                var row = toggle.closest('.tree-row');
                if (!row) return;
                var slug = row.dataset.slug;
                collapsed[slug] = !collapsed[slug];
                refresh();
                return;
            }
            if (root.getAttribute('data-page-tree') !== 'sidebar') return;
            var hitRow = e.target.closest ? e.target.closest('.tree-row.has-children') : null;
            if (!hitRow || !root.contains(hitRow)) return;
            if (e.target.closest && e.target.closest('.tree-grip')) return;
            var onLink = !!(e.target.closest && e.target.closest('a[href]'));
            if (onLink && !hitRow.classList.contains('active')) return;
            e.preventDefault();
            e.stopPropagation();
            var hitSlug = hitRow.dataset.slug;
            collapsed[hitSlug] = !collapsed[hitSlug];
            refresh();
        });
        root.addEventListener('keydown', function (e) {
            var row = e.target.closest ? e.target.closest('.tree-row') : null;
            if (!row || !root.contains(row)) return;
            var slug = row.dataset.slug;
            // Admin: Die Zeile ist der Tab-Stopp (es gibt keinen Link darin).
            // Enter und Leertaste klappen deshalb auf und zu, statt ins Leere
            // zu laufen.
            if (!e.altKey && (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar')) {
                if (row.querySelector('.tree-toggle') && !(e.target.closest && e.target.closest('a[href], button'))) {
                    e.preventDefault();
                    collapsed[slug] = !collapsed[slug];
                    refresh();
                }
                return;
            }
            if (!e.altKey) {
                if (e.key === 'ArrowRight' && collapsed[slug]) {
                    e.preventDefault();
                    collapsed[slug] = false;
                    refresh();
                    focusSlug(slug);
                } else if (e.key === 'ArrowLeft' && !collapsed[slug] && rows().some(function (r) {
                    return parentOf(r) === slug;
                })) {
                    e.preventDefault();
                    collapsed[slug] = true;
                    refresh();
                    focusSlug(slug);
                }
                return;
            }
            if (!isAdmin || ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(e.key) === -1) return;
            e.preventDefault();
            var idx = indexOf(slug);
            if (idx < 0) return;
            if (e.key === 'ArrowRight') {
                var listR = rows();
                var prev = null;
                for (var k = idx - 1; k >= 0; k--) {
                    if (matchesLang(listR[k]) && !hiddenByCollapse(listR[k])) {
                        prev = listR[k];
                        break;
                    }
                }
                if (!prev) return;
                if (prev.dataset.slug === slug || isDescendant(prev.dataset.slug, slug)) return;
                if (parentOf(row) === prev.dataset.slug) return;
                if (moveBlock(slug, prev.dataset.slug, 'kind')) focusSlug(slug);
                return;
            }
            if (e.key === 'ArrowLeft') {
                var parent = parentOf(row);
                if (parent !== '' && moveBlock(slug, parent, 'unten')) focusSlug(slug);
                return;
            }
            var dir = e.key === 'ArrowUp' ? -1 : 1;
            var wantedParent = parentOf(row);
            var list = rows();
            var neighbour = -1;
            for (var i = idx + dir; i >= 0 && i < list.length; i += dir) {
                if (parentOf(list[i]) === wantedParent && matchesLang(list[i])) {
                    neighbour = i;
                    break;
                }
            }
            if (neighbour >= 0 && moveBlock(slug, list[neighbour].dataset.slug, dir < 0 ? 'oben' : 'unten')) {
                focusSlug(slug);
            }
        });

        var langSelect = (root.parentElement ? root.parentElement.querySelector('[data-tree-lang-filter]') : null)
            || document.querySelector('[data-tree-lang-filter]');
        if (langSelect) {
            var storageKey = 'ww-admin-tree-lang';
            try {
                var savedLang = window.localStorage.getItem(storageKey);
                if (savedLang && Array.prototype.some.call(langSelect.options, function (o) { return o.value === savedLang; })) {
                    langSelect.value = savedLang;
                    activeLang = savedLang;
                }
            } catch (err) {}
            langSelect.addEventListener('change', function () {
                activeLang = langSelect.value || '';
                try { window.localStorage.setItem(storageKey, activeLang); } catch (err) {}
                refresh();
            });
        }

        if (root.getAttribute('data-page-tree') === 'sidebar') {
            rows().forEach(function (row) {
                var slug = row.dataset.slug;
                if (slug && rows().some(function (r) { return parentOf(r) === slug; })) {
                    collapsed[slug] = true;
                }
            });
            // Die aktive Seite selbst und ihren Pfad automatisch aufgeklappt lassen.
            var activeRow = root.querySelector(':scope > .tree-row.active');
            if (activeRow) {
                var activeSlug = activeRow.dataset.slug;
                if (activeSlug) collapsed[activeSlug] = false;
                var seenActive = Object.create(null);
                var pSlug = parentOf(activeRow);
                var guardActive = rows().length + 1;
                while (pSlug && !seenActive[pSlug] && guardActive-- > 0) {
                    seenActive[pSlug] = true;
                    collapsed[pSlug] = false;
                    pSlug = parentOf(findRow(pSlug));
                }
            }
        }

        refresh();
    }

    window.WWPageTree = { init: init };
    function boot() {
        document.querySelectorAll('[data-page-tree]').forEach(init);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
