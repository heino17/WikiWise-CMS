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
    $keys = ['title', 'open', 'prev', 'next', 'close', 'counter', 'start', 'stop', 'dots'];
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
    return '<script type="application/json" id="ww-gallery-i18n">' . gallery_i18n_json() . '</script>' . "\n"
        . '<script src="' . e(url('assets/js/gallery.js')) . '"></script>';
}

/**
 * Liegt diese Datei schon im Upload-Ordner?
 *
 * Beim wiederholten Einfuegen desselben Bibliotheksbildes laedt der Browser
 * die verkleinerte Fassung jedes Mal neu hoch – ohne diesen Vergleich
 * haeufen sich identische Dateien. Rueckgabe: Name der vorhandenen Datei
 * oder null.
 */
function gallery_same_file_exists(string $path): ?string
{
    $bytes = (int)@filesize($path);
    $hash = @hash_file('sha256', $path);
    if ($bytes <= 0 || $hash === false) {
        return null;
    }
    $self = basename($path);
    foreach (glob(DATA_DIR . '/uploads/*') ?: [] as $existing) {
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

    $uploadDir = DATA_DIR . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $uploadBytes = (int)($file['size'] ?? 0);
    $base = bin2hex(random_bytes(8));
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
    $alreadyThere = gallery_same_file_exists($path);
    if ($alreadyThere !== null) {
        @unlink($path);
        $name = $alreadyThere;
        $path = $uploadDir . '/' . $alreadyThere;
    }

    $bytes = (int)@filesize($path);
    install_size_forget();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'location' => url('data/uploads/' . $name),
        'name' => $name,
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
