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
 * - uebernommen wird nur das Aussehen, nicht die Identitaet der Seite,
 * - der vorhandene Stand wird vorher automatisch als Snapshot gesichert.
 */

const WW_DEMO_FORMAT = 1;
const WW_DEMO_META_FILE = 'demo.json';

/**
 * Einstellungen, die eine Demo mitbringt. Alles andere (Titel, Slogan, Logo,
 * Offline-Schalter, Cookie-Hinweis, Sprachen) bleibt beim Anwender.
 */
function demo_settings_keys(): array
{
    return [
        'theme', 'palette', 'dark_mode', 'custom_base', 'custom_light', 'custom_dark',
        'bg_light', 'bg_light_opacity', 'bg_dark', 'bg_dark_opacity',
        'texture_header', 'texture_dots', 'sticky_header', 'show_page_title',
        'sidebar_enabled', 'sidebar_auto_open', 'sidebar_width', 'page_width',
    ];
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
 * Baut ein Demo-Archiv aus der aktuellen Installation.
 */
function demo_write_zip(string $zipPath, ?string &$error = null): bool
{
    $error = null;
    if (!backup_zip_available()) {
        $error = 'zip_unavailable';
        return false;
    }

    $pages = read_pages();
    if ($pages === []) {
        $error = 'demo_no_pages';
        return false;
    }
    $settings = read_settings();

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

    // Uploads komplett, aber ohne die schuetzende .htaccess und ohne Dotfiles.
    $uploads = DATA_DIR . '/uploads';
    if (is_dir($uploads)) {
        $entries = scandir($uploads) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '' || $entry[0] === '.') {
                continue;
            }
            $path = $uploads . '/' . $entry;
            if (!is_file($path) || is_link($path)) {
                continue;
            }
            if (!$zip->addFile($path, 'uploads/' . $entry)) {
                @$zip->close();
                @unlink($zipPath);
                $error = 'zip_write';
                return false;
            }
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
            if ((string)($page['status'] ?? '') !== 'published') {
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
 * Einstellungen fuer den Demo-Import zusammenfuehren: Aussehen aus der Demo,
 * Sprache und Identitaet aus der eigenen Installation.
 */
function demo_merge_settings(array $current, array $demoSettings, array $demoPages, array $meta): array
{
    $settings = $current;
    foreach (demo_settings_keys() as $key) {
        if (array_key_exists($key, $demoSettings)) {
            $settings[$key] = $demoSettings[$key];
        }
    }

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
