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

/**
 * Kanonische Adresse einer Seite.
 *
 * Die Startseite der Standardsprache laeuft unter "/" – dort landet der Besuch,
 * und genau das soll auch im canonical stehen, sonst zeigten "/" und "/home"
 * als zwei Adressen auf denselben Inhalt.
 */
function seo_canonical_url(array $page, ?array $pages = null): string
{
    $slug = trim((string)($page['slug'] ?? ''));
    if ($slug === '') {
        return url('/');
    }
    $settings = read_settings();
    $defaultLang = (string)($settings['default_lang'] ?? '');
    if ($defaultLang !== '' && (string)($page['lang'] ?? '') === $defaultLang) {
        $home = home_slug_for_lang($defaultLang, $pages);
        if ($home !== null && $home === $slug) {
            return url('/');
        }
    }
    return url($slug);
}

/**
 * Sprachfassungen dieser Seite als Liste aus ['lang' => ..., 'href' => ...].
 *
 * Neben den eingetragenen Uebersetzungen wird auch die Gegenrichtung gesucht:
 * Wer nur auf einer Seite den Verweis setzt, bekommt trotzdem eine saubere
 * Verbindung. Nur veroeffentlichte Fassungen zaehlen.
 */
function seo_alternates(array $page, ?array $pages = null): array
{
    $slug = trim((string)($page['slug'] ?? ''));
    $lang = trim((string)($page['lang'] ?? ''));
    if ($slug === '' || $lang === '') {
        return [];
    }
    $byLang = [$lang => $slug];
    $pages = $pages ?? read_pages();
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
        $target = $pages[(string)$targetSlug] ?? null;
        $href = is_array($target)
            ? seo_canonical_url($target, $pages)
            : url((string)$targetSlug);
        $links[] = ['lang' => (string)$code, 'href' => $href];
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

/** Volle Adresse des aktiven Logos; leer, wenn kein Logo gesetzt ist. */
function seo_logo_url(array $settings = []): string
{
    if (empty($settings['site_logo_enabled'])) {
        return '';
    }
    $file = basename(str_replace('\\', '/', trim((string)($settings['site_logo'] ?? ''))));
    if ($file === '' || !is_file(ROOT . '/data/uploads/' . $file)) {
        return '';
    }
    return url('data/uploads/' . $file);
}

/**
 * Bild fuer die Vorschau beim Teilen: das erste Bild der Seite, sonst das
 * Logo. Ist beides nicht da, bleibt die Zeile weg – ein leeres og:image
 * wuerde nur eine kaputte Vorschau erzeugen.
 */
function seo_og_image(array $page, array $settings = []): string
{
    $html = content_upload_urls_absolute((string)($page['content'] ?? ''));
    if ($html !== '' && preg_match_all('#<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']#i', $html, $matches)) {
        foreach ($matches[1] as $candidate) {
            $url = seo_absolute_url((string)$candidate);
            if ($url !== '') {
                return $url;
            }
        }
    }
    return seo_logo_url($settings);
}

/** og:locale erwartet Sprache_REGION; wir kennen nur die Sprache. */
function seo_og_locale(string $lang): string
{
    $map = [
        'de'    => 'de_DE',
        'en'    => 'en_US',
        'ru'    => 'ru_RU',
        'es'    => 'es_ES',
        'fr'    => 'fr_FR',
        'ja'    => 'ja_JP',
        'ko'    => 'ko_KR',
        'zh-cn' => 'zh_CN',
    ];
    $lang = strtolower(trim($lang));
    if ($lang === '') {
        return '';
    }
    return $map[$lang] ?? $lang;
}

/** Sprachkennung fuer schema.org nach BCP 47, z. B. de-DE statt de_DE. */
function seo_schema_lang(string $lang): string
{
    $locale = seo_og_locale($lang);
    return $locale !== '' ? str_replace('_', '-', $locale) : '';
}

/**
 * Strukturierte Daten (JSON-LD) fuer die Seite.
 *
 * Ein @graph aus drei Knoten: Organisation (Name, Adresse, Logo), Website
 * (Name, Sprache, optional die Suche als SearchAction) und der Seite selbst
 * (Titel, Beschreibung, Adresse, Sprache, Datum, Bild, Schlagworte). Alles
 * kommt aus denselben Daten wie die Meta-Angaben – nichts wird doppelt
 * gepflegt. Die Ausgabe wird fuer <script> entschaerft (JSON_HEX_TAG), damit
 * ein "</script>" im Text nirgends ausbrechen kann.
 */
function seo_json_ld(array $page, array $settings = [], ?array $pages = null): string
{
    $slug = trim((string)($page['slug'] ?? ''));
    if ($slug === '') {
        return '';
    }
    $canonical = seo_canonical_url($page, $pages);
    if ($canonical === '') {
        return '';
    }
    $siteTitle = trim((string)($settings['site_title'] ?? 'WikiWise CMS'));
    if ($siteTitle === '') {
        $siteTitle = 'WikiWise CMS';
    }
    $pageTitle = trim((string)($page['title'] ?? ''));
    if ($pageTitle === '') {
        $pageTitle = $siteTitle;
    }
    $lang = (string)($page['lang'] ?? ($settings['default_lang'] ?? ''));
    $schemaLang = seo_schema_lang($lang);
    $description = seo_description($page, $settings);
    $image = seo_og_image($page, $settings);
    $logo = seo_logo_url($settings);
    $siteUrl = url('/');
    $orgId = $siteUrl . '#organization';
    $websiteId = $siteUrl . '#website';

    $org = [
        '@type' => 'Organization',
        '@id' => $orgId,
        'name' => $siteTitle,
        'url' => $siteUrl,
    ];
    if ($logo !== '') {
        $org['logo'] = ['@type' => 'ImageObject', 'url' => $logo];
    }

    $website = [
        '@type' => 'WebSite',
        '@id' => $websiteId,
        'url' => $siteUrl,
        'name' => $siteTitle,
        'publisher' => ['@id' => $orgId],
    ];
    if ($schemaLang !== '') {
        $website['inLanguage'] = $schemaLang;
    }
    if (function_exists('search_enabled') && search_enabled()) {
        $searchPath = function_exists('search_path_for') ? search_path_for($lang) : 'suche';
        $website['potentialAction'] = [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => url($searchPath . '?q={search_term_string}'),
            ],
            'query-input' => 'required name=search_term_string',
        ];
    }

    $webpage = [
        '@type' => 'WebPage',
        '@id' => $canonical . '#webpage',
        'url' => $canonical,
        'name' => $pageTitle,
        'isPartOf' => ['@id' => $websiteId],
        'publisher' => ['@id' => $orgId],
    ];
    if ($description !== '') {
        $webpage['description'] = $description;
    }
    if ($schemaLang !== '') {
        $webpage['inLanguage'] = $schemaLang;
    }
    $published = seo_lastmod((string)($page['created'] ?? ''));
    if ($published !== null) {
        $webpage['datePublished'] = $published;
    }
    $modifiedRaw = (string)($page['updated'] ?? '') !== ''
        ? (string)$page['updated']
        : (string)($page['created'] ?? '');
    $modified = seo_lastmod($modifiedRaw);
    if ($modified !== null) {
        $webpage['dateModified'] = $modified;
    }
    if ($image !== '') {
        $webpage['image'] = $image;
        $webpage['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $image];
    }
    if (function_exists('normalize_tags')) {
        $tags = normalize_tags($page['tags'] ?? []);
        if ($tags !== []) {
            $webpage['keywords'] = implode(', ', $tags);
        }
    }

    $data = [
        '@context' => 'https://schema.org',
        '@graph' => [$org, $website, $webpage],
    ];
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
    );
    return $json === false ? '' : $json;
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
    // Damit Crawler die Sitemap auch ohne Anmeldung in der Search Console finden.
    $lines[] = 'Sitemap: ' . url('sitemap.xml');
    return implode("\n", $lines) . "\n";
}

