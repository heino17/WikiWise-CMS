<?php
declare(strict_types=1);

/**
 * Kleiner, eigenstaendiger Markdown-Konverter fuer den Seitenimport.
 *
 * Bewusst kein rohes HTML: `<`, `>` und `&` im Markdown werden escaped.
 * Links und Bilder sind auf http(s), mailto, tel und relative Ziele
 * beschraenkt. Das erzeugte HTML wird beim Speichern zusaetzlich durch
 * sanitize_page_html() geschickt.
 */
function ww_markdown_to_html(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
    if (strncmp($markdown, "\xEF\xBB\xBF", 3) === 0) {
        $markdown = substr($markdown, 3);
    }
    $markdown = ww_markdown_strip_front_matter($markdown);

    $lines = explode("\n", $markdown);
    $references = [];
    $lines = ww_markdown_collect_references($lines, $references);
    $anchors = [];
    $blocks = ww_markdown_parse_blocks($lines, $references, $anchors);

    return trim(implode("\n", $blocks));
}

/**
 * Dateiname ohne Endung als lesbarer Seitentitel.
 */
function ww_markdown_filename_title(string $filename): string
{
    $base = basename($filename);
    $stem = preg_replace('/\.(md|markdown)$/i', '', $base) ?? $base;
    $stem = str_replace(['_', '-'], ' ', $stem);
    $stem = preg_replace('/\s+/u', ' ', $stem) ?? $stem;
    $stem = trim($stem);
    return $stem !== '' ? $stem : 'Markdown';
}

/**
 * Kollisionsfreier Slug: vorhandene Seiten und die reservierte Fluss-Ansicht
 * werden nicht ueberschrieben.
 */
function ww_markdown_unique_slug(string $slug, array $pages): string
{
    return unique_page_slug($slug !== '' ? $slug : 'markdown', $pages);
}

/**
 * Entfernt BOM, vereinheitlicht Zeilenenden und liefert NULL, wenn die Datei
 * kein lesbarer Text ist.
 */
function ww_markdown_normalize_text(string $raw): ?string
{
    if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
        $raw = substr($raw, 3);
    } elseif (strncmp($raw, "\xFF\xFE", 2) === 0 || strncmp($raw, "\xFE\xFF", 2) === 0) {
        $source = strncmp($raw, "\xFF\xFE", 2) === 0 ? 'UTF-16LE' : 'UTF-16BE';
        $converted = false;
        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($raw, 'UTF-8', $source);
        } elseif (function_exists('iconv')) {
            $converted = @iconv($source, 'UTF-8//TRANSLIT', $raw);
        }
        if (!is_string($converted) || $converted === '') {
            return null;
        }
        $raw = $converted;
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }
    }
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    if (!preg_match('//u', $raw)) {
        $converted = false;
        if (function_exists('mb_convert_encoding')) {
            $converted = @mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        } elseif (function_exists('iconv')) {
            $converted = @iconv('Windows-1252', 'UTF-8//TRANSLIT', $raw);
        }
        if (!is_string($converted) || $converted === '' || !preg_match('//u', $converted)) {
            return null;
        }
        $raw = $converted;
    }
    $raw = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $raw) ?? $raw;
    return $raw;
}

function ww_markdown_strip_front_matter(string $markdown): string
{
    if (preg_match('/\A---\n(.*?)\n---[ \t]*(?:\n|$)/s', $markdown, $match)) {
        $block = (string)$match[1];
        // Nur echte Metadaten entfernen, damit zwei horizontale Linien mit
        // Text dazwischen nicht versehentlich verschwinden.
        if ($block === '' || preg_match('/^[A-Za-z0-9_.-]+[ \t]*:/m', $block)) {
            return (string)substr($markdown, strlen($match[0]));
        }
    }
    return $markdown;
}

/**
 * Sammelt Referenz-Links (`[id]: url "Titel"`) ein und entfernt ihre
 * Definitionszeilen aus dem Text. Code-Fences bleiben unangetastet.
 */
function ww_markdown_collect_references(array $lines, array &$references): array
{
    $result = [];
    $inFence = false;
    $fenceChar = '';
    foreach ($lines as $line) {
        if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $fence)) {
            if (!$inFence) {
                $inFence = true;
                $fenceChar = $fence[1][0];
            } elseif ($fence[1][0] === $fenceChar) {
                $inFence = false;
            }
            $result[] = $line;
            continue;
        }
        if (!$inFence && preg_match('/^ {0,3}\[([^\]]+)\]:[ \t]*(\S+)(?:[ \t]+(?:"([^"]*)"|\'([^\']*)\'|\(([^)]*)\)))?[ \t]*$/', $line, $match)) {
            $id = ww_markdown_reference_key($match[1]);
            $references[$id] = [
                'url' => trim($match[2], '<>'),
                'title' => (string)($match[3] ?? ($match[4] ?? ($match[5] ?? ''))),
            ];
            continue;
        }
        $result[] = $line;
    }
    return $result;
}

function ww_markdown_reference_key(string $id): string
{
    $id = trim($id);
    $id = preg_replace('/\s+/u', ' ', $id) ?? $id;
    return function_exists('mb_strtolower') ? mb_strtolower($id, 'UTF-8') : strtolower($id);
}

