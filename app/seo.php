<?php
declare(strict_types=1);

/**
 * Suchmaschinen- und Teilen-Angaben.
 *
 * Alles entsteht bei jedem Aufruf frisch aus den vorhandenen Daten: kein
 * zweiter Speicher, nichts, was veralten kann. Die Beschreibung darf pro Seite
 * im Editor gesetzt werden; fehlt sie, nimmt die Seite ihren Textanfang.
 */

/** Pfad der Installation, ohne Schraegstrich am Ende ("" bei einer Wurzel). */
function seo_install_path(): string
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $base === '/' ? '' : $base;
}

/**
 * Sichtbarer Text aus HTML: Blockenden werden zu Leerzeichen, Tags und
 * Entities verschwinden. Aus "<p>Hallo</p><p>Welt</p>" wird "Hallo Welt".
 */
function seo_plain_text(string $html): string
{
    if ($html === '') {
        return '';
    }
    $text = preg_replace(
        '#<(?:br|/p|/div|/li|/ul|/ol|/h[1-6]|/details|/summary|/blockquote|/tr|/td|/th|/figcaption|/table)[^>]*>#i',
        ' ',
        $html
    ) ?? $html;
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    return trim($text);
}

/** An der Wortgrenze kuerzen; ein kurzer Rest bleibt ganz stehen. */
function seo_truncate(string $text, int $limit = 155): string
{
    $text = trim($text);
    if ($text === '' || $limit <= 0) {
        return $text;
    }
    if (!function_exists('mb_strlen')) {
        return strlen($text) <= $limit ? $text : rtrim(substr($text, 0, $limit)) . ' …';
    }
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return $text;
    }
    $cut = mb_substr($text, 0, $limit, 'UTF-8');
    $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
    // Nur an der Wortgrenze schneiden, wenn dabei nicht die halbe Zeile verloren geht.
    if ($space !== false && $space > (int)($limit * 0.6)) {
        $cut = mb_substr($cut, 0, $space, 'UTF-8');
    }
    return rtrim($cut, " \t\n\r\0\x0B.,;:-") . ' …';
}

/** Eingabe aus dem Editor aufraeumen: keine Tags, kein Umbruch, hoechstens 300 Zeichen. */
function seo_clean_description(string $text): string
{
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    return function_exists('mb_substr') ? mb_substr($text, 0, 300, 'UTF-8') : substr($text, 0, 300);
}

/**
 * Beschreibung fuer <meta name="description"> und og:description.
 * Eigene Beschreibung gewinnt, sonst der Textanfang, sonst Slogan/Titel.
 */
function seo_description(array $page, array $settings = []): string
{
    $own = seo_clean_description((string)($page['description'] ?? ''));
    if ($own !== '') {
        return $own;
    }
    $fromContent = seo_plain_text((string)($page['content'] ?? ''));
    if ($fromContent !== '') {
        return seo_truncate($fromContent, 155);
    }
    $slogan = trim((string)($settings['site_slogan'] ?? ''));
    if ($slogan !== '') {
        return seo_truncate($slogan, 155);
    }
    return trim((string)($settings['site_title'] ?? ''));
}

/** Kanonische Adresse einer Seite. */
function seo_canonical_url(array $page): string
{
    $slug = trim((string)($page['slug'] ?? ''));
    return $slug !== '' ? url($slug) : url('/');
}

/**
 * Sprachfassungen dieser Seite als Liste aus ['lang' => ..., 'href' => ...].
 *
 * Neben den eingetragenen Uebersetzungen wird auch die Gegenrichtung gesucht:
 * Wer nur auf einer Seite den Verweis setzt, bekommt trotzdem eine saubere
 * Verbindung. Nur veroeffentlichte Fassungen zaehlen.
 */
