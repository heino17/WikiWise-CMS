<?php
declare(strict_types=1);

/**
 * Demo-Daten: eine eingerichtete Installation als Archiv weitergeben und in
 * eine andere Installation einspielen.
 *
 * Ein Demo-Archiv ist ein normales Backup-Archiv (pages.json, menus.json,
 * settings.json, uploads/) mit einer zusaetzlichen demo.json im Wurzel-
 * verzeichnis. Diese Markierung entscheidet beim Import:
 * - Benutzerkonten bleiben unangetastet, ein users.json ist nicht noetig,
 * - Seiten, Menues, Marke (Titel, Slogan, Logo) und Aussehen kommen aus der
 *   Demo, Sprache und Betrieb bleiben beim Anwender,
 * - der vorhandene Stand wird vorher automatisch als Snapshot gesichert.
 */

const WW_DEMO_FORMAT = 1;
const WW_DEMO_META_FILE = 'demo.json';
const WW_DEMO_LIBRARY_DIR = 'demos';

/**
 * Ordner mit mitgelieferten Demo-Archiven (im Repo, per HTTP abrufbar).
 */
function demo_library_dir(): string
{
    return ROOT . '/' . WW_DEMO_LIBRARY_DIR;
}

/**
 * Dateinamen, die in der Demo-Bibliothek erlaubt sind. Bewusst eng: keine
 * Unterordner, keine Punktdateien, keine fremden Endungen.
 */
function demo_library_name_valid(string $name): bool
{
    return (bool)preg_match('/^[\pL\pN][\pL\pN._-]*\.zip$/u', $name);
}

/**
 * Liest Titel und Umfang aus demo.json, ohne das Archiv zu entpacken.
 */
function demo_library_meta(string $path): ?array
{
    if (!backup_zip_available() || !is_file($path)) {
        return null;
    }
    $zip = new ZipArchive();
    if (@$zip->open($path) !== true) {
        return null;
    }
    $raw = $zip->getFromName(WW_DEMO_META_FILE);
    $zip->close();
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $meta = json_decode($raw, true);
    return demo_meta_is_valid($meta) ? $meta : null;
}

/**
 * Alle brauchbaren Demo-Archive aus dem Ordner, alphabetisch nach Titel.
 * Dateien ohne gueltige demo.json werden stillschweigend ignoriert.
 */
function demo_library_list(): array
{
    $dir = demo_library_dir();
    if (!is_dir($dir)) {
        return [];
    }
    $items = [];
    foreach (scandir($dir) ?: [] as $entry) {
        if (!demo_library_name_valid($entry)) {
            continue;
        }
        $path = $dir . '/' . $entry;
        if (!is_file($path) || is_link($path)) {
            continue;
        }
        $meta = demo_library_meta($path);
        if ($meta === null) {
            continue;
        }
        $title = trim((string)($meta['title'] ?? ''));
        $items[] = [
            'file' => $entry,
            // Dateiname ohne .zip – das ist die Kennung, die der Anwender im
            // Ordner sieht, und sprechender als ein Titel aus demo.json.
            'name' => (string)preg_replace('/\.zip$/i', '', $entry),
            'title' => $title !== '' ? $title : $entry,
            'pages' => (int)($meta['pages'] ?? 0),
            'version' => (string)($meta['version'] ?? ''),
            'theme' => trim((string)($meta['theme'] ?? '')),
            'bytes' => (int)@filesize($path),
        ];
    }
    usort($items, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    return $items;
}

/**
 * Sicherer Pfad zu einer gewaehlten Demo-Datei, sonst NULL.
 */
function demo_library_path(string $file): ?string
{
    if (!demo_library_name_valid($file)) {
        return null;
    }
    $base = realpath(demo_library_dir());
    if ($base === false) {
        return null;
    }
    $real = realpath($base . '/' . $file);
    if ($real === false || !is_file($real)) {
        return null;
    }
    if (!str_starts_with($real, $base . DIRECTORY_SEPARATOR)) {
        return null;
    }
    return $real;
}

/**
 * Einstellungen, die eine Demo mitbringt.
 *
 * Die Marke (Titel, Slogan, Logo) gehoert dazu: eine Demo ohne eigenen Namen
 * traegt nicht die Handschrift der Beispielseite. Betriebliches wie
 * Offline-Schalter, Cookie-Hinweis und Sprachen bleibt beim Anwender.
 */
function demo_settings_keys(): array
{
    return [
        'site_title', 'site_slogan',
        'site_logo', 'site_logo_enabled', 'site_logo_position', 'site_logo_max_height',
        'theme', 'palette', 'dark_mode', 'custom_base', 'custom_light', 'custom_dark',
        'bg_light', 'bg_light_opacity', 'bg_dark', 'bg_dark_opacity',
        'header_bg_light', 'header_bg_light_opacity', 'header_bg_dark', 'header_bg_dark_opacity',
        'header_nav_sidebar',
        'texture_header', 'texture_dots', 'sticky_header', 'show_page_title', 'pager_enabled',
        'sidebar_enabled', 'sidebar_auto_open', 'sidebar_width', 'page_width', 'site_width', 'lightbox_loose_images', 'page_fade_ms', 'page_fade_delay_ms',
    ];
}

/**
 * Text auf eine Laenge kuerzen, ohne UTF-8 zu zerlegen.
 *
 * Wichtig fuer Titel mit Emoji: ein byteweises substr() wuerde aus
 * "🐦‍🔥 WikiWise CMS" kaputte Zeichen machen. mb_substr() schneidet an
 * Zeichen- und nicht an Byte-Grenzen.
 */
function demo_clip_text(string $value, int $max): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }
    return substr($value, 0, $max);
}

