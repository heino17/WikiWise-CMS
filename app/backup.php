<?php
declare(strict_types=1);

/**
 * Snapshots und Wiederherstellung der Daten.
 *
 * Ein Snapshot ist eine ZIP-Datei von data/ (ohne data/snapshots). Die
 * Wiederherstellung akzeptiert dieselben Archive wie das Daten-Backup:
 * entweder mit data/-Praefix oder direkt mit den Dateien im Wurzelverzeichnis.
 *
 * Sicherheitsgrenzen:
 * - nur Admin (pruefen die Handler)
 * - keine Pfade ausserhalb von data/
 * - keine Symlinks, keine Dotfiles, keine aktiven Dateitypen in uploads/
 * - Pflichtdateien und mindestens ein Admin-Benutzer
 * - vor jeder Wiederherstellung automatisch ein Snapshot des Ist-Stands
 */

const WW_BACKUP_MAX_UPLOAD_BYTES = 268435456; // 256 MB
const WW_BACKUP_MAX_FILES = 5000;
const WW_BACKUP_MAX_UNCOMPRESSED_BYTES = 2147483648; // 2 GB
const WW_BACKUP_MAX_JSON_BYTES = 67108864; // 64 MB pro JSON-Datei
const WW_BACKUP_MAX_TOTAL_JSON_BYTES = 134217728; // 128 MB fuer alle JSON-Dateien
const WW_BACKUP_SNAPSHOT_RETENTION = 20;
const WW_BACKUP_CORE_FILES = ['pages.json', 'users.json', 'menus.json', 'settings.json'];
// Laufzeitdateien und Geheimnisse: nicht Teil eines Backups.
// mail.json enthaelt SMTP-Zugangsdaten und wuerde sonst in jedem Archiv landen.
// preview.json enthaelt die Vorschau-Schluessel fuer Entwuerfe – auch die
// gehoeren nicht in ein Archiv.
const WW_BACKUP_IGNORED_JSON = ['ratelimit.json', 'mail.json', 'install-size.json', 'login-log.json', 'preview.json', 'remember.json', 'stats.json', 'update-check.json', 'dashboard-cards.json'];

function backup_zip_available(): bool
{
    return class_exists('ZipArchive');
}

function backup_snapshots_dir(): string
{
    return DATA_DIR . '/snapshots';
}

function backup_ensure_snapshots_dir(): bool
{
    $dir = backup_snapshots_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        return false;
    }
    if (!is_dir($dir)) {
        return false;
    }
    $htaccess = $dir . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, backup_snapshots_htaccess());
        @chmod($htaccess, 0644);
    }
    return is_dir($dir) && is_writable($dir);
}

function backup_snapshots_htaccess(): string
{
    return "# Snapshots enthalten Benutzerdaten und Passwort-Hashes.\n"
        . "<IfModule mod_authz_core.c>\n"
        . "    Require all denied\n"
        . "</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\n"
        . "    Order allow,deny\n"
        . "    Deny from all\n"
        . "</IfModule>\n"
        . "Options -Indexes\n";
}

function backup_uploads_htaccess(): string
{
    return "# Uploads are public data, never executable code or active browser content.\n"
        . "<FilesMatch \"\\.(php|php[0-9]|phtml|pht|phar|phps|cgi|pl|py|rb|sh|bash|zsh|ksh|jsp|asp|aspx|js|mjs|cjs|html|htm|xhtml|shtml|svg|svgz|xml|xsl|xslt|exe|dll|so|dylib|com|bat|cmd)$\">\n"
        . "    <IfModule mod_authz_core.c>\n"
        . "        Require all denied\n"
        . "    </IfModule>\n"
        . "    <IfModule !mod_authz_core.c>\n"
        . "        Order allow,deny\n"
        . "        Deny from all\n"
        . "    </IfModule>\n"
        . "</FilesMatch>\n"
        . "<IfModule mod_headers.c>\n"
        . "    Header always set X-Content-Type-Options nosniff\n"
        . "</IfModule>\n"
        . "Options -Indexes\n";
}

function backup_acquire_lock()
{
    $path = DATA_DIR . '/.backup.lock';
    $fp = @fopen($path, 'c');
    if ($fp === false) {
        return false;
    }
    if (!@flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        return false;
    }
    return $fp;
}

function backup_release_lock($lock): void
{
    if (is_resource($lock)) {
        @flock($lock, LOCK_UN);
        @fclose($lock);
    }
}