/**
 * Anker einer Ueberschrift nach den Regeln von GitHub: Kleinbuchstaben,
 * Satzzeichen entfernt, Leerzeichen zu Bindestrichen. Umlaute bleiben
 * erhalten, damit der Anker zur Ueberschrift passt.
 */
function ww_markdown_heading_slug(string $html): string
{
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    // Buchstaben, Zahlen, Kombinationszeichen, Unterstrich, Bindestrich und
    // Leerzeichen bleiben stehen; Satzzeichen fallen ersatzlos weg.
    $text = preg_replace('/[^\p{L}\p{N}\p{M}_ \-]+/u', '', $text) ?? '';
    return str_replace(' ', '-', $text);
}

/**
 * Eindeutiger Anker fuer eine Ueberschrift. Gleichnamige Ueberschriften
 * bekommen -1, -2, ... angehaengt, wie bei GitHub.
 *
 * @param array<string,bool> $used Bereits vergebene Anker (wird erweitert).
 */
function ww_markdown_heading_anchor(string $html, array &$used): string
{
    $slug = ww_markdown_heading_slug($html);
    if ($slug === '') {
        $slug = 'abschnitt';
    }
    $anchor = $slug;
    $suffix = 1;
    while (isset($used[$anchor])) {
        $anchor = $slug . '-' . $suffix;
        $suffix++;
    }
    $used[$anchor] = true;
    return $anchor;
}

function ww_markdown_parse_blocks(array $lines, array $references, array &$anchors): array
{
    $blocks = [];
    $count = count($lines);
    $i = 0;

    while ($i < $count) {
        $line = $lines[$i];
        if (trim($line) === '') {
            $i++;
            continue;
        }

        // Fenced Code
        if (preg_match('/^ {0,3}(`{3,}|~{3,})[ \t]*([^`~]*)$/', $line, $match)) {
            $fence = $match[1];
            $fenceChar = $fence[0];
            $fenceLength = strlen($fence);
            $info = trim($match[2]);
            $code = [];
            $i++;
            $closing = '/^ {0,3}' . preg_quote($fenceChar, '/') . '{' . $fenceLength . ',}[ \t]*$/';
            while ($i < $count) {
                if (preg_match($closing, $lines[$i])) {
                    $i++;
                    break;
                }
                $code[] = $lines[$i];
                $i++;
            }
            $language = '';
            if ($info !== '') {
                $parts = preg_split('/\s+/', $info) ?: [];
                $language = preg_replace('/[^A-Za-z0-9_+-]/', '', (string)($parts[0] ?? ''));
            }
            $class = $language !== '' ? ' class="language-' . $language . '"' : '';
            $blocks[] = '<pre><code' . $class . '>'
                . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</code></pre>';
            continue;
        }

        // ATX-Ueberschrift
        if (preg_match('/^ {0,3}(#{1,6})[ \t]+(.*?)[ \t]*#*[ \t]*$/', $line, $match)) {
            $level = strlen($match[1]);
            $html = ww_markdown_inline(trim($match[2]), $references);
            $anchor = ww_markdown_heading_anchor($html, $anchors);
            $blocks[] = '<h' . $level . ' id="' . htmlspecialchars($anchor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . $html . '</h' . $level . '>';
            $i++;
            continue;
        }

        // Setext-Ueberschrift
        if ($i + 1 < $count && trim($line) !== '' && preg_match('/^ {0,3}(=+|-+)[ \t]*$/', $lines[$i + 1], $match)) {
            $level = $match[1][0] === '=' ? 1 : 2;
            $html = ww_markdown_inline(trim($line), $references);
            $anchor = ww_markdown_heading_anchor($html, $anchors);
            $blocks[] = '<h' . $level . ' id="' . htmlspecialchars($anchor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . $html . '</h' . $level . '>';
            $i += 2;
            continue;
        }

        // Horizontale Linie
        if (preg_match('/^ {0,3}(?:(?:\*[ \t]*){3,}|(?:-[ \t]*){3,}|(?:_[ \t]*){3,})$/', $line)) {
            $blocks[] = '<hr>';
            $i++;
            continue;
        }

        // Zitat
        if (preg_match('/^ {0,3}>/', $line)) {
            $quote = [];
            while ($i < $count && preg_match('/^ {0,3}>[ \t]?(.*)$/', $lines[$i], $match)) {
                $quote[] = $match[1];
                $i++;
            }
            $blocks[] = '<blockquote>' . implode("\n", ww_markdown_parse_blocks($quote, $references, $anchors)) . '</blockquote>';
            continue;
        }

        // Listen
        if (preg_match('/^ {0,3}([-+*]|\d+[.)])[ \t]+/', $line)) {
            $blocks[] = ww_markdown_parse_list($lines, $i, $references, $anchors);
            continue;
        }

        // Tabellen
        if ($i + 1 < $count && strpos($line, '|') !== false && ww_markdown_is_table_separator($lines[$i + 1])) {
            $blocks[] = ww_markdown_parse_table($lines, $i, $references);
            continue;
        }

        // Eingerueckter Code
        if (preg_match('/^ {4}/', $line)) {
            $code = [];
            while ($i < $count) {
                if (preg_match('/^ {4}(.*)$/', $lines[$i], $match)) {
                    $code[] = $match[1];
                    $i++;
                    continue;
                }
                if (trim($lines[$i]) === '') {
                    $code[] = '';
                    $i++;
                    continue;
                }
                break;
            }
            while ($code !== [] && end($code) === '') {
                array_pop($code);
            }
            $blocks[] = '<pre><code>'
                . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</code></pre>';
            continue;
        }

        // Absatz
        $paragraph = [];
        while ($i < $count) {
            $current = $lines[$i];
            if (trim($current) === '') {
                break;
            }
            if ($paragraph !== [] && ww_markdown_starts_block($current, $lines, $i)) {
                break;
            }
            $paragraph[] = $current;
            $i++;
        }
        if ($paragraph !== []) {
            $blocks[] = '<p>' . ww_markdown_inline(implode("\n", $paragraph), $references) . '</p>';
        }
    }

    return $blocks;
}

function ww_markdown_starts_block(string $line, array $lines, int $index): bool
{
    if (trim($line) === '') {
        return true;
    }
    if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line)
        || preg_match('/^ {0,3}#{1,6}[ \t]+/', $line)
        || preg_match('/^ {0,3}(?:(?:\*[ \t]*){3,}|(?:-[ \t]*){3,}|(?:_[ \t]*){3,})$/', $line)
        || preg_match('/^ {0,3}>/', $line)
        || preg_match('/^ {0,3}([-+*]|\d+[.)])[ \t]+/', $line)
        || preg_match('/^ {4}/', $line)) {
        return true;
    }
    if (isset($lines[$index + 1]) && preg_match('/^ {0,3}(=+|-+)[ \t]*$/', $lines[$index + 1])) {
        return true;
    }
    return false;
}