function demo_meta_is_valid(mixed $meta): bool
{
    return is_array($meta)
        && (string)($meta['kind'] ?? '') === 'demo'
        && (int)($meta['format'] ?? 0) === WW_DEMO_FORMAT;
}

/**
 * Liest demo.json aus einem entpackten Archiv. Liefert NULL, wenn die Datei
 * fehlt, und FALSE, wenn sie vorhanden, aber unbrauchbar ist.
 */
function demo_meta_from_dir(string $dir): array|false|null
{
    $path = rtrim($dir, DIRECTORY_SEPARATOR) . '/' . WW_DEMO_META_FILE;
    if (!is_file($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return false;
    }
    $decoded = json_decode($raw, true);
    return demo_meta_is_valid($decoded) ? $decoded : false;
}

/**
 * Absolute Upload-Adressen aus einem fremden Standort auf die eigene
 * Installation umschreiben.
 *
 * Bilder, Audio und Video werden im Editor mit voller Adresse gespeichert
 * (z.B. http://localhost/cms-wikiwise/data/uploads/...). Wird eine Demo an
 * einer anderen Adresse oder in einem anderen Ordner eingespielt, waeren
 * diese Verweise kaputt. Umgeschrieben wird nur, wenn die Datei im Archiv
 * wirklich liegt – fremde Adressen bleiben unangetastet.
 *
 * @param string[] $uploadPaths Pfade relativ zu data/uploads/ (z.B. gallery/x.webp)
 */
function demo_rewrite_upload_urls(string $html, array $uploadPaths): string
{
    if ($html === '' || $uploadPaths === [] || stripos($html, 'data/uploads/') === false) {
        return $html;
    }
    $lookup = [];
    foreach ($uploadPaths as $path) {
        $clean = ltrim(str_replace('\\', '/', (string)$path), '/');
        if ($clean === '') {
            continue;
        }
        $lookup[$clean] = $clean;
        $decoded = rawurldecode($clean);
        if ($decoded !== $clean) {
            $lookup[$decoded] = $clean;
        }
    }
    return (string)preg_replace_callback(
        '~(?:https?:)?//[^"\'\s<>()]+?/data/uploads/([^"\'\s<>()?#\\\\]+)~i',
        static function (array $m) use ($lookup): string {
            $rel = $m[1];
            $key = $lookup[$rel] ?? $lookup[rawurldecode($rel)] ?? null;
            if ($key === null) {
                return $m[0];
            }
            $encoded = implode('/', array_map('rawurlencode', explode('/', $key)));
            return url('data/uploads/' . $encoded);
        },
        $html
    );
}

/**
 * Dateiname aus dem Theme ableiten: wikiwise-demo-<theme>.
 */
function demo_export_default_name(string $theme): string
{
    $theme = strtolower(trim($theme));
    $theme = preg_replace('~[^a-z0-9_-]+~', '-', $theme) ?? 'default';
    $theme = trim($theme, '-_');
    return 'wikiwise-demo-' . ($theme !== '' ? $theme : 'default');
}

/**
 * Demo-Namen bereinigen: erlaubt sind Buchstaben, Ziffern, Punkt, Unterstrich
 * und Minus (wie bei den Dateinamen im Ordner demos/). Ein angehaengtes
 * ".zip" wird entfernt; faellt der Name weg, gilt wikiwise-demo-<theme>.
 */
function demo_export_sanitize_name(string $name, string $theme = 'default'): string
{
    $name = trim($name);
    $name = preg_replace('~\.zip$~i', '', $name) ?? $name;
    $name = basename(str_replace('\\', '/', $name));
    if (class_exists('Normalizer')) {
        $norm = \Normalizer::normalize($name, \Normalizer::FORM_C);
        if (is_string($norm) && $norm !== '') {
            $name = $norm;
        }
    }
    // Buchstaben (inkl. Umlaute) statt nur ASCII: "Dünen" bleibt "Dünen".
    $name = preg_replace('~[^\pL\pN._-]+~u', '-', $name) ?? '';
    $name = preg_replace('~-{2,}~', '-', $name) ?? $name;
    $name = trim($name, '-._');
    if (function_exists('mb_strlen') && mb_strlen($name, 'UTF-8') > 80) {
        $name = mb_substr($name, 0, 80, 'UTF-8');
    } elseif (strlen($name) > 80) {
        $name = substr($name, 0, 80);
    }
    $name = rtrim($name, '-._');
    return $name !== '' ? $name : demo_export_default_name($theme);
}

/**
 * Alle Dateien unter data/uploads/ als Pfad relativ zu uploads/ => Bytes.
 * Dotfiles und Symlinks bleiben draussen, genau wie beim Demo-Export.
 *
 * @return array<string,array{bytes:int}>
 */
function demo_upload_files(): array
{
    $base = DATA_DIR . '/uploads';
    if (!is_dir($base)) {
        return [];
    }
    $files = [];
    $walk = static function (string $dir, string $prefix) use (&$walk, &$files): void {
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '' || $entry[0] === '.') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_link($path)) {
                continue;
            }
            $rel = $prefix === '' ? $entry : ($prefix . '/' . $entry);
            if (is_dir($path)) {
                $walk($path, $rel);
                continue;
            }
            if (is_file($path)) {
                $files[$rel] = ['bytes' => (int)filesize($path)];
            }
        }
    };
    $walk($base, '');
    return $files;
}