function backup_parse_ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float)$value;
    $multiplier = 1;
    if ($unit === 'g') {
        $multiplier = 1073741824;
    } elseif ($unit === 'm') {
        $multiplier = 1048576;
    } elseif ($unit === 'k') {
        $multiplier = 1024;
    }
    return (int)($number * $multiplier);
}

function backup_max_upload_bytes(): int
{
    $limit = WW_BACKUP_MAX_UPLOAD_BYTES;
    foreach (['upload_max_filesize', 'post_max_size'] as $key) {
        $value = backup_parse_ini_bytes((string)ini_get($key));
        if ($value > 0) {
            $limit = min($limit, $value);
        }
    }
    return max(1, $limit);
}

function backup_format_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function backup_snapshot_name_pattern(): string
{
    return '/^wikiwise-(snapshot|pre-restore)-\d{4}-\d{2}-\d{2}-\d{6}(?:-\d+)?\.zip$/';
}

function backup_new_snapshot_name(string $kind): string
{
    $kind = $kind === 'pre-restore' ? 'pre-restore' : 'snapshot';
    $base = 'wikiwise-' . $kind . '-' . date('Y-m-d-His');
    $dir = backup_snapshots_dir();
    $name = $base . '.zip';
    $suffix = 2;
    while (is_file($dir . '/' . $name)) {
        $name = $base . '-' . $suffix . '.zip';
        $suffix++;
    }
    return $name;
}

/**
 * Erstellt eine ZIP-Datei von data/ inklusive uploads/, aber ohne snapshots/.
 */
