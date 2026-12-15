<?php
declare(strict_types=1);

/**
 * Plugin-Verwaltung.
 *
 * Jeder Unterordner in plugins/ mit einer plugin.php ist ein Plugin. Standard
 * maessig sind alle Plugins an (so wie frueher, als alle immer geladen
 * wurden); der Schalter unter Einstellungen → Plugins legt je Plugin in
 * settings.json unter "plugins" fest, ob es beim Start geladen wird.
 */

/**
 * Ist ein Plugin aktiv? Fehlt der Eintrag in settings.json (z. B. bei einem
 * neu hinzugefuegten Plugin), gilt das Plugin als an.
 */
function plugin_enabled(string $slug, ?array $settings = null): bool
{
    if ($settings === null) {
        $settings = read_settings();
    }
    $states = $settings['plugins'] ?? [];
    if (!is_array($states) || !array_key_exists($slug, $states)) {
        return true;
    }
    return !empty($states[$slug]);
}

/**
 * Liest einen Text aus plugin.json: entweder eine einfache Zeichenkette oder
 * eine Zuordnung Sprache => Text. Faellt auf Deutsch/Englisch und dann auf den
 * ersten vorhandenen Text zurueck.
 */
function plugin_meta_text(mixed $value, string $lang = 'de'): string
{
    if (is_string($value)) {
        return trim($value);
    }
    if (!is_array($value)) {
        return '';
    }
    foreach (array_unique([$lang, 'de', 'en']) as $candidate) {
        if (isset($value[$candidate]) && is_string($value[$candidate]) && trim($value[$candidate]) !== '') {
            return trim($value[$candidate]);
        }
    }
    foreach ($value as $item) {
        if (is_string($item) && trim($item) !== '') {
            return trim($item);
        }
    }
    return '';
}

/**
 * Liste aller gefundenen Plugins fuer die Einstellungen.
 *
 * Name und Beschreibung kommen optional aus plugins/<slug>/plugin.json;
 * ohne diese Datei dient der Ordnername als Name.
 */
function plugin_catalog(): array
{
    static $cache = null;
    if (is_array($cache)) {
        return $cache;
    }
    $dir = ROOT . '/plugins';
    $out = [];
    if (!is_dir($dir)) {
        $cache = $out;
        return $cache;
    }
    $lang = function_exists('current_lang') ? current_lang() : (string)(read_settings()['default_lang'] ?? 'de');
    foreach (glob($dir . '/*/plugin.php') ?: [] as $file) {
        $slug = basename(dirname($file));
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $slug)) {
            continue;
        }
        $meta = [];
        $metaFile = dirname($file) . '/plugin.json';
        if (is_file($metaFile)) {
            $raw = @file_get_contents($metaFile);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                $meta = $decoded;
            }
        }
        $name = plugin_meta_text($meta['name'] ?? '', $lang);
        $out[$slug] = [
            'slug' => $slug,
            'file' => $file,
            'name' => $name !== '' ? $name : ucfirst($slug),
            'description' => plugin_meta_text($meta['description'] ?? '', $lang),
        ];
    }
    ksort($out);
    $cache = $out;
    return $cache;
}

/**
 * Laedt alle aktiven Plugins. Wird beim Start aus app/bootstrap.php aufgerufen.
 */
function plugin_load_all(): void
{
    $dir = ROOT . '/plugins';
    if (!is_dir($dir)) {
        return;
    }
    $settings = null;
    foreach (glob($dir . '/*/plugin.php') ?: [] as $file) {
        $slug = basename(dirname($file));
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $slug)) {
            continue;
        }
        if ($settings === null) {
            $settings = read_settings();
        }
        if (!plugin_enabled($slug, $settings)) {
            continue;
        }
        require $file;
    }
}