/**
 * Uploads, auf die die uebergebenen Seiten (Inhalt oder Portfolio-Ordner)
 * oder die Bild-Einstellungen verweisen (Pfade relativ zu data/uploads/).
 *
 * @return array<int,string>
 */
function demo_used_upload_keys(array $pages, array $settings): array
{
    $used = [];
    foreach ($pages as $page) {
        if (!is_array($page)) {
            continue;
        }
        // Portfolio-Galerieordner: Bilder, die nur ueber `portfolio_folder`
        // referenziert sind (nicht im Inhalt), muessen mitwandern.
        if (function_exists('portfolio_folder_upload_keys')) {
            foreach (portfolio_folder_upload_keys($page) as $key) {
                $used[$key] = true;
            }
        }
        $content = (string)($page['content'] ?? '');
        if ($content === '' || stripos($content, 'data/uploads/') === false) {
            continue;
        }
        if (preg_match_all('~data/uploads/([^"\'\\s<>)?#\\\\]+)~i', $content, $m)) {
            foreach ($m[1] as $raw) {
                $key = upload_usage_key_from_path((string)$raw);
                if ($key !== '') {
                    $used[$key] = true;
                }
            }
        }
    }
    foreach (['site_logo', 'bg_light', 'bg_dark', 'header_bg_light', 'header_bg_dark'] as $field) {
        $key = upload_usage_key_from_path(trim((string)($settings[$field] ?? '')));
        if ($key !== '') {
            $used[$key] = true;
        }
    }
    return array_keys($used);
}

/**
 * Vorschau fuer den Demo-Export: Theme, Seitenzahl, Dateigroessen und die
 * groessten Uploads, damit man vor dem Export sieht, was im Archiv landet.
 */
function demo_export_preview(): array
{
    $settings = read_settings();
    $rawPages = read_pages();
    $pages = [];
    foreach ($rawPages as $slug => $page) {
        if (!is_array($page)) {
            continue;
        }
        if ((string)($page['system'] ?? '') !== '') {
            continue;
        }
        $pages[(string)$slug] = $page;
    }

    $theme = active_theme();
    $allFiles = demo_upload_files();
    $usedKeys = array_flip(demo_used_upload_keys($pages, $settings));
    $usedFiles = array_intersect_key($allFiles, $usedKeys);

    $sorted = $allFiles;
    uasort($sorted, static fn(array $a, array $b): int => $b['bytes'] <=> $a['bytes']);
    $top = [];
    foreach (array_slice($sorted, 0, 5, true) as $rel => $info) {
        $top[] = [
            'name' => (string)$rel,
            'bytes' => (int)$info['bytes'],
            'used' => isset($usedKeys[$rel]),
        ];
    }

    return [
        'name' => demo_export_default_name($theme),
        'theme' => $theme,
        'pages' => count($pages),
        'system_pages' => max(0, count($rawPages) - count($pages)),
        'used_files' => count($usedFiles),
        'used_bytes' => array_sum(array_column($usedFiles, 'bytes')),
        'all_files' => count($allFiles),
        'all_bytes' => array_sum(array_column($allFiles, 'bytes')),
        'top' => $top,
    ];
}

/**
 * README-Seiten, die der Demo-Abgleich aktualisiert: Slug der Seite =>
 * Datei im Installationsordner und Sprache fuer neu anzulegende Seiten.
 * Titel, Sprache, Status und Menue vorhandener Seiten bleiben unangetastet.
 */
function demo_readme_sync_targets(): array
{
    return [
        'cms-readme' => ['file' => 'README.md', 'lang' => 'de'],
        'readme-features' => ['file' => 'README_features.md', 'lang' => 'de'],
        'cms-readme-en' => ['file' => 'README.en.md', 'lang' => 'en'],
        'readme-features-en' => ['file' => 'README_features.en.md', 'lang' => 'en'],
    ];
}

/** Dateiname eines Abgleich-Ziels (auch fuer alte String-Eintraege). */
function demo_readme_target_file(mixed $target): string
{
    if (is_array($target)) {
        return (string)($target['file'] ?? '');
    }
    return (string)$target;
}

/** Pfad einer README-Quelldatei im Installationsordner, sonst NULL. */
function demo_readme_source_path(string $file): ?string
{
    $path = ROOT . '/' . $file;
    return (is_file($path) && is_readable($path)) ? $path : null;
}

/**
 * Ordner fuer zwischengespeicherte GitHub-Kopien der README-Dateien.
 * Liegt im Datenordner (dort darf der Webserver schreiben) und nicht im
 * Installationsordner, damit dort keine Dateien mit fremdem Besitzer entstehen.
 */
function demo_readme_cache_dir(): string
{
    return DATA_DIR . '/readme-cache';
}

/** Pfad der zwischengespeicherten README-Datei, sonst NULL. */
function demo_readme_cache_path(string $file): ?string
{
    $path = demo_readme_cache_dir() . '/' . basename($file);
    return (is_file($path) && is_readable($path)) ? $path : null;
}

