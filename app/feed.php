<?php
declare(strict_types=1);

/**
 * RSS-2.0- und Atom-Feeds.
 *
 * Beide Feeds entstehen bei jedem Abruf frisch aus pages.json – keine zweite
 * Datei, die veralten koennte. Sie zeigen die veroeffentlichten Seiten einer
 * Sprache (Standardsprache, mit ?lang=xx auch jede andere), neueste zuerst,
 * hoechstens WW_FEED_LIMIT Stueck. Systemseiten wie das Kontaktformular
 * bleiben draussen, im Offline-Modus bleibt der Feed leer.
 */

const WW_FEED_LIMIT = 20;

/** Ist der Feed eingeschaltet? Standard an, Schalter unter Einstellungen -> Extras. */
function feed_enabled(?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    return !isset($settings['feed_enabled']) || !empty($settings['feed_enabled']);
}

/**
 * Soll der Feed-Knopf in der Werkzeugleiste erscheinen? Standard an, eigener
 * Schalter unter Einstellungen -> Darstellung. Ist der Feed selbst aus, bleibt
 * der Knopf natuerlich weg – die Feed-Adressen und die Kopfdaten sind davon
 * unabhaengig.
 */
function feed_button_enabled(?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    return feed_enabled($settings) && (!isset($settings['feed_button']) || !empty($settings['feed_button']));
}

/** Wie viele Seiten hoechstens in den Feed kommen (1–200, per Filter aenderbar). */
function feed_limit(): int
{
    $limit = WW_FEED_LIMIT;
    if (function_exists('apply_filters')) {
        $limit = apply_filters('feed_limit', $limit);
    }
    $limit = (int)$limit;
    if ($limit < 1) {
        $limit = 1;
    }
    if ($limit > 200) {
        $limit = 200;
    }
    return $limit;
}

/** Sprache des Feeds: ?lang=xx (wenn aktiv), sonst die Standardsprache. */
function feed_lang(): string
{
    $available = available_langs();
    $requested = trim((string)($_GET['lang'] ?? ''));
    if ($requested !== '' && in_array($requested, $available, true)) {
        return $requested;
    }
    $settings = read_settings();
    $default = (string)($settings['default_lang'] ?? ($available[0] ?? 'de'));
    if (in_array($default, $available, true)) {
        return $default;
    }
    return (string)($available[0] ?? 'de');
}

/**
 * Adresse eines Feeds fuer <link rel="alternate"> und Co.
 * Die Standardsprache steht ohne ?lang= da, jede andere Sprache haengt es an.
 */
function feed_href(string $type, string $lang = ''): string
{
    $href = url($type === 'atom' ? 'atom.xml' : 'feed.xml');
    $settings = read_settings();
    $default = (string)($settings['default_lang'] ?? '');
    if ($lang !== '' && $default !== '' && $lang !== $default) {
        $href .= '?lang=' . rawurlencode($lang);
    }
    return $href;
}

/** Adresse der Startseite einer Sprache (fuer <link> und das Feed selbst). */
function feed_home_url(string $lang, ?array $pages = null): string
{
    $pages = $pages ?? read_pages();
    $slug = home_slug_for_lang($lang, $pages);
    if ($slug !== null && isset($pages[$slug]) && is_array($pages[$slug])) {
        return seo_canonical_url($pages[$slug], $pages);
    }
    return url('/');
}

/**
 * Inhalte fuer Feed-Leser absolut machen: Bilder, Links und Medien mit
 * relativen Pfaden wuerden dort sonst ins Leere zeigen. Anker (#...) und
 * mailto:/tel:/javascript: bleiben unangetastet.
 */
function feed_absolutize_html(string $html): string
{
    if ($html === '') {
        return '';
    }
    $html = preg_replace_callback(
        '#\b(src|href|poster)\s*=\s*(["\'])([^"\']+)\2#i',
        static function (array $m): string {
            $raw = trim($m[3]);
            if ($raw === ''
                || str_starts_with($raw, '#')
                || preg_match('#^(?:mailto|tel|sms|javascript|data|about):#i', $raw)
            ) {
                return $m[0];
            }
            $absolute = seo_absolute_url($raw);
            if ($absolute === '') {
                return $m[0];
            }
            return $m[1] . '=' . $m[2] . htmlspecialchars($absolute, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[2];
        },
        $html
    );
    return $html ?? '';
}

/** Text fuer den Inhalt eines CDATA-Abschnitts entschaerfen ("]]>" aufteilen). */
function feed_cdata(string $text): string
{
    return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $text) . ']]>';
}

