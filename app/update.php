<?php
declare(strict_types=1);

/**
 * Selbst-Update aus dem GitHub-Repository.
 *
 * Prueft die Tags des Repositorys (GitHub-API, eine Stunde zwischengespeichert
 * in data/update-check.json), laedt das Archiv der neuesten stabilen Version
 * und kopiert die Programmdateien ueber die laufende Installation. Inhalte in
 * data/ (JSON, Uploads, Sicherungen) bleiben unangetastet; vor dem Ersetzen
 * entsteht eine Sicherung der zuvor vorhandenen Dateien unter data/updates/.
 *
 * Erwartet im Archiv einen Wurzelordner (wie die Archive von GitHub), eine
 * gueltige app/bootstrap.php mit WIKIWISE_VERSION und nur bekannte Programm-
 * ordner; alles andere (data/, AGENTS.md, config.local.php, unbekannte Dateien)
 * wird uebergangen.
 */

const WW_UPDATE_DEFAULT_REPO = 'heino17/WikiWise-CMS';
const WW_UPDATE_MAX_ZIP_BYTES = 104857600; // 100 MB (Demo-Archive + TinyMCE)
const WW_UPDATE_MAX_FILES = 6000;
const WW_UPDATE_CHECK_TTL = 3600;
const WW_UPDATE_CHECK_TTL_ERROR = 300;
const WW_UPDATE_BACKUP_RETENTION = 2; // nur die zwei neuesten Sicherungen in data/updates/ behalten