function backup_create_data_zip(string $zipPath, ?string &$error = null): bool
{
    $error = null;
    if (!backup_zip_available()) {
        $error = 'zip_unavailable';
        return false;
    }
    $zip = new ZipArchive();
    if (@$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        $error = 'zip_open';
        return false;
    }

    $root = rtrim(DATA_DIR, DIRECTORY_SEPARATOR);
    $snapshots = backup_snapshots_dir();
    $hasUploads = false;
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) {
                continue;
            }
            $path = $file->getPathname();
            if (strpos($path, $snapshots . DIRECTORY_SEPARATOR) === 0) {
                continue;
            }
            $relative = substr($path, strlen($root) + 1);
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
            $top = explode('/', $relative)[0];
            // Kaputte Kopien (data/corrupt/) gehören nicht in ein Backup; sie
            // würden die Archivprüfung beim Einspielen ablehnen.
            if ($top === '.backup.lock' || $top === WW_INTEGRITY_CORRUPT_DIR
                || strpos($top, '.uploads-') === 0 || strpos($top, '.restore-') === 0) {
                continue;
            }
            // Zugangsdaten, Messwerte und Sperrlisten gehoeren nicht ins Archiv.
            // Die Konstante ist dieselbe, die beim Einspielen ignoriert wird –
            // so bleibt die Liste an einer Stelle.
            if (in_array($top, WW_BACKUP_IGNORED_JSON, true)) {
                continue;
            }
            // Dieselben Regeln wie beim Einspielen anwenden: fremde Dateien
            // (z. B. data/users.json_kopie), Dotfiles und aktive Upload-Typen
            // würden sonst jedes Wiederherstellen dieses Backups abbrechen.
            $normalized = backup_normalize_entry('data/' . $relative);
            if (!empty($normalized['skip']) || !empty($normalized['error'])) {
                continue;
            }
            $relative = (string)$normalized['relative'];
            if (strpos($relative, 'uploads/') === 0) {
                if (backup_upload_extension_blocked($relative)) {
                    continue;
                }
                $hasUploads = true;
            } elseif (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.json$/', $relative)) {
                continue;
            }
            $zip->addFile($path, 'data/' . $relative);
        }
    } catch (Throwable $e) {
        @$zip->close();
        @unlink($zipPath);
        $error = 'zip_read';
        return false;
    }

    // Auch ein leeres uploads/ muss im Archiv erkennbar sein, damit die
    // Wiederherstellung es leeren kann.
    if (!$hasUploads) {
        @$zip->addEmptyDir('data/uploads');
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
 * Erstellt einen Snapshot. Der Aufrufer haelt das Backup-Lock.
 */
function backup_create_snapshot(string $kind, ?string &$error = null): ?string
{
    $error = null;
    if (!backup_ensure_snapshots_dir()) {
        $error = 'snapshot_dir';
        return null;
    }
    $name = backup_new_snapshot_name($kind);
    $dir = backup_snapshots_dir();
    $tmp = $dir . '/.tmp-' . bin2hex(random_bytes(6)) . '.zip';
    if (!backup_create_data_zip($tmp, $error)) {
        @unlink($tmp);
        return null;
    }
    $target = $dir . '/' . $name;
    if (!@rename($tmp, $target)) {
        @unlink($tmp);
        $error = 'snapshot_write';
        return null;
    }
    @chmod($target, 0644);
    return $name;
}

function backup_list_snapshots(): array
{
    $dir = backup_snapshots_dir();
    if (!is_dir($dir)) {
        return [];
    }
    $pattern = backup_snapshot_name_pattern();
    $items = [];
    foreach (glob($dir . '/wikiwise-*.zip') ?: [] as $path) {
        $name = basename($path);
        if (!preg_match($pattern, $name)) {
            continue;
        }
        $entries = null;
        if (backup_zip_available()) {
            $zip = new ZipArchive();
            if (@$zip->open($path) === true) {
                $entries = $zip->numFiles;
                $zip->close();
            }
        }
        $items[] = [
            'name' => $name,
            'size' => (int)@filesize($path),
            'mtime' => (int)@filemtime($path),
            'entries' => $entries,
            'valid' => $entries !== null,
            'pre_restore' => strpos($name, 'wikiwise-pre-restore-') === 0,
            'sizeLabel' => backup_format_size((int)@filesize($path)),
        ];
    }
    usort($items, static function (array $a, array $b): int {
        $byTime = $b['mtime'] <=> $a['mtime'];
        return $byTime !== 0 ? $byTime : strcmp((string)$b['name'], (string)$a['name']);
    });
    return $items;
}

function backup_snapshot_path(string $name): ?string
{
    if (!preg_match(backup_snapshot_name_pattern(), $name)) {
        return null;
    }
    $dir = realpath(backup_snapshots_dir());
    if ($dir === false) {
        return null;
    }
    $path = realpath($dir . DIRECTORY_SEPARATOR . $name);
    if ($path === false || !is_file($path)) {
        return null;
    }
    if (strpos($path, $dir . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $path;
}

function backup_delete_snapshot(string $name): bool
{
    $path = backup_snapshot_path($name);
    if ($path === null) {
        return false;
    }
    return @unlink($path);
}

function backup_prune_snapshots(int $keep = WW_BACKUP_SNAPSHOT_RETENTION): void
{
    $keep = max(1, $keep);
    $items = backup_list_snapshots();
    foreach (array_slice($items, $keep) as $item) {
        $path = backup_snapshot_path((string)$item['name']);
        if ($path !== null) {
            @unlink($path);
        }
    }
}

function backup_zip_fail($zip, ?string $tmp, string $error, string $detail = ''): array
{
    if (is_object($zip) && method_exists($zip, 'close')) {
        @$zip->close();
    }
    if ($tmp !== null) {
        backup_remove_dir($tmp);
    }
    return ['ok' => false, 'error' => $error, 'detail' => $detail];
}

function backup_normalize_entry(string $raw): array
{
    $name = str_replace('\\', '/', $raw);
    if ($name === '' || $name === '.' || $name === './') {
        return ['skip' => true];
    }
    if ($name[0] === '/' || preg_match('/^[A-Za-z]:/', $name) || strpos($name, "\0") !== false) {
        return ['error' => 'zip_unsafe'];
    }
    $isDir = substr($name, -1) === '/';
    $name = rtrim($name, '/');
    $parts = explode('/', $name);
    $clean = [];
    foreach ($parts as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..' || strpos($part, "\0") !== false) {
            return ['error' => 'zip_unsafe'];
        }
        $clean[] = $part;
    }
    if ($clean === []) {
        return ['skip' => true];
    }
    if ($clean[0] === 'data') {
        array_shift($clean);
    }
    if ($clean === []) {
        return ['skip' => true];
    }
    $relative = implode('/', $clean);
    if ($relative === 'snapshots' || strpos($relative, 'snapshots/') === 0) {
        return ['skip' => true];
    }
    if ($relative === '__MACOSX' || strpos($relative, '__MACOSX/') === 0) {
        return ['skip' => true];
    }
    $base = basename($relative);
    if ($base === '.htaccess' || $base === '.gitkeep' || $base === '.DS_Store' || $base === 'Thumbs.db') {
        return ['skip' => true];
    }
    foreach (explode('/', $relative) as $segment) {
        if ($segment !== '' && $segment[0] === '.') {
            return ['error' => 'zip_unsafe'];
        }
    }
    if (strlen($relative) > 512) {
        return ['error' => 'zip_unsafe'];
    }
    return ['relative' => $relative, 'dir' => $isDir];
}

function backup_upload_extension_blocked(string $relative): bool
{
    $ext = strtolower((string)pathinfo($relative, PATHINFO_EXTENSION));
    if ($ext === '') {
        return false;
    }
    $blocked = [
        'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phtml', 'pht',
        'phar', 'phps', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'zsh', 'ksh',
        'jsp', 'asp', 'aspx', 'exe', 'dll', 'so', 'dylib', 'com', 'bat', 'cmd',
        'js', 'mjs', 'cjs', 'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz',
        'xml', 'xsl', 'xslt',
    ];
    return in_array($ext, $blocked, true);
}

function backup_mime_blocked(string $mime): bool
{
    $mime = strtolower($mime);
    $blocked = [
        'text/html', 'application/xhtml+xml', 'image/svg+xml',
        'application/javascript', 'text/javascript', 'application/x-javascript',
        'application/xml', 'text/xml', 'application/x-httpd-php',
        'application/x-httpd-php-source', 'application/x-perl',
        'application/x-python', 'application/x-shellscript',
    ];
    if (in_array($mime, $blocked, true)) {
        return true;
    }
    foreach (['text/html', 'text/javascript', 'application/javascript', 'application/x-httpd-php', 'image/svg'] as $prefix) {
        if (strpos($mime, $prefix) === 0) {
            return true;
        }
    }
    return false;
}

/**
 * Prueft, entpackt und validiert ein Daten-Archiv in ein temporaeres
 * Verzeichnis. Es wird noch nichts am Live-Datenbestand geaendert.
 */
function backup_prepare_zip(string $zipPath): array
{
    if (!backup_zip_available()) {
        return ['ok' => false, 'error' => 'zip_unavailable'];
    }
    $zip = new ZipArchive();
    if (@$zip->open($zipPath) !== true) {
        return ['ok' => false, 'error' => 'zip_invalid'];
    }
    if ($zip->numFiles < 1) {
        return backup_zip_fail($zip, null, 'zip_empty');
    }
    if ($zip->numFiles > WW_BACKUP_MAX_FILES) {
        return backup_zip_fail($zip, null, 'zip_too_many');
    }

    $entries = [];
    $seen = [];
    $jsonNames = [];
    $uploadFiles = [];
    $hasUploads = false;
    $totalBytes = 0;
    $totalJsonBytes = 0;
    $fileCount = 0;

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        if (!is_array($stat)) {
            return backup_zip_fail($zip, null, 'zip_invalid');
        }
        if ((int)($stat['encryption_method'] ?? 0) > 0) {
            return backup_zip_fail($zip, null, 'zip_encrypted');
        }
        $opsys = 0;
        $attributes = 0;
        if (method_exists($zip, 'getExternalAttributesIndex')
            && $zip->getExternalAttributesIndex($i, $opsys, $attributes)) {
            $mode = ($attributes >> 16) & 0xFFFF;
            if (($mode & 0xF000) === 0xA000) {
                return backup_zip_fail($zip, null, 'zip_unsafe');
            }
        }

        $raw = (string)($stat['name'] ?? '');
        $normalized = backup_normalize_entry($raw);
        if (!empty($normalized['skip'])) {
            continue;
        }
        if (!empty($normalized['error'])) {
            return backup_zip_fail($zip, null, (string)$normalized['error']);
        }
        $relative = (string)$normalized['relative'];
        $isDir = !empty($normalized['dir']);

        if ($isDir) {
            if ($relative === 'uploads' || strpos($relative, 'uploads/') === 0) {
                $hasUploads = true;
            }
            $entries[] = ['index' => $i, 'raw' => $raw, 'relative' => $relative, 'dir' => true, 'size' => 0];
            continue;
        }

        if (isset($seen[$relative])) {
            return backup_zip_fail($zip, null, 'zip_duplicate');
        }
        $seen[$relative] = true;

        $size = (int)($stat['size'] ?? 0);
        if ($size < 0) {
            return backup_zip_fail($zip, null, 'zip_invalid');
        }
        $compressed = (int)($stat['comp_size'] ?? 0);
        $totalBytes += $size;
        if ($totalBytes > WW_BACKUP_MAX_UNCOMPRESSED_BYTES) {
            return backup_zip_fail($zip, null, 'zip_too_large');
        }
        if ($compressed > 0 && $size > 10485760 && ($size / $compressed) > 1000) {
            return backup_zip_fail($zip, null, 'zip_too_large');
        }

        if (strpos($relative, 'uploads/') === 0) {
            $hasUploads = true;
            if (backup_upload_extension_blocked($relative)) {
                return backup_zip_fail($zip, null, 'file_type');
            }
            $uploadFiles[] = $relative;
        } elseif (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.json$/', $relative)) {
            if ($size > WW_BACKUP_MAX_JSON_BYTES) {
                return backup_zip_fail($zip, null, 'zip_too_large');
            }
            $totalJsonBytes += $size;
            if ($totalJsonBytes > WW_BACKUP_MAX_TOTAL_JSON_BYTES) {
                return backup_zip_fail($zip, null, 'zip_too_large');
            }
            $jsonNames[] = $relative;
        } else {
            // Unbekannte Dateien ausserhalb von uploads/ werden beim Einspielen
            // ohnehin nicht verwendet (z. B. data/users.json_kopie in aelteren
            // Backups). Ignorieren statt das ganze Archiv abzulehnen.
            continue;
        }

        $fileCount++;
        $entries[] = [
            'index' => $i,
            'raw' => $raw,
            'relative' => $relative,
            'dir' => false,
            'size' => $size,
            'compressed' => $compressed,
        ];
    }

    $tmp = sys_get_temp_dir() . '/ww-restore-' . bin2hex(random_bytes(8));
    if (!backup_mkdir($tmp, 0700)) {
        return backup_zip_fail($zip, null, 'extract_failed');
    }

    foreach ($entries as $entry) {
        $relative = (string)$entry['relative'];
        $dest = $tmp . '/' . $relative;
        if (!backup_mkdir(dirname($dest), 0700)) {
            return backup_zip_fail($zip, $tmp, 'extract_failed');
        }
        if (!empty($entry['dir'])) {
            if (!backup_mkdir($dest, 0700)) {
                return backup_zip_fail($zip, $tmp, 'extract_failed');
            }
            continue;
        }
        $stream = @$zip->getStream((string)$entry['raw']);
        if ($stream === false) {
            return backup_zip_fail($zip, $tmp, 'zip_encrypted');
        }
        $out = @fopen($dest, 'xb');
        if ($out === false) {
            fclose($stream);
            return backup_zip_fail($zip, $tmp, 'extract_failed');
        }
        $written = 0;
        $limit = (int)$entry['size'];
        while (!feof($stream)) {
            $chunk = fread($stream, 65536);
            if ($chunk === false) {
                fclose($stream);
                fclose($out);
                return backup_zip_fail($zip, $tmp, 'zip_invalid');
            }
            $written += strlen($chunk);
            if ($written > $limit) {
                fclose($stream);
                fclose($out);
                return backup_zip_fail($zip, $tmp, 'zip_invalid');
            }
            if (fwrite($out, $chunk) === false) {
                fclose($stream);
                fclose($out);
                return backup_zip_fail($zip, $tmp, 'extract_failed');
            }
        }
        fclose($stream);
        fclose($out);
        @chmod($dest, 0600);
        if ($written !== $limit) {
            return backup_zip_fail($zip, $tmp, 'zip_invalid');
        }
    }
    $zip->close();

    if ($hasUploads && !is_dir($tmp . '/uploads')) {
        backup_mkdir($tmp . '/uploads', 0700);
    }

    // Demo-Archiv? Die Markierung demo.json entscheidet ueber die Regeln:
    // keine Benutzerkonten, nur Aussehens-Einstellungen.
    $demoMeta = demo_meta_from_dir($tmp);
    if ($demoMeta === false) {
        return backup_zip_fail(null, $tmp, 'demo_invalid');
    }
    $isDemo = is_array($demoMeta);
    $coreFiles = $isDemo
        ? ['pages.json', 'menus.json', 'settings.json']
        : WW_BACKUP_CORE_FILES;

    $json = [];
    foreach ($coreFiles as $core) {
        if (!in_array($core, $jsonNames, true) || !is_file($tmp . '/' . $core)) {
            return backup_zip_fail(null, $tmp, 'core_missing');
        }
        $decoded = json_decode((string)file_get_contents($tmp . '/' . $core), true);
        if (!is_array($decoded)) {
            return backup_zip_fail(null, $tmp, 'json_invalid');
        }
        $json[$core] = $decoded;
    }

    // In Demo-Archiven koennen Upload-Adressen noch auf die Quell-Installation
    // zeigen (absolute Adresse beim Speichern im Editor). Auf die aktuelle
    // Adresse umschreiben, sofern die Datei wirklich im Archiv liegt.
    if ($isDemo && is_array($json['pages.json'] ?? null) && $uploadFiles !== []) {
        $uploadPaths = [];
        foreach ($uploadFiles as $uploadFile) {
            if (strpos($uploadFile, 'uploads/') === 0) {
                $uploadPaths[] = substr($uploadFile, strlen('uploads/'));
            }
        }
        if ($uploadPaths !== []) {
            foreach ($json['pages.json'] as &$demoPage) {
                if (is_array($demoPage) && isset($demoPage['content']) && is_string($demoPage['content'])) {
                    $demoPage['content'] = demo_rewrite_upload_urls($demoPage['content'], $uploadPaths);
                }
            }
            unset($demoPage);
        }
    }

    if (!$isDemo) {
        $hasAdmin = false;
        foreach ($json['users.json'] as $key => $user) {
            if (!is_string($key) || $key === '' || !is_array($user)) {
                return backup_zip_fail(null, $tmp, 'no_admin');
            }
            if (($user['role'] ?? '') === 'admin'
                && is_string($user['password'] ?? null)
                && (string)$user['password'] !== ''
                && !empty(password_get_info((string)$user['password'])['algo'])) {
                $hasAdmin = true;
            }
        }
        if (!$hasAdmin) {
            return backup_zip_fail(null, $tmp, 'no_admin');
        }
    }

    $extraJson = [];
    foreach (array_unique($jsonNames) as $name) {
        if (in_array($name, WW_BACKUP_CORE_FILES, true)
            || in_array($name, WW_BACKUP_IGNORED_JSON, true)
            || $name === WW_DEMO_META_FILE) {
            continue;
        }
        $decoded = json_decode((string)file_get_contents($tmp . '/' . $name), true);
        if (!is_array($decoded)) {
            return backup_zip_fail(null, $tmp, 'json_invalid');
        }
        $extraJson[$name] = $decoded;
    }

    if ($uploadFiles !== []) {
        $finfo = class_exists('finfo') ? new finfo(FILEINFO_MIME_TYPE) : null;
        foreach ($uploadFiles as $relative) {
            $path = $tmp . '/' . $relative;
            if (!is_file($path)) {
                return backup_zip_fail(null, $tmp, 'extract_failed');
            }
            if ($finfo !== null) {
                $mime = strtolower((string)$finfo->file($path));
                if (backup_mime_blocked($mime)) {
                    return backup_zip_fail(null, $tmp, 'file_type');
                }
            }
        }
    }

    return [
        'ok' => true,
        'dir' => $tmp,
        'json' => $json,
        'extra_json' => $extraJson,
        'demo' => $isDemo ? $demoMeta : null,
        'has_uploads' => $hasUploads,
        'uploads' => count($uploadFiles),
        'files' => $fileCount,
        'bytes' => $totalBytes,
    ];
}

/**
 * Wendet ein bereits validiertes, entpacktes Archiv an.
 */
function backup_apply_prepared(array $prepared): array
{
    $error = null;
    if (!empty($prepared['has_uploads'])) {
        if (!backup_replace_uploads((string)$prepared['dir'] . '/uploads', $error)) {
            return ['ok' => false, 'error' => $error ?: 'apply_failed'];
        }
    }

    $json = is_array($prepared['json'] ?? null) ? $prepared['json'] : [];
    $demo = is_array($prepared['demo'] ?? null) ? $prepared['demo'] : null;

    // Bei einer Demo zuerst die Menues schreiben: write_pages() leitet die
    // Menuezugehoerigkeit aus den Seiten ab und uebernimmt vorhandene Labels.
    if ($demo !== null && is_array($json['menus.json'] ?? null)) {
        if (!write_menus($json['menus.json'])) {
            return ['ok' => false, 'error' => 'write_failed'];
        }
    }

    if (!write_pages(is_array($json['pages.json'] ?? null) ? $json['pages.json'] : [])) {
        return ['ok' => false, 'error' => 'write_failed'];
    }
    if ($demo === null && !write_menus(is_array($json['menus.json'] ?? null) ? $json['menus.json'] : [])) {
        return ['ok' => false, 'error' => 'write_failed'];
    }

    if ($demo !== null) {
        // Nur das Aussehen uebernehmen; Titel, Logo, Benutzer und Betrieb bleiben.
        $demoPages = is_array($json['pages.json'] ?? null) ? $json['pages.json'] : [];
        $demoSettings = is_array($json['settings.json'] ?? null) ? $json['settings.json'] : [];
        $settings = demo_merge_settings(read_settings(), $demoSettings, $demoPages, $demo);
        if (!write_settings($settings)) {
            return ['ok' => false, 'error' => 'write_failed'];
        }
    } elseif (!write_settings(is_array($json['settings.json'] ?? null) ? $json['settings.json'] : [])) {
        return ['ok' => false, 'error' => 'write_failed'];
    }

    $extra = is_array($prepared['extra_json'] ?? null) ? $prepared['extra_json'] : [];
    foreach ($extra as $name => $data) {
        if (!is_string($name) || !is_array($data)) {
            continue;
        }
        if (!write_json($name, $data)) {
            return ['ok' => false, 'error' => 'write_failed'];
        }
    }
    // Kontaktseiten angleichen: Eine Demo bringt keine mit, ein aelteres
    // Archiv auch nicht. Ist die Funktion an, werden sie neu angelegt.
    if (function_exists('contact_sync')) {
        contact_sync();
    }
    // Benutzerkonten bleiben bei einer Demo unangetastet.
    if ($demo === null) {
        if (!write_users(is_array($json['users.json'] ?? null) ? $json['users.json'] : [])) {
            return ['ok' => false, 'error' => 'write_failed'];
        }
    }
    return ['ok' => true, 'demo' => $demo !== null];
}

function backup_replace_uploads(string $sourceDir, ?string &$error = null): bool
{
    $error = null;
    $target = DATA_DIR . '/uploads';
    if (is_link($target)) {
        $error = 'write_failed';
        return false;
    }
    $staging = DATA_DIR . '/.uploads-new-' . bin2hex(random_bytes(6));
    $old = DATA_DIR . '/.uploads-old-' . bin2hex(random_bytes(6));
    if (!backup_mkdir($staging, 0775)) {
        $error = 'write_failed';
        return false;
    }

    $sourceDir = rtrim($sourceDir, DIRECTORY_SEPARATOR);
    if (is_dir($sourceDir)) {
        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->isLink()) {
                    continue;
                }
                $relative = substr($file->getPathname(), strlen($sourceDir) + 1);
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
                $dest = $staging . '/' . $relative;
                if (!backup_mkdir(dirname($dest), 0775)) {
                    backup_remove_dir($staging);
                    $error = 'write_failed';
                    return false;
                }
                if (!@copy($file->getPathname(), $dest)) {
                    backup_remove_dir($staging);
                    $error = 'write_failed';
                    return false;
                }
                @chmod($dest, 0644);
            }
        } catch (Throwable $e) {
            backup_remove_dir($staging);
            $error = 'write_failed';
            return false;
        }
    }

    // Die Schutzdatei kommt nie aus dem Archiv, sondern bleibt erhalten.
    $currentHtaccess = $target . '/.htaccess';
    if (is_file($currentHtaccess)) {
        @copy($currentHtaccess, $staging . '/.htaccess');
    } else {
        @file_put_contents($staging . '/.htaccess', backup_uploads_htaccess());
    }
    @chmod($staging . '/.htaccess', 0644);

    // Ein alter Dateirest anstelle des Upload-Ordners darf den Tausch nicht
    // blockieren; Verzeichnisse werden weiterhin umbenannt.
    if (file_exists($target) && !is_dir($target)) {
        if (!@unlink($target)) {
            backup_remove_dir($staging);
            $error = 'write_failed';
            return false;
        }
    }
    $hadTarget = is_dir($target);
    if ($hadTarget && !@rename($target, $old)) {
        backup_remove_dir($staging);
        $error = 'write_failed';
        return false;
    }
    if (!@rename($staging, $target)) {
        if ($hadTarget) {
            @rename($old, $target);
        }
        backup_remove_dir($staging);
        $error = 'write_failed';
        return false;
    }
    if ($hadTarget) {
        backup_remove_dir($old);
    }
    return true;
}

