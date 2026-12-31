<?php
declare(strict_types=1);

/**
 * Bildergalerie: Grenzen und Aufbereitung der Bilder.
 *
 * Eine Galerie besteht aus gewoehnlichen <img>-Elementen in einem
 * <div class="ww-gallery">. Damit gibt es keine zweite Datenhaltung: Die
 * Bilder liegen wie alle anderen in data/uploads, erscheinen im Dateimanager
 * und landen automatisch in jeder Sicherung.
 *
 * Die Verkleinerung passiert normalerweise schon im Browser (Canvas), bevor
 * die Datei hochgeht – das spart Upload-Zeit und funktioniert ohne jede
 * PHP-Erweiterung. Diese Datei ist das Sicherheitsnetz: Was trotzdem zu gross
 * ankommt, wird hier auf 1920 x 1080 gebracht, sofern GD verfuegbar ist.
 */

/** Groesste erlaubte Breite eines Galerie-Bildes. */
function gallery_max_width(): int
{
    $width = (int)apply_filters('gallery_max_width', 1920);
    return $width >= 320 ? $width : 1920;
}

/** Groesste erlaubte Hoehe eines Galerie-Bildes. */
function gallery_max_height(): int
{
    $height = (int)apply_filters('gallery_max_height', 1080);
    return $height >= 240 ? $height : 1080;
}

/**
 * Obergrenze fuer die Datei, die hereinkommen darf.
 *
 * Es gilt die php.ini (upload_max_filesize / post_max_size), denn PHP verwirft
 * groessere Anfragen ohnehin, bevor unser Code sie sieht. Eine eigene kleinere
 * Grenze gibt es nicht: Ein grosses Foto darf hereinkommen, weil der Server es
 * mit GD selbst auf die Galerie-Masse bringt. Ist GD nicht vorhanden, bittet
 * der Editor vorher im Browser zu verkleinern.
 */
function gallery_upload_max_bytes(): int
{
    $ini = upload_ini_max_size();
    // 0 bedeutet "unbegrenzt" in der php.ini. Dann bremsen wir selbst, damit
    // niemand versehentlich hunderte Megabyte in den Speicher zieht.
    return $ini > 0 ? $ini : 20 * 1024 * 1024;
}

/**
 * Obergrenze fuer die Pixelzahl eines Galerie-Bildes.
 *
 * Die Dateigroesse sagt wenig ueber den Speicherbedarf: Ein stark komprimiertes
 * JPEG mit 80 Megapixeln ist wenige Megabyte klein, braucht beim Bearbeiten
 * aber ein Vielfaches. Die Grenze haelt den Speicher im Rahmen und meldet
 * lieber freundlich, dass das Bild zu gross ist.
 */
function gallery_max_pixels(): int
{
    $pixels = (int)apply_filters('gallery_max_pixels', 60_000_000);
    return $pixels >= 1_000_000 ? $pixels : 60_000_000;
}

/** Zielgroesse nach dem Verkleinern; darueber wird die Qualitaet gesenkt. */
function gallery_target_bytes(): int
{
    return 900 * 1024;
}

/** Ist Bildverarbeitung im Server moeglich? */
function gallery_can_resize(): bool
{
    return function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled');
}

/**
 * Masse und Typ eines Bildes lesen, ohne die ganze Datei zu laden.
 *
 * @return array{width:int,height:int,type:int}|null
 */
function gallery_image_info(string $path): ?array
{
    $info = @getimagesize($path);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return null;
    }
    return [
        'width' => (int)$info[0],
        'height' => (int)$info[1],
        'type' => (int)($info[2] ?? 0),
    ];
}

/**
 * Zielmasse proportional berechnen.
 *
 * Bewusst proportional: Ein Foto verliert so keine Bildraender. Wer ein
 * bestimmtes Format braucht, schneidet es vorher zu – die Galerie soll nichts
 * wegschneiden, was jemand nicht ausdruecklich weg haben will.
 *
 * @return array{0:int,1:int} [Breite, Hoehe]
 */
function gallery_fit_size(int $width, int $height, int $maxWidth, int $maxHeight): array
{
    if ($width <= 0 || $height <= 0) {
        return [0, 0];
    }
    $scale = min(1.0, $maxWidth / $width, $maxHeight / $height);
    if ($scale >= 1.0) {
        return [$width, $height];
    }
    return [max(1, (int)round($width * $scale)), max(1, (int)round($height * $scale))];
}

/**
 * Drehung aus dem EXIF-Kopf lesen (1 = normal, 6 = 90 Grad usw.).
 *
 * Nur JPEG traegt diese Angabe. Fehlt exif oder die Funktion, gilt 1 – dann
 * bleibt das Bild so, wie es kommt.
 */
function gallery_exif_orientation(string $path, string $mime): int
{
    if (!function_exists('exif_read_data') || $mime !== 'image/jpeg') {
        return 1;
    }
    $exif = @exif_read_data($path);
    if (!is_array($exif)) {
        return 1;
    }
    $orientation = (int)($exif['Orientation'] ?? 1);
    return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
}

/**
 * Passt das Bild schon so, wie es ist?
 *
 * Dann wird die Datei unveraendert uebernommen. Das erhaelt Animation,
 * Farbpalette und die Qualitaet, die der Browser bereits erzeugt hat – und
 * spart das erneute Kodieren. Ein Bild mit EXIF-Drehung passt nie: Die
 * Drehung muss ins Bild hineingerechnet werden, sonst stimmen die Masse im
 * HTML nicht und Hochkantfotos liegen auf der Seite.
 */
function gallery_fits_limits(array $info, int $bytes, string $path, string $mime): bool
{
    if ($info['width'] > gallery_max_width() || $info['height'] > gallery_max_height()) {
        return false;
    }
    if ($bytes > gallery_target_bytes()) {
        return false;
    }
    return gallery_exif_orientation($path, $mime) <= 1;
}

/**
 * Dateiendung zu einem Bildtyp.
 */
function gallery_extension_for(int $type): string
{
    return match ($type) {
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
        default => 'jpg',
    };
}