/** Rohtext einer README-Datei im Datenordner ablegen; true bei Erfolg. */
function demo_readme_cache_store(string $file, string $raw): bool
{
    $dir = demo_readme_cache_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }
    $target = $dir . '/' . basename($file);
    $written = @file_put_contents($target, $raw, LOCK_EX);
    return $written === strlen($raw);
}

/**
 * Basis-Adresse fuer die README-Dateien auf GitHub. Das Repo ist oeffentlich,
 * daher braucht der Abruf keine Zugangsdaten. Per Filter
 * demo_readme_github_base laesst sich eine andere Adresse setzen (leer
 * schaltet den Abruf ab); GitHub wird nur genutzt, wenn die Datei nicht im
 * Installationsordner liegt.
 */
function demo_readme_remote_base(): string
{
    $base = 'https://raw.githubusercontent.com/heino17/WikiWise-CMS/main/';
    if (function_exists('apply_filters')) {
        $filtered = apply_filters('demo_readme_github_base', $base);
        $base = is_string($filtered) ? trim($filtered) : '';
    }
    if ($base === '' || !preg_match('~^https?://~i', $base)) {
        return '';
    }
    return rtrim($base, '/') . '/';
}

/** Rohinhalt einer README-Datei von GitHub, NULL wenn nicht erreichbar. */
function demo_readme_remote_text(string $file): ?string
{
    $file = basename($file);
    if ($file === '' || strpos($file, '.') === false) {
        return null;
    }
    $base = demo_readme_remote_base();
    if ($base === '') {
        return null;
    }
    $url = $base . rawurlencode($file);
    $limit = 2 * 1024 * 1024;
    $userAgent = 'WikiWise-CMS/' . (defined('WIKIWISE_VERSION') ? (string)WIKIWISE_VERSION : 'dev') . ' (README-Sync)';
    $raw = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_HTTPHEADER => ['Accept: text/plain'],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if (is_string($body) && $code === 200 && $body !== '' && strlen($body) <= $limit) {
            $raw = $body;
        }
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 8,
                'follow_location' => 1,
                'max_redirects' => 3,
                'ignore_errors' => false,
                'header' => 'User-Agent: ' . $userAgent . "\r\nAccept: text/plain\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $context, 0, $limit + 1);
        if (is_string($body) && $body !== '' && strlen($body) <= $limit) {
            $raw = $body;
        }
    }

    return $raw;
}

/**
 * Basis-Adresse fuer GitHub-Links auf Repo-Dateien, die keine CMS-Seite
 * haben (etwa SECURITY.md). Per Filter demo_readme_github_blob_base aenderbar.
 */
function demo_readme_github_blob_base(): string
{
    $base = 'https://github.com/heino17/WikiWise-CMS/blob/main/';
    if (function_exists('apply_filters')) {
        $filtered = apply_filters('demo_readme_github_blob_base', $base);
        $base = is_string($filtered) ? trim($filtered) : '';
    }
    if ($base === '' || !preg_match('~^https?://~i', $base)) {
        return '';
    }
    return rtrim($base, '/') . '/';
}

/**
 * Relative Links auf Markdown-Dateien in konvertierten README-Seiten umbiegen:
 * - Ziele mit passender CMS-Seite werden zu Seitenlinks (die beiden
 *   README-Seiten des Abgleichs sowie veroeffentlichte Seiten mit passendem Slug),
 * - uebrige .md-Dateien zeigen auf das GitHub-Repo,
 * - Anker, externe Links und andere Dateien bleiben unveraendert.
 */
function demo_readme_rewrite_links(string $html, ?array $pages = null): string
{
    if (stripos($html, '.md') === false) {
        return $html;
    }
    $pageSlugs = [];
    foreach (($pages ?? read_pages()) as $key => $page) {
        if (!is_array($page)) {
            continue;
        }
        if (function_exists('page_is_published') && !page_is_published($page)) {
            continue;
        }
        $slug = (string)($page['slug'] ?? $key);
        if ($slug !== '') {
            $pageSlugs[strtolower($slug)] = $slug;
        }
    }
    $targets = [];
    foreach (demo_readme_sync_targets() as $slug => $target) {
        $file = demo_readme_target_file($target);
        if ($file !== '') {
            $targets[strtolower($file)] = (string)$slug;
        }
    }
    $blobBase = demo_readme_github_blob_base();

    return preg_replace_callback('/<a\b[^>]*>/i', static function (array $tag) use ($pageSlugs, $targets, $blobBase): string {
        $open = $tag[0];
        return preg_replace_callback('/(?<=\s)href="([^"]*)"/i', static function (array $match) use ($pageSlugs, $targets, $blobBase): string {
            $href = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($href === '' || $href[0] === '#' || $href[0] === '/' || preg_match('~^[a-z][a-z0-9+.-]*:~i', $href)) {
                return $match[0];
            }
            $cut = strcspn($href, '#?');
            $path = substr($href, 0, $cut);
            $suffix = substr($href, $cut);
            if (strlen($path) < 4 || strtolower(substr($path, -3)) !== '.md') {
                return $match[0];
            }
            $clean = preg_replace('~^(?:\./)+~', '', $path) ?? $path;
            $lookup = strtolower(rawurldecode($clean));
            $target = $targets[$lookup] ?? null;
            if ($target === null) {
                $candidate = basename($lookup);
                $candidate = str_replace('_', '-', substr($candidate, 0, -3));
                if ($candidate !== '' && isset($pageSlugs[$candidate])) {
                    $target = $pageSlugs[$candidate];
                }
            }
            if ($target !== null) {
                return 'href="' . ww_markdown_attr($target . $suffix) . '"';
            }
            if ($blobBase === '') {
                return $match[0];
            }
            return 'href="' . ww_markdown_attr($blobBase . $clean . $suffix) . '"';
        }, $open, 1);
    }, $html);
}