/** Repository der Aktualisierung (per Filter aenderbar). */
function update_repo(): string
{
    $repo = WW_UPDATE_DEFAULT_REPO;
    if (function_exists('apply_filters')) {
        $repo = (string)apply_filters('update_repo', $repo);
    }
    return preg_match('~^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repo) ? $repo : WW_UPDATE_DEFAULT_REPO;
}

/** Version ohne fuehrendes "v". */
function update_normalize_version(string $version): string
{
    return ltrim(trim($version), 'vV');
}

/** Ist die Kandidatenversion neuer als die installierte? */
function update_is_newer(string $candidate, string $current): bool
{
    $c = update_normalize_version($candidate);
    if (!preg_match('~^\d+\.\d+\.\d+$~', $c)) {
        return false;
    }
    return version_compare($c, update_normalize_version($current), '>');
}

/**
 * Neuere Version nur aus dem Zwischenspeicher (ohne Netzabfrage).
 * Fuer Hinweise wie das Badge an der Admin-Navigation: Die frische
 * Pruefung loest das Dashboard beim Betreten aus (siehe
 * update_check_on_dashboard()); hier wird nur gelesen. Rueckgabe:
 * Versionsnummer der neueren Version oder NULL.
 */
function update_available_cached(): ?string
{
    $cache = read_json('update-check.json', []);
    if (!is_array($cache) || empty($cache['ok'])) {
        return null;
    }
    $version = update_normalize_version((string)($cache['version'] ?? ''));
    return update_is_newer($version, WIKIWISE_VERSION) ? $version : null;
}

/**
 * Frische Pruefung beim Betreten des Dashboards (/admin) ausloesen,
 * damit das Badge in der Sidebar schon beim ersten Blick da ist.
 * update_latest_tag() entscheidet ueber den Zwischenspeicher: innerhalb
 * einer Stunde (bei Fehlern 5 Minuten) passiert netto gar kein
 * GitHub-Aufruf, und auch die Seite /admin/update fragt dann keinen
 * zweiten frischen Stand ab. Nur fuer Admins aufzurufen.
 */
function update_check_on_dashboard(): void
{
    update_latest_tag(false);
}

/**
 * Sicherungen in data/updates/ auflisten (neueste zuerst).
 * Nur die von update_install() angelegten code-v*.zip sind gemeint.
 */
function update_backup_list(): array
{
    $dir = DATA_DIR . '/updates';
    $items = [];
    foreach ((glob($dir . '/code-v*.zip') ?: []) as $path) {
        $items[] = [
            'name' => basename($path),
            'path' => $path,
            'size' => (int)@filesize($path),
            'mtime' => (int)@filemtime($path),
        ];
    }
    usort($items, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return $items;
}

/** Ältere Sicherungen über die Aufbewahrung hinaus löschen; Rückgabe: Anzahl. */
function update_backup_prune(int $keep = WW_UPDATE_BACKUP_RETENTION): int
{
    $deleted = 0;
    foreach (array_slice(update_backup_list(), max(1, $keep)) as $item) {
        if (@unlink((string)$item['path'])) {
            $deleted++;
        }
    }
    return $deleted;
}

/** Einzelne Sicherung löschen; Name wird auf code-v*.zip begrenzt. */
function update_backup_delete(string $name): bool
{
    $name = basename($name);
    if (!preg_match('~^code-v[0-9A-Za-z._-]+\.zip$~', $name)) {
        return false;
    }
    $path = DATA_DIR . '/updates/' . $name;
    return is_file($path) && @unlink($path);
}

/** Liste der Programmordner und -dateien, die eine Aktualisierung ersetzen darf. */
function update_allowed_roots(): array
{
    return [
        'app', 'assets', 'demos', 'docs', 'lang', 'plugins', 'themes',
        'index.php', '.htaccess', '.gitignore',
        'README.md', 'README.en.md', 'README_features.md', 'README_features.en.md',
        'CHANGELOG.md', 'LICENSE.md', 'SECURITY.md',
    ];
}

/** Kleine HTTPS-Abfrage (GitHub-API) mit Groessenbegrenzung. */
function update_http_get(string $url, int $timeout = 15, int $maxBytes = 2097152): ?string
{
    if (!preg_match('~^https://~i', $url)) {
        return null;
    }
    $ua = 'WikiWise-CMS/' . (defined('WIKIWISE_VERSION') ? WIKIWISE_VERSION : '0');
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXFILESIZE => $maxBytes,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if (!is_string($body) || $code < 200 || $code >= 300 || strlen($body) > $maxBytes) {
            return null;
        }
        return $body;
    }
    $ctx = stream_context_create([
        'http' => ['timeout' => $timeout, 'header' => "User-Agent: $ua\r\nAccept: application/vnd.github+json\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $body = @file_get_contents($url, false, $ctx, 0, $maxBytes + 1);
    if (!is_string($body) || strlen($body) > $maxBytes) {
        return null;
    }
    return $body;
}

/** Neueste stabile Version aus den GitHub-Tags (mit Zwischenspeicher). */
function update_latest_tag(bool $force = false): array
{
    $cache = read_json('update-check.json', []);
    $cache = is_array($cache) ? $cache : [];
    $ttl = !empty($cache['ok']) ? WW_UPDATE_CHECK_TTL : WW_UPDATE_CHECK_TTL_ERROR;
    if (!$force && isset($cache['checked']) && array_key_exists('ok', $cache)
        && (time() - (int)$cache['checked']) < $ttl) {
        return $cache;
    }
    $result = ['checked' => time(), 'ok' => false, 'tag' => '', 'version' => '', 'url' => '', 'error' => ''];
    $repo = update_repo();
    $raw = update_http_get('https://api.github.com/repos/' . $repo . '/tags?per_page=30');
    if ($raw === null) {
        $result['error'] = 'GitHub nicht erreichbar';
        write_json('update-check.json', $result);
        return $result;
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        $result['error'] = 'Antwort von GitHub nicht lesbar';
        write_json('update-check.json', $result);
        return $result;
    }
    $bestTag = '';
    $bestVersion = '';
    foreach ($data as $tag) {
        if (!is_array($tag)) {
            continue;
        }
        $name = (string)($tag['name'] ?? '');
        if (!preg_match('~^v?(\d+\.\d+\.\d+)$~', $name)) {
            continue;
        }
        $version = update_normalize_version($name);
        if ($bestTag === '' || version_compare($version, $bestVersion, '>')) {
            $bestTag = $name;
            $bestVersion = $version;
        }
    }
    if ($bestTag === '') {
        $result['error'] = 'kein Versions-Tag gefunden';
        write_json('update-check.json', $result);
        return $result;
    }
    $result = [
        'checked' => time(),
        'ok' => true,
        'tag' => $bestTag,
        'version' => $bestVersion,
        'url' => 'https://codeload.github.com/' . $repo . '/zip/refs/tags/' . rawurlencode($bestTag),
        'error' => '',
    ];
    write_json('update-check.json', $result);
    return $result;
}

/** Archiv von GitHub herunterladen (nur HTTPS, nur GitHub-Hosts). */
function update_download(string $url, string $target, ?string &$error = null): bool
{
    $error = null;
    $parts = parse_url($url);
    $host = strtolower((string)($parts['host'] ?? ''));
    $allowed = ['codeload.github.com', 'github.com', 'api.github.com'];
    if (strtolower((string)($parts['scheme'] ?? '')) !== 'https' || !in_array($host, $allowed, true)) {
        $error = 'Adresse nicht erlaubt';
        return false;
    }
    $ua = 'WikiWise-CMS/' . (defined('WIKIWISE_VERSION') ? WIKIWISE_VERSION : '0');
    if (function_exists('curl_init')) {
        $fp = @fopen($target, 'wb');
        if ($fp === false) {
            $error = 'Zieldatei nicht beschreibbar';
            return false;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            fclose($fp);
            $error = 'Download nicht moeglich';
            return false;
        }
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => $ua,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_MAXFILESIZE => WW_UPDATE_MAX_ZIP_BYTES,
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $size = (int)curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD);
        $curlError = curl_error($ch);
        fclose($fp);
        if ($ok === false || $code < 200 || $code >= 300 || $size <= 0 || $size > WW_UPDATE_MAX_ZIP_BYTES) {
            @unlink($target);
            $error = $curlError !== '' ? $curlError : ('HTTP ' . $code);
            return false;
        }
        return true;
    }
    $ctx = stream_context_create([
        'http' => ['timeout' => 180, 'header' => "User-Agent: $ua\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $in = @fopen($url, 'rb', false, $ctx);
    if ($in === false) {
        $error = 'Download nicht moeglich';
        return false;
    }
    $out = @fopen($target, 'wb');
    if ($out === false) {
        fclose($in);
        $error = 'Zieldatei nicht beschreibbar';
        return false;
    }
    $copied = stream_copy_to_stream($in, $out, WW_UPDATE_MAX_ZIP_BYTES + 1);
    fclose($in);
    fclose($out);
    if ($copied === false || $copied <= 0 || $copied > WW_UPDATE_MAX_ZIP_BYTES) {
        @unlink($target);
        $error = 'Download unvollstaendig';
        return false;
    }
    return true;
}

/**
 * Archiv pruefen und die zu uebernehmenden Eintraege bestimmen.
 * Rueckgabe: ['entries' => [relativer Pfad => Zip-Index], 'version' => '…'].
 */
function update_zip_plan(string $zipPath, ?string &$error = null): ?array
{
    $error = null;
    if (!class_exists('ZipArchive')) {
        $error = 'PHP-Erweiterung ZipArchive fehlt';
        return null;
    }
    $zip = new ZipArchive();
    if (@$zip->open($zipPath) !== true) {
        $error = 'Archiv nicht lesbar';
        return null;
    }
    $count = (int)$zip->numFiles;
    if ($count < 1 || $count > WW_UPDATE_MAX_FILES) {
        $zip->close();
        $error = 'Archiv unplausibel (Dateianzahl)';
        return null;
    }
    $allowed = update_allowed_roots();
    $entries = [];
    $prefix = null;
    $version = '';
    $hasBootstrap = false;
    $hasIndex = false;
    for ($i = 0; $i < $count; $i++) {
        $name = (string)$zip->getNameIndex($i);
        if ($name === '') {
            continue;
        }
        // Symbolische Verweise im Archiv ueberspringen.
        $opsys = 0;
        $attr = 0;
        if ($zip->getExternalAttributesIndex($i, $opsys, $attr)
            && $opsys === ZipArchive::OPSYS_UNIX
            && ((((int)$attr >> 16) & 0170000) === 0120000)) {
            continue;
        }
        $name = str_replace('\\', '/', $name);
        if ($name[0] === '/' || strpos($name, "\0") !== false) {
            $zip->close();
            $error = 'Archiv enthaelt ungueltige Pfade';
            return null;
        }
        $segments = explode('/', $name);
        if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
            $zip->close();
            $error = 'Archiv enthaelt ungueltige Pfade';
            return null;
        }
        if ($prefix === null) {
            if (count($segments) < 2 || $segments[0] === '') {
                $zip->close();
                $error = 'Archiv hat keinen Wurzelordner';
                return null;
            }
            $prefix = $segments[0] . '/';
        }
        if (strpos($name, $prefix) !== 0) {
            $zip->close();
            $error = 'Archiv hat mehrere Wurzelordner';
            return null;
        }
        $rel = substr($name, strlen($prefix));
        if ($rel === '' || substr($rel, -1) === '/') {
            continue;
        }
        $top = explode('/', $rel)[0];
        if (!in_array($top, $allowed, true)) {
            continue;
        }
        $entries[$rel] = $i;
        if ($rel === 'app/bootstrap.php') {
            $content = $zip->getFromIndex($i);
            if (is_string($content) && preg_match("~WIKIWISE_VERSION'\s*,\s*'([^']+)'~", $content, $m)) {
                $version = $m[1];
                $hasBootstrap = true;
            }
        }
        if ($rel === 'index.php') {
            $hasIndex = true;
        }
    }
    $zip->close();
    if (!$hasBootstrap || !$hasIndex || $version === '' || $entries === []) {
        $error = 'Archiv ist kein WikiWise-CMS-Paket';
        return null;
    }
    return ['entries' => $entries, 'version' => $version];
}

/** Schreibrechte fuer Programmordner und Sicherungsordner vorhanden? */
function update_writable_ok(): bool
{
    foreach ([ROOT, APP_DIR, ROOT . '/themes', ROOT . '/assets', ROOT . '/lang'] as $dir) {
        if (!is_dir($dir) || !is_writable($dir)) {
            return false;
        }
    }
    $updates = DATA_DIR . '/updates';
    if (!is_dir($updates) && !@mkdir($updates, 0755, true) && !is_dir($updates)) {
        return false;
    }
    return is_writable($updates);
}

/** Verzeichnis rekursiv entfernen. */
function update_remove_dir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir() && !$item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
    } catch (Throwable $e) {
        // egal, Aufraeumen ist nur Kuer
    }
    @rmdir($dir);
}

/**
 * Archiv ueber die laufende Installation kopieren.
 * Rueckgabe: ['version' => '…', 'files' => Anzahl, 'backup' => Dateiname] oder null.
 */
function update_install(string $zipPath, ?string $expectedVersion = null, ?string &$error = null): ?array
{
    $error = null;
    if (!update_writable_ok()) {
        $error = 'Installationsordner nicht beschreibbar';
        return null;
    }
    $plan = update_zip_plan($zipPath, $error);
    if ($plan === null) {
        return null;
    }
    if ($expectedVersion !== null && update_normalize_version($plan['version']) !== update_normalize_version($expectedVersion)) {
        $error = 'Archivversion passt nicht';
        return null;
    }
    $zip = new ZipArchive();
    if (@$zip->open($zipPath) !== true) {
        $error = 'Archiv nicht lesbar';
        return null;
    }
    $entries = $plan['entries'];

    // Erst alles in einen Arbeitsordner entpacken; die Installation wird erst
    // angefasst, wenn das Archiv vollstaendig und pruefbar vorliegt.
    $stage = rtrim(sys_get_temp_dir(), '/\\') . '/ww-update-' . bin2hex(random_bytes(6));
    if (!@mkdir($stage, 0700, true)) {
        $zip->close();
        $error = 'Arbeitsordner nicht anlegbar';
        return null;
    }
    foreach ($entries as $rel => $index) {
        $target = $stage . '/' . $rel;
        $dir = dirname($target);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            $zip->close();
            update_remove_dir($stage);
            $error = 'Arbeitsordner nicht beschreibbar';
            return null;
        }
        $in = $zip->getStream($zip->getNameIndex($index));
        $out = @fopen($target, 'wb');
        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
            $zip->close();
            update_remove_dir($stage);
            $error = 'Archiv nicht entpackbar';
            return null;
        }
        $copied = stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        if ($copied === false) {
            $zip->close();
            update_remove_dir($stage);
            $error = 'Archiv nicht entpackbar';
            return null;
        }
    }

    // Sicherung der Dateien, die jetzt ersetzt werden (alte Fassung).
    $updatesDir = DATA_DIR . '/updates';
    $stamp = date('Ymd-His');
    $backupName = 'code-v' . preg_replace('~[^0-9A-Za-z._-]~', '', update_normalize_version(WIKIWISE_VERSION))
        . '-' . $stamp . '.zip';
    $backupPath = $updatesDir . '/' . $backupName;
    $backup = new ZipArchive();
    $backupOk = $backup->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true;
    if ($backupOk) {
        foreach ($entries as $rel => $_index) {
            $current = ROOT . '/' . $rel;
            if (is_file($current)) {
                $backup->addFile($current, $rel);
            }
        }
        if (!$backup->close()) {
            $backupOk = false;
        }
    }
    if (!$backupOk) {
        @unlink($backupPath);
        $zip->close();
        update_remove_dir($stage);
        $error = 'Sicherung der alten Dateien fehlgeschlagen';
        return null;
    }
    $backupZip = new ZipArchive();

    // Kopieren mit Ruecknahme bei Fehlern.
    clearstatcache();
    $done = [];
    $failed = false;
    foreach ($entries as $rel => $_index) {
        $from = $stage . '/' . $rel;
        $to = ROOT . '/' . $rel;
        $dir = dirname($to);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            $failed = true;
            break;
        }
        if (is_dir($to)) {
            $failed = true;
            break;
        }
        if (!@copy($from, $to)) {
            $failed = true;
            break;
        }
        @chmod($to, 0644);
        $done[] = $rel;
    }
    if ($failed) {
        // Bereits ersetzte Dateien aus der Sicherung zurueckholen.
        $restored = false;
        if (@$backupZip->open($backupPath) === true) {
            foreach ($done as $rel) {
                $content = $backupZip->getFromName($rel);
                $to = ROOT . '/' . $rel;
                if (is_string($content)) {
                    @file_put_contents($to, $content);
                } else {
                    @unlink($to);
                }
            }
            $backupZip->close();
            $restored = true;
        }
        $zip->close();
        update_remove_dir($stage);
        $error = 'Kopieren fehlgeschlagen' . ($restored ? ' (alte Dateien wiederhergestellt)' : '');
        return null;
    }

    $zip->close();
    update_remove_dir($stage);
    // Erst nach erfolgreichem Kopieren aufräumen: nur die zwei neuesten
    // Sicherungen bleiben (aktuelle + ein Schritt zurück), der Rest fliegt.
    update_backup_prune();
    @unlink(DATA_DIR . '/update-check.json');
    if (function_exists('install_size_forget')) {
        install_size_forget();
    }
    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    return ['version' => $plan['version'], 'files' => count($done), 'backup' => $backupName];
}
