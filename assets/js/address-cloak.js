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

    function emailize(plain) {
        const esc = escapeHtml(plain).replace(/\n/g, '<br>');
        return esc.replace(/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/g, function (addr) {
            return '<a href="mailto:' + escapeHtml(addr) + '">' + escapeHtml(addr) + '</a>';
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