function seo_alternates(array $page): array
{
    $slug = trim((string)($page['slug'] ?? ''));
    $lang = trim((string)($page['lang'] ?? ''));
    if ($slug === '' || $lang === '') {
        return [];
    }
    $byLang = [$lang => $slug];
    $pages = read_pages();
    foreach ((array)($page['translations'] ?? []) as $tlang => $tslug) {
        $tlang = trim((string)$tlang);
        $tslug = trim((string)$tslug);
        if ($tlang === '' || $tslug === '' || isset($byLang[$tlang])) {
            continue;
        }
        $target = $pages[$tslug] ?? null;
        if (!is_array($target) || !page_is_published($target)) {
            continue;
        }
        if ((string)($target['lang'] ?? '') !== $tlang) {
            continue;
        }
        $byLang[$tlang] = $tslug;
    }
    // Gegenrichtung: andere Seiten, die auf diese hier verweisen.
    foreach ($pages as $otherSlug => $other) {
        if (!is_array($other)) {
            continue;
        }
        $otherLang = (string)($other['lang'] ?? '');
        if ($otherLang === '' || isset($byLang[$otherLang])) {
            continue;
        }
        $back = (array)($other['translations'] ?? []);
        if ((string)($back[$lang] ?? '') !== $slug) {
            continue;
        }
        if (!page_is_published($other)) {
            continue;
        }
        $byLang[$otherLang] = (string)$otherSlug;
    }

    $links = [];
    foreach ($byLang as $code => $targetSlug) {
        $links[] = ['lang' => (string)$code, 'href' => url((string)$targetSlug)];
    }
    return $links;
}

/** Adresse ins Absolute holen: og:image muss eine volle URL sein. */
function seo_absolute_url(string $src): string
{
    $src = trim($src);
    if ($src === '') {
        return '';
    }
    if (preg_match('#^(?:javascript|data|about):#i', $src)) {
        return '';
    }
    if (preg_match('#^https?://#i', $src)) {
        return $src;
    }
    if (strpos($src, '//') === 0) {
        return (strpos(base_url(), 'https://') === 0 ? 'https:' : 'http:') . $src;
    }
    if (strpos($src, '/') === 0) {
        // Gleicher Host, Pfad ab der Wurzel.
        $origin = preg_replace('#^(https?://[^/]+).*$#i', '$1', base_url()) ?? '';
        return $origin . $src;
    }
    return url($src);
}

/**
 * Bild fuer die Vorschau beim Teilen: das erste Bild der Seite, sonst das
 * Logo. Ist beides nicht da, bleibt die Zeile weg – ein leeres og:image
 * wuerde nur eine kaputte Vorschau erzeugen.
 */
function seo_og_image(array $page, array $settings = []): string
{
    $html = (string)($page['content'] ?? '');
    if ($html !== '' && preg_match_all('#<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']#i', $html, $matches)) {
        foreach ($matches[1] as $candidate) {
            $url = seo_absolute_url((string)$candidate);
            if ($url !== '') {
                return $url;
            }
        }
    }
    if (!empty($settings['site_logo_enabled'])) {
        $file = basename(str_replace('\\', '/', trim((string)($settings['site_logo'] ?? ''))));
        if ($file !== '' && is_file(ROOT . '/data/uploads/' . $file)) {
            return url('data/uploads/' . $file);
        }
    }
    return '';
}

/** og:locale erwartet Sprache_REGION; wir kennen nur die Sprache. */
function seo_og_locale(string $lang): string
{
    $map = ['de' => 'de_DE', 'en' => 'en_US'];
    $lang = strtolower(trim($lang));
    if ($lang === '') {
        return '';
    }
    return $map[$lang] ?? $lang;
}

/**
 * robots.txt.
 *
 * Nur der Bereich, der wirklich nicht in den Index gehoert: Verwaltung,
 * Vorschau-Links, Suche und die Umschalter. Bilder unter data/uploads bleiben
 * erlaubt – sie sollen in der Bildersuche auftauchen.
 *
 * Hinweis: Crawler lesen robots.txt nur im Wurzelverzeichnis der Domain. Liegt
 * die Installation in einem Unterordner, gelten die Pfade hier trotzdem –
 * dann muss dieselbe Datei im Wurzelverzeichnis liegen.
 */
function seo_robots_txt(): string
{
    $settings = read_settings();
    $lines = ['# robots.txt – erzeugt von WikiWise CMS'];
    if (!empty($settings['site_offline'])) {
        // Offline: nichts indexieren, aber die Datei bleibt erreichbar, damit
        // die Sperre auch ankommt.
        $lines[] = 'User-agent: *';
        $lines[] = 'Disallow: /';
        return implode("\n", $lines) . "\n";
    }
    $base = seo_install_path();
    $lines[] = 'User-agent: *';
    $lines[] = 'Disallow: ' . $base . '/admin';
    $lines[] = 'Disallow: ' . $base . '/vorschau';
    $lines[] = 'Disallow: ' . $base . '/suche';
    $lines[] = 'Disallow: ' . $base . '/search';
    $lines[] = 'Disallow: ' . $base . '/lang';
    $lines[] = 'Disallow: ' . $base . '/theme';
    return implode("\n", $lines) . "\n";
}