/** Gemeinsame Angaben zum Feed: Titel, Beschreibung, Sprachkennung. */
function feed_meta(string $lang, array $settings): array
{
    $title = trim((string)($settings['site_title'] ?? ''));
    if ($title === '') {
        $title = 'WikiWise CMS';
    }
    $description = trim((string)($settings['site_slogan'] ?? ''));
    if ($description === '') {
        $description = $title;
    }
    return [
        'title' => $title,
        'description' => $description,
        'lang' => seo_schema_lang($lang),
    ];
}

/**
 * Seiten fuer den Feed, neueste zuerst.
 *
 * Jede Seite bringt Titel, kanonische Adresse, Beschreibung (Fallback wie im
 * Frontend), Inhalt mit absoluten Adressen, Schlagworte sowie Erstell- und
 * Aenderungsdatum mit. Entwuerfe, geplante Seiten und Systemseiten fehlen.
 */
function feed_items(?array $pages = null, ?string $lang = null): array
{
    $pages = $pages ?? read_pages();
    $settings = read_settings();
    $lang = $lang ?? feed_lang();
    if (!empty($settings['site_offline'])) {
        return [];
    }
    $items = [];
    foreach ($pages as $slug => $page) {
        if (!is_array($page) || !page_is_publicly_visible($page, $pages)) {
            continue;
        }
        if ((string)($page['lang'] ?? '') !== $lang) {
            continue;
        }
        if ((string)($page['system'] ?? '') !== '') {
            continue;
        }
        $slug = (string)$slug;
        $link = seo_canonical_url($page, $pages);
        if ($link === '') {
            continue;
        }
        $updatedRaw = (string)(($page['updated'] ?? '') !== '' ? $page['updated'] : ($page['created'] ?? ''));
        $updated = strtotime($updatedRaw);
        $created = strtotime((string)($page['created'] ?? ''));
        if ($updated === false) {
            $updated = $created !== false ? $created : 0;
        }
        if ($created === false) {
            $created = $updated;
        }
        $title = trim((string)($page['title'] ?? ''));
        if ($title === '') {
            $title = $slug;
        }
        $tags = function_exists('normalize_tags') ? normalize_tags($page['tags'] ?? []) : [];
        $items[] = [
            'slug' => $slug,
            'title' => $title,
            'link' => $link,
            'description' => seo_description($page, $settings),
            'content' => feed_absolutize_html(content_upload_urls_absolute((string)($page['content'] ?? ''))),
            'tags' => array_values(is_array($tags) ? $tags : []),
            'published' => $created > 0 ? $created : $updated,
            'updated' => $updated,
        ];
    }
    usort($items, static function (array $a, array $b): int {
        if ($a['updated'] !== $b['updated']) {
            return $b['updated'] <=> $a['updated'];
        }
        return strcmp((string)$a['slug'], (string)$b['slug']);
    });
    return array_slice($items, 0, feed_limit());
}

/** RSS-2.0-Feed als fertiges XML. */
function feed_rss_xml(?array $pages = null, ?string $lang = null): string
{
    $settings = read_settings();
    $lang = $lang ?? feed_lang();
    $pages = $pages ?? read_pages();
    $items = feed_items($pages, $lang);
    $meta = feed_meta($lang, $settings);
    $home = feed_home_url($lang, $pages);
    $self = feed_href('rss', $lang);

    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">' . "\n";
    $out .= '  <channel>' . "\n";
    $out .= '    <title>' . seo_xml_escape($meta['title']) . '</title>' . "\n";
    $out .= '    <link>' . seo_xml_escape($home) . '</link>' . "\n";
    $out .= '    <description>' . seo_xml_escape($meta['description']) . '</description>' . "\n";
    if ($meta['lang'] !== '') {
        $out .= '    <language>' . seo_xml_escape($meta['lang']) . '</language>' . "\n";
    }
    if ($items !== []) {
        $newest = max(array_map(static fn(array $item): int => (int)$item['updated'], $items));
        if ($newest > 0) {
            $out .= '    <lastBuildDate>' . seo_xml_escape(date(DATE_RSS, $newest)) . '</lastBuildDate>' . "\n";
        }
    }
    $out .= '    <atom:link href="' . seo_xml_escape($self) . '" rel="self" type="application/rss+xml"/>' . "\n";
    foreach ($items as $item) {
        $out .= '    <item>' . "\n";
        $out .= '      <title>' . seo_xml_escape((string)$item['title']) . '</title>' . "\n";
        $out .= '      <link>' . seo_xml_escape((string)$item['link']) . '</link>' . "\n";
        $out .= '      <guid isPermaLink="true">' . seo_xml_escape((string)$item['link']) . '</guid>' . "\n";
        $out .= '      <pubDate>' . seo_xml_escape(date(DATE_RSS, (int)$item['published'])) . '</pubDate>' . "\n";
        if ((string)$item['description'] !== '') {
            $out .= '      <description>' . seo_xml_escape((string)$item['description']) . '</description>' . "\n";
        }
        if ((string)$item['content'] !== '') {
            $out .= '      <content:encoded>' . feed_cdata((string)$item['content']) . '</content:encoded>' . "\n";
        }
        foreach ((array)$item['tags'] as $tag) {
            $out .= '      <category>' . seo_xml_escape((string)$tag) . '</category>' . "\n";
        }
        $out .= '    </item>' . "\n";
    }
    $out .= '  </channel>' . "\n";
    $out .= '</rss>' . "\n";
    return $out;
}