/**
 * Sprachtexte fuer die Galerie in der Oeffentlichkeit als JSON.
 *
 * Die Texte stehen in einem JSON-Block im Seitenkopf, damit assets/js/gallery.js
 * ohne eigene Uebersetzungslogik auskommt. JSON_HEX_TAG verhindert, dass ein
 * Text mit </script> den Block verlassen kann.
 */
function gallery_i18n_json(): string
{
    $keys = ['title', 'open', 'prev', 'next', 'close', 'counter', 'start', 'stop', 'dots', 'fullscreen', 'fullscreen_exit'];
    $data = [];
    foreach ($keys as $key) {
        $data[$key] = t('gallery_' . $key);
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return $json === false ? '{}' : $json;
}

/**
 * Skript und Sprachtexte der Galerie fuer die Site-Layouts.
 *
 * Ein Aufruf in jedem Layout, damit die Grenzen und Texte nur an einer Stelle
 * stehen. Ohne JavaScript bleibt die Galerie trotzdem benutzbar.
 */
function gallery_assets(): string
{
    // Lose-Bilder-Großansicht: Standard an, nur abschalten wenn explizit aus.
    // settings.php liefert die Daten; preview.php ohne $settings = an.
    $looseSettings = function_exists('read_settings') ? read_settings() : [];
    $loose = !isset($looseSettings['lightbox_loose_images'])
        || !empty($looseSettings['lightbox_loose_images']);
    $json = json_encode(['loose' => $loose], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script type="application/json" id="ww-gallery-i18n">' . gallery_i18n_json() . '</script>' . "\n"
        . '<script type="application/json" id="ww-lightbox-i18n">' . ($json === false ? '{}' : $json) . '</script>' . "\n"
        . '<script src="' . e(url('assets/js/gallery.js')) . '"></script>';
}

/**
 * Adress-Cloaking fuer die Site-Layouts.
 *
 * Geschuetzte Adressbloecke stehen im Seiteninhalt als verschluesselter
 * Datenblock (div.ww-cloak mit data-ww-cipher). Name, Anschrift und E-Mail
 * werden erst zur Laufzeit per JavaScript eingesetzt; ohne JavaScript
 * bleibt nur ein Hinweis stehen. Ist der Schalter aus, laedt dieses Skript
 * nicht und die Bloecke bleiben (nur server-dekodiert) als Text sichtbar.
 * Die No-JS-Notiz kommt aus dem Seitenkopf-JSON, wie bei der Galerie.
 */
function cloak_assets(): string
{
    $cloakSettings = function_exists('read_settings') ? read_settings() : [];
    $cloakOn = !isset($cloakSettings['address_cloak_enabled'])
        || !empty($cloakSettings['address_cloak_enabled']);
    if (!$cloakOn) {
        return '';
    }
    $json = json_encode(['noJs' => t('address_cloak_no_js')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script type="application/json" id="ww-cloak-i18n">' . ($json === false ? '{}' : $json) . '</script>' . "\n"
        . '<script src="' . e(url('assets/js/address-cloak.js')) . '"></script>';
}

/**
 * Liegt diese Datei schon im Upload-Ordner?
 *
 * Beim wiederholten Einfuegen desselben Bibliotheksbildes laedt der Browser
 * die verkleinerte Fassung jedes Mal neu hoch – ohne diesen Vergleich
 * haeufen sich identische Dateien. Rueckgabe: Name der vorhandenen Datei
 * oder null.
 */
/** Basisordner fuer alle Galerie-Bilder (getrennt von allgemeinen Uploads). */
function gallery_base_dir(): string
{
    return DATA_DIR . '/uploads/gallery';
}

/**
 * Normalisiert einen gewuenschten Ordnernamen zu einem sicheren Slug.
 * Leerzeichen und Umlaute werden ueber slugify() bereinigt; leere Eingabe
 * bedeutet den Haupt-Galerieordner (data/uploads/gallery/).
 */
function gallery_normalize_folder(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (class_exists('Normalizer')) {
        $norm = \Normalizer::normalize($raw, \Normalizer::FORM_C);
        if (is_string($norm) && $norm !== '') {
            $raw = $norm;
        }
    }
    // Umlaute bleiben im Ordnernamen ("Größe" bleibt lesbar) -- nur
    // unsichere Zeichen werden zu Bindestrichen, anders als bei
    // Seiten-Slugs, die bewusst ASCII bleiben (das sind URL-Adressen).
    $slug = function_exists('mb_strtolower') ? mb_strtolower($raw, 'UTF-8') : strtolower($raw);
    $slug = preg_replace('/[^\pL\pN_-]+/u', '-', $slug) ?? '';
    $slug = preg_replace('/-{2,}/', '-', $slug) ?? $slug;
    $slug = trim($slug, '-_');
    if (function_exists('mb_strlen') && mb_strlen($slug, 'UTF-8') > 64) {
        $slug = rtrim(mb_substr($slug, 0, 64, 'UTF-8'), '-_');
    } elseif (strlen($slug) > 64) {
        $slug = rtrim(substr($slug, 0, 64), '-_');
    }
    return $slug;
}

/** Prueft, ob ein (bereits normalisierter) Galerie-Ordnername zulaessig ist. */
function gallery_is_valid_folder(string $folder): bool
{
    if ($folder === '') {
        return true;
    }
    return preg_match('/^[\pL\pN][\pL\pN_-]{0,63}$/u', $folder) === 1;
}

/** Absoluter Dateisystempfad eines Galerie-Ordners ('' = Basisordner). */
function gallery_folder_dir(string $folder = ''): string
{
    $base = gallery_base_dir();
    if ($folder === '' || !gallery_is_valid_folder($folder)) {
        return $base;
    }
    return $base . '/' . $folder;
}

/** Relativer URL-Praefix (ohne fuehrenden Slash) fuer einen Galerie-Ordner. */
function gallery_folder_url_prefix(string $folder = ''): string
{
    if ($folder === '' || !gallery_is_valid_folder($folder)) {
        return 'data/uploads/gallery/';
    }
    return 'data/uploads/gallery/' . rawurlencode($folder) . '/';
}

/** Prueft, ob eine Dateiendung zu den erlaubten Galerie-Bildformaten gehoert. */
function gallery_is_image_filename(string $name): bool
{
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
}

/**
 * Listet alle Bilder in einem einzelnen Galerie-Ordner (neueste zuerst).
 *
 * @return array<int, array{name:string,folder:string,url:string,size:int,sizeLabel:string,modified:int,ext:string}>
 */
function gallery_list_images(string $folder = ''): array
{
    if (!gallery_is_valid_folder($folder)) {
        return [];
    }
    $dir = gallery_folder_dir($folder);
    if (!is_dir($dir)) {
        return [];
    }
    $prefix = gallery_folder_url_prefix($folder);
    $items = [];
    $entries = scandir($dir) ?: [];
    foreach ($entries as $entry) {
        if ($entry === '' || $entry[0] === '.') {
            continue;
        }
        $path = $dir . '/' . $entry;
        if (!is_file($path) || is_link($path) || !gallery_is_image_filename($entry)) {
            continue;
        }
        $size = (int)(@filesize($path) ?: 0);
        $mtime = (int)(@filemtime($path) ?: 0);
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        $items[] = [
            'name' => $entry,
            'folder' => $folder,
            'url' => url($prefix . rawurlencode($entry)),
            'size' => $size,
            'sizeLabel' => function_exists('format_bytes') ? format_bytes($size) : ($size . ' B'),
            'modified' => $mtime,
            'ext' => $ext,
        ];
    }
    usort($items, static function (array $a, array $b): int {
        if ($a['modified'] === $b['modified']) {
            return strcasecmp($a['name'], $b['name']);
        }
        return $b['modified'] <=> $a['modified'];
    });
    return $items;
}

/**
 * Listet alle Galerie-Ordner (zuerst '' fuer Allgemein, dann Unterordner A–Z)
 * jeweils mit Bildanzahl.
 *
 * @return array<int, array{name:string,count:int}>
 */
function gallery_list_folders(): array
{
    $base = gallery_base_dir();
    $rootCount = count(gallery_list_images(''));
    $folders = [['name' => '', 'count' => $rootCount]];
    if (!is_dir($base)) {
        return $folders;
    }
    $sub = [];
    foreach (scandir($base) ?: [] as $entry) {
        if ($entry === '' || $entry[0] === '.' || !gallery_is_valid_folder($entry)) {
            continue;
        }
        $path = $base . '/' . $entry;
        if (!is_dir($path) || is_link($path)) {
            continue;
        }
        $sub[] = $entry;
    }
    natcasesort($sub);
    foreach ($sub as $name) {
        $folders[] = [
            'name' => $name,
            'count' => count(gallery_list_images($name)),
        ];
    }
    return $folders;
}

/**
 * Kompletter Katalog aller Galerie-Ordner und -Bilder fuer Dialog & Dateimanager.
 *
 * @return array{folders:array<int,array{name:string,count:int}>,images:array<int,array<string,mixed>>}
 */
function gallery_catalog(): array
{
    $folders = gallery_list_folders();
    $images = [];
    foreach ($folders as $f) {
        foreach (gallery_list_images((string)$f['name']) as $img) {
            $images[] = $img;
        }
    }
    return [
        'folders' => $folders,
        'images' => $images,
    ];
}

/**
 * Legt einen neuen Unterordner unter data/uploads/gallery/ an.
 *
 * @return array{ok:bool,folder?:string,error?:string}
 */
function gallery_create_folder(string $rawName): array
{
    $slug = gallery_normalize_folder($rawName);
    if ($slug === '' || !gallery_is_valid_folder($slug)) {
        return ['ok' => false, 'error' => t('gallery_folder_invalid')];
    }
    $base = gallery_base_dir();
    if (!is_dir($base) && !@mkdir($base, 0755, true)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    $target = $base . '/' . $slug;
    if (is_dir($target)) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    if (!@mkdir($target, 0755, true)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    return ['ok' => true, 'folder' => $slug];
}

/** Loescht ein einzelnes Bild in einem Galerie-Ordner. */
function gallery_delete_image(string $folder, string $name): bool
{
    $folder = trim($folder);
    $name = basename($name);
    if (!gallery_is_valid_folder($folder) || $name === '' || $name[0] === '.') {
        return false;
    }
    // Eingebundene Bilder schützt auch der Kern (nicht nur der Handler).
    $relative = 'gallery/' . ($folder !== '' ? $folder . '/' : '') . $name;
    if (function_exists('upload_is_used') && upload_is_used($relative)) {
        return false;
    }
    $path = gallery_folder_dir($folder) . '/' . $name;
    if (!is_file($path) || is_link($path)) {
        return false;
    }
    if (!@unlink($path)) {
        return false;
    }
    install_size_forget();
    return true;
}

/**
 * Benennt ein nicht verwendetes Galerie-Bild um (Dateiendung bleibt).
 * Der neue Stamm wird wie bei gallery_upload_safe_name() bereinigt
 * (Umlaute bleiben erhalten, Kleinschreibung). Kollisionen und
 * verwendete Bilder werden verweigert statt ueberschrieben/umgangen.
 *
 * @return array{ok:bool,name?:string,error?:string}
 */
function gallery_rename_image(string $folder, string $name, string $rawNewStem): array
{
    $folder = trim($folder);
    $name = basename($name);
    if (!gallery_is_valid_folder($folder) || $name === '' || $name[0] === '.' || !gallery_is_image_filename($name)) {
        return ['ok' => false, 'error' => t('gallery_rename_failed')];
    }
    $relative = 'gallery/' . ($folder !== '' ? $folder . '/' : '') . $name;
    if (function_exists('upload_is_used') && upload_is_used($relative)) {
        return ['ok' => false, 'error' => sprintf(t('gallery_rename_inuse'), $name)];
    }
    $dir = gallery_folder_dir($folder);
    $src = $dir . '/' . $name;
    if (!is_file($src) || is_link($src)) {
        return ['ok' => false, 'error' => t('gallery_rename_failed')];
    }
    // Eingegebene Endung abstreifen (die originale bleibt massgeblich).
    $rawBase = basename(str_replace('\\', '/', trim($rawNewStem)));
    $stem = (string)(pathinfo($rawBase, PATHINFO_FILENAME) ?? '');
    $stem = preg_replace('/[\x00-\x1F\x7F]+/u', '', $stem) ?? '';
    if (class_exists('Normalizer')) {
        $norm = \Normalizer::normalize($stem, \Normalizer::FORM_C);
        if (is_string($norm) && $norm !== '') {
            $stem = $norm;
        }
    }
    $stem = function_exists('mb_strtolower') ? mb_strtolower($stem, 'UTF-8') : strtolower($stem);
    $stem = preg_replace('/[^\pL\pN_-]+/u', '-', $stem) ?? '';
    $stem = preg_replace('/-{2,}/', '-', $stem) ?? $stem;
    $stem = trim($stem, '-_');
    if (function_exists('mb_strlen') && mb_strlen($stem, 'UTF-8') > 80) {
        $stem = rtrim(mb_substr($stem, 0, 80, 'UTF-8'), '-_');
    } elseif (strlen($stem) > 80) {
        $stem = rtrim(substr($stem, 0, 80), '-_');
    }
    if ($stem === '') {
        return ['ok' => false, 'error' => t('gallery_rename_invalid')];
    }
    $ext = strtolower((string)(pathinfo($name, PATHINFO_EXTENSION) ?? ''));
    $newName = $stem . ($ext !== '' ? '.' . $ext : '');
    if ($newName === $name) {
        return ['ok' => true, 'name' => $newName];
    }
    $dst = $dir . '/' . $newName;
    if (file_exists($dst) || is_link($dst)) {
        return ['ok' => false, 'error' => sprintf(t('gallery_rename_exists'), $newName)];
    }
    if (!@rename($src, $dst)) {
        return ['ok' => false, 'error' => t('gallery_rename_failed')];
    }
    install_size_forget();
    return ['ok' => true, 'name' => $newName];
}

/**
 * Kopiert Bilder aus einem Galerie-Ordner in einen anderen (Original bleibt).
 *
 * Gleiche Inhalte im Ziel werden uebersprungen (kein Duplikat); belegt ein
 * anderer Dateiinhalt den Namen, bekommt die Kopie ein -2, -3, ...
 * Eingebundene Bilder duerfen kopiert werden (die Kopie ist eine neue Datei);
 * die Quelle bleibt unberuehrt.
 *
 * @param string[] $names Dateinamen im Quellordner
 * @return array{ok:bool,copied:int,skipped:int,failed:int,error?:string}
 */
function gallery_copy_images(string $fromFolder, array $names, string $toFolder): array
{
    $fromFolder = trim($fromFolder);
    $toFolder = trim($toFolder);
    if (!gallery_is_valid_folder($fromFolder) || !gallery_is_valid_folder($toFolder)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_folder_invalid')];
    }
    if ($fromFolder === $toFolder) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_copy_same_folder')];
    }
    $srcDir = gallery_folder_dir($fromFolder);
    $dstDir = gallery_folder_dir($toFolder);
    if (!is_dir($srcDir)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_folder_not_found')];
    }
    // Zielordner wird bei Bedarf angelegt (Hauptordner '' existiert immer gedanklich).
    if (!is_dir($dstDir) && !@mkdir($dstDir, 0755, true)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('save_failed')];
    }
    $copied = 0; $skipped = 0; $failed = 0;
    foreach ($names as $rawName) {
        $name = basename((string)$rawName);
        if ($name === '' || $name[0] === '.' || !gallery_is_image_filename($name)) {
            $failed++;
            continue;
        }
        $src = $srcDir . '/' . $name;
        if (!is_file($src) || is_link($src)) {
            $failed++;
            continue;
        }
        // Gleicher Inhalt schon im Ziel? Dann nichts kopieren.
        // gallery_same_file_exists schliesst die gleichnamige Datei aus,
        // daher hier zusaetzlich den Namen selbst pruefen.
        $existing = gallery_same_file_exists($src, $dstDir);
        $sameName = $dstDir . '/' . $name;
        if ($existing === null && is_file($sameName)
            && (int)@filesize($sameName) === (int)@filesize($src)
            && @hash_file('sha256', $sameName) === @hash_file('sha256', $src)) {
            $existing = $name;
        }
        if ($existing !== null) {
            $skipped++;
            continue;
        }
        $targetName = $name;
        $target = $dstDir . '/' . $targetName;
        if (file_exists($target)) {
            $stem = (string)(pathinfo($targetName, PATHINFO_FILENAME) ?? $targetName);
            $ext = (string)(pathinfo($targetName, PATHINFO_EXTENSION) ?? '');
            $n = 2;
            do {
                $suffix = '-' . $n;
                $targetName = $stem . $suffix . ($ext !== '' ? '.' . $ext : '');
                $target = $dstDir . '/' . $targetName;
                $n++;
            } while (file_exists($target));
        }
        if (@copy($src, $target)) {
            $copied++;
        } else {
            $failed++;
        }
    }
    if ($copied > 0 || $skipped > 0) {
        install_size_forget();
        return ['ok' => true, 'copied' => $copied, 'skipped' => $skipped, 'failed' => $failed];
    }
    return ['ok' => false, 'copied' => 0, 'skipped' => $skipped, 'failed' => $failed, 'error' => t('gallery_copy_failed')];
}

/**
 * Verschiebt Bilder aus einem Galerie-Ordner in einen anderen.
 *
 * Wie gallery_copy_images (Dedup: gleicher Inhalt im Ziel wird uebersprungen
 * und die Quelle dann entfernt), zusaetzlich: Eingebundene/verwendete Bilder
 * werden NICHT verschoben (sie bleiben stehen und zaehlen als uebersprungen),
 * damit keine Seite ins Leere verlinkt. Die Pruefung laeuft hier im Kern und
 * nicht nur im Handler.
 *
 * @param string[] $names Dateinamen im Quellordner
 * @return array{ok:bool,copied:int,skipped:int,failed:int,error?:string}
 */
function gallery_move_images(string $fromFolder, array $names, string $toFolder): array
{
    $fromFolder = trim($fromFolder);
    $toFolder = trim($toFolder);
    if (!gallery_is_valid_folder($fromFolder) || !gallery_is_valid_folder($toFolder)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_folder_invalid')];
    }
    if ($fromFolder === $toFolder) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_copy_same_folder')];
    }
    $srcDir = gallery_folder_dir($fromFolder);
    $dstDir = gallery_folder_dir($toFolder);
    if (!is_dir($srcDir)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('gallery_folder_not_found')];
    }
    if (!is_dir($dstDir) && !@mkdir($dstDir, 0755, true)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('save_failed')];
    }
    $copied = 0; $skipped = 0; $failed = 0;
    foreach ($names as $rawName) {
        $name = basename((string)$rawName);
        if ($name === '' || $name[0] === '.' || !gallery_is_image_filename($name)) {
            $failed++;
            continue;
        }
        $src = $srcDir . '/' . $name;
        if (!is_file($src) || is_link($src)) {
            $failed++;
            continue;
        }
        // Verwendete Bilder bleiben stehen (kein Verschieben).
        $relative = 'gallery/' . ($fromFolder !== '' ? $fromFolder . '/' : '') . $name;
        if (function_exists('upload_is_used') && upload_is_used($relative)) {
            $skipped++;
            continue;
        }
        // Gleicher Inhalt schon im Ziel? Quelle dann entfernen.
        $existing = gallery_same_file_exists($src, $dstDir);
        $sameName = $dstDir . '/' . $name;
        if ($existing === null && is_file($sameName)
            && (int)@filesize($sameName) === (int)@filesize($src)
            && @hash_file('sha256', $sameName) === @hash_file('sha256', $src)) {
            $existing = $name;
        }
        if ($existing !== null) {
            if (@unlink($src)) {
                $copied++;
            } else {
                $failed++;
            }
            continue;
        }
        $targetName = $name;
        $target = $dstDir . '/' . $targetName;
        if (file_exists($target)) {
            $stem = (string)(pathinfo($targetName, PATHINFO_FILENAME) ?? $targetName);
            $ext = (string)(pathinfo($targetName, PATHINFO_EXTENSION) ?? '');
            $n = 2;
            do {
                $targetName = $stem . '-' . $n . ($ext !== '' ? '.' . $ext : '');
                $target = $dstDir . '/' . $targetName;
                $n++;
            } while (file_exists($target));
        }
        if (!@copy($src, $target)) {
            $failed++;
            continue;
        }
        if (@unlink($src)) {
            $copied++;
        } else {
            $failed++;
        }
    }
    if ($copied > 0 || $skipped > 0) {
        install_size_forget();
        return ['ok' => true, 'copied' => $copied, 'skipped' => $skipped, 'failed' => $failed];
    }
    return ['ok' => false, 'copied' => 0, 'skipped' => $skipped, 'failed' => $failed, 'error' => t('gallery_move_failed')];
}

/**
 * Loescht einen Galerie-Unterordner (niemals den Basisordner '') samt Inhalt.
 *
 * @return array{ok:bool,deleted_files?:int,error?:string}
 */
function gallery_delete_folder(string $folder): array
{
    $folder = trim($folder);
    if ($folder === '' || !gallery_is_valid_folder($folder)) {
        return ['ok' => false, 'error' => t('gallery_folder_invalid')];
    }
    $dir = gallery_folder_dir($folder);
    if (!is_dir($dir) || is_link($dir)) {
        return ['ok' => false, 'error' => t('gallery_folder_not_found')];
    }
    // Enthält der Ordner noch eingebundene Bilder, bleibt er komplett stehen.
    if (function_exists('upload_is_used')) {
        $used = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_file($path) && upload_is_used('gallery/' . $folder . '/' . $entry)) {
                $used[] = $entry;
            }
        }
        if ($used !== []) {
            return ['ok' => false, 'error' => sprintf(t('upload_delete_folder_inuse'), implode(', ', $used))];
        }
    }
    $deleted = 0;
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        if (is_file($path) || is_link($path)) {
            if (@unlink($path)) {
                $deleted++;
            }
        }
    }
    if (!@rmdir($dir)) {
        return ['ok' => false, 'error' => t('gallery_folder_delete_failed')];
    }
    install_size_forget();
    return ['ok' => true, 'deleted_files' => $deleted];
}