/**
 * Stellt ein Archiv wieder her. Vorher wird automatisch ein Snapshot des
 * aktuellen Stands angelegt. Schlaegt das Anwenden fehl, wird daraus
 * zurueckgerollt.
 *
 * Mit $requireDemo wird nur ein Demo-Archiv akzeptiert; ohne die Option
 * entscheidet der Inhalt (demo.json), welche Regeln gelten.
 */
function backup_restore_from_zip(string $zipPath, bool $requireDemo = false): array
{
    if (!backup_zip_available()) {
        return ['ok' => false, 'error' => 'zip_unavailable'];
    }
    $lock = backup_acquire_lock();
    if ($lock === false) {
        return ['ok' => false, 'error' => 'locked'];
    }

    $prepared = backup_prepare_zip($zipPath);
    if (empty($prepared['ok'])) {
        backup_release_lock($lock);
        return $prepared;
    }
    if ($requireDemo && empty($prepared['demo'])) {
        backup_remove_dir((string)$prepared['dir']);
        backup_release_lock($lock);
        return ['ok' => false, 'error' => 'not_demo'];
    }

    $snapshotError = null;
    $snapshot = backup_create_snapshot('pre-restore', $snapshotError);
    if ($snapshot === null) {
        backup_remove_dir((string)$prepared['dir']);
        backup_release_lock($lock);
        return ['ok' => false, 'error' => 'pre_snapshot_failed', 'detail' => (string)$snapshotError];
    }
    backup_prune_snapshots();

    $result = backup_apply_prepared($prepared);
    if (!empty($result['ok'])) {
        backup_remove_dir((string)$prepared['dir']);
        backup_release_lock($lock);
        return [
            'ok' => true,
            'snapshot' => $snapshot,
            'files' => (int)($prepared['files'] ?? 0),
            'uploads' => (int)($prepared['uploads'] ?? 0),
            'bytes' => (int)($prepared['bytes'] ?? 0),
            'demo' => !empty($prepared['demo']),
            'demo_title' => (string)($prepared['demo']['title'] ?? ''),
        ];
    }

    // Rollback aus dem automatischen Snapshot.
    $rollbackOk = false;
    $rollbackPath = backup_snapshot_path($snapshot);
    if ($rollbackPath !== null) {
        $rollbackPrepared = backup_prepare_zip($rollbackPath);
        if (!empty($rollbackPrepared['ok'])) {
            $rollbackResult = backup_apply_prepared($rollbackPrepared);
            $rollbackOk = !empty($rollbackResult['ok']);
            backup_remove_dir((string)$rollbackPrepared['dir']);
        }
    }
    backup_remove_dir((string)$prepared['dir']);
    backup_release_lock($lock);

    return [
        'ok' => false,
        'error' => (string)($result['error'] ?? 'apply_failed'),
        'rollback' => $rollbackOk,
        'rollback_failed' => !$rollbackOk,
    ];
}

