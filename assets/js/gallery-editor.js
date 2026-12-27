// Galerie-Dialog im Seiten-Editor.
//
// Warum der Umweg über einen eigenen Dialog: Bilder werden schon im Browser
// auf 1920 x 1080 und eine handliche Dateigroesse gebracht, bevor sie
// hochgehen. Ein 12-MB-Foto aus der Kamera wird so zu ein paar hundert
// Kilobyte – ohne Zusatzsoftware, ohne PHP-Erweiterung. Was danach in den
// Editor geht, ist reines HTML (div.ww-gallery mit figure/img).
(function () {
    'use strict';

    var cfg = window.WW_EDITOR_CONFIG || window.WW_GALLERY_MANAGER_CONFIG || {};
    var dialog = document.getElementById('ww-gallery-dialog');
    var managerUpload = document.querySelector('[data-gallery-manager-upload]');
    if (!dialog && !managerUpload) {
        return;
    }

    var list = dialog ? dialog.querySelector('[data-gallery-list]') : null;
    var empty = dialog ? dialog.querySelector('[data-gallery-empty]') : null;
    var countBadge = dialog ? dialog.querySelector('[data-gallery-count]') : null;
    var status = dialog ? dialog.querySelector('[data-gallery-status]') : null;
    var fileInput = dialog ? dialog.querySelector('[data-gallery-file]') : null;
    var dropZone = dialog ? dialog.querySelector('[data-gallery-drop]') : null;
    var modeSelect = dialog ? dialog.querySelector('[data-gallery-mode]') : null;
    var colsSelect = dialog ? dialog.querySelector('[data-gallery-cols]') : null;
    var intervalSelect = dialog ? dialog.querySelector('[data-gallery-interval]') : null;
    var colsWrap = dialog ? dialog.querySelector('[data-gallery-cols-wrap]') : null;
    var intervalWrap = dialog ? dialog.querySelector('[data-gallery-interval-wrap]') : null;
    var insertButton = dialog ? dialog.querySelector('[data-gallery-insert]') : null;
    var folderSelect = dialog ? dialog.querySelector('[data-gallery-folder]') : null;
    var folderToggle = dialog ? dialog.querySelector('[data-gallery-folder-toggle]') : null;
    var folderNewWrap = dialog ? dialog.querySelector('[data-gallery-folder-new-wrap]') : null;
    var folderInput = dialog ? dialog.querySelector('[data-gallery-folder-input]') : null;
    var folderCreateBtn = dialog ? dialog.querySelector('[data-gallery-folder-create]') : null;
    var folderDeleteBtn = dialog ? dialog.querySelector('[data-gallery-folder-delete]') : null;
    var folderRenameBtn = dialog ? dialog.querySelector('[data-gallery-folder-rename]') : null;
    var folderRenameWrap = dialog ? dialog.querySelector('[data-gallery-folder-rename-wrap]') : null;
    var folderRenameInput = dialog ? dialog.querySelector('[data-gallery-folder-rename-input]') : null;
    var folderRenameGoBtn = dialog ? dialog.querySelector('[data-gallery-folder-rename-btn]') : null;
    var libraryGrid = dialog ? dialog.querySelector('[data-gallery-library-grid]') : null;
    var libraryCount = dialog ? dialog.querySelector('[data-gallery-library-count]') : null;
    var libraryEmpty = dialog ? dialog.querySelector('[data-gallery-library-empty]') : null;
    var libraryActions = dialog ? dialog.querySelector('[data-gallery-library-actions]') : null;
    var addAllBtn = dialog ? dialog.querySelector('[data-gallery-add-all]') : null;

    var MAX_WIDTH = Number(cfg.galleryMaxWidth || 1920);
    var MAX_HEIGHT = Number(cfg.galleryMaxHeight || 1080);
    // Bis zu dieser Groesse bleibt ein passendes Bild unangetastet: Kein
    // Neukodieren heisst keine sichtbaren Qualitaetsverluste.
    var KEEP_BYTES = 420 * 1024;
    var labels = cfg.galleryLabels || {};

    var rawCatalog = cfg.galleryCatalog || {};
    var catalog = {
        folders: Array.isArray(rawCatalog.folders) ? rawCatalog.folders.slice() : [{ name: '', count: 0 }],
        images: Array.isArray(rawCatalog.images) ? rawCatalog.images.slice() : []
    };
    var activeFolder = String(cfg.activeFolder || '');

    var items = [];
    var editor = null;
    var editingNode = null;
    var busy = false;
    var webpSafe = null;
    // Einmal verkleinerte Bibliotheksbilder: Adresse -> fertiger Eintrag.
    // Sonst legt jeder weitere Klick auf dasselbe grosse Bild eine neue
    // Kopie in data/uploads ab.
    var shrunkCache = {};

    function label(key, fallback) {
        return labels[key] || fallback || key;
    }

    function formatBytes(bytes) {
        var value = Number(bytes) || 0;
        if (value < 1024) {
            return value + ' B';
        }
        if (value < 1024 * 1024) {
            return (value / 1024).toFixed(0) + ' KB';
        }
        return (value / 1024 / 1024).toFixed(1).replace('.', ',') + ' MB';
    }

    function setStatus(text) {
        if (status) {
            status.textContent = text || '';
        }
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // WebP ist klein und kann Transparenz – aber Erweiterungen mit
    // Canvas-Fingerprint-Schutz (z. B. Canvas Defender) oder andere Eingriffe
    // in Canvas koennen die Pixel vor dem Kodieren veraendern: Sie addieren
    // einen festen Rauschwert auf jedes Pixel, beim Umweg ueber toBlob
    // doppelt, und erzeugen so einen Rot-/Magenta-Stich samt halb
    // durchsichtigem Alpha-Kanal. Deshalb einmal eine winzige graue Flaeche
    // kodieren, wieder einlesen und die Farbe vergleichen: Stimmt sie nicht,
    // bleibt es bei JPEG bzw. PNG.
    function decodeBlob(blob) {
        return new Promise(function (resolve, reject) {
            if (typeof createImageBitmap === 'function') {
                createImageBitmap(blob).then(resolve, reject);
                return;
            }
            var url = URL.createObjectURL(blob);
            var image = new Image();
            image.onload = function () {
                URL.revokeObjectURL(url);
                resolve(image);
            };
            image.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('decode'));
            };
            image.src = url;
        });
    }

    function webpIsSafe() {
        if (webpSafe) {
            return webpSafe;
        }
        webpSafe = (async function () {
            try {
                var canvas = document.createElement('canvas');
                canvas.width = 16;
                canvas.height = 16;
                var context = canvas.getContext('2d');
                if (!context) {
                    return false;
                }
                context.fillStyle = 'rgb(120, 120, 120)';
                context.fillRect(0, 0, 16, 16);
                // Umweg ueber ein PNG: So laeuft auch das Dekodieren und
                // Zeichnen eines Bildes durch, nicht nur eine Farbflaeche.
                var image = await loadImage(canvas.toDataURL('image/png'));
                context.clearRect(0, 0, 16, 16);
                context.drawImage(image, 0, 0, 16, 16);
                var blob = await toBlob(canvas, 'image/webp', 0.9);
                if (!blob || blob.type !== 'image/webp') {
                    return false;
                }
                var decoded = await decodeBlob(blob);
                var probe = document.createElement('canvas');
                probe.width = 16;
                probe.height = 16;
                var probeContext = probe.getContext('2d');
                if (!probeContext) {
                    return false;
                }
                probeContext.drawImage(decoded, 0, 0, 16, 16);
                var pixel = probeContext.getImageData(6, 6, 1, 1).data;
                return Math.abs(pixel[0] - 120) <= 6
                    && Math.abs(pixel[1] - 120) <= 6
                    && Math.abs(pixel[2] - 120) <= 6
                    && pixel[3] >= 250;
            } catch (error) {
                return false;
            }
        })();
        return webpSafe;
    }

    // Hat das Bild wirklich durchsichtige Stellen? Nur dann braucht es PNG;
    // ein Foto ohne Transparenz wird als JPEG kleiner.
    function hasAlphaPixels(context, width, height) {
        try {
            var data = context.getImageData(0, 0, width, height).data;
            var step = 4 * Math.max(1, Math.floor(Math.min(width, height) / 80));
            for (var i = 3; i < data.length; i += step) {
                if (data[i] < 250) {
                    return true;
                }
            }
        } catch (error) {
            return false;
        }
        return false;
    }

    function toBlob(canvas, type, quality) {
        return new Promise(function (resolve) {
            if (typeof canvas.toBlob !== 'function') {
                resolve(null);
                return;
            }
            canvas.toBlob(function (blob) { resolve(blob); }, type, quality);
        });
    }

    function loadImage(url) {
        return new Promise(function (resolve, reject) {
            var image = new Image();
            image.onload = function () { resolve(image); };
            image.onerror = function () { reject(new Error(label('type', 'Nur Bilder.'))); };
            image.src = url;
        });
    }

    // Bild auf die Galerie-Grenzen bringen. Rueckgabe: Blob, Name, Masse und
    // ob ueberhaupt etwas geaendert wurde.
    async function prepareFile(file) {
        if (!file || !/^image\//.test(file.type || '')) {
            throw new Error(label('type', 'Nur Bilder.'));
        }
        var url = URL.createObjectURL(file);
        try {
            var image = await loadImage(url);
            var width = image.naturalWidth || image.width;
            var height = image.naturalHeight || image.height;
            var scale = Math.min(1, MAX_WIDTH / width, MAX_HEIGHT / height);
            var needsScale = scale < 1;
            var smallEnough = file.size <= KEEP_BYTES;

            if (!needsScale && smallEnough) {
                return { blob: file, name: file.name, width: width, height: height, shrunk: false, bytes: file.size };
            }

            var targetWidth = Math.max(1, Math.round(width * scale));
            var targetHeight = Math.max(1, Math.round(height * scale));
            var canvas = document.createElement('canvas');
            canvas.width = targetWidth;
            canvas.height = targetHeight;
            var context = canvas.getContext('2d');
            if (!context) {
                return { blob: file, name: file.name, width: width, height: height, shrunk: false, bytes: file.size };
            }
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, 0, 0, targetWidth, targetHeight);

            // WebP ist deutlich kleiner als JPEG und kann Transparenz.
            var blob = null;
            var extension = '.jpg';
            if (await webpIsSafe()) {
                blob = await toBlob(canvas, 'image/webp', 0.82);
                if (blob && blob.type === 'image/webp') {
                    extension = '.webp';
                } else {
                    blob = null;
                }
            }
            if (!blob) {
                // PNG nur bei echten durchsichtigen Stellen, sonst JPEG:
                // Ein Foto als PNG waere ein Vielfaches groesser.
                var keepAlpha = /^image\/(png|gif|webp)$/.test(file.type || '')
                    && hasAlphaPixels(context, targetWidth, targetHeight);
                if (keepAlpha) {
                    blob = await toBlob(canvas, 'image/png');
                    extension = '.png';
                } else {
                    blob = await toBlob(canvas, 'image/jpeg', 0.86);
                    extension = '.jpg';
                }
            }
            if (!blob) {
                // Canvas-Ausgabe blockiert: Original nehmen, der Server prueft
                // die Grenzen noch einmal.
                return { blob: file, name: file.name, width: width, height: height, shrunk: false, bytes: file.size };
            }

            var baseName = String(file.name || 'bild').replace(/\.[^.]+$/, '');
            return {
                blob: blob,
                name: baseName + extension,
                width: targetWidth,
                height: targetHeight,
                shrunk: true,
                bytes: blob.size
            };
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    async function uploadPrepared(prepared) {
        var endpoint = String(cfg.galleryUrl || 'admin/gallery/upload');
        endpoint += (endpoint.indexOf('?') === -1 ? '?' : '&') + 'ajax=1';
        var data = new FormData();
        data.append('file', new File([prepared.blob], prepared.name, { type: prepared.blob.type || 'application/octet-stream' }));
        data.append('folder', activeFolder || '');
        data.append('csrf', cfg.csrf || '');
        data.append('ajax', '1');

        var response = await fetch(endpoint, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' }
        });
        var json = null;
        try {
            json = await response.json();
        } catch (error) {
            json = null;
        }
        if (!response.ok || !json || !json.location) {
            throw new Error((json && json.error) || ('HTTP ' + response.status));
        }
        return json;
    }

    // Standalone-Modus im Dateimanager (/admin/files?tab=gallery): nutzt
    // exakt dieselbe Browser-Verkleinerung und denselben Upload-Endpoint.
    if (!dialog && managerUpload) {
        var mgrInput = managerUpload.querySelector('[data-gallery-file]');
        var mgrDrop = managerUpload.querySelector('[data-gallery-drop]');
        var mgrStatus = managerUpload.querySelector('[data-gallery-manager-status]');
        var mgrBusy = false;

        function setMgrStatus(text) {
            if (mgrStatus) {
                mgrStatus.textContent = text || '';
            }
        }

        async function handleManagerFiles(files) {
            var list_ = Array.prototype.slice.call(files || []);
            if (!list_.length || mgrBusy) {
                return;
            }
            mgrBusy = true;
            var uploadedCount = 0;
            var failedCount = 0;
            var lastError = '';
            for (var i = 0; i < list_.length; i++) {
                setMgrStatus(label('uploading', 'Bild wird geladen …')
                    .replace('{current}', String(i + 1))
                    .replace('{total}', String(list_.length)));
                try {
                    var prepared = await prepareFile(list_[i]);
                    await uploadPrepared(prepared);
                    uploadedCount++;
                } catch (err) {
                    failedCount++;
                    lastError = String(err && err.message ? err.message : err);
                    setMgrStatus(lastError);
                }
            }
            mgrBusy = false;
            if (uploadedCount > 0 && failedCount === 0) {
                setMgrStatus(label('upload_done', 'Hinzugefügt: {n}').replace('{n}', String(uploadedCount)));
                window.location.reload();
            } else if (uploadedCount > 0) {
                setMgrStatus(label('upload_failed', 'Nicht alle Bilder konnten geladen werden.') + ' (' + failedCount + ')');
                window.location.reload();
            } else if (failedCount > 0) {
                setMgrStatus(lastError || label('upload_failed', 'Nicht alle Bilder konnten geladen werden.'));
            }
        }

        if (mgrInput) {
            mgrInput.addEventListener('change', function () {
                handleManagerFiles(mgrInput.files);
                mgrInput.value = '';
            });
        }
        if (mgrDrop) {
            ['dragenter', 'dragover'].forEach(function (type) {
                mgrDrop.addEventListener(type, function (event) {
                    event.preventDefault();
                    mgrDrop.classList.add('is-over');
                });
            });
            ['dragleave', 'drop'].forEach(function (type) {
                mgrDrop.addEventListener(type, function (event) {
                    event.preventDefault();
                    mgrDrop.classList.remove('is-over');
                });
            });
            mgrDrop.addEventListener('drop', function (event) {
                if (event.dataTransfer && event.dataTransfer.files) {
                    handleManagerFiles(event.dataTransfer.files);
                }
            });
        }
        return;
    }

    // Ein Bild aus der Medienbibliothek ist nur ein Verweis auf eine Datei,
    // die irgendwann anders hochgeladen wurde – vielleicht mit 4000 Pixeln
    // Kantenlaenge. Dann holt der Dialog das Bild einmal, verkleinert es im
    // Browser und laedt die kleinere Fassung hoch. Die Galerie verspricht
    // 1920 x 1080; das soll auch fuer Bibliotheksbilder gelten.
    async function shrinkLibraryItem(item) {
        var response = await fetch(item.url, { credentials: 'same-origin' });
        if (!response.ok) {
            return false;
        }
        var blob = await response.blob();
        if (!/^image\//.test(blob.type || '')) {
            return false;
        }
        var name = String(item.name || 'bild');
        if (!/\.[^.]+$/.test(name)) {
            name += blob.type === 'image/png' ? '.png'
                : blob.type === 'image/gif' ? '.gif'
                : blob.type === 'image/webp' ? '.webp' : '.jpg';
        }
        var prepared = await prepareFile(new File([blob], name, { type: blob.type }));
        if (!prepared.shrunk) {
            return false;
        }
        var uploaded = await uploadPrepared(prepared);
        var index = items.indexOf(item);
        if (index === -1) {
            return '';
        }
        // Steckt die neue Datei schon in der Liste, bleibt der Eintrag weg.
        var duplicate = items.some(function (current, position) {
            return position !== index && current.url === uploaded.location;
        });
        if (duplicate) {
            items.splice(index, 1);
            return '';
        }
        items[index] = {
            url: uploaded.location,
            name: uploaded.name,
            width: uploaded.width,
            height: uploaded.height,
            bytes: uploaded.bytes,
            shrunk: true,
            caption: item.caption || ''
        };
        shrunkCache[item.url] = items[index];
        return uploaded.location;
    }

    function exists(url) {
        return items.some(function (item) { return item.url === url; });
    }

    function refreshMeta() {
        if (countBadge) {
            countBadge.textContent = String(items.length);
        }
        if (empty) {
            empty.hidden = items.length > 0;
        }
        if (insertButton) {
            insertButton.disabled = items.length === 0 || busy;
        }
        if (colsWrap) {
            colsWrap.hidden = modeSelect.value !== 'grid';
        }
        if (intervalWrap) {
            intervalWrap.hidden = modeSelect.value !== 'slider';
        }
        var total = items.reduce(function (sum, item) { return sum + (Number(item.bytes) || 0); }, 0);
        var shrunk = items.filter(function (item) { return item.shrunk; }).length;
        var parts = [];
        if (items.length) {
            parts.push(items.length + ' ' + (items.length === 1 ? label('image', 'Bild') : label('images', 'Bilder')));
            // Nur eine Summe nennen, die wir wirklich kennen. Bilder aus einer
            // bestehenden Galerie tragen keine Dateigroesse im HTML.
            if (total > 0) {
                parts.push(formatBytes(total));
            }
            if (shrunk) {
                parts.push(shrunk + ' ' + label('shrunk', 'verkleinert'));
            }
        }
        setStatus(parts.join(' · '));
    }

    function renderList(focusUrl, focusField) {
        if (!list) {
            return;
        }
        list.innerHTML = '';
        items.forEach(function (item, index) {
            var row = document.createElement('li');
            row.className = 'ww-gallery-row';
            row.setAttribute('data-url', item.url);

            var thumb = document.createElement('span');
            thumb.className = 'ww-gallery-thumb';
            var image = document.createElement('img');
            image.src = item.url;
            image.alt = '';
            image.loading = 'lazy';
            thumb.appendChild(image);

            var meta = document.createElement('span');
            meta.className = 'ww-gallery-meta';
            var size = document.createElement('span');
            size.className = 'ww-gallery-size';
            var sizeParts = [];
            if (item.width && item.height) {
                sizeParts.push(item.width + ' × ' + item.height);
            }
            // Ist die Groesse unbekannt (etwa bei Bildern aus einer bestehenden
            // Galerie), steht hier nur das Mass – "0 B" waere gelogen.
            if (Number(item.bytes) > 0) {
                sizeParts.push(formatBytes(item.bytes));
            }
            size.textContent = sizeParts.join(' · ');
            if (item.shrunk) {
                var badge = document.createElement('span');
                badge.className = 'ww-gallery-badge';
                badge.textContent = label('shrunk', 'verkleinert');
                if (size.textContent) {
                    size.appendChild(document.createTextNode(' '));
                }
                size.appendChild(badge);
            }

            var caption = document.createElement('input');
            caption.type = 'text';
            caption.className = 'ww-gallery-caption';
            caption.value = item.caption || '';
            caption.placeholder = label('caption', 'Beschriftung (optional)');
            caption.setAttribute('aria-label', label('caption', 'Beschriftung (optional)'));
            caption.addEventListener('input', function () {
                item.caption = caption.value;
                // Alt-Text live mitziehen, aber ohne die Liste neu zu bauen –
                // sonst springt der Cursor bei jedem Buchstaben ans Ende.
            });

            meta.appendChild(size);
            meta.appendChild(caption);

            var actions = document.createElement('span');
            actions.className = 'ww-gallery-row-actions';
            var up = document.createElement('button');
            up.type = 'button';
            up.className = 'ww-gallery-move';
            up.textContent = '↑';
            up.title = label('move_up', 'nach vorne');
            up.setAttribute('aria-label', label('move_up', 'nach vorne'));
            up.disabled = index === 0 || busy;
            up.addEventListener('click', function () {
                var moved = items.splice(index, 1)[0];
                items.splice(index - 1, 0, moved);
                renderList(moved.url, 'up');
            });

            var down = document.createElement('button');
            down.type = 'button';
            down.className = 'ww-gallery-move';
            down.textContent = '↓';
            down.title = label('move_down', 'nach hinten');
            down.setAttribute('aria-label', label('move_down', 'nach hinten'));
            down.disabled = index === items.length - 1 || busy;
            down.addEventListener('click', function () {
                var moved = items.splice(index, 1)[0];
                items.splice(index + 1, 0, moved);
                renderList(moved.url, 'down');
            });

            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'ww-gallery-remove';
            remove.textContent = '×';
            remove.title = label('remove', 'entfernen');
            remove.setAttribute('aria-label', label('remove', 'entfernen'));
            remove.disabled = busy;
            remove.addEventListener('click', function () {
                items = items.filter(function (entry) { return entry.url !== item.url; });
                renderList();
            });

            actions.appendChild(up);
            actions.appendChild(down);
            actions.appendChild(remove);

            row.appendChild(thumb);
            row.appendChild(meta);
            row.appendChild(actions);
            list.appendChild(row);

            if (focusUrl && item.url === focusUrl && focusField !== 'up' && focusField !== 'down') {
                caption.focus();
            }
        });

        if (focusUrl && (focusField === 'up' || focusField === 'down')) {
            var moved = list.querySelector('[data-url="' + (window.CSS && CSS.escape ? CSS.escape(focusUrl) : focusUrl) + '"]');
            var button = moved ? moved.querySelector('.ww-gallery-move') : null;
            if (button) {
                button.focus();
            }
        }
        refreshMeta();
    }

    // Die eben hinzugefuegte Zeile in den Blick holen. Sonst landet sie bei
    // einer langen Liste unterhalb des sichtbaren Bereichs und es sieht aus,
    // als waere nichts passiert.
    async function shrinkFromLibrary(item) {
        if (busy) {
            return;
        }
        busy = true;
        insertButton.disabled = true;
        setStatus(label('uploading', 'Bild wird geladen …')
            .replace('{current}', '1')
            .replace('{total}', '1'));
        var failure = '';
        var shrunkUrl = '';
        try {
            shrunkUrl = await shrinkLibraryItem(item);
        } catch (error) {
            failure = String(error && error.message ? error.message : error);
        }
        busy = false;
        insertButton.disabled = items.length === 0;
        // renderList baut die Zeilen neu (mit den neuen Massen) und setzt
        // dabei die Zusammenfassung. Eine Fehlermeldung muss danach kommen,
        // sonst wuerde sie sofort ueberschrieben.
        renderList();
        if (shrunkUrl) {
            revealRow(shrunkUrl);
        }
        if (failure) {
            setStatus(failure);
        }
    }

    function revealRow(url) {
        if (!list) {
            return;
        }
        var row = null;
        Array.prototype.forEach.call(list.children, function (node) {
            if (!row && node.getAttribute('data-url') === url) {
                row = node;
            }
        });
        if (!row) {
            return;
        }
        var rowBox = row.getBoundingClientRect();
        var listBox = list.getBoundingClientRect();
        if (rowBox.top < listBox.top) {
            list.scrollTop -= listBox.top - rowBox.top;
        } else if (rowBox.bottom > listBox.bottom) {
            list.scrollTop += rowBox.bottom - listBox.bottom;
        }
    }

    function addItem(entry) {
        if (!entry || !entry.url || exists(entry.url)) {
            return false;
        }
        items.push({
            url: entry.url,
            name: entry.name || '',
            width: Number(entry.width) || 0,
            height: Number(entry.height) || 0,
            bytes: Number(entry.bytes) || 0,
            shrunk: !!entry.shrunk,
            caption: entry.caption || ''
        });
        return true;
    }

    async function handleFiles(files) {
        var list_ = Array.prototype.slice.call(files || []);
        if (!list_.length || busy) {
            return;
        }
        busy = true;
        insertButton.disabled = true;
        var added = 0;
        var failed = 0;
        var lastUrl = '';
        for (var index = 0; index < list_.length; index++) {
            setStatus(label('uploading', 'Bild wird geladen …')
                .replace('{current}', String(index + 1))
                .replace('{total}', String(list_.length)));
            try {
                var prepared = await prepareFile(list_[index]);
                var uploaded = await uploadPrepared(prepared);
                var entry = {
                    url: uploaded.location,
                    name: uploaded.name,
                    width: uploaded.width,
                    height: uploaded.height,
                    bytes: uploaded.bytes,
                    shrunk: prepared.shrunk || !!uploaded.resized
                };
                rememberUploadedInCatalog(uploaded);
                if (addItem(entry)) {
                    added++;
                    lastUrl = entry.url;
                }
            } catch (error) {
                failed++;
                setStatus(String(error && error.message ? error.message : error));
            }
            renderList();
            if (lastUrl) {
                revealRow(lastUrl);
            }
        }
        busy = false;
        insertButton.disabled = items.length === 0;
        refreshMeta();
        if (failed) {
            setStatus(label('upload_failed', 'Nicht alle Bilder konnten geladen werden.') + ' (' + failed + ')');
        } else if (added) {
            setStatus(label('upload_done', 'Hinzugefügt: {n}').replace('{n}', String(added)));
        }
    }

    function collectFromNode(node) {
        items = [];
        if (!node) {
            return;
        }
        var figures = node.querySelectorAll('figure');
        Array.prototype.forEach.call(figures, function (figure) {
            var image = figure.querySelector('img');
            if (!image) {
                return;
            }
            var caption = figure.querySelector('figcaption');
            addItem({
                url: image.getAttribute('src') || '',
                name: '',
                width: image.getAttribute('width') || 0,
                height: image.getAttribute('height') || 0,
                bytes: 0,
                caption: caption ? caption.textContent : ''
            });
        });
    }

    function readOptions(node) {
        var mode = node ? (node.getAttribute('data-mode') || '') : '';
        var cols = node ? (node.getAttribute('data-cols') || '') : '';
        var interval = node ? (node.getAttribute('data-interval') || '') : '';
        modeSelect.value = mode === 'grid' ? 'grid' : 'slider';
        colsSelect.value = ['2', '3', '4'].indexOf(cols) !== -1 ? cols : '3';
        intervalSelect.value = ['0', '4', '6', '9'].indexOf(interval) !== -1 ? interval : '6';
    }

    function buildHtml() {
        var mode = modeSelect.value === 'grid' ? 'grid' : 'slider';
        var attrs = ' class="ww-gallery" data-mode="' + mode + '"';
        if (mode === 'grid') {
            attrs += ' data-cols="' + (colsSelect.value || '3') + '"';
        } else if (intervalSelect.value && intervalSelect.value !== '0') {
            attrs += ' data-interval="' + intervalSelect.value + '"';
        }
        var html = '<div' + attrs + '>';
        items.forEach(function (item) {
            var alt = item.caption || '';
            html += '<figure class="ww-gallery-item">';
            // Das Bild steckt schon hier in einem Link auf die Datei: ohne
            // Skript oeffnet ein Klick das Bild, mit Skript wird daraus die
            // grosse Ansicht.
            html += '<a class="ww-gallery-open" href="' + escapeHtml(item.url) + '">';
            html += '<img src="' + escapeHtml(item.url) + '" alt="' + escapeHtml(alt) + '"';
            if (item.width && item.height) {
                html += ' width="' + item.width + '" height="' + item.height + '"';
            }
            html += ' loading="lazy" decoding="async">';
            html += '</a>';
            if (item.caption) {
                html += '<figcaption>' + escapeHtml(item.caption) + '</figcaption>';
            }
            html += '</figure>';
        });
        html += '</div>';
        return html;
    }

    function imagesInFolder(folder) {
        var target = String(folder || '');
        return catalog.images.filter(function (img) {
            return String(img.folder || '') === target;
        });
    }

    function ensureFolderEntry(name) {
        var target = String(name || '');
        var exists_ = catalog.folders.some(function (f) { return String(f.name || '') === target; });
        if (!exists_) {
            catalog.folders.push({ name: target, count: 0 });
        }
    }

    function recountFolders() {
        catalog.folders.forEach(function (f) {
            f.count = imagesInFolder(f.name).length;
        });
    }

    function renderFolderSelect() {
        syncFolderDeleteButton();
        if (!folderSelect) {
            return;
        }
        recountFolders();
        folderSelect.innerHTML = '';
        catalog.folders.forEach(function (f) {
            var opt = document.createElement('option');
            var name = String(f.name || '');
            opt.value = name;
            opt.textContent = (name === '' ? label('folder_root', 'Allgemein (gallery/)') : name) + ' (' + f.count + ')';
            if (name === activeFolder) {
                opt.selected = true;
            }
            folderSelect.appendChild(opt);
        });
    }

    function syncFolderDeleteButton() {
        var isSub = String(activeFolder || '') !== '';
        // Nur selbst angelegte Unterordner lassen sich loeschen oder
        // umbenennen - der Basisordner (gallery/) bleibt immer bestehen.
        if (folderDeleteBtn) {
            folderDeleteBtn.hidden = !isSub;
        }
        if (folderRenameBtn) {
            folderRenameBtn.hidden = !isSub;
        }
        if (!isSub && folderRenameWrap) {
            folderRenameWrap.hidden = true;
        }
    }

    function renderLibrary() {
        syncFolderDeleteButton();
        var imgs = imagesInFolder(activeFolder);
        if (libraryCount) {
            libraryCount.textContent = String(imgs.length);
        }
        if (libraryEmpty) {
            libraryEmpty.hidden = imgs.length > 0;
        }
        if (libraryActions) {
            libraryActions.hidden = imgs.length === 0;
        }
        if (!libraryGrid) {
            return;
        }
        libraryGrid.innerHTML = '';
        imgs.forEach(function (img) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'ww-gallery-library-item';
            btn.setAttribute('data-gallery-library', '');
            btn.setAttribute('data-url', img.url || '');
            btn.setAttribute('data-name', img.name || '');
            btn.setAttribute('data-bytes', String(Number(img.size || img.bytes || 0)));
            btn.title = img.name || '';
            var el = document.createElement('img');
            el.src = img.url || '';
            el.alt = '';
            el.loading = 'lazy';
            btn.appendChild(el);
            libraryGrid.appendChild(btn);
        });
    }

    function rememberUploadedInCatalog(uploaded) {
        if (!uploaded || !uploaded.location) {
            return;
        }
        var folder = String(uploaded.folder || activeFolder || '');
        ensureFolderEntry(folder);
        var duplicate = catalog.images.some(function (img) {
            return img.url === uploaded.location;
        });
        if (!duplicate) {
            catalog.images.unshift({
                name: uploaded.name || '',
                folder: folder,
                url: uploaded.location,
                size: Number(uploaded.bytes) || 0
            });
        }
        renderFolderSelect();
        renderLibrary();
    }

    function detectFolderFromItems() {
        for (var i = 0; i < items.length; i++) {
            var m = String(items[i].url || '').match(/\/data\/uploads\/gallery\/(?:([^\/]+)\/)?[^\/]+$/);
            if (m) {
                var f = m[1] ? decodeURIComponent(m[1]) : '';
                if (catalog.folders.some(function (entry) { return String(entry.name || '') === f; })) {
                    return f;
                }
            }
        }
        return null;
    }

    async function createFolder() {
        if (!folderInput || busy) {
            return;
        }
        var raw = String(folderInput.value || '').trim();
        if (!raw) {
            folderInput.focus();
            return;
        }
        busy = true;
        if (folderCreateBtn) {
            folderCreateBtn.disabled = true;
        }
        try {
            var endpoint = String(cfg.galleryFolderCreateUrl || 'admin/gallery/folder/create');
            var data = new FormData();
            data.append('name', raw);
            data.append('csrf', cfg.csrf || '');
            data.append('ajax', '1');
            var response = await fetch(endpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            });
            var json = null;
            try {
                json = await response.json();
            } catch (e) {
                json = null;
            }
            if (!response.ok || !json || !json.ok || !json.folder) {
                throw new Error((json && json.error) || ('HTTP ' + response.status));
            }
            if (Array.isArray(json.folders)) {
                catalog.folders = json.folders;
            } else {
                ensureFolderEntry(json.folder);
            }
            activeFolder = String(json.folder);
            folderInput.value = '';
            if (folderNewWrap) {
                folderNewWrap.hidden = true;
            }
            renderFolderSelect();
            renderLibrary();
            setStatus(label('folder_created', 'Ordner angelegt: {name}').replace('{name}', activeFolder));
        } catch (error) {
            setStatus(String(error && error.message ? error.message : error));
        } finally {
            busy = false;
            if (folderCreateBtn) {
                folderCreateBtn.disabled = false;
            }
        }
    }

    async function deleteFolder() {
        if (!folderDeleteBtn || busy || String(activeFolder || '') === '') {
            return;
        }
        var target = String(activeFolder);
        var count = imagesInFolder(target).length;
        var confirmText = label('folder_delete_confirm', 'Ordner "%s" inklusive aller %d Bilder endgültig löschen?')
            .replace('%s', target).replace('%d', String(count));
        if (!window.confirm(confirmText)) {
            return;
        }
        busy = true;
        folderDeleteBtn.disabled = true;
        try {
            var endpoint = String(cfg.galleryFolderDeleteUrl || 'admin/gallery/folder/delete');
            var data = new FormData();
            data.append('folder', target);
            data.append('csrf', cfg.csrf || '');
            data.append('ajax', '1');
            var response = await fetch(endpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            });
            var json = null;
            try {
                json = await response.json();
            } catch (e) {
                json = null;
            }
            if (!response.ok || !json || !json.ok) {
                throw new Error((json && json.error) || ('HTTP ' + response.status));
            }
            var deletedFiles = Number(json.deleted_files || 0);
            catalog.images = catalog.images.filter(function (img) {
                return String(img.folder || '') !== target;
            });
            if (Array.isArray(json.folders)) {
                catalog.folders = json.folders;
            } else {
                catalog.folders = catalog.folders.filter(function (f) {
                    return String(f.name || '') !== target;
                });
            }
            activeFolder = '';
            renderFolderSelect();
            renderLibrary();
            setStatus(label('folder_deleted', 'Ordner "%s" gelöscht (%d Dateien entfernt).')
                .replace('%s', target).replace('%d', String(deletedFiles)));
        } catch (error) {
            setStatus(String(error && error.message ? error.message : error));
        } finally {
            busy = false;
            folderDeleteBtn.disabled = false;
        }
    }

    async function renameFolder() {
        if (!folderRenameInput || busy || String(activeFolder || '') === '') {
            return;
        }
        var target = String(activeFolder);
        var raw = String(folderRenameInput.value || '').trim();
        if (!raw || raw === target) {
            if (folderRenameWrap) {
                folderRenameWrap.hidden = true;
            }
            return;
        }
        busy = true;
        if (folderRenameGoBtn) {
            folderRenameGoBtn.disabled = true;
        }
        try {
            var endpoint = String(cfg.galleryFolderRenameUrl || 'admin/gallery/folder/rename');
            var data = new FormData();
            data.append('folder', target);
            data.append('new_name', raw);
            data.append('csrf', cfg.csrf || '');
            data.append('ajax', '1');
            var response = await fetch(endpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'fetch' }
            });
            var json = null;
            try {
                json = await response.json();
            } catch (e) {
                json = null;
            }
            if (!response.ok || !json || !json.ok || !json.folder) {
                throw new Error((json && json.error) || ('HTTP ' + response.status));
            }
            // Bilder des Ordners im Katalog auf den neuen Namen biegen,
            // damit die Bibliothek im Dialog sofort stimmt.
            catalog.images.forEach(function (img) {
                if (String(img.folder || '') === target) {
                    img.folder = String(json.folder);
                    img.url = String(img.url || '').replace('/gallery/' + target + '/', '/gallery/' + json.folder + '/');
                }
            });
            if (Array.isArray(json.folders)) {
                catalog.folders = json.folders;
            }
            activeFolder = String(json.folder);
            if (folderRenameWrap) {
                folderRenameWrap.hidden = true;
            }
            renderFolderSelect();
            renderLibrary();
            var updated = Number(json.updated_pages || 0);
            var tpl = updated > 0
                ? label('folder_renamed_pages', 'Ordner „{old}“ in „{new}“ umbenannt ({n} Seiten automatisch angepasst).')
                : label('folder_renamed', 'Ordner „{old}“ in „{new}“ umbenannt.');
            setStatus(tpl.replace('{old}', target).replace('{new}', activeFolder).replace('{n}', String(updated)));
        } catch (error) {
            setStatus(String(error && error.message ? error.message : error));
        } finally {
            busy = false;
            if (folderRenameGoBtn) {
                folderRenameGoBtn.disabled = false;
            }
        }
    }

    function addAllFromFolder() {
        if (busy) {
            return;
        }
        var imgs = imagesInFolder(activeFolder);
        var added = 0;
        var lastUrl = '';
        imgs.forEach(function (img) {
            if (addItem({
                url: img.url,
                name: img.name || '',
                bytes: Number(img.size || img.bytes || 0)
            })) {
                var ref = items[items.length - 1];
                added++;
                lastUrl = ref.url;
                var probe = new Image();
                probe.onload = function () {
                    ref.width = probe.naturalWidth;
                    ref.height = probe.naturalHeight;
                    renderList();
                };
                probe.src = ref.url;
            }
        });
        if (added > 0) {
            renderList();
            if (lastUrl) {
                revealRow(lastUrl);
            }
            setStatus(label('add_all_done', '{n} Bilder aus dem Ordner übernommen').replace('{n}', String(added)));
        }
    }

    function open(targetEditor) {
        editor = targetEditor || (window.tinymce ? window.tinymce.activeEditor : null);
        if (!editor) {
            return;
        }
        editingNode = editor.dom.getParent(editor.selection.getNode(), '.ww-gallery');
        items = [];
        if (editingNode) {
            collectFromNode(editingNode);
            readOptions(editingNode);
            if (insertButton) {
                insertButton.textContent = label('update', 'Übernehmen');
            }
        } else {
            readOptions(null);
            var remembered = null;
            try {
                remembered = window.localStorage.getItem('ww-gallery-options');
            } catch (error) {
                remembered = null;
            }
            if (remembered) {
                try {
                    var saved = JSON.parse(remembered);
                    if (saved && saved.mode) {
                        modeSelect.value = saved.mode === 'grid' ? 'grid' : 'slider';
                    }
                    if (saved && saved.cols) {
                        colsSelect.value = String(saved.cols);
                    }
                    if (saved && saved.interval !== undefined) {
                        intervalSelect.value = String(saved.interval);
                    }
                } catch (error) {
                    /* gespeicherte Wahl ignorieren */
                }
            }
            if (insertButton) {
                insertButton.textContent = label('insert', 'Einfügen');
            }
        }
        var detected = editingNode ? detectFolderFromItems() : null;
        if (detected !== null) {
            activeFolder = detected;
        }
        renderFolderSelect();
        renderLibrary();
        renderList();
        // renderList schreibt die Zusammenfassung schon; ein zusaetzliches
        // Leeren liess die Zeile bei bestehenden Galerien leer.
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', 'open');
        }
    }

    function close() {
        if (dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
        busy = false;
    }

    function commit() {
        if (!editor || items.length === 0) {
            return;
        }
        var html = buildHtml();
        try {
            window.localStorage.setItem('ww-gallery-options', JSON.stringify({
                mode: modeSelect.value,
                cols: colsSelect.value,
                interval: intervalSelect.value
            }));
        } catch (error) {
            /* ohne Speicherplatz eben ohne Merken */
        }

        editor.undoManager.transact(function () {
            if (editingNode) {
                var holder = editor.dom.create('div');
                holder.innerHTML = html;
                var fresh = holder.firstElementChild;
                if (fresh) {
                    editor.dom.replace(fresh, editingNode);
                }
            } else {
                editor.insertContent(html);
            }
        });
        // Die frische Galerie als ein Stueck markieren und – wenn sie am Ende
        // steht – einen Schreibplatz dahinter anlegen. Der Cursor wandert
        // gleich dorthin: Wer eine Galerie einfuegt, will meist darunter
        // weiterschreiben.
        var body = editor.getBody();
        markGalleries(body);
        var filler = ensureSpaceAfter(body);
        editor.nodeChanged();
        editor.focus();
        var after = filler;
        if (!after) {
            var node = editor.selection.getNode();
            var gallery = node && node.closest ? node.closest('.ww-gallery') : null;
            after = gallery ? gallery.nextElementSibling : null;
        }
        if (after) {
            editor.selection.setCursorLocation(after, 0);
        }
        close();
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            handleFiles(fileInput.files);
            fileInput.value = '';
        });
    }

    if (dropZone) {
        ['dragenter', 'dragover'].forEach(function (type) {
            dropZone.addEventListener(type, function (event) {
                event.preventDefault();
                dropZone.classList.add('is-over');
            });
        });
        ['dragleave', 'drop'].forEach(function (type) {
            dropZone.addEventListener(type, function (event) {
                event.preventDefault();
                dropZone.classList.remove('is-over');
            });
        });
        dropZone.addEventListener('drop', function (event) {
            if (event.dataTransfer && event.dataTransfer.files) {
                handleFiles(event.dataTransfer.files);
            }
        });
    }

    // Auswahl aus der Medienbibliothek. Der Lauscher sitzt am Dialog und
    // nicht am ersten Knopf: Frueher hing er an dem einen Element, das
    // data-gallery-library trug – dadurch liess sich nur das erste Bild
    // anklicken. So funktioniert jeder Eintrag, auch nachgeladene.
    dialog.addEventListener('click', function (event) {
        var button = event.target.closest('[data-gallery-library]');
        if (!button || !dialog.contains(button) || busy) {
            return;
        }
        var url = button.getAttribute('data-url') || '';
        var known = shrunkCache[url];
        if (known) {
            if (addItem({
                url: known.url,
                name: known.name,
                width: known.width,
                height: known.height,
                bytes: known.bytes,
                shrunk: true
            })) {
                renderList();
                revealRow(known.url);
            }
            button.blur();
            return;
        }
        var entry = {
            url: url,
            name: button.getAttribute('data-name') || '',
            bytes: Number(button.getAttribute('data-bytes')) || 0
        };
        if (addItem(entry)) {
            var added = items[items.length - 1];
            renderList();
            revealRow(added.url);
            // Masse nachtragen, sobald das Bild geladen ist – sonst fehlen
            // width/height im eingefuegten HTML und die Seite springt beim
            // Laden.
            var probe = new Image();
            probe.onload = function () {
                added.width = probe.naturalWidth;
                added.height = probe.naturalHeight;
                renderList();
                revealRow(added.url);
                if (added.width > MAX_WIDTH || added.height > MAX_HEIGHT) {
                    shrinkFromLibrary(added);
                }
            };
            probe.src = url;
        }
        // Der Knopf bleibt nicht "aktiv" – sonst sieht es aus, als waere die
        // Auswahl haengen geblieben.
        button.blur();
    });

    dialog.querySelectorAll('[data-gallery-close]').forEach(function (button) {
        button.addEventListener('click', close);
    });
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            close();
        }
    });
    if (modeSelect) {
        modeSelect.addEventListener('change', refreshMeta);
    }
    if (folderSelect) {
        folderSelect.addEventListener('change', function () {
            activeFolder = String(folderSelect.value || '');
            renderLibrary();
        });
    }
    if (folderToggle && folderNewWrap) {
        folderToggle.addEventListener('click', function () {
            folderNewWrap.hidden = !folderNewWrap.hidden;
            if (!folderNewWrap.hidden && folderInput) {
                folderInput.focus();
            }
        });
    }
    if (folderCreateBtn) {
        folderCreateBtn.addEventListener('click', createFolder);
    }
    if (folderDeleteBtn) {
        folderDeleteBtn.addEventListener('click', deleteFolder);
    }
    if (folderRenameBtn && folderRenameWrap && folderRenameInput) {
        folderRenameBtn.addEventListener('click', function () {
            folderRenameWrap.hidden = !folderRenameWrap.hidden;
            if (!folderRenameWrap.hidden) {
                folderRenameInput.value = String(activeFolder || '');
                folderRenameInput.focus();
                folderRenameInput.select();
            }
        });
    }
    if (folderRenameGoBtn) {
        folderRenameGoBtn.addEventListener('click', renameFolder);
    }
    if (folderRenameInput) {
        folderRenameInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                renameFolder();
            }
        });
    }
    if (folderInput) {
        folderInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                createFolder();
            }
        });
    }
    if (addAllBtn) {
        addAllBtn.addEventListener('click', addAllFromFolder);
    }
    if (insertButton) {
        insertButton.addEventListener('click', commit);
    }

    /* ------------------------------------------------------- Im Editor */

    // Eine Galerie ist im Editor ein Stueck. Ohne das setzt ein Klick den
    // Cursor zwischen die Bilder, und getippter Text landet als loses Stueck
    // mitten in der Galerie – dort, wo er niemand haben will.
    function markGalleries(root) {
        if (!root || !root.querySelectorAll) {
            return;
        }
        Array.prototype.forEach.call(root.querySelectorAll('.ww-gallery'), function (gallery) {
            if (gallery.getAttribute('contenteditable') !== 'false') {
                gallery.setAttribute('contenteditable', 'false');
            }
        });
    }

    // Steht die Galerie am Ende des Inhalts, braucht der Cursor ein Ziel
    // dahinter – sonst landet neuer Text davor. Diesen Platzhalter entfernt
    // cleanForSave() beim Speichern, solange er leer ist.
    function ensureSpaceAfter(root) {
        var last = root ? root.lastElementChild : null;
        if (!last || !last.classList || !last.classList.contains('ww-gallery')) {
            return null;
        }
        var filler = document.createElement('p');
        filler.setAttribute('data-ww-filler', '1');
        filler.appendChild(document.createElement('br'));
        root.appendChild(filler);
        return filler;
    }

    // Vor dem Speichern: Platzhalter und Editor-Markierungen herausnehmen.
    // Der gespeicherte Inhalt bleibt so reines HTML wie zuvor.
    function cleanForSave(root) {
        if (!root || !root.querySelectorAll) {
            return;
        }
        Array.prototype.forEach.call(root.querySelectorAll('[data-ww-filler]'), function (node) {
            var text = (node.textContent || '').replace(/\u00a0/g, ' ').trim();
            if (text === '' && !node.querySelector('img, video, audio, iframe')) {
                node.parentNode.removeChild(node);
                return;
            }
            node.removeAttribute('data-ww-filler');
        });
        Array.prototype.forEach.call(root.querySelectorAll('.ww-gallery'), function (gallery) {
            gallery.removeAttribute('contenteditable');
        });
    }

    function decorate(editor) {
        var body = editor.getBody();
        markGalleries(body);
        ensureSpaceAfter(body);
    }

    function attach(editor) {
        if (!editor || editor.__wwGalleryReady) {
            return;
        }
        editor.__wwGalleryReady = true;
        editor.on('init', function () { decorate(editor); });
        editor.on('SetContent', function () { decorate(editor); });
        editor.on('PreProcess', function (event) {
            if (event && event.node) {
                cleanForSave(event.node);
            }
        });
        // Doppelklick auf die Galerie oeffnet sie – wie bei einem Bild.
        editor.on('dblclick', function (event) {
            var target = event.target;
            var gallery = target && target.closest ? target.closest('.ww-gallery') : null;
            if (gallery) {
                open(editor);
            }
        });
    }

    window.WWGalleryEditor = { open: open, attach: attach };
})();