/**
 * Benennt einen Galerie-Unterordner um und aktualisiert bestehende Bild-URLs
 * in pages.json, damit bereits eingebundene Galerien auf Seiten intakt bleiben.
 *
 * @return array{ok:bool,folder?:string,updated_pages?:int,error?:string}
 */
function gallery_rename_folder(string $oldFolder, string $rawNewName): array
{
    $oldFolder = trim($oldFolder);
    if ($oldFolder === '' || !gallery_is_valid_folder($oldFolder)) {
        return ['ok' => false, 'error' => t('gallery_folder_invalid')];
    }
    $newSlug = gallery_normalize_folder($rawNewName);
    if ($newSlug === '' || !gallery_is_valid_folder($newSlug)) {
        return ['ok' => false, 'error' => t('gallery_folder_invalid')];
    }
    if ($newSlug === $oldFolder) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    $oldDir = gallery_folder_dir($oldFolder);
    if (!is_dir($oldDir) || is_link($oldDir)) {
        return ['ok' => false, 'error' => t('gallery_folder_not_found')];
    }
    $newDir = gallery_folder_dir($newSlug);
    if (is_dir($newDir) || file_exists($newDir)) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    if (!@rename($oldDir, $newDir)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }

    // Eingebundene Galerie-URLs in allen Seiten automatisch auf den neuen Ordner zeigen lassen.
    $oldNeedle = 'data/uploads/gallery/' . $oldFolder . '/';
    $newNeedle = 'data/uploads/gallery/' . $newSlug . '/';
    $updatedPages = 0;
    if (function_exists('read_pages') && function_exists('write_pages')) {
        $pages = read_pages();
        $changed = false;
        foreach ($pages as &$page) {
            if (!is_array($page)) {
                continue;
            }
            if (trim((string)($page['portfolio_folder'] ?? '')) === $oldFolder) {
                $page['portfolio_folder'] = $newSlug;
                $updatedPages++;
                $changed = true;
            }
            $content = (string)($page['content'] ?? '');
            if ($content !== '' && strpos($content, $oldNeedle) !== false) {
                $page['content'] = str_replace($oldNeedle, $newNeedle, $content);
                $updatedPages++;
                $changed = true;
            }
        }
        unset($page);
        if ($changed) {
            write_pages($pages);
        }
    }

    return ['ok' => true, 'folder' => $newSlug, 'updated_pages' => $updatedPages];
}

