<?php
declare(strict_types=1);

/**
 * Theme-Werkstatt (Einstellungen -> Theme-Werkstatt): eigene Themes anlegen,
 * kopieren, bearbeiten und loeschen. Nur fuer Admins (Router prueft Rolle + CSRF).
 *
 * Erlaubt sind ausschliesslich die bekannten Theme-Dateien; alles andere
 * (admin/, sonstige Pfade) bleibt unangetastet. Beim Speichern einer
 * PHP-Datei wird vorher eine .bak-<Zeitstempel>-Kopie angelegt, danach per
 * php -l geprueft; bei Fehler wird die alte Datei zurueckgeschrieben.
 * Mitgelieferte Themes (default/minimal/editorial/docs) koennen kopiert und
 * bearbeitet werden, lassen sich aber nicht loeschen; ihre Aenderungen
 * werden beim Selbst-Update ueberschrieben - eigene Themes ueberleben Updates,
 * weil der Updater nur ersetzt und nie loescht.
 */

/** Feste Liste der editierbaren Theme-Dateien (relativ). */
function themebuilder_files(): array
{
    return [
        'site/layout.php',
        'site/page.php',
        'site/river.php',
        'site/404.php',
        'site/contact.php',
        'site/offline.php',
        'site/search.php',
        'site/feed_dialog.php',
        'site/head_meta.php',
        'site/no_content.php',
        'style.css',
    ];
}

/** Mitgelieferte Themes (Loeschen verboten). */
function themebuilder_builtin(): array
{
    return ['default', 'minimal', 'editorial', 'docs'];
}

/** Theme-Name: sicherer Ordnername (Kleinbuchstaben, Ziffern, Bindestrich). */
function themebuilder_valid_name(string $name): bool
{
    return (bool)preg_match('~^[a-z0-9][a-z0-9-]{0,39}$~', $name);
}

function themebuilder_dir(string $name): string
{
    return ROOT . '/themes/' . $name;
}

/** Vorhandene Themes mit Datei-Status und Aktiv-Markierung. */
function themebuilder_list(): array
{
    $active = function_exists('active_theme') ? active_theme() : (string)(read_settings()['theme'] ?? 'default');
    $dirs = glob(ROOT . '/themes/*', GLOB_ONLYDIR) ?: [];
    sort($dirs, SORT_STRING);
    $out = [];
    foreach ($dirs as $dir) {
        $name = basename($dir);
        if (!themebuilder_valid_name($name)) {
            continue;
        }
        $files = [];
        foreach (themebuilder_files() as $rel) {
            $files[$rel] = is_file($dir . '/' . $rel);
        }
        $out[] = [
            'name' => $name,
            'active' => $name === $active,
            'builtin' => in_array($name, themebuilder_builtin(), true),
            'files' => $files,
        ];
    }
    return $out;
}

/** Dateiinhalt lesen (max. 512 KB); null, wenn nicht vorhanden oder zu gross. */
function themebuilder_read_file(string $theme, string $rel): ?string
{
    if (!themebuilder_valid_name($theme) || !in_array($rel, themebuilder_files(), true)) {
        return null;
    }
    $path = themebuilder_dir($theme) . '/' . $rel;
    if (!is_file($path)) {
        return null;
    }
    $size = @filesize($path);
    if ($size === false || $size > 524288) {
        return null;
    }
    $content = @file_get_contents($path);
    return is_string($content) ? $content : null;
}

/** PHP-Syntax pruefen; Rueckgabe [ok, meldung]. */
function themebuilder_lint_php(string $path): array
{
    $code = @file_get_contents($path);
    if (!is_string($code)) {
        return [false, 'Datei nicht lesbar.'];
    }
    $tokens = @token_get_all($code, TOKEN_PARSE);
    if ($tokens === false) {
        return [false, 'PHP-Parse-Fehler.'];
    }
    return [true, ''];
}

/** Datei speichern: erst .bak-<Zeit>-Kopie der alten Datei, schreiben, Lint (PHP), bei Fehler zurueckschreiben. */
function themebuilder_save_file(string $theme, string $rel, string $content, ?string &$error = null): bool
{
    $error = null;
    if (!themebuilder_valid_name($theme) || !in_array($rel, themebuilder_files(), true)) {
        $error = 'Ungueltiges Theme oder Datei.';
        return false;
    }
    $dir = themebuilder_dir($theme);
    if (!is_dir($dir)) {
        $error = 'Theme nicht gefunden.';
        return false;
    }
    if (strlen($content) > 524288) {
        $error = 'Datei zu gross (max. 512 KB).';
        return false;
    }
    $path = $dir . '/' . $rel;
    $parent = dirname($path);
    if (!is_dir($parent) && !@mkdir($parent, 0775, true) && !is_dir($parent)) {
        $error = 'Ordner nicht anlegbar.';
        return false;
    }
    $old = is_file($path) ? @file_get_contents($path) : null;
    if ($old !== false && $old !== null) {
        @copy($path, $path . '.bak-' . date('Ymd-His'));
    }
    $written = @file_put_contents($path, $content, LOCK_EX);
    if ($written === false) {
        $error = 'Datei nicht beschreibbar.';
        return false;
    }
    if (substr($rel, -4) === '.php') {
        try {
            [$ok, $msg] = themebuilder_lint_php($path);
        } catch (Throwable $e) {
            $ok = false;
            $msg = $e->getMessage();
        }
        if (!$ok) {
            if (is_string($old)) {
                @file_put_contents($path, $old, LOCK_EX);
            } else {
                @unlink($path);
            }
            $error = 'PHP-Fehler (' . $msg . ') - alte Datei wiederhergestellt.';
            return false;
        }
    }
    return true;
}