function ww_markdown_parse_list(array $lines, int &$i, array $references, array &$anchors): string
{
    $count = count($lines);
    if (!preg_match('/^(\s{0,3})([-+*]|\d+[.)])[ \t]+(.*)$/', $lines[$i], $match)) {
        return '';
    }
    $baseIndent = strlen($match[1]);
    $ordered = ctype_digit($match[2][0]);
    $start = $ordered ? (int)$match[2] : 1;
    $items = [];

    while ($i < $count) {
        while ($i < $count && trim($lines[$i]) === '') {
            $i++;
        }
        if ($i >= $count) {
            break;
        }
        if (!preg_match('/^(\s{0,3})([-+*]|\d+[.)])[ \t]+(.*)$/', $lines[$i], $match)) {
            break;
        }
        if (strlen($match[1]) !== $baseIndent || (bool)ctype_digit($match[2][0]) !== $ordered) {
            break;
        }

        $itemLines = [$match[3]];
        $i++;
        $endList = false;

        while ($i < $count) {
            $line = $lines[$i];
            if (trim($line) === '') {
                $next = $i;
                while ($next < $count && trim($lines[$next]) === '') {
                    $next++;
                }
                if ($next >= $count) {
                    $i = $next;
                    $endList = true;
                    break;
                }
                $nextIndent = strspn($lines[$next], ' ');
                $isMarker = preg_match('/^(\s*)([-+*]|\d+[.)])[ \t]+/', $lines[$next], $nextMatch);
                if ($isMarker && strlen($nextMatch[1]) <= $baseIndent) {
                    $i = $next;
                    break;
                }
                if (!$isMarker && $nextIndent <= $baseIndent) {
                    $endList = true;
                    break;
                }
                $itemLines[] = '';
                $i = $next;
                continue;
            }

            if (preg_match('/^(\s*)([-+*]|\d+[.)])[ \t]+/', $line, $markerMatch)) {
                if (strlen($markerMatch[1]) <= $baseIndent) {
                    break;
                }
            }

            $indent = strspn($line, ' ');
            if ($indent <= $baseIndent) {
                $endList = true;
                break;
            }
            $itemLines[] = $line;
            $i++;
        }

        // Fortsetzungszeilen um ihre gemeinsame Einrueckung kuerzen.
        $minIndent = null;
        for ($k = 1; $k < count($itemLines); $k++) {
            if (trim($itemLines[$k]) === '') {
                continue;
            }
            $indent = strspn($itemLines[$k], ' ');
            $minIndent = $minIndent === null ? $indent : min($minIndent, $indent);
        }
        if ($minIndent !== null && $minIndent > 0) {
            for ($k = 1; $k < count($itemLines); $k++) {
                if ($itemLines[$k] === '') {
                    continue;
                }
                $strip = min($minIndent, strspn($itemLines[$k], ' '));
                $itemLines[$k] = substr($itemLines[$k], $strip);
            }
        }

        $inner = ww_markdown_parse_blocks($itemLines, $references, $anchors);
        $loose = false;
        foreach ($itemLines as $itemLine) {
            if (trim($itemLine) === '') {
                $loose = true;
                break;
            }
        }
        if (!$loose && $inner !== [] && preg_match('/^<p>(.*)<\/p>$/s', $inner[0], $paragraph)) {
            $inner[0] = $paragraph[1];
        }
        $items[] = '<li>' . implode("\n", $inner) . '</li>';

        if ($endList) {
            break;
        }
    }

    if ($items === []) {
        return '';
    }
    if ($ordered) {
        $attribute = $start !== 1 ? ' start="' . $start . '"' : '';
        return '<ol' . $attribute . '>' . implode('', $items) . '</ol>';
    }
    return '<ul>' . implode('', $items) . '</ul>';
}