function backup_restore_uploaded_file(array $file, bool $requireDemo = false): array
{
    if (!backup_zip_available()) {
        return ['ok' => false, 'error' => 'zip_unavailable'];
    }
    $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'upload_missing'];
    }
    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'upload_too_large'];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'upload_error'];
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    $name = (string)($file['name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'upload_error'];
    }
    $size = (int)@filesize($tmp);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'zip_empty'];
    }
    if ($size > backup_max_upload_bytes()) {
        return ['ok' => false, 'error' => 'upload_too_large'];
    }
    $ext = strtolower((string)pathinfo($name, PATHINFO_EXTENSION));
    if ($ext !== 'zip') {
        return ['ok' => false, 'error' => 'upload_type'];
    }
    return backup_restore_from_zip($tmp, $requireDemo);
}

/**
 * Nach einer Wiederherstellung muss die Session zur neuen users.json passen.
 * Sonst bleibt ein geloeschter Benutzer mit seiner alten Session eingeloggt.
 */
function backup_revalidate_session(): bool
{
    $users = read_users();
    $username = (string)($_SESSION['user']['username'] ?? '');
    if ($username === '' || !isset($users[$username]) || !is_array($users[$username])) {
        unset($_SESSION['user']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_regenerate_id(true);
        }
        return false;
    }
    $_SESSION['user'] = [
        'username' => $username,
        'role' => (string)($users[$username]['role'] ?? 'editor'),
        'email' => (string)($users[$username]['email'] ?? ''),
    ];
    return true;
}

function backup_mkdir(string $dir, int $mode): bool
{
    if (is_dir($dir)) {
        return true;
    }
    if (!@mkdir($dir, $mode, true)) {
        return is_dir($dir);
    }
    @chmod($dir, $mode);
    return true;
}

function backup_remove_dir(string $dir): void
{
    if ($dir === '' || !is_dir($dir) || is_link($dir)) {
        if (is_link($dir) || is_file($dir)) {
            @unlink($dir);
        }
        return;
    }
    // Niemals den Datenordner, das Installationsverzeichnis oder / loeschen.
    $real = realpath($dir);
    $dataReal = realpath(DATA_DIR);
    $rootReal = realpath(ROOT);
    if ($real === false
        || $real === DIRECTORY_SEPARATOR
        || ($dataReal !== false && $real === $dataReal)
        || ($rootReal !== false && $real === $rootReal)) {
        return;
    }
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isLink() || $item->isFile()) {
                @unlink($item->getPathname());
            } elseif ($item->isDir()) {
                @rmdir($item->getPathname());
            }
        }
    } catch (Throwable $e) {
        // Aufraeumen ist best effort.
    }
    @rmdir($dir);
}

