// WikiWise-Adress-Cloaking: Geschuetzte Adressbloecke (div.ww-cloak mit
// data-ww-cipher) werden erst hier im Browser entschluesselt und eingesetzt.
// Im Quelltext steht nur der Cipher-Text - Name, Anschrift und E-Mail sind
// fuer einfache Harvester-Bots unsichtbar. Das ist keine Kryptografie im
// ernsten Sinn (der Schluessel steht im Skript), sondern Schutz gegen das
// bloesse Auslesen des HTML. Ohne JavaScript bleibt der Hinweis aus dem
// JSON-Block stehen; ist der Schalter in den Einstellungen aus, laedt
// dieses Skript gar nicht erst (siehe cloak_assets()).
(function () {
    'use strict';

    const KEY = 'WikiWise-Address-Cloak-2026';

    function decodeText(cipher) {
        const clean = String(cipher || '').trim();
        if (!clean) return '';
        const padded = clean + '='.repeat((4 - (clean.length % 4)) % 4);
        const bin = atob(padded);
        const bytes = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) {
            bytes[i] = bin.charCodeAt(i) ^ KEY.charCodeAt(i % KEY.length);
        }
        return new TextDecoder().decode(bytes);
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // E-Mails als mailto-Links; Adressen (http/https/www.) als Links in
    // einem neuen Fenster. Laeuft auf dem entschluesselten Text im Browser.
    function emailize(plain) {
        const esc = escapeHtml(plain).replace(/\n/g, '<br>');
        return esc
            .replace(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/g, function (addr) {
                return '<a href="mailto:' + escapeHtml(addr) + '">' + escapeHtml(addr) + '</a>';
            })
            .replace(/\bhttps?:\/\/[^\s<>"']+|\bwww\.[^\s<>"']+/gi, function (addr) {
                const href = /^www\./i.test(addr) ? 'https://' + addr : addr;
                return '<a href="' + escapeHtml(href) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(addr) + '</a>';
            });
    }

    // Im Editor gesetzte Link-Ziele stehen verschluesselt in data-ww-links
    // (je Zeile ein Ziel, leer = kein Ziel). Nur sichere Protokolle erlaubt.
    function applyCloakLinks(wrap, node) {
        const cipher = node.getAttribute('data-ww-links') || '';
        if (!cipher) return;
        let targets = [];
        try { targets = atob(cipher + '='.repeat((4 - (cipher.length % 4)) % 4)).split('\n'); } catch (e) { return; }
        try {
            targets = targets.map(function (t) {
                const padded = String(t) + '='.repeat((4 - (String(t).length % 4)) % 4);
                const bin = atob(padded);
                const bytes = new Uint8Array(bin.length);
                for (let i = 0; i < bin.length; i++) bytes[i] = bin.charCodeAt(i) ^ KEY.charCodeAt(i % KEY.length);
                return new TextDecoder().decode(bytes);
            });
        } catch (e) { return; }
        const anchors = wrap.querySelectorAll('a');
        targets.forEach(function (target, i) {
            const clean = String(target || '').trim();
            const a = anchors[i];
            if (!clean || !a) return;
            if (!/^(https?:|mailto:|tel:)/i.test(clean) && clean.charAt(0) !== '#' && clean.charAt(0) !== '/') return;
            a.setAttribute('href', clean);
            if (clean.indexOf('mailto:') !== 0 && clean.indexOf('tel:') !== 0) {
                a.setAttribute('target', '_blank');
                a.setAttribute('rel', 'noopener noreferrer');
            } else {
                a.removeAttribute('target');
                a.removeAttribute('rel');
            }
        });
    }

    function noJsText() {
        const block = document.getElementById('ww-cloak-i18n');
        if (!block) return '';
        try {
            const data = JSON.parse(block.textContent || '{}');
            return typeof data.noJs === 'string' ? data.noJs : '';
        } catch (e) {
            return '';
        }
    }

    function reveal(node) {
        let plain = '';
        try { plain = decodeText(node.getAttribute('data-ww-cipher') || ''); }
        catch (e) { plain = ''; }
        if (!plain) return;
        const wrap = document.createElement('address');
        wrap.className = 'ww-cloak-revealed';
        wrap.innerHTML = emailize(plain);
        applyCloakLinks(wrap, node);
        node.replaceWith(wrap);
    }

    function run() {
        const nodes = document.querySelectorAll('div.ww-cloak[data-ww-cipher]');
        if (!nodes.length) return;
        const hint = noJsText();
        nodes.forEach(function (node) {
            reveal(node);
        });
        // Verbleibende Karten (Cipher leer/ungueltig) durch den Hinweis ersetzen.
        document.querySelectorAll('div.ww-cloak[data-ww-cipher]').forEach(function (node) {
            if (!hint) return;
            const p = document.createElement('p');
            p.className = 'ww-cloak-hint';
            p.textContent = hint;
            node.replaceWith(p);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
