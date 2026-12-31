<?php
declare(strict_types=1);

/**
 * Suche im Frontend.
 *
 * Ohne Datenbank bleibt nur ein Durchlauf durch pages.json: Bei einigen hundert
 * Seiten ist das unproblematisch (ein Array im Speicher), bei einigen tausend
 * waere es zu langsam – dann muesste ein Index her. Bis dahin gilt: lieber
 * vollstaendig als gar nicht.
 *
 * Gesucht wird in Titel, Menuebeschriftung, Schlagworten und Text. Der Text
 * wird vorher von HTML befreit, damit niemand auf <div> oder class-Namen trifft.
 */

/** Pfade der Suchseite. Beide Sprachen, damit Links nicht ins Leere zeigen. */
function search_paths(): array
{
    return ['suche', 'search'];
}

/** Ist die Suche im Frontend eingeschaltet? */
function search_enabled(): bool
{
    $settings = read_settings();
    return !empty($settings['search_enabled']);
}

/**
 * Pfad der Suchseite je Sprache. Beide Wege sind gleichwertig – der Pfad ist
 * nur Kosmetik, damit /suche und /search beide „richtig“ aussehen.
 */
function search_path_for(string $lang): string
{
    return $lang === 'de' ? 'suche' : 'search';
}

/** Link zur Suche, optional mit Suchbegriff. */
function search_url(string $query = ''): string
{
    $path = search_path_for(current_lang());
    $query = trim($query);
    return url($path . ($query !== '' ? '?q=' . rawurlencode($query) : ''));
}

/**
 * Suchbegriffe zerlegen. Kurze Woerter fliegen raus (1 Zeichen findet alles),
 * mehr als sechs Begriffe bringen nichts und werden abgeschnitten.
 */
function search_terms(string $query): array
{
    $query = trim($query);
    if ($query === '') {
        return [];
    }
    $parts = preg_split('/\s+/u', $query) ?: [];
    $terms = [];
    foreach ($parts as $part) {
        $part = trim($part, " \t\n\r\0\x0B.,;:!?\"'()[]{}");
        if ($part === '') {
            continue;
        }
        $length = search_strlen($part);
        if ($length < 2) {
            continue;
        }
        $key = search_lower($part);
        if (!isset($terms[$key])) {
            $terms[$key] = $part;
        }
        if (count($terms) >= 6) {
            break;
        }
    }
    return array_values($terms);
}

function search_lower(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

/**
 * Kleine Bruecken fuer Installationen ohne mbstring. Ohne die Erweiterung
 * arbeitet die Suche byteweise – Umlaute in der Naehe einer Schnittkante
 * koennen dann kaputtgehen, alles andere bleibt richtig.
 */
function search_strlen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function search_substr(string $value, int $start, ?int $length = null): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, $start, $length, 'UTF-8');
    }
    return $length === null ? substr($value, $start) : substr($value, $start, $length);
}

function search_strpos(string $haystack, string $needle, int $offset = 0): int|false
{
    if (function_exists('mb_strpos')) {
        return mb_strpos($haystack, $needle, $offset, 'UTF-8');
    }
    return strpos($haystack, $needle, $offset);
}

/** Sichtbarer Text einer HTML-Seite, mit einfachen Absaetzen statt Tags. */
function search_plain_text(string $html): string
{
    $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $html) ?? $html;
    // Blockenden als Absatz behandeln, sonst kleben Ueberschrift und Text
    // im Ergebnis aneinander.
    $text = preg_replace('~</(p|div|li|h[1-6]|tr|blockquote)>~i', ' ', $text) ?? $text;
    $text = preg_replace('~<br\s*/?>~i', ' ', $text) ?? $text;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

/**
 * Ausschnitt um den ersten Treffer. Ohne Treffer im Text (etwa bei einem
 * Schlagwort-Treffer) kommt der Anfang.
 */
