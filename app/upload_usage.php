<?php
declare(strict_types=1);

/**
 * Prüft, wo hochgeladene Dateien verwendet werden.
 *
 * Eingebundene Dateien sollen im Dateimanager nicht versehentlich gelöscht
 * werden: Ein Bild kann in einem Seiteninhalt (auch in einer Galerie unter
 * data/uploads/gallery/) oder in den Einstellungen als Logo bzw. Hintergrund
 * stehen. Die Zuordnung wird bei Bedarf aus pages.json und settings.json
 * aufgebaut und pro Request nur einmal gelesen.
 *
 * Schlüssel der Zuordnung ist der Pfad relativ zu data/uploads/:
 *   ba3ae40f609b2afc.jpg                  (allgemeiner Upload)
 *   gallery/sommefest/09bd8da182ad6c3a.webp (Galeriebild)
 */

/** Pfad relativ zu data/uploads/ vereinheitlichen. */
function upload_usage_key_from_path(string $path): string
{
    $path = trim($path);
    if ($path === '') {
        return '';
    }
    $path = rawurldecode($path);
    $path = preg_split('/[?#]/', $path, 2)[0] ?? $path;
    $path = str_replace('\\', '/', $path);

    $marker = 'data/uploads/';
    $pos = stripos($path, $marker);
    if ($pos !== false) {
        $path = substr($path, $pos + strlen($marker));
    }

    $path = preg_replace('~/{2,}~', '/', $path) ?? $path;
    $path = ltrim($path, './');
    $path = trim($path, '/');

    if ($path === '' || strpos($path, '..') !== false) {
        return '';
    }
    return $path;
}

/**
 * Upload-Schluessel aller Bilder eines Portfolio-Ordners einer Seite.
 *
 * Die Portfolio-Galerie verweist nicht im Seiteninhalt auf ihre Bilder,
 * sondern nur ueber das Feld `portfolio_folder` auf den Ordner. Ohne diese
 * Aufnahme wuerden die Bilder beim Demo-Export fehlen und im Dateimanager
 * faelschlich als ungenutzt (und loeschbar) gelten.
 *
 * @return array<int,string> Schluessel relativ zu data/uploads/
 */
function portfolio_folder_upload_keys(array $page): array
{
    $folder = trim((string)($page['portfolio_folder'] ?? ''));
    if ($folder === '' || !function_exists('gallery_is_valid_folder')
        || !function_exists('gallery_list_images')
        || !gallery_is_valid_folder($folder)) {
        return [];
    }
    $keys = [];
    foreach (gallery_list_images($folder) as $img) {
        $name = trim((string)($img['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $key = upload_usage_key_from_path('data/uploads/gallery/' . $folder . '/' . $name);
        if ($key !== '') {
            $keys[] = $key;
        }
    }
    return $keys;
}

/**
 * Zuordnung aller verwendeten Dateien (Pfad relativ zu data/uploads/).
 *
 * @return array<string,array{pages:array<string,array{slug:string,title:string}>,settings:array<int,string>}>
 */
function upload_usage_map(bool $fresh = false): array
{
    static $map = null;
    if (is_array($map) && !$fresh) {
        return $map;
    }

    $map = [];
    $addPage = static function (string $key, string $slug, string $title) use (&$map): void {
        if ($key === '') {
            return;
        }
        if (!isset($map[$key])) {
            $map[$key] = ['pages' => [], 'settings' => []];
        }
        if (!isset($map[$key]['pages'][$slug])) {
            $map[$key]['pages'][$slug] = ['slug' => $slug, 'title' => $title];
        }
    };
    $addSetting = static function (string $key, string $field) use (&$map): void {
        if ($key === '') {
            return;
        }
        if (!isset($map[$key])) {
            $map[$key] = ['pages' => [], 'settings' => []];
        }
        if (!in_array($field, $map[$key]['settings'], true)) {
            $map[$key]['settings'][] = $field;
        }
    };

    $pages = function_exists('read_pages') ? read_pages() : [];
    foreach ($pages as $slug => $page) {
        if (!is_array($page)) {
            continue;
        }
        $title = trim((string)($page['title'] ?? ''));
        if ($title === '') {
            $title = (string)$slug;
        }
        // Portfolio-Ordner-Bilder: werden nur ueber das Ordnerfeld genutzt.
        foreach (portfolio_folder_upload_keys($page) as $key) {
            $addPage($key, (string)$slug, $title);
        }
        $content = (string)($page['content'] ?? '');
        if ($content === '' || stripos($content, 'data/uploads/') === false) {
            continue;
        }
        if (preg_match_all('~data/uploads/([^"\'\\s<>)?#\\\\]+)~i', $content, $m)) {
            $seen = [];
            $title = trim((string)($page['title'] ?? ''));
            if ($title === '') {
                $title = (string)$slug;
            }
            foreach ($m[1] as $raw) {
                $key = upload_usage_key_from_path((string)$raw);
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $addPage($key, (string)$slug, $title);
            }
        }
    }

    $settings = function_exists('read_settings') ? read_settings() : [];
    foreach (['site_logo', 'bg_light', 'bg_dark', 'header_bg_light', 'header_bg_dark'] as $field) {
        $value = trim((string)($settings[$field] ?? ''));
        if ($value === '') {
            continue;
        }
        $key = upload_usage_key_from_path($value);
        if ($key !== '') {
            $addSetting($key, $field);
        }
    }

    return $map;
}

/**
 * Verwendungsangaben fuer eine Datei (Pfad relativ zu data/uploads/).
 *
 * @return array{pages:array<string,array{slug:string,title:string}>,settings:array<int,string>}
 */
function upload_usage_for(string $relative, ?array $map = null): array
{
    $map = $map ?? upload_usage_map();
    $key = upload_usage_key_from_path($relative);
    if ($key !== '' && isset($map[$key]) && is_array($map[$key])) {
        return [
            'pages' => is_array($map[$key]['pages'] ?? null) ? $map[$key]['pages'] : [],
            'settings' => is_array($map[$key]['settings'] ?? null) ? $map[$key]['settings'] : [],
        ];
    }
    return ['pages' => [], 'settings' => []];
}

/** Wird die Datei aktuell in einer Seite oder Einstellung verwendet? */
function upload_is_used(string $relative, ?array $map = null): bool
{
    $usage = upload_usage_for($relative, $map);
    return $usage['pages'] !== [] || $usage['settings'] !== [];
}

/**
 * Lesbarer Verwendungs-Hinweis, z. B.
 * „Verwendet in: Startseite, Einstellungen (Logo, Hintergrundbild dunkel)“.
 */
function upload_usage_describe(string $relative, ?array $map = null): string
{
    $usage = upload_usage_for($relative, $map);
    $parts = [];

    if ($usage['pages'] !== []) {
        $titles = [];
        foreach ($usage['pages'] as $page) {
            $title = trim((string)($page['title'] ?? ''));
            $titles[] = $title !== '' ? $title : (string)($page['slug'] ?? '');
        }
        $titles = array_values(array_filter($titles, static fn(string $t): bool => $t !== ''));
        if ($titles !== []) {
            $parts[] = implode(', ', $titles);
        }
    }

    if ($usage['settings'] !== []) {
        $labels = [];
        foreach ($usage['settings'] as $field) {
            $key = 'upload_inuse_field_' . $field;
            $label = t($key);
            $labels[] = $label === $key ? $field : $label;
        }
        $parts[] = sprintf(t('upload_inuse_settings'), implode(', ', $labels));
    }

    if ($parts === []) {
        return '';
    }
    return sprintf(t('upload_inuse_used_in'), implode(', ', $parts));
}