/** Atom-1.0-Feed als fertiges XML. */
function feed_atom_xml(?array $pages = null, ?string $lang = null): string
{
    $settings = read_settings();
    $lang = $lang ?? feed_lang();
    $pages = $pages ?? read_pages();
    $items = feed_items($pages, $lang);
    $meta = feed_meta($lang, $settings);
    $home = feed_home_url($lang, $pages);
    $self = feed_href('atom', $lang);
    $updated = $items !== []
        ? max(array_map(static fn(array $item): int => (int)$item['updated'], $items))
        : time();

    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $out .= '<feed xmlns="http://www.w3.org/2005/Atom"'
        . ($meta['lang'] !== '' ? ' xml:lang="' . seo_xml_escape($meta['lang']) . '"' : '') . '>' . "\n";
    $out .= '  <title>' . seo_xml_escape($meta['title']) . '</title>' . "\n";
    $out .= '  <id>' . seo_xml_escape($self) . '</id>' . "\n";
    $out .= '  <updated>' . seo_xml_escape(date('c', $updated)) . '</updated>' . "\n";
    $out .= '  <link rel="self" type="application/atom+xml" href="' . seo_xml_escape($self) . '"/>' . "\n";
    $out .= '  <link rel="alternate" type="text/html" href="' . seo_xml_escape($home) . '"/>' . "\n";
    $out .= '  <subtitle>' . seo_xml_escape($meta['description']) . '</subtitle>' . "\n";
    $out .= '  <author><name>' . seo_xml_escape($meta['title']) . '</name></author>' . "\n";
    foreach ($items as $item) {
        $out .= '  <entry>' . "\n";
        $out .= '    <title>' . seo_xml_escape((string)$item['title']) . '</title>' . "\n";
        $out .= '    <id>' . seo_xml_escape((string)$item['link']) . '</id>' . "\n";
        $out .= '    <link rel="alternate" type="text/html" href="' . seo_xml_escape((string)$item['link']) . '"/>' . "\n";
        $out .= '    <published>' . seo_xml_escape(date('c', (int)$item['published'])) . '</published>' . "\n";
        $out .= '    <updated>' . seo_xml_escape(date('c', (int)$item['updated'])) . '</updated>' . "\n";
        if ((string)$item['description'] !== '') {
            $out .= '    <summary>' . seo_xml_escape((string)$item['description']) . '</summary>' . "\n";
        }
        if ((string)$item['content'] !== '') {
            $out .= '    <content type="html">' . seo_xml_escape((string)$item['content']) . '</content>' . "\n";
        }
        foreach ((array)$item['tags'] as $tag) {
            $out .= '    <category term="' . seo_xml_escape((string)$tag) . '"/>' . "\n";
        }
        $out .= '  </entry>' . "\n";
    }
    $out .= '</feed>' . "\n";
    return $out;
}

/**
 * Feed ausliefern: Kopfzeilen setzen, auf "unveraendert" antworten, wenn der
 * Leser den Stand schon kennt, sonst das XML schicken.
 */
function feed_send(string $type): void
{
    $atom = $type === 'atom';
    header('Content-Type: ' . ($atom ? 'application/atom+xml' : 'application/rss+xml') . '; charset=utf-8');
    seo_cache_headers();

    $pages = read_pages();
    $lang = feed_lang();
    $newest = 0;
    foreach (feed_items($pages, $lang) as $item) {
        $stamp = (int)$item['updated'];
        if ($stamp > $newest) {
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
    echo $atom ? feed_atom_xml($pages, $lang) : feed_rss_xml($pages, $lang);
}