function search_excerpt(string $text, array $terms, int $before = 60, int $after = 180): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $lower = search_lower($text);
    $pos = null;
    foreach ($terms as $term) {
        $hit = search_strpos($lower, search_lower($term));
        if ($hit !== false && ($pos === null || $hit < $pos)) {
            $pos = $hit;
        }
    }
    if ($pos === null) {
        $excerpt = search_substr($text, 0, $before + $after);
        return search_strlen($text) > $before + $after ? $excerpt . ' …' : $excerpt;
    }
    $start = max(0, $pos - $before);
    $length = $before + $after;
    $excerpt = search_substr($text, $start, $length);
    if ($start > 0) {
        $excerpt = '… ' . $excerpt;
    }
    if (search_strlen($text) > $start + $length) {
        $excerpt .= ' …';
    }
    return $excerpt;
}

/**
 * Treffer im Ausschnitt markieren. htmlspecialchars() laeuft zuerst, damit
 * nichts aus dem Seitentext als HTML durchkommt; die <mark>-Tags kommen
 * danach dazu.
 */
function search_highlight(string $text, array $terms): string
{
    $safe = e($text);
    foreach ($terms as $term) {
        $term = (string)$term;
        if ($term === '') {
            continue;
        }
        $pattern = '/' . preg_quote(e($term), '/') . '/iu';
        $replaced = preg_replace($pattern, '<mark>$0</mark>', $safe);
        if (is_string($replaced)) {
            $safe = $replaced;
        }
    }
    return $safe;
}

/** Menue-Beschriftungen (slug => label) aus menus.json, inkl. Untereintraege.
 *
 * Reihenfolge header, footer, sidebar; der erste nicht-leere Eintrag gewinnt.
 * Das ist dieselbe Quelle wie in den Menues und im Fluss: Wer eine Seite im
 * Menue "Was es kann" nennt (Titel z. B. "CMS README"), sieht diese
 * Beschriftung auch in den Suchtreffern statt des Seitentitels.
 */
function search_menu_labels(): array
{
    $labels = [];
    if (!function_exists('read_menus')) {
        return $labels;
    }
    $collect = static function (array $items) use (&$collect, &$labels): void {
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $slug = (string)($item['slug'] ?? '');
            $label = trim((string)($item['label'] ?? ''));
            if ($slug !== '' && $label !== '' && !isset($labels[$slug])) {
                $labels[$slug] = $label;
            }
            if (isset($item['children']) && is_array($item['children'])) {
                $collect($item['children']);
            }
        }
    };
    $menus = read_menus();
    foreach (['header', 'footer', 'sidebar'] as $area) {
        if (isset($menus[$area]) && is_array($menus[$area])) {
            $collect($menus[$area]);
        }
    }
    return $labels;
}

/**
 * Sichtbare Seitenbezeichnung fuer Ueberschriften, Breadcrumbs, Karten und
 * Pager: Menue-Beschriftung aus menus.json (die Eingabe unter /admin/menus),
 * sonst pages[].menu_label, erst dann der Seitentitel.
 *
 * Dieselbe Kette wie in Menues, Suche und Fluss. Achtung: normalize_page()
 * setzt menu_label auf den Titel, darum ist Stufe 2 ohne eigene Beschriftung
 * faktisch der Titel – das ist gewollt und harmlos.
 */
function page_display_title(array $page, ?string $fallbackSlug = null): string
{
    $slug = trim((string)($page['slug'] ?? ''));
    if ($slug === '' && $fallbackSlug !== null) {
        $slug = trim($fallbackSlug);
    }
    static $menuLabels = null;
    if ($menuLabels === null) {
        $menuLabels = function_exists('search_menu_labels') ? search_menu_labels() : [];
    }
    $label = trim((string)($menuLabels[$slug] ?? ''));
    if ($label !== '') {
        return $label;
    }
    $own = trim((string)($page['menu_label'] ?? ''));
    if ($own !== '') {
        return $own;
    }
    $title = trim((string)($page['title'] ?? ''));
    if ($title !== '') {
        return $title;
    }
    return $slug;
}

/**
 * Seiten durchsuchen.
 *
 * $pages  – alle Seiten (slug => page)
 * $lang   – Sprache, in der gesucht wird
 * $terms  – aus search_terms()
 *
 * Rueckgabe: Liste mit slug, title, menu_label, display_title, url, excerpt (HTML), tags, score.
 * display_title ist die sichtbare Ueberschrift im Treffer: Menue-Beschriftung
 * aus menus.json, sonst pages[].menu_label (Rueckfall: Seitentitel).
 */