/**
 * README-Markdown in HTML wandeln; NULL bei fehlender/unlesbarer Datei.
 * Reihenfolge: Datei im Installationsordner (dort liegt sie nach jedem
 * Deploy auf dem aktuellen Stand), GitHub, zuletzt die zwischengespeicherte
 * GitHub-Kopie in data/readme-cache/. Eine fehlende lokale Datei wird bewusst
 * nicht in den Installationsordner geschrieben – der gehoert dem Deploy, und
 * der Webserver soll dort keine Dateien mit fremdem Besitzer anlegen.
 * $source enthaelt danach 'local', 'github' oder 'cache'; $savedCache meldet,
 * ob die GitHub-Kopie im Datenordner gespeichert wurde.
 */
function demo_readme_source_html(string $file, ?string &$source = null, ?bool &$savedCache = null): ?string
{
    $source = null;
    $savedCache = false;
    $limit = 2 * 1024 * 1024;
    $raw = null;
    $path = demo_readme_source_path($file);
    if ($path !== null) {
        $localRaw = @file_get_contents($path, false, null, 0, $limit + 1);
        if (is_string($localRaw) && $localRaw !== '' && strlen($localRaw) <= $limit) {
            $raw = $localRaw;
            $source = 'local';
        }
    }
    if ($raw === null) {
        $remoteRaw = demo_readme_remote_text($file);
        if ($remoteRaw !== null) {
            $raw = $remoteRaw;
            $source = 'github';
            $savedCache = demo_readme_cache_store($file, $remoteRaw);
        }
    }
    if ($raw === null) {
        $cachePath = demo_readme_cache_path($file);
        if ($cachePath !== null) {
            $cacheRaw = @file_get_contents($cachePath, false, null, 0, $limit + 1);
            if (is_string($cacheRaw) && $cacheRaw !== '' && strlen($cacheRaw) <= $limit) {
                $raw = $cacheRaw;
                $source = 'cache';
            }
        }
    }
    if ($raw === null) {
        return null;
    }
    $text = ww_markdown_normalize_text($raw);
    if ($text === null || strpos($text, "\0") !== false) {
        return null;
    }
    $html = ww_markdown_to_html($text);
    if ($html === '' || sanitize_page_html($html) === '') {
        return null;
    }
    return $html;
}

/** Titel fuer eine neu anzulegende README-Seite. */
function demo_readme_page_title(string $slug, ?string $lang = null): string
{
    $key = str_starts_with($slug, 'readme-features') ? 'readme_sync_page_title_features' : 'readme_sync_page_title_cms';
    return t($key, $lang);
}

/**
 * Zustand der README-Seiten fuer die Anzeige (Datei da, Seite da, aktuell?).
 * Fuer die Anzeige wird nur der Zeitstempel verglichen; beim Klick zaehlt
 * der tatsaechliche Inhalt.
 */
function demo_readme_sync_status(): array
{
    $pages = read_pages();
    $out = [];
    foreach (demo_readme_sync_targets() as $slug => $target) {
        $file = demo_readme_target_file($target);
        $path = demo_readme_source_path($file);
        $cachePath = demo_readme_cache_path($file);
        $page = null;
        if (isset($pages[$slug]) && is_array($pages[$slug])) {
            $page = $pages[$slug];
        } else {
            foreach ($pages as $key => $candidate) {
                if (is_array($candidate) && (string)($candidate['slug'] ?? $key) === $slug) {
                    $page = $candidate;
                    break;
                }
            }
        }
        $remote = demo_readme_remote_base() !== '';
        $sourceTime = ($path !== null) ? (int)@filemtime($path) : 0;
        $updated = $page !== null ? (int)strtotime((string)($page['updated'] ?? '')) : 0;
        $upToDate = false;
        if ($page !== null) {
            // Ohne lokale Datei kaeme die Quelle aus GitHub; ein Netzabruf
            // nur fuer die Anzeige waere unnoetig langsam.
            $upToDate = $path !== null ? ($updated > 0 && $sourceTime <= $updated) : true;
        }
        $out[] = [
            'slug' => $slug,
            'file' => $file,
            'local_exists' => $path !== null,
            'cache_exists' => $cachePath !== null,
            'source_exists' => $path !== null || $cachePath !== null || $remote,
            'page_exists' => $page !== null,
            'up_to_date' => $upToDate,
        ];
    }
    return $out;
}

/**
 * README-Seiten aktualisieren und fehlende Seiten anlegen.
 *
 * Quelle ist zuerst die Datei im Installationsordner, sonst GitHub; ist
 * GitHub nicht erreichbar, die zwischengespeicherte Kopie in data/.
 * Rueckgabe: ok, updated, created, unchanged, missing (Dateien), errors,
 * github, cached, cache_failed, cache_fallback.
 */
