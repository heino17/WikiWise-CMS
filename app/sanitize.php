<?php
declare(strict_types=1);

/**
 * Serverseitige HTML-Allowlist fuer Seiteninhalte.
 *
 * TinyMCE ist eine Editor-Sanitization, keine Sicherheitsgrenze: Inhalte werden
 * hier gespeichert und auf der oeffentlichen Seite unveraendert ausgegeben.
 * Diese Allowlist entfernt aktive Inhalte, Event-Handler und gefaehrliche URLs,
 * bevor Seiten gespeichert oder gelesen werden. Sie ist bewusst konservativ und
 * kann fuer eigene Iframe-Anbieter ueber den Filter `page_html_iframe_hosts`
 * erweitert werden.
 */
// Kleine Ersatzfunktionen fuer PHP 7.4 (dort fehlen str_starts_with & Co.).
function sanitize_page_starts_with(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }
    return strncmp($haystack, $needle, strlen($needle)) === 0;
}

function sanitize_page_ends_with(string $haystack, string $needle): bool
{
    $length = strlen($needle);
    if ($length === 0) {
        return true;
    }
    return strlen($haystack) >= $length && substr($haystack, -$length) === $needle;
}

function sanitize_page_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    if (!class_exists('DOMDocument')) {
        error_log('WikiWise: DOMDocument fehlt; Seiteninhalt wurde aus Sicherheitsgruenden verworfen.');
        return '';
    }

    $previous = libxml_use_internal_errors(true);
    try {
        $doc = new DOMDocument('1.0', 'UTF-8');
        // Die XML-Deklaration dient nur der UTF-8-Erkennung von libxml. Ohne
        // Wrapper bleiben auch fehlerhafte, aber harmlose Fragmente erhalten.
        $loaded = $doc->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        if (!$loaded) {
            return '';
        }

        // Die XML-Deklaration dient nur der UTF-8-Erkennung von libxml.
        foreach (iterator_to_array($doc->childNodes) as $child) {
            if ($child->nodeType === XML_PI_NODE) {
                $doc->removeChild($child);
            }
        }

        sanitize_page_children($doc);

        $out = '';
        foreach (iterator_to_array($doc->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }
        return trim($out);
    } catch (Throwable $e) {
        error_log('WikiWise: HTML-Sanitization fehlgeschlagen: ' . $e->getMessage());
        return '';
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function sanitize_page_children(DOMNode $parent): void
{
    foreach (iterator_to_array($parent->childNodes) as $child) {
        if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction || $child instanceof DOMDocumentType) {
            $parent->removeChild($child);
            continue;
        }
        if ($child instanceof DOMElement) {
            sanitize_page_element($child);
            continue;
        }
        // Text- und CDATA-Knoten bleiben unveraendert.
    }
}

function sanitize_page_element(DOMElement $element): void
{
    $tag = strtolower($element->tagName);
    if (!in_array($tag, sanitize_page_allowed_tags(), true)) {
        if (in_array($tag, sanitize_page_drop_tags(), true)) {
            if ($element->parentNode) {
                $element->parentNode->removeChild($element);
            }
            return;
        }

        // Unbekannte, aber harmlose Elemente auspacken und den Inhalt behalten.
        sanitize_page_children($element);
        $parent = $element->parentNode;
        if ($parent) {
            while ($element->firstChild) {
                $parent->insertBefore($element->firstChild, $element);
            }
            $parent->removeChild($element);
        }
        return;
    }

    $allowedAttrs = sanitize_page_allowed_attrs($tag);
    $urlAttrs = sanitize_page_url_attrs($tag);
    $remove = [];

    foreach (iterator_to_array($element->attributes) as $attribute) {
        $name = strtolower($attribute->nodeName);
        $value = $attribute->value;

        if (
            sanitize_page_starts_with($name, 'on') ||
            sanitize_page_starts_with($name, 'data-mce-') ||
            (!isset($allowedAttrs[$name]) && !sanitize_page_starts_with($name, 'data-') && !sanitize_page_starts_with($name, 'aria-'))
        ) {
            $remove[] = $name;
            continue;
        }

        if ($name === 'style') {
            $style = sanitize_page_style($value);
            if ($style === '') {
                $remove[] = $name;
            } else {
                $element->setAttribute($name, $style);
            }
            continue;
        }

        if (in_array($name, $urlAttrs, true)) {
            $url = sanitize_page_url($value, $name);
            if ($url === null) {
                $remove[] = $name;
            } else {
                $element->setAttribute($name, $url);
            }
            continue;
        }

        if ($name === 'target') {
            if (!preg_match('/^_(blank|self|parent|top)$/i', $value)) {
                $remove[] = $name;
            }
            continue;
        }

        if ($name === 'rel' && !preg_match('/^[a-z0-9 _-]*$/i', $value)) {
            $remove[] = $name;
        }
    }

    foreach ($remove as $name) {
        $element->removeAttribute($name);
    }

    if ($tag === 'iframe') {
        $src = sanitize_page_iframe_url($element->getAttribute('src'));
        if ($src === null) {
            if ($element->parentNode) {
                $element->parentNode->removeChild($element);
            }
            return;
        }
        $element->setAttribute('src', $src);
        // Auch bei vertrauenswuerdigen Hosts bleibt der Frame isoliert.
        $element->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation');
        $element->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        if (!$element->hasAttribute('loading')) {
            $element->setAttribute('loading', 'lazy');
        }
    }

    if ($tag === 'a' && strtolower($element->getAttribute('target')) === '_blank') {
        $rel = preg_split('/\s+/', strtolower(trim($element->getAttribute('rel')))) ?: [];
        $rel = array_values(array_unique(array_merge($rel, ['noopener', 'noreferrer'])));
        $element->setAttribute('rel', implode(' ', array_filter($rel)));
    }

    // Adress-Cloaking (v1.104.35): Die sichtbare Karten-Beschriftung eines
    // geschuetzten Blocks ist nur Editor-Ansicht und darf weder gespeichert
    // noch ausgeliefert werden - sonst steht Name/E-Mail trotz Cipher im
    // Klartext im Quelltext. Entschluesselt wird ausschliesslich zur
    // Laufzeit (assets/js/address-cloak.js). Ist der Schalter aus, bleibt
    // der Block als Text stehen (die Karten-Beschriftung dient dann als
    // sichtbarer Inhalt).
    if ($tag === 'div' && $element->hasAttribute('data-ww-cipher')) {
        $classes = preg_split('/\s+/', trim($element->getAttribute('class'))) ?: [];
        if (in_array('ww-cloak', $classes, true)) {
            $cloakSettings = function_exists('read_settings') ? read_settings() : [];
            $cloakOn = !isset($cloakSettings['address_cloak_enabled'])
                || !empty($cloakSettings['address_cloak_enabled']);
            if ($cloakOn) {
                while ($element->firstChild) {
                    $element->removeChild($element->firstChild);
                }
                return;
            }
        }
    }

    sanitize_page_children($element);
}

function sanitize_page_tags(): array
{
    static $tags = [
        'a', 'abbr', 'address', 'article', 'aside', 'audio', 'b', 'bdi', 'bdo',
        'blockquote', 'br', 'caption', 'cite', 'code', 'col', 'colgroup', 'dd',
        'del', 'details', 'dfn', 'div', 'dl', 'dt', 'em', 'figcaption', 'figure',
        'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'i', 'iframe',
        'img', 'ins', 'kbd', 'li', 'main', 'mark', 'nav', 'ol', 'p', 'picture',
        'pre', 'q', 's', 'samp', 'section', 'small', 'source', 'span', 'strong',
        'sub', 'summary', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead',
        'time', 'tr', 'track', 'u', 'ul', 'var', 'video', 'wbr',
    ];
    return $tags;
}

function sanitize_page_allowed_tags(): array
{
    return sanitize_page_tags();
}

function sanitize_page_drop_tags(): array
{
    static $tags = [
        'applet', 'base', 'button', 'canvas', 'embed', 'form', 'frame', 'frameset',
        'input', 'link', 'math', 'meta', 'noscript', 'object', 'option', 'script',
        'select', 'style', 'svg', 'template', 'textarea',
    ];
    return $tags;
}

function sanitize_page_allowed_attrs(string $tag): array
{
    static $common = [
        'class' => true, 'dir' => true, 'id' => true, 'lang' => true,
        'role' => true, 'style' => true, 'title' => true,
    ];
    static $byTag = [
        'a' => ['href' => true, 'name' => true, 'rel' => true, 'target' => true],
        'audio' => ['autoplay' => true, 'controls' => true, 'loop' => true, 'muted' => true, 'preload' => true, 'src' => true],
        'blockquote' => ['cite' => true],
        'col' => ['span' => true, 'width' => true],
        'colgroup' => ['span' => true, 'width' => true],
        'del' => ['cite' => true, 'datetime' => true],
        'details' => ['open' => true],
        'iframe' => [
            'allow' => true, 'allowfullscreen' => true, 'frameborder' => true,
            'height' => true, 'loading' => true, 'referrerpolicy' => true,
            'sandbox' => true, 'src' => true, 'width' => true,
        ],
        'img' => ['alt' => true, 'decoding' => true, 'height' => true, 'loading' => true, 'src' => true, 'width' => true],
        'ins' => ['cite' => true, 'datetime' => true],
        'li' => ['value' => true],
        'ol' => ['reversed' => true, 'start' => true, 'type' => true],
        'q' => ['cite' => true],
        'source' => ['media' => true, 'src' => true, 'type' => true],
        'table' => ['border' => true, 'cellpadding' => true, 'cellspacing' => true, 'summary' => true, 'width' => true],
        'td' => ['abbr' => true, 'colspan' => true, 'headers' => true, 'rowspan' => true, 'scope' => true, 'valign' => true, 'width' => true],
        'th' => ['abbr' => true, 'colspan' => true, 'headers' => true, 'rowspan' => true, 'scope' => true, 'valign' => true, 'width' => true],
        'time' => ['datetime' => true],
        'track' => ['default' => true, 'kind' => true, 'label' => true, 'src' => true, 'srclang' => true],
        'ul' => ['type' => true],
        'video' => [
            'autoplay' => true, 'controls' => true, 'height' => true, 'loop' => true,
            'muted' => true, 'playsinline' => true, 'poster' => true, 'preload' => true,
            'src' => true, 'width' => true,
        ],
    ];
    return array_merge($common, $byTag[$tag] ?? []);
}

function sanitize_page_url_attrs(string $tag): array
{
    static $map = [
        'a' => ['href'],
        'audio' => ['src'],
        'blockquote' => ['cite'],
        'del' => ['cite'],
        'iframe' => ['src'],
        'img' => ['src'],
        'ins' => ['cite'],
        'q' => ['cite'],
        'source' => ['src'],
        'track' => ['src'],
        'video' => ['poster', 'src'],
    ];
    return $map[$tag] ?? [];
}

function sanitize_page_url(string $url, string $attribute = ''): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('/[\x00-\x20\x7F]/', $url) || strpos($url, '\\') !== false) {
        return null;
    }

    $compact = preg_replace('/\s+/', '', $url) ?? '';
    if ($compact === '') {
        return null;
    }

    if (sanitize_page_starts_with($compact, '#')) {
        return $url;
    }

    if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $compact, $match)) {
        $scheme = strtolower($match[1]);
        $allowed = ['http', 'https'];
        if ($attribute === 'href') {
            $allowed[] = 'mailto';
            $allowed[] = 'tel';
        }
        if (!in_array($scheme, $allowed, true)) {
            return null;
        }
    }

    return $url;
}

