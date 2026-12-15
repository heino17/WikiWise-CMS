<?php
declare(strict_types=1);

/**
 * Integritätsprüfung der JSON-Dateien in data/.
 *
 * - integrity_scan() prüft alle data/*.json auf Lesbarkeit und gültiges JSON
 *   (bestehende Dateien; fehlende Dateien sind kein Fehler, sie entstehen beim
 *   ersten Speichern).
 * - integrity_preserve_corrupt() legt eine kaputte Datei als .kaputt-Kopie
 *   unter data/corrupt/ ab, bevor sie überschrieben werden kann.
 */

const WW_INTEGRITY_CORRUPT_DIR = 'corrupt';
const WW_INTEGRITY_MAX_COPIES = 20;

function integrity_corrupt_dir(): string
{
    return DATA_DIR . '/' . WW_INTEGRITY_CORRUPT_DIR;
}

function integrity_htaccess(): string
{
    return "# Kaputte JSON-Kopien enthalten Nutzerdaten.\n"
        . "<IfModule mod_authz_core.c>\n"
        . "    Require all denied\n"
        . "</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\n"
        . "    Order allow,deny\n"
        . "    Deny from all\n"
        . "</IfModule>\n"
        . "Options -Indexes\n";
}

function integrity_ensure_corrupt_dir(): bool
{
    $dir = integrity_corrupt_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return false;
    }
    $htaccess = $dir . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, integrity_htaccess());
        @chmod($htaccess, 0644);
    }
    return true;
}

/**
 * Sichert den rohen Inhalt einer beschädigten Datei unter data/corrupt/.
 * Derselbe Inhalt wird nicht mehrfach abgelegt. Liefert den Dateinamen der
 * Kopie oder NULL, wenn das Schreiben nicht möglich war.
 */
function integrity_preserve_corrupt(string $file, string $raw): ?string
{
    static $saved = [];
    $base = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file));
    if (!is_string($base) || $base === '') {
        $base = 'datei.json';
    }
    $hash = hash('sha256', $raw);
    $key = $base . ':' . $hash;
    if (isset($saved[$key])) {
        return $saved[$key];
    }

    $dir = integrity_corrupt_dir();
    // Schon eine Kopie mit demselben Inhalt vorhanden? Dann keine neue anlegen.
    foreach (glob($dir . '/' . $base . '.*.kaputt') ?: [] as $existing) {
        if (@filesize($existing) === strlen($raw) && @hash_file('sha256', $existing) === $hash) {
            $saved[$key] = basename($existing);
            return $saved[$key];
        }
    }

    if (!integrity_ensure_corrupt_dir()) {
        return null;
    }

    $stamp = date('Ymd-His');
    $name = $base . '.' . $stamp . '.kaputt';
    $target = $dir . '/' . $name;
    $counter = 1;
    while (is_file($target)) {
        $name = $base . '.' . $stamp . '-' . $counter . '.kaputt';
        $target = $dir . '/' . $name;
        $counter++;
    }

    $tmp = $dir . '/.tmp-' . bin2hex(random_bytes(6));
    if (@file_put_contents($tmp, $raw, LOCK_EX) === false) {
        return null;
    }
    @chmod($tmp, 0640);
    if (!@rename($tmp, $target)) {
        @unlink($tmp);
        return null;
    }

    // Alte Kopien je Datei begrenzen (neueste behalten).
    $copies = glob($dir . '/' . $base . '.*.kaputt') ?: [];
    if (count($copies) > WW_INTEGRITY_MAX_COPIES) {
        usort($copies, static function (string $a, string $b): int {
            return strcmp(basename($b), basename($a));
        });
        foreach (array_slice($copies, WW_INTEGRITY_MAX_COPIES) as $old) {
            @unlink($old);
        }
    }

    $saved[$key] = $name;
    return $name;
}

/**
 * Prüft alle JSON-Dateien im data/-Wurzelverzeichnis.
 *
 * Rückgabe:
 * - files: Liste je Datei (name, ok, reason, detail, bytes, mtime, copy)
 * - total, broken, ok, checked_at
 */
function integrity_scan(bool $fresh = false): array
{
    static $cache = null;
    if (is_array($cache) && !$fresh) {
        return $cache;
    }

    $files = [];
    $broken = 0;
    $paths = glob(DATA_DIR . '/*.json') ?: [];
    sort($paths, SORT_NATURAL | SORT_FLAG_CASE);

    foreach ($paths as $path) {
        if (!is_file($path)) {
            continue;
        }
        $name = basename($path);
        $size = @filesize($path);
        $mtime = @filemtime($path);
        $entry = [
            'name' => $name,
            'ok' => true,
            'reason' => '',
            'detail' => '',
            'bytes' => $size === false ? 0 : (int)$size,
            'mtime' => $mtime === false ? 0 : (int)$mtime,
            'copy' => '',
        ];

        $raw = @file_get_contents($path);
        if ($raw === false) {
            $entry['ok'] = false;
            $entry['reason'] = 'unreadable';
        } elseif (trim($raw) === '') {
            $entry['ok'] = false;
            $entry['reason'] = 'empty';
            $entry['copy'] = (string)(integrity_preserve_corrupt($name, $raw) ?? '');
        } else {
            $data = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $entry['ok'] = false;
                $entry['reason'] = 'invalid';
                $entry['detail'] = json_last_error_msg();
                $entry['copy'] = (string)(integrity_preserve_corrupt($name, $raw) ?? '');
            } elseif (!is_array($data)) {
                $entry['ok'] = false;
                $entry['reason'] = 'structure';
                $entry['copy'] = (string)(integrity_preserve_corrupt($name, $raw) ?? '');
            }
        }

        if (!$entry['ok']) {
            $broken++;
        }
        $files[] = $entry;
    }

    $cache = [
        'files' => $files,
        'total' => count($files),
        'broken' => $broken,
        'ok' => $broken === 0,
        'checked_at' => time(),
    ];
    return $cache;
}

/**
 * Gespeicherte .kaputt-Kopien (neueste zuerst).
 */
function integrity_copies(): array
{
    $dir = integrity_corrupt_dir();
    $copies = [];
    foreach (glob($dir . '/*.kaputt') ?: [] as $path) {
        if (!is_file($path)) {
            continue;
        }
        $name = basename($path);
        $file = $name;
        if (preg_match('/^(.*)\.\d{8}-\d{6}(?:-\d+)?\.kaputt$/', $name, $m)) {
            $file = $m[1];
        }
        $bytes = @filesize($path);
        $mtime = @filemtime($path);
        $copies[] = [
            'name' => $name,
            'file' => $file,
            'bytes' => $bytes === false ? 0 : (int)$bytes,
            'mtime' => $mtime === false ? 0 : (int)$mtime,
        ];
    }
    usort($copies, static function (array $a, array $b): int {
        return ($b['mtime'] <=> $a['mtime']) ?: strcmp($b['name'], $a['name']);
    });
    return $copies;
}

/**
 * Lokalisierte Beschreibung einer kaputten Datei (inkl. technischer Ursache).
 */
function integrity_reason_label(array $entry): string
{
    $reason = (string)($entry['reason'] ?? '');
    $key = 'integrity_reason_' . $reason;
    $label = t($key);
    if ($label === $key) {
        $label = t('integrity_reason_invalid');
    }
    $detail = trim((string)($entry['detail'] ?? ''));
    if ($detail !== '') {
        $label .= ' (' . $detail . ')';
    }
    return $label;
}