/** Text fuer XML: Ampersand, spitze Klammern und Anfuehrungszeichen entschaerfen. */
function seo_xml_escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Zeitstempel fuer <lastmod>: W3C-Datetime, wie Suchmaschinen sie erwarten.
 * Unbrauchbare Werte (altes Format, leer) werden zu null statt zu Unsinn.
 */
function seo_lastmod(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    $stamp = strtotime($raw);
    if ($stamp === false) {
        return null;
    }
    return date('c', $stamp);
}

/**
 * Alle Adressen fuer die Sitemap – Startseite zuerst, dann in der Reihenfolge
 * der Seitenliste. Nur veroeffentlichte Seiten; geplante und Entwuerfe sind fuer
 * Besucher 404 und haben in einer Sitemap nichts zu suchen.
 *
 * Jeder Eintrag bringt seine Sprachfassungen als xhtml:link mit. Die Liste
 * entsteht bei jedem Abruf neu aus pages.json – es gibt keine Datei, die
 * veralten koennte.
 */
function seo_sitemap_entries(?array $pages = null): array
{
    $pages = $pages ?? read_pages();
    $settings = read_settings();
    $defaultLang = (string)($settings['default_lang'] ?? 'de');
    $rootSlug = home_slug_for_lang($defaultLang, $pages) ?? '';

    $home = [];
    $rest = [];
    foreach ($pages as $slug => $page) {
        if (!is_array($page) || !page_is_publicly_visible($page, $pages)) {
            continue;
        }
        $slug = (string)$slug;
        $loc = seo_canonical_url($page, $pages);
        if ($loc === '') {
            continue;
        }
        $entry = [
            'loc' => $loc,
            'lastmod' => seo_lastmod((string)(($page['updated'] ?? '') !== '' ? $page['updated'] : ($page['created'] ?? ''))),
            'alternates' => seo_alternates($page, $pages),
        ];
        if ($slug === $rootSlug) {
            $home[] = $entry;
        } else {
            $rest[] = $entry;
        }
    }
    return array_merge($home, $rest);
}

