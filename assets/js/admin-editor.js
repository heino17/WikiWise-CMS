// WikiWise-TinyMCE-Setup: Medienbibliothek, interne Links, zwei Toolbar-Zeilen.
// Die komplette Konfiguration kommt aus dem Seitenformular, damit Plugins sie
// ueber den Filter admin_editor_config anpassen koennen.
(function () {
    'use strict';

    const cfg = window.WW_EDITOR_CONFIG || {};
    if (typeof tinymce === 'undefined' || !cfg.selector) {
        return;
    }

    const features = Object.assign({
        mediaLibrary: true,
        internalLinks: true,
        typography: true,
        extras: true
    }, cfg.features || {});

    const dialog = document.getElementById('ww-media-dialog');
    const grid = dialog ? dialog.querySelector('[data-media-grid]') : null;
    const search = dialog ? dialog.querySelector('[data-media-search]') : null;
    const closeButton = dialog ? dialog.querySelector('[data-media-close]') : null;
    const noResults = dialog ? dialog.querySelector('[data-media-no-results]') : null;
    let activePicker = null;

    function applyMediaFilter() {
        if (!grid) {
            return;
        }
        const query = (search ? search.value : '').trim().toLocaleLowerCase();
        const items = Array.from(grid.querySelectorAll('[data-media-item]'));
        let visible = 0;

        items.forEach(function (item) {
            const excluded = item.dataset.pickerExcluded === '1';
            const name = (item.dataset.name || '').toLocaleLowerCase();
            const show = !excluded && (!query || name.indexOf(query) !== -1);
            item.hidden = !show;
            if (show) {
                visible++;
            }
        });

        if (noResults) {
            noResults.hidden = items.length === 0 || visible !== 0;
        }
    }

    function closeMediaPicker() {
        if (dialog && dialog.open) {
            dialog.close();
        }
        activePicker = null;
    }

    function openMediaPicker(callback, value, meta) {
        if (!dialog || typeof dialog.showModal !== 'function' || !grid) {
            return;
        }

        const filetype = meta && meta.filetype ? meta.filetype : 'file';
        // Der Medien-Button darf Video und Audio anbieten; der Bild-Button
        // bleibt bei Bildern, alles andere zeigt die volle Liste.
        const wanted = filetype === 'image' ? 'image' : filetype === 'media' ? 'media' : 'all';

        grid.querySelectorAll('[data-media-item]').forEach(function (item) {
            const type = item.dataset.type || 'file';
            const matches = wanted === 'all'
                || type === wanted
                || (wanted === 'media' && (type === 'video' || type === 'audio'));
            item.dataset.pickerExcluded = matches ? '' : '1';
        });
        if (search) {
            search.value = '';
        }
        applyMediaFilter();
        activePicker = { callback: callback, meta: meta || {} };
        dialog.showModal();
    }

    if (grid) {
        grid.addEventListener('click', function (event) {
            const item = event.target.closest('[data-media-item]');
            if (!item || item.hidden || !activePicker) {
                return;
            }
            const url = item.dataset.url || '';
            const name = item.dataset.name || '';
            const type = item.dataset.type || 'file';
            const extra = type === 'image' ? { alt: name, title: name } : { text: name };
            activePicker.callback(url, extra);
            closeMediaPicker();
        });
    }

    if (search) {
        search.addEventListener('input', applyMediaFilter);
    }
    if (closeButton) {
        closeButton.addEventListener('click', closeMediaPicker);
    }
    if (dialog) {
        dialog.addEventListener('close', function () { activePicker = null; });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                closeMediaPicker();
            }
        });
    }

    // Kurze Textantwort (z. B. „Die Anfrage war zu groß …“) durchreichen,
    // sonst wenigstens den Statuscode nennen.
    function textOrStatus(xhr) {
        const text = String(xhr.responseText || '').trim();
        if (text && text.charAt(0) !== '<' && text.length <= 300) {
            return text;
        }
        return 'HTTP ' + xhr.status;
    }

    function uploadHandler(blobInfo, progress) {
        return new Promise(function (resolve, reject) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', cfg.uploadUrl || 'admin/upload?ajax=1');
            if (xhr.upload && typeof progress === 'function') {
                xhr.upload.onprogress = function (event) {
                    if (event.lengthComputable) {
                        progress((event.loaded / event.total) * 100);
                    }
                };
            }
            xhr.onload = function () {
                let json = null;
                try {
                    json = JSON.parse(xhr.responseText);
                } catch (error) {
                    json = null;
                }
                // Bei 413/419 schickt der Server eine lesbare Meldung. Steht sie
                // als Text da, ist das hilfreicher als nur „HTTP 413“.
                if (xhr.status < 200 || xhr.status >= 300) {
                    reject(json && json.error ? json.error : textOrStatus(xhr));
                    return;
                }
                if (!json) {
                    reject(textOrStatus(xhr));
                    return;
                }
                if (!json || typeof json.location !== 'string') {
                    reject(json && json.error ? json.error : 'Upload fehlgeschlagen');
                    return;
                }
                resolve(json.location);
            };
            xhr.onerror = function () { reject('Netzwerkfehler'); };

            const formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());
            formData.append('csrf', cfg.csrf || '');
            formData.append('ajax', '1');
            xhr.send(formData);
        });
    }

    function cleanToolbarRow(row) {
        return String(row)
            .replace(/\b(accordion|charmap|emoticons|insertdatetime|searchreplace)\b/g, ' ')
            .replace(/\bmedia\b/g, ' ')
            .split('|')
            .map(function (part) { return part.trim(); })
            .filter(Boolean)
            .join(' | ');
    }

    let plugins = Array.isArray(cfg.plugins)
        ? cfg.plugins.slice()
        : String(cfg.plugins || '').split(/\s+/).filter(Boolean);
    if (!features.extras) {
        plugins = plugins.filter(function (plugin) {
            return ['accordion', 'charmap', 'emoticons', 'insertdatetime', 'searchreplace'].indexOf(plugin) === -1;
        });
    }
    if (!features.mediaLibrary) {
        plugins = plugins.filter(function (plugin) { return plugin !== 'media'; });
    }
    if (!features.gallery) {
        plugins = plugins.filter(function (plugin) { return plugin !== 'wwgallery'; });
    }

    let toolbar = Array.isArray(cfg.toolbar) ? cfg.toolbar.slice() : String(cfg.toolbar || '');
    if (!features.typography && Array.isArray(toolbar)) {
        toolbar = toolbar.slice(0, 1);
    }
    if (Array.isArray(toolbar)) {
        if (!features.extras || !features.mediaLibrary) {
            toolbar = toolbar.map(cleanToolbarRow);
        }
        if (features.gallery) {
            // Direkt neben dem Bild-Knopf: Dort sucht man eine Galerie.
            toolbar = toolbar.map(function (row) {
                return String(row).replace(/\bimage\b/, 'image wwgallery');
            });
        }
        if (features.notes) {
            // Direkt neben dem Tabellen-Knopf: Beides sind Block-Bausteine.
            toolbar = toolbar.map(function (row) {
                return String(row).replace(/\btable\b/, 'table wwhint');
            });
        }
        if (features.addressCloak) {
            toolbar = toolbar.map(function (row) {
                return String(row).replace(/\bwwhint\b/, 'wwhint wwcloak');
            });
        }
    }

    // Wie in der Theme-Werkstatt: Die einmal gezogene Editor-Hoehe bleibt im
    // Browser gespeichert (localStorage) und wird beim naechsten Seitenformular
    // (/admin/pages/new wie beim Bearbeiten) wiederhergestellt. Nur die Hoehe,
    // nie die Breite - die bleibt immer volle Breite.
    const HEIGHT_KEY = 'ww-page-editor-height';
    let rememberedHeight = null;
    try {
        const savedH = parseInt(window.localStorage.getItem(HEIGHT_KEY) || '', 10);
        if (savedH >= 120 && savedH <= 8192) {
            rememberedHeight = savedH;
        }
    } catch (e) {}

    const init = {
        selector: cfg.selector,
        base_url: cfg.baseUrl || 'assets/tinymce',
        suffix: '.min',
        skin: cfg.skin || 'oxide',
        language: cfg.language || 'en',
        language_load: false,
        content_css: cfg.contentCss || [],
        body_class: cfg.bodyClass || '',
        content_style: cfg.contentStyle || '',
        height: rememberedHeight || cfg.height || 600,
        menubar: true,
        plugins: plugins.join(' '),
        toolbar: toolbar,
        branding: false,
        promotion: false,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        images_upload_handler: uploadHandler,
        font_family_formats: cfg.fontFamilyFormats || '',
        // Cloak-Karten: Cipher + verschluesselte Link-Ziele duerfen beim
        // Serialisieren nicht wegfallen (TinyMCE-Schema filtert sonst).
        extended_valid_elements: 'div[data-ww-cipher|data-ww-links|class]',
        font_size_formats: cfg.fontSizeFormats || ''
    };

    // Sicherheitsoptionen aus der PHP-Konfiguration uebernehmen. Der Filter
    // admin_editor_config kann sie damit gezielt anpassen.
    [
        'sandbox_iframes',
        'convert_unsafe_embeds',
        'xss_sanitization',
        'invalid_elements'
    ].forEach(function (key) {
        if (typeof cfg[key] !== 'undefined') {
            init[key] = cfg[key];
        }
    });

    if (cfg.languageUrl) {
        init.language_url = cfg.languageUrl;
    }

    if (features.internalLinks) {
        init.link_list = function (success) {
            const groups = cfg.linkGroups || {};
            const labels = cfg.linkLabels || {};
            const langSelect = document.querySelector('form select[name="lang"]');
            const currentLang = (langSelect ? langSelect.value : '') || cfg.defaultLang || 'de';
            const langs = Object.keys(groups).filter(function (lang) {
                return Array.isArray(groups[lang]) && groups[lang].length > 0;
            });

            langs.sort(function (a, b) {
                if (a === currentLang) { return -1; }
                if (b === currentLang) { return 1; }
                return a.localeCompare(b);
            });

            if (langs.length <= 1) {
                success((groups[langs[0]] || []).slice());
                return;
            }
            success(langs.map(function (lang) {
                return { title: labels[lang] || lang, menu: groups[lang].slice() };
            }));
        };
    }

    if (features.mediaLibrary) {
        init.file_picker_types = 'file image media';
        init.file_picker_callback = openMediaPicker;
    }

    // Knöpfe, die eigene Inhalte einfügen. Jeder Knopf bringt seinen eigenen
    // setup-Beitrag mit; TinyMCE erlaubt nur einen, deshalb werden sie
    // gesammelt und nacheinander ausgeführt.
    const setupHooks = [];

    // Seitensprache im Editor-Iframe synchronisieren, damit CJK-Schriften (:lang(...))
    // auch dann greifen, wenn der Admin in einer anderen Sprache laeuft.
    setupHooks.push(function (editor) {
        const langSelect = document.querySelector('select[name="lang"]');
        function applyLang(code) {
            const body = editor.getBody();
            if (!body) return;
            const c = String(code || '').trim();
            if (c) {
                body.setAttribute('lang', c);
            } else {
                body.removeAttribute('lang');
            }
        }
        editor.on('init', function () {
            applyLang(langSelect ? langSelect.value : (cfg.pageLang || ''));
        });
        if (langSelect) {
            langSelect.addEventListener('change', function () {
                applyLang(langSelect.value);
            });
        }
    });

    // Galerie-Knopf: oeffnet den eigenen Dialog (Bilder verkleinern, anordnen,
    // Beschriftungen). Das HTML entsteht erst dort, der Editor bekommt nur
    // fertiges Markup.
    if (features.gallery) {
        setupHooks.push(function (editor) {
            // TinyMCE setzt fill:currentColor auf das svg; ohne fill="none" an
            // jeder Form wuerden die Flaechen zugekleistert.
            editor.ui.registry.addIcon('wwgallery', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="14" height="11" rx="1.5" fill="none"></rect><path d="M3 13l3.5-3 3 2.5" fill="none"></path><rect x="8" y="9" width="13" height="10" rx="1.5" fill="none"></rect></svg>');
            editor.ui.registry.addButton('wwgallery', {
                icon: 'wwgallery',
                tooltip: cfg.galleryLabels && cfg.galleryLabels.title ? cfg.galleryLabels.title : 'Galerie',
                onAction: function () {
                    if (window.WWGalleryEditor) {
                        window.WWGalleryEditor.open(editor);
                    }
                }
            });
            // Galerien werden im Editor als ein Stueck behandelt: Klick waehlt
            // die Galerie, Schreibplatz dahinter, Doppelklick oeffnet sie.
            if (window.WWGalleryEditor && window.WWGalleryEditor.attach) {
                window.WWGalleryEditor.attach(editor);
            }
        });
    }

    // Hinweis-Bloecke: ein Knopf mit vier Einträgen. Der eingefügte Text ist
    // gleich markiert, sodass man einfach losschreiben kann.
    if (features.notes) {
        setupHooks.push(function (editor) {
            const labels = cfg.noteLabels || {};
            const escapeHtml = function (value) {
                return String(value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            };
            const blockSelector = '.ww-note, details.ww-collapse, details.mce-accordion';
            const isBlockEmpty = function (el) {
                if (!el) return false;
                const text = (el.textContent || '').replace(/\u00a0/g, ' ').replace(/\u200b/g, '').trim();
                return text === '' && !el.querySelector('img, video, audio, iframe, table');
            };
            const ensureNoteExit = function () {
                const body = editor.getBody();
                if (!body || !body.lastElementChild) return null;
                if (!editor.dom.is(body.lastElementChild, blockSelector)) return null;
                const filler = document.createElement('p');
                filler.setAttribute('data-ww-filler', '1');
                filler.appendChild(document.createElement('br'));
                body.appendChild(filler);
                return filler;
            };
            const removeCurrentBlock = function () {
                const node = editor.selection.getNode();
                const block = editor.dom.getParent(node, blockSelector);
                if (!block) return false;
                editor.undoManager.transact(function () {
                    const prev = block.previousElementSibling;
                    const next = block.nextElementSibling;
                    editor.dom.remove(block);
                    let target = next || prev;
                    if (!target) {
                        target = editor.dom.create('p', null, '<br>');
                        editor.getBody().appendChild(target);
                    }
                    editor.selection.setCursorLocation(target, 0);
                });
                editor.nodeChanged();
                editor.focus();
                return true;
            };
            const cleanNoteFillers = function (root) {
                if (!root || !root.querySelectorAll) return;
                Array.prototype.forEach.call(root.querySelectorAll('[data-ww-filler]'), function (node) {
                    const text = (node.textContent || '').replace(/\u00a0/g, ' ').trim();
                    if (text === '' && !node.querySelector('img, video, audio, iframe, table')) {
                        if (node.parentNode) node.parentNode.removeChild(node);
                        return;
                    }
                    node.removeAttribute('data-ww-filler');
                });
            };
            const insertNote = function (kind) {
                const text = escapeHtml(labels.text || 'Text');
                // Kurze Kennung am neuen Block: Der Editor baut beim Klick auf
                // die Leiste vorhandene Bloecke neu auf, ein Vergleich vorher/
                // nachher greift deshalb daneben. Die Kennung wird gleich wieder
                // entfernt und landet nie im gespeicherten Text.
                const draft = 'wwdraft' + Math.random().toString(36).slice(2, 9);
                const html = kind === 'accordion'
                    ? '<details id="' + draft + '" class="ww-collapse" open="open"><summary>'
                        + escapeHtml(labels.summary || 'Heading')
                        + '</summary><p>' + text + '</p></details>'
                    : '<div id="' + draft + '" class="ww-note ww-note-' + kind + '"><p>' + text + '</p></div>';
                editor.undoManager.transact(function () {
                    editor.insertContent(html);
                });
                const inserted = editor.getBody().querySelector('[id="' + draft + '"]');
                if (inserted) {
                    inserted.removeAttribute('id');
                    // Stand der Cursor in einem Hinweis- oder Aufklapp-Block, ist
                    // der neue Block darin gelandet. Er soll aber daneben stehen,
                    // sonst stecken Hinweise ineinander. Also nach jedem
                    // umschliessenden Block herausheben.
                    let parent = inserted.parentNode;
                    while (parent && parent.nodeType === 1 && editor.dom.is(parent, blockSelector)) {
                        editor.dom.insertAfter(inserted, parent);
                        parent = inserted.parentNode;
                    }
                }
                ensureNoteExit();
                // Den Platzhalter markieren: Tippen ersetzt ihn sofort.
                const target = inserted
                    ? inserted.querySelector(kind === 'accordion' ? 'summary' : 'p')
                    : null;
                if (target) {
                    editor.selection.select(target, true);
                }
                editor.nodeChanged();
                editor.focus();
            };
            editor.on('init SetContent', ensureNoteExit);
            editor.on('Preprocess', function (ev) {
                if (ev && ev.node) cleanNoteFillers(ev.node);
            });
            editor.on('keydown', function (ev) {
                if (ev.key !== 'Backspace' && ev.key !== 'Delete') return;
                if (ev.ctrlKey || ev.metaKey || ev.altKey) return;
                const node = editor.selection.getNode();
                const block = editor.dom.getParent(node, blockSelector);
                if (!block || !isBlockEmpty(block)) return;
                ev.preventDefault();
                removeCurrentBlock();
            });
            editor.ui.registry.addIcon('wwhint', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="3" y="4" width="18" height="16" rx="2.5" fill="none"></rect><path d="M12 10.5v6" fill="none"></path><circle cx="12" cy="7.6" r=".95" fill="currentColor" stroke="none"></circle></svg>');
            editor.ui.registry.addIcon('wwhintremove', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16" fill="none"></path><path d="M10 11v6" fill="none"></path><path d="M14 11v6" fill="none"></path><path d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12" fill="none"></path><path d="M9 7V4h6v3" fill="none"></path></svg>');
            editor.ui.registry.addButton('wwhintremove', {
                icon: 'wwhintremove',
                tooltip: labels.remove || 'Block entfernen',
                onAction: removeCurrentBlock
            });
            editor.ui.registry.addContextToolbar('wwhint_tools', {
                predicate: function (node) {
                    return Boolean(node && editor.dom.getParent(node, blockSelector));
                },
                items: 'wwhintremove',
                position: 'node',
                scope: 'node'
            });
            editor.ui.registry.addMenuButton('wwhint', {
                icon: 'wwhint',
                tooltip: labels.title || 'Hinweis-Block',
                fetch: function (callback) {
                    const items = [
                        { type: 'menuitem', text: 'ℹ️ ' + (labels.info || 'Hinweis'), onAction: function () { insertNote('info'); } },
                        { type: 'menuitem', text: '💡 ' + (labels.tip || 'Tipp'), onAction: function () { insertNote('tip'); } },
                        { type: 'menuitem', text: '⚠️ ' + (labels.warning || 'Warnung'), onAction: function () { insertNote('warning'); } },
                        { type: 'menuitem', text: '▸ ' + (labels.accordion || 'Aufklapp-Block'), onAction: function () { insertNote('accordion'); } }
                    ];
                    if (editor.dom.getParent(editor.selection.getNode(), blockSelector)) {
                        items.push({ type: 'separator' });
                        items.push({ type: 'menuitem', text: '🗑️ ' + (labels.remove || 'Block entfernen'), onAction: removeCurrentBlock });
                    }
                    callback(items);
                }
            });
        });
    }

    // Adress-Cloaking: Markierten Text (oder einen Platzhalter) als
    // verschluesselten Datenblock verpacken. Im Editor bleibt der Block als
    // Karte sichtbar und editierbar-klickbar; gespeichert wird nur Cipher.
    // Die Entschluesselung laeuft im Frontend (assets/js/address-cloak.js).
    if (features.addressCloak) {
        setupHooks.push(function (editor) {
            const labels = cfg.cloakLabels || {};
            const CLOAK_SEL = 'div.ww-cloak';
            const escapeHtml = function (value) {
                return String(value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            };
            // XOR mit laufendem Schluessel + Base64 (UTF-8-sicher). Kein echtes
            // Geheimnis - nur Schutz vor dem Roh-Quelltext der Seite.
            const KEY = 'WikiWise-Address-Cloak-2026';
            const encodeText = function (text) {
                const bytes = new TextEncoder().encode(String(text));
                const xored = new Uint8Array(bytes.length);
                for (let i = 0; i < bytes.length; i++) {
                    xored[i] = bytes[i] ^ KEY.charCodeAt(i % KEY.length);
                }
                let bin = '';
                xored.forEach(function (b) { bin += String.fromCharCode(b); });
                return btoa(bin).replace(/=+$/, '');
            };
            const decodeText = function (cipher) {
                const bin = atob(String(cipher || '') + '='.repeat((4 - (String(cipher || '').length % 4)) % 4));
                const bytes = new Uint8Array(bin.length);
                for (let i = 0; i < bin.length; i++) {
                    bytes[i] = bin.charCodeAt(i) ^ KEY.charCodeAt(i % KEY.length);
                }
                return new TextDecoder().decode(bytes);
            };
            // Wie im Frontend: E-Mails als mailto, Webadressen als Links
            // in einem neuen Fenster - im Editor sichtbar verlinkt.
            const emailize = function (plain) {
                const esc = escapeHtml(plain).replace(/\n/g, '<br>');
                return esc
                    .replace(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/g, function (addr) {
                        return '<a href="mailto:' + escapeHtml(addr) + '">' + escapeHtml(addr) + '</a>';
                    })
                    .replace(/\bhttps?:\/\/[^\s<>"']+|\bwww\.[^\s<>"']+/gi, function (addr) {
                        const href = /^www\./i.test(addr) ? 'https://' + addr : addr;
                        return '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(addr) + '</a>';
                    });
            };
            const renderCloak = function (node) {
                if (!node || !node.getAttribute) return;
                let plain = '';
                try { plain = decodeText(node.getAttribute('data-ww-cipher') || ''); } catch (e) { plain = ''; }
                node.innerHTML = plain ? emailize(plain) : escapeHtml(labels.text || '');
                // Gespeicherte Link-Ziele wieder einsetzen (fuer die
                // Doppelklick-Bearbeitung und die Editor-Ansicht).
                const linksCipher = node.getAttribute('data-ww-links') || '';
                if (linksCipher) {
                    let targets = [];
                    try { targets = linksCipher.split('\n').map(decodeText); } catch (e) { targets = []; }
                    const anchors = node.querySelectorAll('a');
                    targets.forEach(function (target, i) {
                        const clean = String(target || '').trim();
                        const a = anchors[i];
                        // Nur echte Ziele uebernehmen (kein Emoji/Text-Muell aus
                        // alten Speicherungen): http/https/mailto/tel, #, /
                        if (!clean || !a || !/^(https?:|mailto:|tel:)/i.test(clean) && clean.charAt(0) !== '#' && clean.charAt(0) !== '/') return;
                        a.setAttribute('href', clean);
                        if (clean.indexOf('mailto:') !== 0 && clean.indexOf('tel:') !== 0) {
                            anchors[i].setAttribute('target', '_blank');
                            anchors[i].setAttribute('rel', 'noopener noreferrer');
                        }
                    });
                }
                node.removeAttribute('data-ww-editing');
                // Als nicht-editierbaren Block behandeln: Einfachklick
                // markiert die ganze Karte, und sie laesst sich greifen
                // und an eine andere Stelle ziehen (wie ein Bild).
                // Editieren geht per Doppelklick (s.u.).
                node.setAttribute('contenteditable', 'false');
                // Im Editor sichtbare Autolinks fuer reine Text-Adressen
                // hinzufuegen, falls noch kein <a> da ist (z. B. Altdaten).
                if (!node.querySelector('a[href]')) {
                    const plain2 = plain.replace(/\s+/g, ' ');
                    const isUrl = /^https?:\/\//i.test(plain2) || /^www\./i.test(plain2);
                    if (isUrl && plain2.indexOf(' ') === -1) {
                        const href = /^www\./i.test(plain2) ? 'https://' + plain2 : plain2;
                        node.innerHTML = '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(plain2) + '</a>';
                    }
                }
            };
            // Zeilen aus dem sichtbaren Karten-HTML holen: <br> und </p> sind
            // Zeilenumbrueche. innerText ist in einem losen (nicht im Dokument
            // haengenden) Knoten leer - textContent kennt keine Umbrueche.
            const cloakTextFromNode = function (node) {
                const clone = node.cloneNode(true);
                clone.querySelectorAll('br').forEach(function (br) { br.replaceWith('\n'); });
                clone.querySelectorAll('p, div, li').forEach(function (el) { el.appendChild(document.createTextNode('\n')); });
                return (clone.textContent || '').replace(/\u00a0/g, ' ').replace(/[ \t]+\n/g, '\n').replace(/\n{2,}/g, '\n').trim();
            };
            // Link-Ziele (href) aus der sichtbaren Karte in Reihenfolge holen.
            // Echte Editor-Links kommen hier mit; reine Text-Adressen werden
            // erst im Frontend automatisch verlinkt.
            const cloakLinksFromNode = function (node) {
                if (!node || !node.querySelectorAll) return [];
                const out = [];
                node.querySelectorAll('a[href]').forEach(function (a) {
                    const href = (a.getAttribute('href') || '').trim();
                    out.push(href);
                });
                return out;
            };
            const syncCloakFromDom = function (node) {
                if (!node || !node.getAttribute) return;
                // Schalter aus: Block bleibt als Text sichtbar und wird
                // unveraendert gespeichert (kein Cipher, keine Leerung).
                if (features.cloakEnabled === false) return;
                const current = node.getAttribute('data-ww-cipher') || '';
                let plain = '';
                try { plain = current ? decodeText(current) : ''; } catch (e) { plain = ''; }
                const shown = cloakTextFromNode(node);
                if (shown && shown !== plain.trim()) {
                    node.setAttribute('data-ww-cipher', encodeText(shown));
                }
                // Link-Ziele der Karte ebenfalls verschluesseln (je Link ein
                // Eintrag; Auto-Links fuer E-Mail/www. entstehen im Frontend).
                const cloakLinks = cloakLinksFromNode(node);
                if (cloakLinks.length) {
                    node.setAttribute('data-ww-links', cloakLinks.map(encodeText).join('\n'));
                } else if (shown && shown !== plain.trim()) {
                    // Text geaendert, aber keine sichtbaren <a> mehr: alte
                    // Ziele fallen weg (Karte neu aufgebaut).
                    node.removeAttribute('data-ww-links');
                }
                // Sichtbare Karten-Beschriftung komplett entfernen: Gespeichert
                // wird nur der Cipher. Ohne das blieben Name/E-Mail im Klartext
                // im Quelltext stehen (Fehler im Testobjekt v1.104.35).
                while (node.firstChild) node.removeChild(node.firstChild);
                node.removeAttribute('contenteditable');
                node.removeAttribute('data-ww-editing');
            };
            // Beim Laden: Karten-Inhalt aus dem Cipher aufbauen.
            editor.on('init SetContent', function () {
                editor.getBody().querySelectorAll(CLOAK_SEL).forEach(renderCloak);
            });
            // Vor dem Speichern: was im Editor steht, wird zum Cipher.
            editor.on('GetContent', function (ev) {
                if (!ev || !ev.content) return;
                const tmp = document.createElement('div');
                tmp.innerHTML = ev.content;
                tmp.querySelectorAll(CLOAK_SEL).forEach(syncCloakFromDom);
                // Sicherheitsnetz: TinyMCE kann data-ww-links beim
                // Serialisieren abstreifen - aus dem Live-DOM (gleiche
                // Reihenfolge) zurueckholen, was noch fehlt.
                const domCards = editor.getBody().querySelectorAll(CLOAK_SEL);
                tmp.querySelectorAll(CLOAK_SEL).forEach(function (node, i) {
                    const dom = domCards[i];
                    if (dom && !node.getAttribute('data-ww-links') && dom.getAttribute('data-ww-links')) {
                        node.setAttribute('data-ww-links', dom.getAttribute('data-ww-links'));
                    }
                });
                ev.content = tmp.innerHTML;
            });
            const insertCloaked = function () {
                const sel = editor.selection.getContent({ format: 'text' }) || '';
                const text = sel.trim() ? sel : String(labels.text || '');
                const cipher = encodeText(text);
                // Links in der Auswahl mitnehmen: Ziele verschluesselt in
                // data-ww-links ablegen, damit sie im Frontend als echte
                // Links (ggf. neues Fenster) wieder auftauchen.
                let linksAttr = '';
                try {
                    // Links direkt aus dem (geklonten) Auswahl-DOM lesen:
                    // getContent('html') kann <a> beim Kopieren verlieren.
                    const rng = editor.selection.getRng();
                    const frag = rng ? rng.cloneContents() : null;
                    const holder = document.createElement('div');
                    if (frag) holder.appendChild(frag);
                    const found = cloakLinksFromNode(holder);
                    if (found.length) linksAttr = ' data-ww-links="' + found.map(encodeText).join('\n') + '"';
                } catch (e) { linksAttr = ''; }
                const draft = 'wwcloak' + Math.random().toString(36).slice(2, 9);
                const html = '<div id="' + draft + '" class="ww-cloak" data-ww-cipher="' + cipher + '"' + linksAttr + ' contenteditable="false"><p>' + emailize(text) + '</p></div>';
                editor.undoManager.transact(function () {
                    editor.insertContent(html);
                });
                const inserted = editor.getBody().querySelector('[id="' + draft + '"]');
                if (inserted) inserted.removeAttribute('id');
                editor.nodeChanged();
                editor.focus();
            };
            editor.ui.registry.addIcon('wwcloak', '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" style="fill:none"><rect x="4" y="10" width="16" height="10" rx="2" style="fill:none"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3" style="fill:none"></path><circle cx="12" cy="15" r="1.6" style="fill:currentColor"></circle></svg>');
            editor.ui.registry.addButton('wwcloak', {
                icon: 'wwcloak',
                tooltip: (labels.title || 'Adressblock schützen') + (labels.emailHint ? ' — ' + labels.emailHint : ''),
                onAction: insertCloaked
            });
            // Klick in die Karte: ganze Karte markieren (loeschen mit Entf
            // bleibt moeglich). Doppelklick/Doppel-Tap: Karte im Editor
            // aufklappen - Inhalt normal bearbeitbar, woanders klicken
            // klappt sie wieder zu (und verschluesselt den neuen Text).
            let cloakEditing = null;
            const closeCloakEdit = function () {
                if (!cloakEditing) return;
                const node = cloakEditing;
                cloakEditing = null;
                node.setAttribute('contenteditable', 'false');
                node.removeAttribute('data-ww-editing');
                renderCloak(node);
                editor.nodeChanged();
            };
            const openCloakEdit = function (node) {
                if (!node || node === cloakEditing) return;
                closeCloakEdit();
                cloakEditing = node;
                node.setAttribute('contenteditable', 'true');
                node.setAttribute('data-ww-editing', '1');
                // Cursor ans Ende legen, statt die ganze Karte zu ersetzen -
                // so laesst sich direkt weiter- oder umschreiben.
                const rng = editor.dom.createRng();
                rng.selectNodeContents(node);
                rng.collapse(false);
                editor.selection.setRng(rng);
                editor.nodeChanged();
                // Fokus direkt ins Editor-IFrame zurueckgeben: Ohne ihn
                // landet die Tastatur nicht im Karten-Text (nur BODY aktiv).
                editor.focus();
                try { editor.getBody().focus(); } catch (e) {}
            };
            // Greif-Modus: Die Karte faehrt in der Auswahl als ein Block und
            // laesst sich an eine andere Stelle ziehen (wie ein Bild).
            // TinyMCE setzt beim Klick in eine contenteditable=false-Karte
            // sonst keinen brauchbaren Anker - darum die Karte selbst
            // waehlen, sobald der Maus-Klick in ihr landet (mousedown).
            editor.on('mousedown', function (ev) {
                const node = ev && ev.target ? editor.dom.getParent(ev.target, CLOAK_SEL) : null;
                if (!node || node === cloakEditing) return;
                editor.selection.select(node, true);
            });
            editor.on('click', function (ev) {
                const node = ev && ev.target ? editor.dom.getParent(ev.target, CLOAK_SEL) : null;
                if (!node) return;
                if (node === cloakEditing) return;
                editor.selection.select(node, true);
            });
            editor.on('dblclick', function (ev) {
                const node = ev && ev.target ? editor.dom.getParent(ev.target, CLOAK_SEL) : null;
                if (!node) return;
                openCloakEdit(node);
            });
            editor.on('mousedown', function (ev) {
                if (!cloakEditing) return;
                const node = ev && ev.target ? editor.dom.getParent(ev.target, CLOAK_SEL) : null;
                if (node !== cloakEditing) closeCloakEdit();
            });
            // Tippen im Bearbeitungsmodus loest den Cipher sofort neu aus,
            // damit die Karte nie mit altem Cipher und neuem Text dasteht.
            editor.on('keyup', function () {
                if (!cloakEditing) return;
                const shown = cloakTextFromNode(cloakEditing);
                if (shown) {
                    cloakEditing.setAttribute('data-ww-cipher', encodeText(shown));
                }
            });
            // Escape beendet das Bearbeiten, ohne die Karte aufzuklappen zu lassen.
            editor.on('keydown', function (ev) {
                if (!cloakEditing) return;
                const key = (ev && ev.event && ev.event.key) || (ev && ev.key);
                if (key === 'Escape') closeCloakEdit();
            });
        });
    }

    // Jede echte Hoehenaenderung (Ziehen am Editor-Rand) sofort merken, wie in
    // der Theme-Werkstatt. Das erste ResizeObserver-Ereignis nach dem
    // Wiederherstellen wird uebersprungen, damit der gespeicherte Wert nicht
    // durch die Anfangs-Groesse von TinyMCE ueberschrieben wird. Der Vollbild-
    // modus (tox-fullscreen) zaehlt nicht als gewuenschte Hoehe.
    setupHooks.push(function (editor) {
        let skipNext = rememberedHeight !== null;
        function currentHeight() {
            const box = editor.getContainer();
            if (!box || box.classList.contains('tox-fullscreen')) {
                return 0;
            }
            return box.offsetHeight || 0;
        }
        function saveHeight() {
            const h = currentHeight();
            if (h >= 120) {
                try { window.localStorage.setItem(HEIGHT_KEY, String(Math.round(h))); } catch (e) {}
            }
        }
        // TinyMCE meldet sein Ziehen selbst (ResizeEditor), und das Loslassen
        // der Maus/des Fingers beendet jeden Zug am unteren Rand - beides
        // loest das Speichern unabhaengig vom ResizeObserver aus.
        editor.on('ResizeEditor', saveHeight);
        document.addEventListener('mouseup', saveHeight, true);
        document.addEventListener('touchend', saveHeight, true);
        editor.on('init', function () {
            const box = editor.getContainer();
            if (!box) return;
            const start = function () {
                if (typeof ResizeObserver !== 'undefined') {
                    const observer = new ResizeObserver(function () {
                        if (skipNext) { skipNext = false; return; }
                        saveHeight();
                    });
                    observer.observe(box);
                }
            };
            if (window.requestAnimationFrame) {
                window.requestAnimationFrame(start);
            } else {
                start();
            }
        });
        window.addEventListener('beforeunload', saveHeight);
    });

    if (setupHooks.length > 0) {
        init.setup = function (editor) {
            setupHooks.forEach(function (hook) {
                hook(editor);
            });
        };
    }

    tinymce.init(init);
})();