function ww_markdown_is_table_separator(string $line): bool
{
    $line = trim($line);
    if ($line === '' || strpos($line, '-') === false) {
        return false;
    }
    $cells = ww_markdown_split_table_row($line);
    if ($cells === []) {
        return false;
    }
    foreach ($cells as $cell) {
        if (!preg_match('/^:?-+:?$/', trim($cell))) {
            return false;
        }
    }
    return true;
}

function ww_markdown_split_table_row(string $line): array
{
    $line = trim($line);
    if ($line !== '' && $line[0] === '|') {
        $line = substr($line, 1);
    }
    if ($line !== '' && substr($line, -1) === '|') {
        $line = substr($line, 0, -1);
    }
    return array_map('trim', explode('|', $line));
}

function ww_markdown_parse_table(array $lines, int &$i, array $references): string
{
    $count = count($lines);
    $header = ww_markdown_split_table_row($lines[$i]);
    $separator = ww_markdown_split_table_row($lines[$i + 1]);
    $columnCount = count($header);
    $alignment = [];
    for ($c = 0; $c < $columnCount; $c++) {
        $cell = trim((string)($separator[$c] ?? ''));
        if (strncmp($cell, ':', 1) === 0 && substr($cell, -1) === ':') {
            $alignment[$c] = 'center';
        } elseif (substr($cell, -1) === ':') {
            $alignment[$c] = 'right';
        } elseif (strncmp($cell, ':', 1) === 0) {
            $alignment[$c] = 'left';
        } else {
            $alignment[$c] = '';
        }
    }

    $i += 2;
    $rows = [];
    while ($i < $count && trim($lines[$i]) !== '' && strpos($lines[$i], '|') !== false) {
        $cells = ww_markdown_split_table_row($lines[$i]);
        $cells = array_slice(array_pad($cells, $columnCount, ''), 0, $columnCount);
        $rows[] = $cells;
        $i++;
    }

    $html = '<table><thead><tr>';
    foreach ($header as $c => $cell) {
        $style = $alignment[$c] !== '' ? ' style="text-align: ' . $alignment[$c] . '"' : '';
        $html .= '<th' . $style . '>' . ww_markdown_inline(trim($cell), $references) . '</th>';
    }
    $html .= '</tr></thead><tbody>';
    foreach ($rows as $row) {
        $html .= '<tr>';
        foreach ($row as $c => $cell) {
            $style = $alignment[$c] !== '' ? ' style="text-align: ' . $alignment[$c] . '"' : '';
            $html .= '<td' . $style . '>' . ww_markdown_inline(trim($cell), $references) . '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    return $html;
}

function ww_markdown_inline(string $text, array $references): string
{
    // Steuerzeichen werden als Token-Marker benutzt; im Quelltext entfernen.
    $text = str_replace(["\x02", "\x03"], '', $text);
    $tokens = [];
    $token = static function (string $html) use (&$tokens): string {
        $index = count($tokens);
        $tokens[$index] = $html;
        return "\x02" . $index . "\x03";
    };

    $out = '';
    $length = strlen($text);
    $i = 0;
    while ($i < $length) {
        $char = $text[$i];

        // Backslash-Escaping
        if ($char === '\\' && $i + 1 < $length && strpos('\\`*_{}[]()#+-.!|>~<&', $text[$i + 1]) !== false) {
            $out .= ww_markdown_escape($text[$i + 1]);
            $i += 2;
            continue;
        }

        // Inline-Code
        if ($char === '`') {
            $run = strspn($text, '`', $i);
            $fence = str_repeat('`', $run);
            $end = strpos($text, $fence, $i + $run);
            if ($end !== false) {
                $code = substr($text, $i + $run, $end - ($i + $run));
                $code = preg_replace('/^ (.*) $/s', '$1', $code) ?? $code;
                $out .= $token('<code>' . ww_markdown_escape($code) . '</code>');
                $i = $end + $run;
                continue;
            }
            $out .= str_repeat('`', $run);
            $i += $run;
            continue;
        }

        // Bild
        if ($char === '!' && $i + 1 < $length && $text[$i + 1] === '[') {
            $parsed = ww_markdown_parse_link_at($text, $i, $references, true);
            if ($parsed !== null) {
                $out .= $token($parsed['html']);
                $i = $parsed['next'];
                continue;
            }
        }

        // Link
        if ($char === '[') {
            $parsed = ww_markdown_parse_link_at($text, $i, $references, false);
            if ($parsed !== null) {
                $out .= $token($parsed['html']);
                $i = $parsed['next'];
                continue;
            }
        }

        // Autolink
        if ($char === '<' && preg_match('/\G<((?:https?:\/\/|mailto:|tel:)[^<>\s]+)>/i', $text, $match, 0, $i)) {
            $url = $match[1];
            $safe = ww_markdown_safe_url($url);
            if ($safe !== null) {
                $label = preg_replace('/^mailto:/i', '', $url) ?? $url;
                $out .= $token('<a href="' . ww_markdown_attr($safe) . '">' . ww_markdown_escape($label) . '</a>');
                $i += strlen($match[0]);
                continue;
            }
        }

        // Harter Zeilenumbruch (zwei Leerzeichen am Zeilenende)
        if ($char === "\n") {
            if (substr($out, -2) === '  ') {
                $out = rtrim($out, ' ');
                $out .= "<br>\n";
            } else {
                $out .= "\n";
            }
            $i++;
            continue;
        }

        if ($char === '&') {
            $out .= '&amp;';
        } elseif ($char === '<') {
            $out .= '&lt;';
        } elseif ($char === '>') {
            $out .= '&gt;';
        } else {
            $out .= $char;
        }
        $i++;
    }

    // Betonung erst nach dem Escaping, damit keine Tags aus Nutztext entstehen.
    $out = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $out) ?? $out;
    $out = preg_replace('/__(?=\S)(.+?)(?<=\S)__/s', '<strong>$1</strong>', $out) ?? $out;
    $out = preg_replace('/(?<!\*)\*(?=\S)(.+?)(?<=\S)\*(?!\*)/s', '<em>$1</em>', $out) ?? $out;
    $out = preg_replace('/(?<![A-Za-z0-9_])_(?=\S)(.+?)(?<=\S)_(?![A-Za-z0-9_])/s', '<em>$1</em>', $out) ?? $out;
    $out = preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/s', '<del>$1</del>', $out) ?? $out;

    if ($tokens !== []) {
        $map = [];
        foreach ($tokens as $index => $html) {
            $map["\x02" . $index . "\x03"] = $html;
        }
        $out = strtr($out, $map);
    }
    return $out;
}

function ww_markdown_parse_link_at(string $text, int $offset, array $references, bool $image): ?array
{
    $length = strlen($text);
    $isImage = $image;
    if ($isImage) {
        if (substr($text, $offset, 2) !== '![') {
            return null;
        }
        $labelStart = $offset + 2;
    } else {
        if ($offset >= $length || $text[$offset] !== '[') {
            return null;
        }
        $labelStart = $offset + 1;
    }

    $labelEnd = ww_markdown_find_closing_bracket($text, $labelStart);
    if ($labelEnd === null) {
        return null;
    }
    $label = substr($text, $labelStart, $labelEnd - $labelStart);
    $position = $labelEnd + 1;
    $url = '';
    $title = '';

    if ($position < $length && $text[$position] === '(') {
        $parsed = ww_markdown_parse_destination($text, $position + 1);
        if ($parsed === null) {
            return null;
        }
        $url = $parsed['url'];
        $title = $parsed['title'];
        $position = $parsed['next'];
    } elseif ($position < $length && $text[$position] === '[') {
        $referenceEnd = strpos($text, ']', $position + 1);
        if ($referenceEnd === false) {
            return null;
        }
        $referenceId = substr($text, $position + 1, $referenceEnd - $position - 1);
        if (trim($referenceId) === '') {
            $referenceId = $label;
        }
        $key = ww_markdown_reference_key($referenceId);
        if (!isset($references[$key])) {
            return null;
        }
        $url = (string)$references[$key]['url'];
        $title = (string)($references[$key]['title'] ?? '');
        $position = $referenceEnd + 1;
    } else {
        return null;
    }

    $safe = ww_markdown_safe_url($url);
    if ($safe === null) {
        return null;
    }

    if ($isImage) {
        $alt = ww_markdown_plain_text($label);
        $html = '<img src="' . ww_markdown_attr($safe) . '" alt="' . ww_markdown_attr($alt) . '" loading="lazy"';
        if ($title !== '') {
            $html .= ' title="' . ww_markdown_attr($title) . '"';
        }
        $html .= '>';
    } else {
        $html = '<a href="' . ww_markdown_attr($safe) . '"';
        if ($title !== '') {
            $html .= ' title="' . ww_markdown_attr($title) . '"';
        }
        $html .= '>' . ww_markdown_inline($label, $references) . '</a>';
    }

    return ['html' => $html, 'next' => $position];
}

function ww_markdown_find_closing_bracket(string $text, int $start): ?int
{
    $depth = 0;
    $length = strlen($text);
    for ($i = $start; $i < $length; $i++) {
        if ($text[$i] === '\\') {
            $i++;
            continue;
        }
        if ($text[$i] === '[') {
            $depth++;
        } elseif ($text[$i] === ']') {
            if ($depth === 0) {
                return $i;
            }
            $depth--;
        }
    }
    return null;
}

function ww_markdown_parse_destination(string $text, int $start): ?array
{
    $length = strlen($text);
    $depth = 1;
    $buffer = '';
    $i = $start;
    while ($i < $length) {
        $char = $text[$i];
        if ($char === '\\' && $i + 1 < $length) {
            $buffer .= $char . $text[$i + 1];
            $i += 2;
            continue;
        }
        if ($char === '(') {
            $depth++;
            $buffer .= $char;
            $i++;
            continue;
        }
        if ($char === ')') {
            $depth--;
            if ($depth === 0) {
                break;
            }
            $buffer .= $char;
            $i++;
            continue;
        }
        $buffer .= $char;
        $i++;
    }
    if ($depth !== 0) {
        return null;
    }

    $buffer = trim($buffer);
    $url = '';
    $title = '';
    if ($buffer !== '' && $buffer[0] === '<') {
        $close = strpos($buffer, '>');
        if ($close === false) {
            return null;
        }
        $url = substr($buffer, 1, $close - 1);
        $rest = trim(substr($buffer, $close + 1));
    } else {
        $parts = preg_split('/\s+/', $buffer, 2) ?: [];
        $url = (string)($parts[0] ?? '');
        $rest = trim((string)($parts[1] ?? ''));
    }
    if ($rest !== '') {
        if (preg_match('/^"([^"]*)"$/s', $rest, $match)
            || preg_match('/^\'([^\']*)\'$/s', $rest, $match)
            || preg_match('/^\((.*)\)$/s', $rest, $match)) {
            $title = $match[1];
        }
    }

    return ['url' => $url, 'title' => $title, 'next' => $i + 1];
}

function ww_markdown_plain_text(string $text): string
{
    $text = preg_replace('/[`*_~\[\]()!]/', '', $text) ?? $text;
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

function ww_markdown_safe_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '' || preg_match('/[\x00-\x20\x7F]/', $url) || strpos($url, '\\') !== false) {
        return null;
    }
    if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $url, $match)) {
        $scheme = strtolower($match[1]);
        if (!in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return null;
        }
        if (($scheme === 'http' || $scheme === 'https') && !preg_match('#^https?://#i', $url)) {
            return null;
        }
        return $url;
    }
    if ($url[0] === '#' || preg_match('#^(?:\.{1,2}/|/)#', $url)) {
        return $url;
    }
    if (preg_match('#^[a-zA-Z0-9._~!$&\'()*+,;=:@%/?\#-]+$#', $url)) {
        return $url;
    }
    return null;
}