/** Sitemap als fertiges XML. */
function seo_sitemap_xml(?array $pages = null): string
{
    $settings = read_settings();
    $defaultLang = (string)($settings['default_lang'] ?? '');
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    // Im Offline-Modus ist das Frontend gesperrt: eine leere Sitemap sagt das
    // ehrlich, statt Adressen anzubieten, die nur 503 liefern.
    if (empty($settings['site_offline'])) {
        foreach (seo_sitemap_entries($pages) as $entry) {
            $out .= '  <url>' . "\n";
            $out .= '    <loc>' . seo_xml_escape($entry['loc']) . '</loc>' . "\n";
            if ($entry['lastmod'] !== null) {
                $out .= '    <lastmod>' . seo_xml_escape($entry['lastmod']) . '</lastmod>' . "\n";
            }
            // Sprachfassungen nur, wenn es mehr als eine gibt – sonst waere der
            // Verweis nur die Seite selbst.
            if (count($entry['alternates']) > 1) {
                foreach ($entry['alternates'] as $alt) {
                    $out .= '    <xhtml:link rel="alternate" hreflang="' . seo_xml_escape((string)$alt['lang'])
                        . '" href="' . seo_xml_escape((string)$alt['href']) . '"/>' . "\n";
                }
                $defaultHref = seo_sitemap_default_href($entry['alternates'], $defaultLang);
                if ($defaultHref !== '') {
                    $out .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . seo_xml_escape($defaultHref) . '"/>' . "\n";
                }
            }
            $out .= '  </url>' . "\n";
        }
    }
    $out .= '</urlset>' . "\n";
    return $out;
}

/** Adresse fuer x-default: Standardsprache, sonst die erste Fassung. */
function seo_sitemap_default_href(array $alternates, string $defaultLang): string
{
    foreach ($alternates as $alt) {
        if ((string)$alt['lang'] === $defaultLang) {
            return (string)$alt['href'];
        }
    }
    return (string)($alternates[0]['href'] ?? '');
}

/**
 * Kopfzeilen fuer eine frisch erzeugte Textdatei: eine Stunde zwischenspeichern.
 * Die Sitzung hat vorher "nicht zwischenspeichern" gesetzt – das gilt fuer
 * angemeldete Besucher, nicht fuer Crawler.
 */
function seo_cache_headers(int $seconds = 3600): void
{
    header('Cache-Control: public, max-age=' . $seconds);
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + $seconds) . ' GMT');
    header_remove('Pragma');
}

/**
 * Sitemap ausliefern: Kopfzeilen setzen, auf "unveraendert" antworten, wenn der
 * Crawler den Stand schon kennt, sonst das XML schicken.
 */
function seo_send_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    seo_cache_headers();

    $pages = read_pages();
    $newest = 0;
    foreach ($pages as $page) {
        if (!is_array($page)) {
            continue;
        }
        $stamp = strtotime((string)(($page['updated'] ?? '') !== '' ? $page['updated'] : ($page['created'] ?? '')));
        if ($stamp !== false && $stamp > $newest) {
            $newest = $stamp;
        }
    }
    if ($newest > 0) {
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $newest) . ' GMT');
        $since = (string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
        if ($since !== '') {
            $sinceStamp = strtotime($since);
            if ($sinceStamp !== false && $sinceStamp >= $newest) {
                http_response_code(304);
                return;
            }
        }
    }
    echo seo_sitemap_xml($pages);
}