function demo_readme_sync(): array
{
    $result = [
        'ok' => true,
        'updated' => [],
        'created' => [],
        'unchanged' => [],
        'missing' => [],
        'errors' => [],
        'github' => [],
        'cached' => [],
        'cache_failed' => [],
        'cache_fallback' => [],
    ];
    $pages = read_pages();
    $settings = read_settings();
    $defaultLang = trim((string)($settings['default_lang'] ?? 'de'));
    if ($defaultLang === '') {
        $defaultLang = 'de';
    }
    $maxOrder = 0;
    foreach ($pages as $candidate) {
        if (is_array($candidate)) {
            $maxOrder = max($maxOrder, (int)($candidate['order'] ?? 0));
        }
    }
    $saved = [];
    $now = now_iso();

    foreach (demo_readme_sync_targets() as $slug => $target) {
        $file = demo_readme_target_file($target);
        $targetLang = is_array($target) ? trim((string)($target['lang'] ?? '')) : '';
        $lang = $targetLang !== '' ? $targetLang : $defaultLang;
        $source = null;
        $savedCache = false;
        $html = demo_readme_source_html($file, $source, $savedCache);
        if ($html === null) {
            $result['missing'][] = $file;
            continue;
        }
        if ($source === 'github') {
            // Ohne Datei im Installationsordner kommt der Inhalt von GitHub;
            // der dortige Stand kann aelter sein als erwartet. Die Kopie
            // landet im Datenordner, nicht im Installationsordner.
            $result['github'][] = $file;
            if ($savedCache) {
                $result['cached'][] = $file;
            } else {
                $result['cache_failed'][] = $file;
            }
        } elseif ($source === 'cache') {
            // GitHub nicht erreichbar, zuletzt geholte Kopie verwendet.
            $result['cache_fallback'][] = $file;
        }

        $key = null;
        if (isset($pages[$slug]) && is_array($pages[$slug])) {
            $key = $slug;
        } else {
            foreach ($pages as $candidateKey => $candidate) {
                if (is_array($candidate) && (string)($candidate['slug'] ?? $candidateKey) === $slug) {
                    $key = (string)$candidateKey;
                    break;
                }
            }
        }

        $newContent = sanitize_page_html(demo_readme_rewrite_links($html, $pages));
        if ($newContent === '') {
            $result['errors'][] = $file;
            continue;
        }

        if ($key === null) {
            $title = demo_readme_page_title($slug, $lang);
            $maxOrder++;
            $pages[$slug] = [
                'title' => $title,
                'slug' => $slug,
                'lang' => $lang,
                'translations' => [],
                'content' => $newContent,
                'tags' => [],
                'status' => 'published',
                'show_title' => 'default',
                'show_in_header' => false,
                'show_in_sidebar' => false,
                'show_in_footer' => false,
                'in_menu' => false,
                'menu_label' => $title,
                'order' => $maxOrder,
                'parent' => null,
                'created' => $now,
                'updated' => $now,
            ];
            $saved[] = ['key' => $slug, 'old' => null];
            $result['created'][] = $slug;
            continue;
        }

        $existing = $pages[$key];
        if ($newContent === (string)($existing['content'] ?? '')) {
            $result['unchanged'][] = $slug;
            continue;
        }

        $updatedPage = $existing;
        $updatedPage['content'] = $newContent;
        $updatedPage['updated'] = $now;
        $pages[$key] = $updatedPage;
        $saved[] = ['key' => $key, 'old' => $existing];
        $result['updated'][] = $slug;
    }

    if ($saved !== [] && !write_pages($pages)) {
        $result['ok'] = false;
        $result['errors'][] = t('save_failed');
        $result['updated'] = [];
        $result['created'] = [];
        return $result;
    }

    foreach ($saved as $entry) {
        $key = (string)$entry['key'];
        $page = $pages[$key] ?? null;
        if (!is_array($page)) {
            continue;
        }
        $old = $entry['old'];
        if (is_array($old) && function_exists('revisions_changed') && revisions_changed($old, $page)) {
            revisions_record($key, $old);
        }
        do_action('page_saved', $key, $page);
    }

    return $result;
}

/**
 * Baut ein Demo-Archiv aus der aktuellen Installation.
 *
 * $options:
 * - name      Demo-Name (Dateiname ohne .zip, steht auch in demo.json)
 * - used_only nur Uploads aufnehmen, auf die Seiten oder Einstellungen
 *             verweisen (Standard an; sonst alle Dateien aus data/uploads)
 */