function ww_markdown_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ww_markdown_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Exportiert eine komplette Seite inkl. YAML-Front-Matter als Markdown.
 */
function ww_page_to_markdown(array $page, string $slug): string
{
    $quote = static function (string $value): string {
        $escaped = str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ' '], $value);
        return '"' . $escaped . '"';
    };

    $title = (string)($page['title'] ?? $slug);
    $lang = (string)($page['lang'] ?? 'de');
    $status = (string)($page['status'] ?? 'draft');
    $parent = (string)($page['parent'] ?? '');
    $updated = (string)($page['updated_at'] ?? '');
    $tags = is_array($page['tags'] ?? null) ? $page['tags'] : [];

    $front = [
        '---',
        'title: ' . $quote($title),
        'slug: ' . $quote($slug),
        'lang: ' . $quote($lang),
        'status: ' . $quote($status),
    ];
    if ($parent !== '') {
        $front[] = 'parent: ' . $quote($parent);
    }
    // Zeitplan mitschreiben, damit ein Export nichts verschweigt. Der Import
    // liest nur Titel, Slug, Sprache, Schlagworte und Inhalt – er legt immer
    // einen Entwurf an.
    foreach (['publish_at', 'draft_at'] as $scheduleKey) {
        $scheduleValue = page_schedule_value($page[$scheduleKey] ?? '');
        if ($scheduleValue !== '') {
            $front[] = $scheduleKey . ': ' . $quote($scheduleValue);
        }
    }
    if ($tags !== []) {
        $tagItems = [];
        foreach ($tags as $tag) {
            $t = trim((string)$tag);
            if ($t !== '') {
                $tagItems[] = $quote($t);
            }
        }
        if ($tagItems !== []) {
            $front[] = 'tags: [' . implode(', ', $tagItems) . ']';
        }
    }
    if ($updated !== '') {
        $front[] = 'updated_at: ' . $quote($updated);
    }
    $front[] = '---';

    $body = ww_html_to_markdown(content_upload_urls_absolute((string)($page['content'] ?? '')));
    return implode("\n", $front) . "\n\n" . ($body !== '' ? $body . "\n" : '');
}

