/* Kurze Status-Blase nach dem Umschalten von Farbwelt oder Hell/Dunkel. */
(function () {
    'use strict';

    var STORAGE_KEY = 'ww_theme_bubble';
    var scriptEl = document.currentScript;
    var labelLight = (scriptEl && scriptEl.getAttribute('data-mode-light')) || 'Hell';
    var labelDark = (scriptEl && scriptEl.getAttribute('data-mode-dark')) || 'Dunkel';
    var paletteLabel = (scriptEl && scriptEl.getAttribute('data-palette-label')) || '';

    function rememberKind(kind) {
        try {
            window.sessionStorage.setItem(STORAGE_KEY, kind);
        } catch (e) {}
    }

    function consumeKind() {
        try {
            var kind = window.sessionStorage.getItem(STORAGE_KEY) || '';
            if (kind) window.sessionStorage.removeItem(STORAGE_KEY);
            return kind;
        } catch (e) {
            return '';
        }
    }

    function anchorFor(kind) {
        if (kind === 'palette') {
            return document.querySelector('a.palette-toggle, a[href*="/theme/palette"]');
        }
        return document.querySelector('a.theme-toggle:not(.palette-toggle):not(.feed-toggle), a[href*="/theme/mode"]');
    }

    function showBubble(kind) {
        var anchor = anchorFor(kind);
        var isDark = document.body.classList.contains('dark-mode');
        var icon = kind === 'palette' ? '🎨' : (isDark ? '🌙' : '☀️');
        var text = kind === 'palette'
            ? (paletteLabel || (anchor && anchor.getAttribute('title')) || '')
            : ((isDark ? labelDark : labelLight) + (paletteLabel ? ' · ' + paletteLabel : ''));
        if (!text) return;

        var bubble = document.createElement('div');
        bubble.className = 'ww-theme-bubble';
        bubble.setAttribute('role', 'status');
        bubble.setAttribute('aria-live', 'polite');

        var dot = document.createElement('span');
        dot.className = 'ww-theme-bubble-dot';
        dot.setAttribute('aria-hidden', 'true');

        var iconEl = document.createElement('span');
        iconEl.className = 'ww-theme-bubble-icon';
        iconEl.setAttribute('aria-hidden', 'true');
        iconEl.textContent = icon;

        var textEl = document.createElement('span');
        textEl.className = 'ww-theme-bubble-text';
        textEl.textContent = text;

        bubble.appendChild(dot);
        bubble.appendChild(iconEl);
        bubble.appendChild(textEl);
        document.body.appendChild(bubble);

        if (anchor && anchor.getBoundingClientRect) {
            var rect = anchor.getBoundingClientRect();
            if (rect.width > 0 && rect.height > 0) {
                var bw = bubble.offsetWidth || 160;
                var top = rect.bottom + 30;
                var left = rect.left + (rect.width / 2) - (bw / 2);
                var maxLeft = window.innerWidth - bw - 12;
                if (left > maxLeft) left = maxLeft;
                if (left < 12) left = 12;
                bubble.style.top = Math.round(top) + 'px';
                bubble.style.left = Math.round(left) + 'px';
                bubble.classList.add('is-anchored');
            }
        }

        window.requestAnimationFrame(function () {
            bubble.classList.add('is-visible');
        });

        window.setTimeout(function () {
            bubble.classList.remove('is-visible');
            bubble.classList.add('is-leaving');
            window.setTimeout(function () {
                if (bubble.parentNode) bubble.parentNode.removeChild(bubble);
            }, 380);
        }, 2100);
    }

    document.addEventListener('click', function (ev) {
        var link = ev.target && ev.target.closest ? ev.target.closest('a[href*="/theme/mode"], a[href*="/theme/palette"]') : null;
        if (!link) return;
        var href = link.getAttribute('href') || '';
        if (href.indexOf('/theme/palette') !== -1) {
            rememberKind('palette');
        } else if (href.indexOf('/theme/mode') !== -1) {
            rememberKind('mode');
        }
    });

    function init() {
        var kind = consumeKind();
        if (kind === 'mode' || kind === 'palette') {
            showBubble(kind);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