function demo_write_zip(string $zipPath, ?string &$error = null, array $options = []): bool
{
    $error = null;
    if (!backup_zip_available()) {
        $error = 'zip_unavailable';
        return false;
    }

    $pages = read_pages();
    // Systemseiten (etwa das Kontaktformular) gehoeren nicht in eine Demo:
    // Sie entstehen beim Aktivieren der Funktion neu und wuerden sonst als
    // Entwurf mitreisen.
    $pages = array_filter($pages, static function ($page): bool {
        return !is_array($page) || (string)($page['system'] ?? '') === '';
    });
    if ($pages === []) {
        $error = 'demo_no_pages';
        return false;
    }
    $settings = read_settings();
    $theme = active_theme();
    $demoName = demo_export_sanitize_name((string)($options['name'] ?? ''), $theme);
    $usedOnly = !array_key_exists('used_only', $options) || (bool)$options['used_only'];
    $usedKeys = $usedOnly ? array_flip(demo_used_upload_keys($pages, $settings)) : [];

    $zip = new ZipArchive();
    if (@$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        $error = 'zip_open';
        return false;
    }

    $demoSettings = [];
    foreach (demo_settings_keys() as $key) {
        if (array_key_exists($key, $settings)) {
            $demoSettings[$key] = $settings[$key];
        }
    }

    $meta = [
        'kind' => 'demo',
        'format' => WW_DEMO_FORMAT,
        'title' => (string)($settings['site_title'] ?? 'WikiWise CMS'),
        'name' => $demoName,
        'theme' => $theme,
        'version' => defined('WIKIWISE_VERSION') ? (string)WIKIWISE_VERSION : '',
        'generated' => now_iso(),
        'default_lang' => (string)($settings['default_lang'] ?? 'de'),
        'languages' => array_values(array_filter(
            (array)($settings['languages'] ?? []),
            static fn($code): bool => is_string($code) && $code !== ''
        )),
        'home_slug' => (string)($settings['home_slug'] ?? 'home'),
        'pages' => count($pages),
    ];

    $payload = [
        'pages.json' => $pages,
        'menus.json' => read_menus(),
        'settings.json' => $demoSettings,
        WW_DEMO_META_FILE => $meta,
    ];

    $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    foreach ($payload as $name => $data) {
        $json = json_encode($data, $flags);
        if (!is_string($json) || !$zip->addFromString($name, $json . "\n")) {
            @$zip->close();
            @unlink($zipPath);
            $error = 'zip_write';
            return false;
        }
    }

    // Uploads (inkl. Unterordner wie gallery/), aber ohne .htaccess und Dotfiles.
    // Mit used_only bleiben unverwendete Dateien draussen.
    $uploads = DATA_DIR . '/uploads';
    if (is_dir($uploads)) {
        $walkUploads = static function (string $dir, string $relPrefix) use (&$walkUploads, $zip, $zipPath, &$error, $usedOnly, $usedKeys): bool {
            $entries = scandir($dir) ?: [];
            foreach ($entries as $entry) {
                if ($entry === '' || $entry[0] === '.') {
                    continue;
                }
                $path = $dir . '/' . $entry;
                if (is_link($path)) {
                    continue;
                }
                $rel = $relPrefix === '' ? $entry : ($relPrefix . '/' . $entry);
                if (is_dir($path)) {
                    if (!$walkUploads($path, $rel)) {
                        return false;
                    }
                    continue;
                }
                if (!is_file($path)) {
                    continue;
                }
                if ($usedOnly && !isset($usedKeys[$rel])) {
                    continue;
                }
                if (!$zip->addFile($path, 'uploads/' . $rel)) {
                    @$zip->close();
                    @unlink($zipPath);
                    $error = 'zip_write';
                    return false;
                }
            }
            return true;
        };
        if (!$walkUploads($uploads, '')) {
            return false;
        }
    }

    if (!$zip->close()) {
        @unlink($zipPath);
        $error = 'zip_write';
        return false;
    }
    if (!is_file($zipPath) || (int)filesize($zipPath) === 0) {
        @unlink($zipPath);
        $error = 'zip_write';
        return false;
    }
    return true;
}

/**
 * Ermittelt die gewuenschte Demo: hochgeladene Datei oder Auswahl aus dem
 * Ordner demos/. Upload gewinnt, weil das eine bewusste Handlung ist.
 *
 * Rueckgabe:
 * - ['none' => true]                     nichts gewaehlt
 * - ['upload' => true, 'file' => array]  hochgeladene Datei
 * - ['path' => string, 'upload' => false] Bibliotheks-Datei
 * - ['error' => 'library_missing']       Auswahl nicht (mehr) vorhanden
 */
function demo_pick_source(mixed $upload, string $choice): array
{
    $hasUpload = is_array($upload)
        && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($hasUpload) {
        return ['upload' => true, 'file' => $upload];
    }
    $choice = trim($choice);
    if ($choice === '') {
        return ['none' => true];
    }
    $path = demo_library_path($choice);
    if ($path === null) {
        return ['error' => 'library_missing'];
    }
    // Liegt eine ZIP im Ordner, die gar keine Demo ist? Dann nicht erst
    // entpacken und mit einer Pflichtdatei-Meldung scheitern.
    if (demo_library_meta($path) === null) {
        return ['error' => 'library_not_demo'];
    }
    return ['path' => $path, 'upload' => false];
}

/**
 * Ist die Demo-Funktion (Export, Import, Bibliothek) eingeschaltet?
 *
 * Der Schalter sitzt unter Einstellungen → Extras. Fehlt er in einer alten
 * settings.json, gilt "an" – so verhaelt sich eine bestehende Installation
 * nach dem Update wie vorher.
 */
function demo_feature_enabled(): bool
{
    return !empty(read_settings()['demo_enabled']);
}

/**
 * Pruefung fuer die Handler: ohne Schalter gibt es keinen Demo-Zugang,
 * auch nicht per direktem POST.
 */