/**
 * Konvertiert Seiten-HTML in lesbares Markdown.
 * Nutzt DOMDocument wenn verfuegbar und faellt sonst auf einen Regex-Konverter zurueck.
 */
function ww_html_to_markdown(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    if (class_exists('DOMDocument')) {
        $md = ww_html_to_markdown_dom($html);
    } else {
        $md = ww_html_to_markdown_fallback($html);
    }
    $md = str_replace(["\r\n", "\r"], "\n", $md);
    $md = preg_replace("/[ \t]+\n/", "\n", $md) ?? $md;
    $md = preg_replace("/\n{3,}/", "\n\n", $md) ?? $md;
    return trim($md);
}

function ww_html_to_markdown_dom(string $html): string
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $body = $dom->getElementsByTagName('body')->item(0);
    if (!$body) {
        return ww_html_to_markdown_fallback($html);
    }
    return ww_dom_children_to_markdown($body, 0, $dom);
}

function ww_dom_children_to_markdown(DOMNode $parent, int $listDepth, DOMDocument $dom): string
{
    $out = '';
    foreach ($parent->childNodes as $child) {
        $out .= ww_dom_node_to_markdown($child, $listDepth, $dom);
    }
    return $out;
}

function ww_dom_node_to_markdown(DOMNode $node, int $listDepth, DOMDocument $dom): string
{
    if ($node->nodeType === XML_TEXT_NODE) {
        $text = str_replace("\xC2\xA0", ' ', $node->nodeValue ?? '');
        return preg_replace('/[ \t\r\n]+/', ' ', $text) ?? $text;
    }
    if ($node->nodeType !== XML_ELEMENT_NODE) {
        return '';
    }
    /** @var DOMElement $node */
    $tag = strtolower($node->nodeName);

    if (in_array($tag, ['script', 'style'], true)) {
        return '';
    }
    if (in_array($tag, ['video', 'audio', 'iframe'], true)) {
        $raw = trim((string)$dom->saveHTML($node));
        return $raw !== '' ? "\n\n" . $raw . "\n\n" : '';
    }
    if ($tag === 'br') {
        return "  \n";
    }
    if ($tag === 'hr') {
        return "\n\n---\n\n";
    }
    if (preg_match('/^h([1-6])$/', $tag, $m)) {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        return $inner !== '' ? "\n\n" . str_repeat('#', (int)$m[1]) . ' ' . $inner . "\n\n" : '';
    }
    if ($tag === 'p') {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        return $inner !== '' ? "\n\n" . $inner . "\n\n" : '';
    }
    if ($tag === 'strong' || $tag === 'b') {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        return $inner !== '' ? '**' . $inner . '**' : '';
    }
    if ($tag === 'em' || $tag === 'i') {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        return $inner !== '' ? '*' . $inner . '*' : '';
    }
    if ($tag === 'del' || $tag === 's' || $tag === 'strike') {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        return $inner !== '' ? '~~' . $inner . '~~' : '';
    }
    if ($tag === 'pre') {
        $code = rtrim((string)$node->textContent, "\r\n");
        return "\n\n```\n" . $code . "\n```\n\n";
    }
    if ($tag === 'code') {
        $code = (string)$node->textContent;
        $fence = strpos($code, '`') !== false ? '``' : '`';
        return $fence . $code . $fence;
    }
    if ($tag === 'blockquote') {
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        if ($inner === '') {
            return '';
        }
        $quoted = preg_replace('/^/m', '> ', $inner) ?? $inner;
        return "\n\n" . $quoted . "\n\n";
    }
    if ($tag === 'a') {
        $href = trim($node->getAttribute('href'));
        $inner = trim(ww_dom_children_to_markdown($node, $listDepth, $dom));
        if ($href === '') {
            return $inner;
        }
        return '[' . ($inner !== '' ? $inner : $href) . '](' . $href . ')';
    }
    if ($tag === 'img') {
        $src = trim($node->getAttribute('src'));
        if ($src === '') {
            return '';
        }
        $alt = trim($node->getAttribute('alt'));
        return '![' . $alt . '](' . $src . ')';
    }
    if ($tag === 'ul' || $tag === 'ol') {
        $ordered = ($tag === 'ol');
        $lines = [];
        $num = 1;
        foreach ($node->childNodes as $child) {
            if ($child->nodeType !== XML_ELEMENT_NODE || strtolower($child->nodeName) !== 'li') {
                continue;
            }
            $prefix = str_repeat('  ', $listDepth) . ($ordered ? ($num++ . '. ') : '- ');
            $itemParts = [];
            $subLists = [];
            foreach ($child->childNodes as $liChild) {
                if ($liChild->nodeType === XML_ELEMENT_NODE && in_array(strtolower($liChild->nodeName), ['ul', 'ol'], true)) {
                    $sub = trim(ww_dom_node_to_markdown($liChild, $listDepth + 1, $dom), "\n");
                    if ($sub !== '') {
                        $subLists[] = $sub;
                    }
                } else {
                    $itemParts[] = ww_dom_node_to_markdown($liChild, $listDepth + 1, $dom);
                }
            }
            $itemText = trim(preg_replace("/\n{2,}/", "\n", implode('', $itemParts)) ?? '');
            $line = $prefix . $itemText;
            if ($subLists !== []) {
                $line .= "\n" . implode("\n", $subLists);
            }
            $lines[] = $line;
        }
        if ($lines === []) {
            return '';
        }
        return ($listDepth === 0 ? "\n\n" : "\n") . implode("\n", $lines) . ($listDepth === 0 ? "\n\n" : '');
    }
    if ($tag === 'table') {
        $rows = [];
        foreach ($node->getElementsByTagName('tr') as $tr) {
            $cells = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $cTag = strtolower($cell->nodeName);
                if ($cTag !== 'th' && $cTag !== 'td') {
                    continue;
                }
                $text = trim(preg_replace('/\s+/', ' ', ww_dom_children_to_markdown($cell, 0, $dom)) ?? '');
                $cells[] = str_replace('|', '\\|', $text);
            }
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }
        if ($rows === []) {
            return '';
        }
        $cols = max(array_map('count', $rows));
        $mdRows = [];
        foreach ($rows as $idx => $r) {
            $r = array_pad($r, $cols, '');
            $mdRows[] = '| ' . implode(' | ', $r) . ' |';
            if ($idx === 0) {
                $mdRows[] = '| ' . implode(' | ', array_fill(0, $cols, '---')) . ' |';
            }
        }
        return "\n\n" . implode("\n", $mdRows) . "\n\n";
    }

    $inner = ww_dom_children_to_markdown($node, $listDepth, $dom);
    if (in_array($tag, ['div', 'section', 'article', 'header', 'footer', 'figure', 'figcaption'], true)) {
        $trimmed = trim($inner);
        return $trimmed !== '' ? "\n\n" . $trimmed . "\n\n" : '';
    }
    return $inner;
}