function sanitize_page_iframe_url(string $url): ?string
{
    $url = sanitize_page_url($url, 'src');
    if ($url === null || $url === '' || sanitize_page_starts_with($url, '#')) {
        return null;
    }
    // Protokollrelative URLs auf HTTPS festlegen, damit die Hostpruefung greift.
    if (sanitize_page_starts_with($url, '//')) {
        $url = 'https:' . $url;
    }

    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return null;
    }

    $host = strtolower($parts['host']);
    foreach (sanitize_page_iframe_hosts() as $allowedHost) {
        $allowedHost = strtolower(trim($allowedHost));
        if ($allowedHost === '') {
            continue;
        }
        if ($host === $allowedHost || sanitize_page_ends_with($host, '.' . $allowedHost)) {
            return $url;
        }
    }
    return null;
}

function sanitize_page_iframe_hosts(): array
{
    static $hosts = null;
    if ($hosts !== null) {
        return $hosts;
    }

    $hosts = [
        'youtube.com',
        'youtube-nocookie.com',
        'youtu.be',
        'vimeo.com',
        'dailymotion.com',
        'dai.ly',
        'twitch.tv',
        'facebook.com',
        'instagram.com',
        'tiktok.com',
    ];
    if (function_exists('apply_filters')) {
        $filtered = apply_filters('page_html_iframe_hosts', $hosts);
        if (is_array($filtered)) {
            $hosts = array_values(array_filter(array_map('strval', $filtered), fn(string $host): bool => trim($host) !== ''));
        }
    }
    return $hosts;
}