function demo_feature_guard(): bool
{
    if (demo_feature_enabled()) {
        return true;
    }
    flash('error', t('demo_err_disabled'));
    return false;
}

/**
 * Beschriftung eines Eintrags in der Auswahlliste: Dateiname ohne .zip,
 * dazu die Seitenzahl aus der demo.json (Einzahl bei genau einer Seite).
 */
function demo_choice_label(array $demo): string
{
    $pages = (int)($demo['pages'] ?? 0);
    $theme = trim((string)($demo['theme'] ?? ''));
    $bytes = (int)($demo['bytes'] ?? 0);
    if ($theme !== '' && $bytes > 0) {
        $key = $pages === 1 ? 'demo_choice_option_theme_one' : 'demo_choice_option_theme';
        return sprintf(t($key), (string)($demo['name'] ?? ''), $theme, $pages, format_bytes($bytes));
    }
    $key = $pages === 1 ? 'demo_choice_option_one' : 'demo_choice_option';
    return sprintf(t($key), (string)($demo['name'] ?? ''), $pages);
}

/**
 * Zusatz fuer Erfolgsmeldungen: " – 3 Uploads", aber nichts bei 0.
 */
function demo_upload_note(int $uploads): string
{
    return $uploads > 0 ? sprintf(t('demo_uploads_suffix'), $uploads) : '';
}

/**
 * Die Startseite muss es in der Demo geben, sonst bleibt die bisherige.
 */
function demo_pick_home(array $demoPages, string $preferred, string $lang, string $fallback): string
{
    if ($preferred !== '' && isset($demoPages[$preferred])) {
        return $preferred;
    }
    // Erste veroeffentlichte Seite der Standardsprache, sonst irgendeine.
    foreach ([$lang, ''] as $wantedLang) {
        foreach ($demoPages as $slug => $page) {
            if (!is_array($page)) {
                continue;
            }
            if (!page_is_published($page)) {
                continue;
            }
            if ($wantedLang !== '' && (string)($page['lang'] ?? '') !== $wantedLang) {
                continue;
            }
            return (string)$slug;
        }
    }
    return $fallback;
}

/**
 * Einstellungen fuer den Demo-Import zusammenfuehren.
 *
 * Aussehen und Marke kommen aus der Demo (Titel, Slogan, Logo), Sprache und
 * Betrieb bleiben bei der eigenen Installation. Aeltere Demo-Archive ohne
 * Marken-Angaben ueberschreiben nichts, weil nur vorhandene Schluessel
 * uebernommen werden.
 */
function demo_merge_settings(array $current, array $demoSettings, array $demoPages, array $meta): array
{
    $settings = $current;
    foreach (demo_settings_keys() as $key) {
        if (array_key_exists($key, $demoSettings)) {
            $settings[$key] = $demoSettings[$key];
        }
    }

    // Marke normalisieren. Titel und Slogan bleiben UTF-8-sicher (Emoji),
    // werden aber auf eine vertraegliche Laenge begrenzt.
    $title = demo_clip_text((string)($settings['site_title'] ?? ''), 120);
    $settings['site_title'] = $title !== ''
        ? $title
        : (string)($current['site_title'] ?? 'WikiWise CMS');
    $settings['site_slogan'] = demo_clip_text((string)($settings['site_slogan'] ?? ''), 160);

    $logo = basename(str_replace('\\', '/', trim((string)($settings['site_logo'] ?? ''))));
    $settings['site_logo'] = $logo;
    $settings['site_logo_position'] = ((string)($settings['site_logo_position'] ?? 'left') === 'right') ? 'right' : 'left';
    $settings['site_logo_max_height'] = max(20, min(120, (int)($settings['site_logo_max_height'] ?? 40)));
    // Ein Logo, das im Archiv fehlt, wuerde im Header nur ein kaputtes Bild
    // erzeugen. Dann lieber ohne Logo starten.
    $settings['site_logo_enabled'] = !empty($settings['site_logo_enabled'])
        && $logo !== ''
        && is_file(DATA_DIR . '/uploads/' . $logo);

    // Nur Sprachen aktivieren, fuer die es auch eine Sprachdatei gibt. Die
    // eigene Standardsprache bleibt in jedem Fall aktiv.
    $installed = installed_langs();
    $default = (string)($current['default_lang'] ?? '');
    if ($default === '' || !in_array($default, $installed, true)) {
        $default = (string)($installed[0] ?? 'de');
    }
    $active = [];
    foreach ((array)($settings['languages'] ?? []) as $code) {
        if (is_string($code) && in_array($code, $installed, true)) {
            $active[] = $code;
        }
    }
    foreach ((array)($meta['languages'] ?? []) as $code) {
        if (is_string($code) && in_array($code, $installed, true)) {
            $active[] = $code;
        }
    }
    $active[] = $default;
    $settings['languages'] = array_values(array_unique($active));
    $settings['default_lang'] = $default;

    $settings['home_slug'] = demo_pick_home(
        $demoPages,
        (string)($meta['home_slug'] ?? ''),
        $default,
        (string)($current['home_slug'] ?? 'home')
    );

    // Diese Schalter beschreiben den Betrieb der Seite, nicht ihr Aussehen.
    $settings['site_offline'] = !empty($current['site_offline']);
    $settings['cookie_banner_enabled'] = !empty($current['cookie_banner_enabled']);

    return $settings;
}