/** Neues Theme aus der Vorlage (leere style.css + Hinweis in den PHP-Dateien von default gespiegelt, wenn vorhanden). */
function themebuilder_create_from_template(string $name, ?string &$error = null): bool
{
    $error = null;
    if (!themebuilder_valid_name($name)) {
        $error = 'Name ungueltig (Kleinbuchstaben, Ziffern, Bindestrich, max. 40 Zeichen).';
        return false;
    }
    $dest = themebuilder_dir($name);
    if (is_dir($dest)) {
        $error = 'Ein Theme mit diesem Namen existiert bereits.';
        return false;
    }
    if (!@mkdir($dest . '/site', 0775, true) && !is_dir($dest . '/site')) {
        $error = 'Theme-Ordner nicht anlegbar.';
        return false;
    }
    $css = "/* Eigenes Theme: " . $name . " */\n"
        . "/* Baut auf den Farbwelten (assets/css/palettes.css) und den\n"
        . "   Basiskomponenten (assets/css/site.css) auf. Fehlende\n"
        . "   Template-Dateien fallen auf themes/default/ zurueck. */\n\n"
        . "body.theme-" . $name . " {\n}\n";
    if (@file_put_contents($dest . '/style.css', $css) === false) {
        $error = 'style.css nicht anlegbar.';
        return false;
    }
    return true;
}

/** Bestehendes Theme nach themes/<neu>/ kopieren (nur erlaubte Dateien + style.css in der Wurzel). */
function themebuilder_copy(string $from, string $to, ?string &$error = null): bool
{
    $error = null;
    if (!themebuilder_valid_name($from) || !themebuilder_valid_name($to)) {
        $error = 'Name ungueltig (Kleinbuchstaben, Ziffern, Bindestrich, max. 40 Zeichen).';
        return false;
    }
    $src = themebuilder_dir($from);
    $dest = themebuilder_dir($to);
    if (!is_dir($src)) {
        $error = 'Quelle nicht gefunden.';
        return false;
    }
    if (is_dir($dest)) {
        $error = 'Ein Theme mit diesem Namen existiert bereits.';
        return false;
    }
    if (!@mkdir($dest . '/site', 0775, true) && !is_dir($dest . '/site')) {
        $error = 'Ziel-Ordner nicht anlegbar.';
        return false;
    }
    $copied = 0;
    foreach (themebuilder_files() as $rel) {
        $s = $src . '/' . $rel;
        if (!is_file($s)) {
            continue;
        }
        $d = $dest . '/' . $rel;
        if (!is_dir(dirname($d))) {
            @mkdir(dirname($d), 0775, true);
        }
        if (@copy($s, $d)) {
            $copied++;
        }
    }
    if ($copied === 0) {
        $error = 'Keine Dateien kopiert.';
        return false;
    }
    return true;
}

/** Eigenes Theme loeschen (nie mitgelieferte, nie das aktive Theme). */
function themebuilder_delete(string $name, ?string &$error = null): bool
{
    $error = null;
    if (!themebuilder_valid_name($name)) {
        $error = 'Name ungueltig.';
        return false;
    }
    if (in_array($name, themebuilder_builtin(), true)) {
        $error = 'Mitgelieferte Themes koennen nicht geloescht werden.';
        return false;
    }
    $active = function_exists('active_theme') ? active_theme() : '';
    if ($name === $active) {
        $error = 'Das aktive Theme kann nicht geloescht werden.';
        return false;
    }
    $dir = themebuilder_dir($name);
    if (!is_dir($dir)) {
        $error = 'Theme nicht gefunden.';
        return false;
    }
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        if ($item->isDir() && !$item->isLink()) {
            @rmdir($item->getPathname());
        } else {
            @unlink($item->getPathname());
        }
    }
    @rmdir($dir);
    if (is_dir($dir)) {
        $error = 'Theme konnte nicht vollstaendig entfernt werden.';
        return false;
    }
    return true;
}

/** Theme aktiv schalten (settings.json). */
function themebuilder_activate(string $name, ?string &$error = null): bool
{
    $error = null;
    if (!themebuilder_valid_name($name) || !is_dir(themebuilder_dir($name))) {
        $error = 'Theme nicht gefunden.';
        return false;
    }
    $settings = read_settings();
    $settings['theme'] = $name;
    if (!write_json('settings.json', $settings)) {
        $error = 'Einstellungen nicht speicherbar.';
        return false;
    }
    return true;
}