function search_pages(array $pages, string $lang, array $terms, int $limit = 50): array
{
    if ($terms === []) {
        return [];
    }
    $results = [];
    $menuLabels = search_menu_labels();
    foreach ($pages as $slug => $page) {
        if (!is_array($page) || !page_is_published($page)) {
            continue;
        }
        if ((string)($page['lang'] ?? 'de') !== $lang) {
            continue;
        }
        $title = (string)($page['title'] ?? $slug);
        // normalize_page() setzt menu_label auf den Titel; die echte
        // Beschriftung aus dem Menue (z. B. "Was es kann") steht in
        // menus.json und hat Vorfahrt - so wie in Menues/Fluss.
        $menuLabel = $menuLabels[(string)$slug]
            ?? (trim((string)($page['menu_label'] ?? '')) !== '' ? trim((string)($page['menu_label'] ?? '')) : $title);
        $displayTitle = $menuLabel !== '' ? $menuLabel : $title;
        $tags = is_array($page['tags'] ?? null) ? $page['tags'] : [];
        $body = search_plain_text((string)($page['content'] ?? ''));

        $haystackTitle = search_lower($title . ' ' . $menuLabel);
        $haystackTags = search_lower(implode(' ', array_map('strval', $tags)));
        $haystackBody = search_lower($body);

        $score = 0;
        $matched = 0;
        foreach ($terms as $term) {
            $needle = search_lower($term);
            $inTitle = search_strpos($haystackTitle, $needle) !== false;
            $inTags = $haystackTags !== '' && search_strpos($haystackTags, $needle) !== false;
            $occurrences = $inTitle ? 0 : (int)preg_match_all('/' . preg_quote($needle, '/') . '/u', $haystackBody);
            if (!$inTitle && !$inTags && $occurrences === 0) {
                continue;
            }
            $matched++;
            if ($inTitle) {
                // Ein Treffer im Titel wiegt am schwersten, im Schlagwort mittel.
                $score += 50;
                if (search_lower($title) === $needle || search_lower($menuLabel) === $needle) {
                    $score += 100;
                }
            }
            if ($inTags) {
                $score += 20;
            }
            if ($occurrences > 0) {
                $score += min(30, 5 * $occurrences);
            }
        }
        // Alle Begriffe muessen vorkommen: Wer "Anleitung Drucker" sucht, will
        // keine Seite, die nur "Anleitung" enthaelt. Ein einzelner Begriff
        // genuegt dagegen fuer einen Treffer.
        if ($matched === 0) {
            continue;
        }
        // Teiltreffer bleiben sichtbar, stehen aber hinter vollstaendigen.
        if ($matched < count($terms)) {
            $score = (int)floor($score / 2);
        }
        $results[] = [
            'slug' => (string)$slug,
            'title' => $title,
            'menu_label' => $menuLabel,
            'display_title' => $displayTitle,
            // ?q= mitgeben: Am Ziel markiert search-highlight.js die Begriffe
            // im Seitentext (wie die Fundstelle in der Trefferliste).
            'url' => url((string)$slug . '?q=' . rawurlencode(implode(' ', $terms))),
            'excerpt' => search_highlight(search_excerpt($body, $terms), $terms),
            'tags' => array_values(array_map('strval', $tags)),
            'score' => $score,
            'matched' => $matched,
            'total_terms' => count($terms),
            'order' => (int)($page['order'] ?? 0),
        ];
    }
    usort($results, static function (array $a, array $b): int {
        return ($b['score'] <=> $a['score'])
            ?: ($b['matched'] <=> $a['matched'])
            ?: ($a['order'] <=> $b['order'])
            ?: strcmp($a['title'], $b['title']);
    });
    if (count($results) > $limit) {
        $results = array_slice($results, 0, $limit);
    }
    return $results;
}

/** Alle veroeffentlichten Seiten einer Sprache – Grundlage fuer die Suche. */
function search_candidates(string $lang): array
{
    $out = [];
    $all = read_pages();
    foreach ($all as $slug => $page) {
        if (!is_array($page) || !page_is_publicly_visible($page, $all)) {
            continue;
        }
        if ((string)($page['lang'] ?? 'de') !== $lang) {
            continue;
        }
        $out[(string)$slug] = $page;
    }
    return $out;
}