function sanitize_page_style(string $style): string
{
    $style = trim($style);
    if ($style === '') {
        return '';
    }
    $style = preg_replace('#/\*.*?\*/#s', '', $style) ?? $style;

    $allowedProperties = [
        'background-color', 'border', 'border-bottom', 'border-collapse',
        'border-color', 'border-left', 'border-radius', 'border-right',
        'border-style', 'border-top', 'border-width', 'box-sizing', 'caption-side',
        'clear', 'color', 'direction', 'display', 'float', 'font-family', 'font-size',
        'font-style', 'font-weight', 'height', 'letter-spacing', 'line-height',
        'list-style-type', 'margin', 'margin-bottom', 'margin-left', 'margin-right',
        'margin-top', 'max-width', 'min-width', 'overflow-wrap', 'padding',
        'padding-bottom', 'padding-left', 'padding-right', 'padding-top',
        'text-align', 'text-decoration', 'text-indent', 'text-transform',
        'vertical-align', 'white-space', 'width', 'word-break',
    ];

    $declarations = [];
    foreach (explode(';', $style) as $declaration) {
        $declaration = trim($declaration);
        if ($declaration === '' || strpos($declaration, ':') === false) {
            continue;
        }
        [$property, $value] = array_map('trim', explode(':', $declaration, 2));
        $property = strtolower($property);
        if (!in_array($property, $allowedProperties, true) || $value === '') {
            continue;
        }
        // Backslashes werden abgelehnt, weil CSS-Escapes die Pruefung unten
        // umgehen koennten (z. B. \75 rl(...) statt url(...)).
        if (strlen($value) > 200 || preg_match('/[<>]/', $value) || strpos($value, '\\') !== false) {
            continue;
        }
        $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('/expression|javascript|vbscript|data:|@import|behavior|-moz-binding|url\s*\(/i', $decoded)) {
            continue;
        }
        // display nur mit harmlosen Layout-Werten erlauben (TinyMCE braucht
        // z. B. "block" fuer zentrierte Bilder via margin:auto).
        if ($property === 'display') {
            $display = strtolower(trim($value));
            $safeDisplay = [
                'block', 'inline', 'inline-block', 'none', 'list-item',
                'table', 'inline-table', 'table-row', 'table-cell',
                'table-caption', 'table-row-group', 'table-header-group',
                'table-footer-group', 'flex', 'inline-flex',
            ];
            if (!in_array($display, $safeDisplay, true)) {
                continue;
            }
            $value = $display;
        }
        $declarations[] = $property . ': ' . $value;
    }
    return implode('; ', $declarations);
}
