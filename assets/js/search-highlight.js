(function () {
    'use strict';

    // Suchtreffer am Ziel markieren: Kommt man von /suche?q=... hierher
    // (oder laeuft der Link direkt mit ?q=...), werden die Suchbegriffe
    // im Artikeltext der Seite farbig markiert und die erste Stelle
    // angesprungen. Ohne ?q= oder markierbaren Text passiert nichts.
    var params;
    try {
        params = new URLSearchParams(window.location.search);
    } catch (e) {
        return;
    }
    var query = String(params.get('q') || '').trim();
    if (query === '') {
        return;
    }
    var terms = query.split(/\s+/).map(function (part) {
        return part.replace(/^[.,;:!?"'()\[\]{}]+|[.,;:!?"'()\[\]{}]+$/g, '');
    }).filter(function (part) {
        return part.length >= 2;
    }).slice(0, 6);
    if (terms.length === 0) {
        return;
    }

    // Nur den Artikelinhalt anfassen - Kopf, Menues und Fusszeile bleiben
    // unberuehrt, auch wenn das Wort dort ebenfalls vorkommt.
    var root = document.querySelector('.page-content');
    if (!root) {
        return;
    }

    var pattern = new RegExp(terms.map(function (term) {
        return term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }).join('|'), 'giu');
    var firstMark = null;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
        acceptNode: function (node) {
            if (!node.nodeValue || node.nodeValue.trim() === '') {
                return NodeFilter.FILTER_REJECT;
            }
            var parent = node.parentElement;
            if (!parent || parent.closest('script, style, textarea, [contenteditable]')) {
                return NodeFilter.FILTER_REJECT;
            }
            pattern.lastIndex = 0;
            return pattern.test(node.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
        }
    });
    var nodes = [];
    while (walker.nextNode()) {
        nodes.push(walker.currentNode);
    }
    nodes.forEach(function (node) {
        var text = node.nodeValue;
        pattern.lastIndex = 0;
        if (!pattern.test(text)) {
            return;
        }
        var fragment = document.createDocumentFragment();
        var last = 0;
        var match;
        pattern.lastIndex = 0;
        while ((match = pattern.exec(text)) !== null) {
            if (match.index > last) {
                fragment.appendChild(document.createTextNode(text.slice(last, match.index)));
            }
            var mark = document.createElement('mark');
            mark.className = 'search-hit';
            mark.textContent = match[0];
            fragment.appendChild(mark);
            if (!firstMark) {
                firstMark = mark;
            }
            last = match.index + match[0].length;
            if (match[0] === '') {
                pattern.lastIndex++;
            }
        }
        if (last < text.length) {
            fragment.appendChild(document.createTextNode(text.slice(last)));
        }
        if (node.parentNode) {
            node.parentNode.replaceChild(fragment, node);
        }
    });
    if (firstMark) {
        // Erst nach dem Einfaerben anspringen, damit die Stelle auch ohne
        // CSS-Scroll-Verhalten sichtbar wird. Die URL bleibt unveraendert
        // (kein history-Magie-Trick), damit ?q= beim Neuladen weiter wirkt.
        firstMark.scrollIntoView({ block: 'center' });
    }
})();