/** JSON-Endpoint: neuen Galerie-Ordner direkt aus dem Editor-Dialog anlegen. */
function gallery_handle_folder_create(): void
{
    header('Content-Type: application/json; charset=utf-8');
    if (!is_post()) {
        http_response_code(405);
        echo json_encode(['error' => t('save_failed')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    require_csrf();
    $res = gallery_create_folder((string)($_POST['name'] ?? ''));
    if (empty($res['ok'])) {
        http_response_code(400);
        echo json_encode(['error' => (string)($res['error'] ?? t('save_failed'))], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'folder' => $res['folder'],
        'folders' => gallery_list_folders(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** JSON-Endpoint: Galerie-Unterordner direkt aus dem Editor-Dialog loeschen. */
function gallery_handle_folder_delete(): void
{
    header('Content-Type: application/json; charset=utf-8');
    if (!is_post()) {
        http_response_code(405);
        echo json_encode(['error' => t('save_failed')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $res = gallery_delete_folder($folder);
    if (empty($res['ok'])) {
        http_response_code(400);
        echo json_encode(['error' => (string)($res['error'] ?? t('gallery_folder_delete_failed'))], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'folder' => $folder,
        'deleted_files' => (int)($res['deleted_files'] ?? 0),
        'folders' => gallery_list_folders(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** JSON-Endpoint: Galerie-Unterordner direkt aus dem Editor-Dialog umbenennen. */
function gallery_handle_folder_rename(): void
{
    header('Content-Type: application/json; charset=utf-8');
    if (!is_post()) {
        http_response_code(405);
        echo json_encode(['error' => t('save_failed')], JSON_UNESCAPED_UNICODE);
        exit;
    }
    require_csrf();
    $oldFolder = trim((string)($_POST['folder'] ?? ''));
    $newName = (string)($_POST['new_name'] ?? '');
    $res = gallery_rename_folder($oldFolder, $newName);
    if (empty($res['ok'])) {
        http_response_code(400);
        echo json_encode(['error' => (string)($res['error'] ?? t('save_failed'))], JSON_UNESCAPED_UNICODE);
        exit;
    }
    echo json_encode([
        'ok' => true,
        'folder' => (string)$res['folder'],
        'old_folder' => $oldFolder,
        'updated_pages' => (int)($res['updated_pages'] ?? 0),
        'folders' => gallery_list_folders(),
        'images' => gallery_catalog()['images'] ?? [],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function gallery_same_file_exists(string $path, ?string $dir = null): ?string
{
    $bytes = (int)@filesize($path);
    $hash = @hash_file('sha256', $path);
    if ($bytes <= 0 || $hash === false) {
        return null;
    }
    $searchDir = $dir ?? dirname($path);
    $self = basename($path);
    foreach (glob($searchDir . '/*') ?: [] as $existing) {
        if (!is_file($existing) || basename($existing) === $self) {
            continue;
        }
        if ((int)@filesize($existing) !== $bytes) {
            continue;
        }
        if (@hash_file('sha256', $existing) === $hash) {
            return basename($existing);
        }
    }
    return null;
}

/**
 * Lesbarer, sicherer Dateiname fuer einen Galerie-Upload.
 *
 * Der originale Dateiname traegt haeufig schon die gewuenschte
 * Beschriftung (z. B. `duenen2.webp`): Bleibt er erhalten, kann das
 * Portfolio-Theme aus dem Namen die Bildunterschrift ableiten, statt
 * einen Zufalls-Hash zu zeigen. Kamera-Namen (`IMG_1234`, `DSC0001`)
 * und leere Stems bekommen dagegen weiter einen Zufallsnamen, damit sie
 * nicht als sinnlose Unterschrift auftauchen. Umlaute und andere
 * Buchstaben bleiben im Namen (`Dünen-gewebt.webp` bleibt lesbar und
 * wird zur Unterschrift „Dünen gewebt“); nur unsichere Zeichen werden
 * bereinigt. Kollisionen per Zusaetzchen (-2, -3 ...) aufgeloest; wer die
 * gleiche Datei schon im Ordner hat, loest weiter den Dedup-Pfad aus.
 */
function gallery_upload_safe_name(string $original, string $dir): string
{
    $base = basename(str_replace('\\', '/', $original));
    $stem = (string)(pathinfo($base, PATHINFO_FILENAME) ?? '');
    $stem = preg_replace('/[\x00-\x1F\x7F]+/u', '', $stem) ?? '';
    // Unicode normalisieren, damit z. B. Doppelpunkt-Folgen nicht zerfallen.
    if (class_exists('Normalizer')) {
        $norm = \Normalizer::normalize($stem, \Normalizer::FORM_C);
        if (is_string($norm) && $norm !== '') { $stem = $norm; }
    }
    // Nur Buchstaben/Zahlen (inkl. Umlaute) plus - und _ behalten;
    // alles andere wird ein Bindestrich. Kleinschreibung: Umlaute bleiben.
    $slug = function_exists('mb_strtolower') ? mb_strtolower($stem, 'UTF-8') : strtolower($stem);
    $slug = preg_replace('/[^\pL\pN_-]+/u', '-', $slug) ?? '';
    $slug = preg_replace('/-{2,}/', '-', $slug) ?? $slug;
    $slug = trim($slug, '-_');
    if (function_exists('mb_strlen') && mb_strlen($slug, 'UTF-8') > 80) {
        $slug = rtrim(mb_substr($slug, 0, 80, 'UTF-8'), '-_');
    } elseif (strlen($slug) > 80) {
        $slug = rtrim(substr($slug, 0, 80), '-_');
    }
    // Kamera-/serienartige Namen sind keine Beschriftung.
    $isCameraLike = (bool)preg_match('/^(img|dsc|dscn|mv_|file|pxl|vid|mm|pano|burst)[_-]?[0-9]{2,}$/i', $slug)
        || (bool)preg_match('/^[0-9]+$/', $slug)
        // Reiner Zufalls-Hash (16-stellig wie bisher): keine Beschriftung.
        || (bool)preg_match('/^[a-f0-9]{16,}$/i', $slug);
    if ($slug === '' || $isCameraLike) {
        return bin2hex(random_bytes(8));
    }
    // Bereits vorhandene Datei im selben Ordner? Nummer erhoehen.
    if (!glob($dir . '/' . $slug . '.*')) {
        return $slug;
    }
    $n = 2;
    while (glob($dir . '/' . $slug . '-' . $n . '.*')) {
        $n++;
    }
    return $slug . '-' . $n;
}

/**
 * Nimmt ein Bild fuer die Galerie entgegen und antwortet mit JSON.
 *
 * Aufgerufen aus dem Editor-Dialog. Erlaubt sind nur Bilder (kein PDF, kein
 * Audio) – eine Galerie ist eine Galerie. Der Editor zeigt die Fehlermeldung
 * direkt im Dialog an.
 */
function gallery_handle_upload(): void
{
    $fail = static function (string $message, int $status = 400): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (!is_post()) {
        $fail(t('upload_error'), 405);
    }
    require_csrf();
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        $fail(t('no_file'));
    }

    $file = $_FILES['file'];
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        $fail(sprintf(t('gallery_upload_too_large'), gallery_upload_max_mb()));
    }
    if ($error !== UPLOAD_ERR_OK) {
        $fail(t('upload_error'));
    }

    $maxBytes = gallery_upload_max_bytes();
    if ((int)($file['size'] ?? 0) > $maxBytes) {
        $fail(sprintf(t('gallery_upload_too_large'), gallery_upload_max_mb()));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowed, true)) {
        $fail(t('gallery_upload_type'));
    }
    $info = gallery_image_info($file['tmp_name']);
    if ($info === null) {
        $fail(t('gallery_upload_type'));
    }
    if ($info['width'] * $info['height'] > gallery_max_pixels()) {
        $fail(sprintf(t('gallery_upload_too_many_pixels'), (int)round(gallery_max_pixels() / 1_000_000)));
    }

    $folder = trim((string)($_POST['folder'] ?? ''));
    if ($folder !== '') {
        $folder = gallery_normalize_folder($folder);
        if ($folder === '' || !gallery_is_valid_folder($folder)) {
            $fail(t('gallery_folder_invalid'));
        }
    }

    $uploadDir = gallery_folder_dir($folder);
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadBytes = (int)($file['size'] ?? 0);
    // Lesbarer Name aus der Originaldatei, wenn sinnvoll (s. o.).
    $base = gallery_upload_safe_name((string)($file['name'] ?? ''), $uploadDir);
    $keepOriginal = gallery_fits_limits($info, $uploadBytes, $file['tmp_name'], $mime);
    $processed = $keepOriginal
        ? ['ok' => false, 'reason' => 'already_fits']
        : gallery_resize_file($file['tmp_name'], $mime, $uploadDir . '/' . $base);

    if (!empty($processed['ok']) && !empty($processed['path'])) {
        $path = (string)$processed['path'];
        $name = basename($path);
        $width = (int)($processed['width'] ?? 0);
        $height = (int)($processed['height'] ?? 0);
        $resized = !empty($processed['resized']);
    } elseif ($keepOriginal || (!gallery_can_resize() && $info['width'] <= gallery_max_width() && $info['height'] <= gallery_max_height())) {
        // Das Bild passt bereits (Masse, Groesse, keine Drehung) oder der
        // Server kann nicht verkleinern, hat aber auch nichts zu tun: Die
        // Datei bleibt unveraendert. Animation, Palette und die Qualitaet aus
        // dem Browser gehen so nicht verloren.
        $extension = gallery_extension_for($info['type']);
        $name = $base . '.' . $extension;
        $path = $uploadDir . '/' . $name;
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            $fail(t('save_failed'), 500);
        }
        $width = $info['width'];
        $height = $info['height'];
        $resized = false;
    } else {
        // Verkleinern war noetig, hat aber nicht geklappt. Das Original darf
        // dann nicht in die Galerie: Es waere zu gross oder falsch gedreht.
        $fail(t('gallery_upload_resize_failed'), 500);
    }

    // Doppelte Dateien vermeiden: Liegt dieselbe Datei schon im Ordner, bleibt
    // die vorhandene stehen und die neue wird verworfen. Die Seiten verweisen
    // dann alle auf eine Datei.
    $alreadyThere = gallery_same_file_exists($path, $uploadDir);
    if ($alreadyThere !== null) {
        @unlink($path);
        $name = $alreadyThere;
        $path = $uploadDir . '/' . $alreadyThere;
    }

    $bytes = (int)@filesize($path);
    install_size_forget();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'location' => url(gallery_folder_url_prefix($folder) . rawurlencode($name)),
        'name' => $name,
        'folder' => $folder,
        'width' => $width,
        'height' => $height,
        'bytes' => $bytes,
        'resized' => $resized,
        // true, wenn die Datei unveraendert uebernommen wurde – das ist der
        // Normalfall, wenn der Browser schon verkleinert hat.
        'kept' => $keepOriginal,
        // Ehrlicher Hinweis, ob der Server verkleinern koennte. Ohne GD muss
        // der Browser die Arbeit gemacht haben.
        'server_resize' => gallery_can_resize(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/** Grenze fuer Meldungen in MB, mindestens 1. */
function gallery_upload_max_mb(): int
{
    return max(1, (int)round(gallery_upload_max_bytes() / 1024 / 1024));
}

/**
 * Bild auf die Galerie-Grenzen bringen und neu schreiben.
 *
 * Rueckgabe:
 *   ok       – true, wenn eine Datei geschrieben wurde
 *   resized  – true, wenn tatsaechlich verkleinert/neu kodiert wurde
 *   width/height/bytes – Werte der geschriebenen Datei
 *   reason   – 'no_gd', 'unsupported', 'write_failed' bei ok=false
 *
 * Ohne GD bleibt das Bild unveraendert (ok=false, reason=no_gd): Der Aufrufer
 * speichert dann die Originaldatei und meldet die Masse ehrlich zurueck.
 */
function gallery_resize_file(string $source, string $mime, string $targetBase): array
{
    $info = gallery_image_info($source);
    if ($info === null) {
        return ['ok' => false, 'resized' => false, 'reason' => 'unsupported'];
    }
    $maxWidth = gallery_max_width();
    $maxHeight = gallery_max_height();
    [$fitWidth, $fitHeight] = gallery_fit_size($info['width'], $info['height'], $maxWidth, $maxHeight);
    $originalBytes = (int)@filesize($source);

    if (!gallery_can_resize()) {
        return ['ok' => false, 'resized' => false, 'reason' => 'no_gd'];
    }

    $raw = @file_get_contents($source);
    if ($raw === false) {
        return ['ok' => false, 'resized' => false, 'reason' => 'read_failed'];
    }
    $image = @imagecreatefromstring($raw);
    if (!$image) {
        return ['ok' => false, 'resized' => false, 'reason' => 'unsupported'];
    }

    // Handyfotos tragen die Drehung im EXIF-Kopf; ohne diese Korrektur waeren
    // Hochkantbilder in der Galerie auf der Seite liegend.
    $orientation = gallery_exif_orientation($source, $mime);
    if ($orientation > 1 && function_exists('imagerotate')) {
        $image = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0) ?: $image,
            5, 6 => imagerotate($image, -90, 0) ?: $image,
            7, 8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }

    // Palette-Bilder (GIF, indizierte PNGs) kann imagewebp() nicht schreiben:
    // Es meldet Erfolg und legt eine leere Datei an. Vor dem Bearbeiten in
    // Echttfarben umwandeln, sonst entstehen 0-Byte-Bilder.
    if (!imageistruecolor($image) && function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($image);
    }

    $sourceWidth = imagesx($image);
    $sourceHeight = imagesy($image);
    [$fitWidth, $fitHeight] = gallery_fit_size($sourceWidth, $sourceHeight, $maxWidth, $maxHeight);
    $needsScale = $fitWidth !== $sourceWidth || $fitHeight !== $sourceHeight;

    $canvas = $needsScale ? imagecreatetruecolor($fitWidth, $fitHeight) : $image;
    if ($needsScale && $canvas) {
        // Transparenz von PNG/GIF/WebP erhalten: sonst werden die Ecken
        // schwarz, sobald ein Bild nicht rechteckig gefuellt ist.
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $fitWidth, $fitHeight, $transparent);
        imagealphablending($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $fitWidth, $fitHeight, $sourceWidth, $sourceHeight);
    }
    if (!$canvas) {
        imagedestroy($image);
        return ['ok' => false, 'resized' => false, 'reason' => 'write_failed'];
    }

    // Ausgabeformat waehlen: WebP ist klein und kann Transparenz. Ohne
    // WebP-Schreiber bleibt PNG fuer Bilder mit Transparenz, sonst JPEG
    // (kleinster gemeinsamer Nenner und ueberall lesbar).
    $hasAlpha = in_array($info['type'], [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);
    if (function_exists('imagewebp')) {
        $extension = 'webp';
    } elseif ($hasAlpha && function_exists('imagepng')) {
        $extension = 'png';
    } elseif (function_exists('imagejpeg')) {
        $extension = 'jpg';
    } elseif (function_exists('imagepng')) {
        $extension = 'png';
    } else {
        if ($canvas !== $image) {
            imagedestroy($canvas);
        }
        imagedestroy($image);
        return ['ok' => false, 'resized' => false, 'reason' => 'write_failed'];
    }

    $written = null;
    // Qualitaet stufenweise senken, bis die Datei klein genug ist. PNG kennt
    // keine Qualitaetsstufe, dort bleibt ein Durchlauf.
    $stufen = $extension === 'png' ? [null] : [82, 74, 66];
    foreach ($stufen as $quality) {
        $path = $targetBase . '.' . $extension;
        $ok = match ($extension) {
            'webp' => @imagewebp($canvas, $path, (int)$quality),
            'png' => @imagepng($canvas, $path),
            default => @imagejpeg($canvas, $path, (int)$quality),
        };
        // filesize() pruefen: imagewebp() meldet auch dann true, wenn es
        // nichts geschrieben hat (z. B. bei einem nicht unterstuetzten Bild).
        if (!$ok || (int)@filesize($path) <= 0) {
            @unlink($path);
            break;
        }
        $written = $path;
        if ((int)@filesize($path) <= gallery_target_bytes()) {
            break;
        }
    }
    if ($written === null) {
        // WebP ist vorhanden, schreibt aber nicht: als JPEG bzw. PNG retten.
        foreach (['jpg', 'png'] as $format) {
            if (!function_exists('image' . $format)) {
                continue;
            }
            $path = $targetBase . '.' . $format;
            $ok = $format === 'png' ? @imagepng($canvas, $path) : @imagejpeg($canvas, $path, 82);
            if ($ok && (int)@filesize($path) > 0) {
                $written = $path;
                break;
            }
            @unlink($path);
        }
    }

    if ($canvas !== $image) {
        imagedestroy($canvas);
    }
    imagedestroy($image);

    if ($written === null) {
        return ['ok' => false, 'resized' => false, 'reason' => 'write_failed'];
    }
    return [
        'ok' => true,
        'resized' => $needsScale || (int)@filesize($written) < $originalBytes,
        'width' => $fitWidth,
        'height' => $fitHeight,
        'bytes' => (int)@filesize($written),
        'path' => $written,
    ];
}