function ww_html_to_markdown_fallback(string $html): string
{
    $text = str_replace(["\r\n", "\r"], "\n", $html);
    $text = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $text) ?? $text;
    $text = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $text) ?? $text;

    // Code-Bloecke und Medien schuetzen.
    $placeholders = [];
    $store = static function (string $value) use (&$placeholders): string {
        $key = "\x02WWMD" . count($placeholders) . "\x03";
        $placeholders[$key] = $value;
        return $key;
    };

    $text = preg_replace_callback('/<pre\b[^>]*>\s*(?:<code\b[^>]*>)?(.*?)(?:<\/code>)?\s*<\/pre>/is', static function (array $m) use ($store): string {
        $code = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return $store("\n\n```\n" . rtrim($code, "\n") . "\n```\n\n");
    }, $text) ?? $text;

    $text = preg_replace_callback('/<(video|audio|iframe)\b[^>]*>.*?<\/\1>/is', static function (array $m) use ($store): string {
        return $store("\n\n" . trim($m[0]) . "\n\n");
    }, $text) ?? $text;

    for ($level = 1; $level <= 6; $level++) {
        $hashes = str_repeat('#', $level);
        $text = preg_replace_callback('/<h' . $level . '\b[^>]*>(.*?)<\/h' . $level . '>/is', static function (array $m) use ($hashes): string {
            $inner = trim(strip_tags($m[1]));
            return $inner !== '' ? "\n\n" . $hashes . ' ' . $inner . "\n\n" : '';
        }, $text) ?? $text;
    }

    $text = preg_replace_callback('/<img\b[^>]*>/i', static function (array $m): string {
        $src = preg_match('/\bsrc=(["\'])(.*?)\1/i', $m[0], $sm) ? $sm[2] : '';
        $alt = preg_match('/\balt=(["\'])(.*?)\1/i', $m[0], $am) ? $am[2] : '';
        return $src !== '' ? '![' . $alt . '](' . $src . ')' : '';
    }, $text) ?? $text;

    $text = preg_replace_callback('/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', static function (array $m): string {
        $label = trim($m[3]);
        return '[' . ($label !== '' ? $label : $m[2]) . '](' . $m[2] . ')';
    }, $text) ?? $text;

    $text = preg_replace('/<code\b[^>]*>(.*?)<\/code>/is', '`$1`', $text) ?? $text;
    $text = preg_replace('/<(?:strong|b)\b[^>]*>(.*?)<\/(?:strong|b)>/is', '**$1**', $text) ?? $text;
    $text = preg_replace('/<(?:em|i)\b[^>]*>(.*?)<\/(?:em|i)>/is', '*$1*', $text) ?? $text;
    $text = preg_replace('/<(?:del|s|strike)\b[^>]*>(.*?)<\/(?:del|s|strike)>/is', '~~$1~~', $text) ?? $text;
    $text = preg_replace('/<hr\b[^>]*\/?>/i', "\n\n---\n\n", $text) ?? $text;
    $text = preg_replace('/<br\b[^>]*\/?>/i', "  \n", $text) ?? $text;

    $text = preg_replace_callback('/<blockquote\b[^>]*>(.*?)<\/blockquote>/is', static function (array $m): string {
        $inner = trim(strip_tags($m[1]));
        return $inner !== '' ? "\n\n" . (preg_replace('/^/m', '> ', $inner) ?? $inner) . "\n\n" : '';
    }, $text) ?? $text;

    $text = preg_replace('/<li\b[^>]*>(.*?)<\/li>/is', "\n- $1", $text) ?? $text;
    $text = preg_replace('/<\/?(?:ul|ol)\b[^>]*>/i', "\n\n", $text) ?? $text;
    $text = preg_replace('/<\/(?:p|div|tr|section|article)>/i', "\n\n", $text) ?? $text;
    $text = preg_replace('/<td\b[^>]*>|<th\b[^>]*>/i', ' | ', $text) ?? $text;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace("\xC2\xA0", ' ', $text);

    if ($placeholders !== []) {
        $text = strtr($text, $placeholders);
    }
    return $text;
}
