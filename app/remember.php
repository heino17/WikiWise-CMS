<?php
declare(strict_types=1);

/**
 * „Angemeldet bleiben“ per Split-Token (Selector + Validator).
 *
 * Warum nicht einfach die PHP-Session verlaengern?
 * Viele Hoster raeumen Session-Dateien unabhaengig vom Cookie nach 24 Minuten
 * weg, und fremde Sitzungen lassen sich darueber nicht gezielt widerrufen.
 *
 * Stattdessen legt jedes gemerkte Geraet einen Eintrag in data/remember.json
 * an:
 * - Im Cookie stehen Kennung (Selector) und Geheimnis (Validator), getrennt
 *   durch einen Doppelpunkt.
 * - Auf dem Server liegt nur der SHA-256-Hash des Geheimnisses, niemals der
 *   Klartext.
 * - Bei jeder automatischen Wiederanmeldung wird das Token rotiert (neues
 *   Geheimnis, Restlaufzeit bleibt erhalten).
 * - Abmelden loescht das aktuelle Geraet; Passwortwechsel, Sperrung oder
 *   Loeschen des Kontos widerrufen sofort alle gemerkten Geraete dieses
 *   Benutzers.
 *
 * Die Datei ist Laufzeitdatum und gehoert weder in Sicherungen noch in Demos.
 */

const WW_REMEMBER_FILE = 'remember.json';
const WW_REMEMBER_COOKIE = 'wwcms_remember';
const WW_REMEMBER_DEFAULT_DAYS = 30;
const WW_REMEMBER_MIN_DAYS = 0;
const WW_REMEMBER_MAX_DAYS = 365;

/** Konfigurierte Dauer in Tagen (0 = Funktion abgeschaltet). */
function remember_days(): int
{
    $settings = read_settings();
    if (!array_key_exists('remember_days', $settings)) {
        return WW_REMEMBER_DEFAULT_DAYS;
    }
    $days = (int)$settings['remember_days'];
    if ($days < WW_REMEMBER_MIN_DAYS) {
        return WW_REMEMBER_MIN_DAYS;
    }
    if ($days > WW_REMEMBER_MAX_DAYS) {
        return WW_REMEMBER_MAX_DAYS;
    }
    return $days;
}

/** Ist „Angemeldet bleiben“ aktiv? */
function remember_enabled(): bool
{
    return remember_days() > 0;
}

/** Cookie-Pfad auf den Installationsordner begrenzen. */
function remember_cookie_path(): string
{
    $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return ($base === '' || $base === '/') ? '/' : $base . '/';
}

/** Erkennt HTTPS auch hinter einem Reverse-Proxy. */
function remember_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/** Setzt oder loescht das Remember-Me-Cookie. */
function remember_set_cookie(string $value, int $expires): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie(WW_REMEMBER_COOKIE, $value, [
        'expires' => $expires,
        'path' => remember_cookie_path(),
        'secure' => remember_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if ($value === '' || $expires <= time()) {
        unset($_COOKIE[WW_REMEMBER_COOKIE]);
    } else {
        $_COOKIE[WW_REMEMBER_COOKIE] = $value;
    }
}

/** Liest alle gespeicherten Tokens und entfernt abgelaufene Eintraege. */
function remember_read_tokens(bool &$changed = false): array
{
    $changed = false;
    $raw = read_json(WW_REMEMBER_FILE, []);
    if (!is_array($raw)) {
        return [];
    }
    $now = time();
    $clean = [];
    foreach ($raw as $selector => $entry) {
        if (!is_string($selector) || !is_array($entry)) {
            $changed = true;
            continue;
        }
        $expires = (int)($entry['expires'] ?? 0);
        $user = (string)($entry['user'] ?? '');
        $hash = (string)($entry['hash'] ?? '');
        if ($expires <= $now || $user === '' || $hash === '') {
            $changed = true;
            continue;
        }
        $clean[$selector] = $entry;
    }
    return $clean;
}

/** Anzahl aktuell gueltiger gemerkter Geraete. */
function remember_active_count(): int
{
    $changed = false;
    $tokens = remember_read_tokens($changed);
    if ($changed) {
        write_json(WW_REMEMBER_FILE, $tokens);
    }
    return count($tokens);
}

/** Zerlegt den Cookie-Wert in [selector, validator] oder null bei ungueltigem Format. */
function remember_parse_cookie(?string $raw = null): ?array
{
    $value = $raw ?? (string)($_COOKIE[WW_REMEMBER_COOKIE] ?? '');
    if ($value === '' || strpos($value, ':') === false) {
        return null;
    }
    $parts = explode(':', $value, 2);
    if (count($parts) !== 2) {
        return null;
    }
    [$selector, $validator] = $parts;
    if (!preg_match('/^[a-f0-9]{36}$/', $selector) || !preg_match('/^[a-f0-9]{64}$/', $validator)) {
        return null;
    }
    return [$selector, $validator];
}

/**
 * Stellt ein neues Remember-Me-Token fuer den Benutzer aus und setzt das Cookie.
 * Optional laesst sich ein festes Ablaufdatum mitgeben (fuer Token-Rotation).
 */
function remember_issue(string $username, ?int $fixedExpires = null): bool
{
    $days = remember_days();
    if ($username === '' || $days <= 0) {
        return false;
    }
    $maxExpires = time() + ($days * 86400);
    $expires = $fixedExpires !== null ? min($fixedExpires, $maxExpires) : $maxExpires;
    if ($expires <= time()) {
        return false;
    }

    $selector = bin2hex(random_bytes(18));
    $validator = bin2hex(random_bytes(32));

    $changed = false;
    $tokens = remember_read_tokens($changed);
    $tokens[$selector] = [
        'user' => $username,
        'hash' => hash('sha256', $validator),
        'created' => now_iso(),
        'expires' => $expires,
    ];
    if (!write_json(WW_REMEMBER_FILE, $tokens)) {
        return false;
    }

    remember_set_cookie($selector . ':' . $validator, $expires);
    return true;
}

/**
 * Stellt eine abgelaufene Sitzung anhand des Remember-Me-Cookies wieder her.
 * Bei Erfolg wird das Token rotiert; bei unpassendem Hash wird es sofort
 * geloescht.
 */
function remember_auto_login(): bool
{
    if (is_logged_in()) {
        return false;
    }
    $rawCookie = (string)($_COOKIE[WW_REMEMBER_COOKIE] ?? '');
    if ($rawCookie === '') {
        return false;
    }
    if (!remember_enabled()) {
        remember_set_cookie('', time() - 42000);
        return false;
    }

    $parsed = remember_parse_cookie($rawCookie);
    if ($parsed === null) {
        remember_set_cookie('', time() - 42000);
        return false;
    }
    [$selector, $validator] = $parsed;

    $changed = false;
    $tokens = remember_read_tokens($changed);
    if (!isset($tokens[$selector])) {
        if ($changed) {
            write_json(WW_REMEMBER_FILE, $tokens);
        }
        remember_set_cookie('', time() - 42000);
        return false;
    }

    $entry = $tokens[$selector];
    $expectedHash = (string)($entry['hash'] ?? '');
    $actualHash = hash('sha256', $validator);
    $username = (string)($entry['user'] ?? '');
    $oldExpires = (int)($entry['expires'] ?? 0);

    // Altes Token in jedem Fall verbrauchen (Rotation bei Erfolg, Widerruf bei Fehler).
    unset($tokens[$selector]);
    write_json(WW_REMEMBER_FILE, $tokens);

    if (!hash_equals($expectedHash, $actualHash)) {
        remember_set_cookie('', time() - 42000);
        return false;
    }

    $users = read_users();
    if ($username === '' || !isset($users[$username]) || !is_array($users[$username]) || user_is_locked($username)) {
        remember_set_cookie('', time() - 42000);
        return false;
    }
    // 2FA: Das gemerkte Geraet winkt NICHT automatisch durch. Wer einen
    // zweiten Faktor eingerichtet hat, muss ihn bei jeder Anmeldung
    // durchlaufen – sonst waere die 2FA leer.
    if (function_exists('twofa_blocks_remember') && twofa_blocks_remember($username)) {
        remember_set_cookie('', time() - 42000);
        return false;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $pwHash = (string)($users[$username]['password'] ?? '');
    $_SESSION['user'] = [
        'username' => $username,
        'role' => (string)($users[$username]['role'] ?? 'editor'),
        'email' => (string)($users[$username]['email'] ?? ''),
        'epoch' => function_exists('auth_session_epoch') ? auth_session_epoch() : '',
        'pw' => $pwHash !== '' ? substr(hash('sha256', $pwHash), 0, 16) : '',
    ];

    // Neues Token mit beibehaltener Restlaufzeit ausgeben.
    remember_issue($username, $oldExpires);
    return true;
}

/** Loescht das Token des aktuellen Browsers (z. B. beim Abmelden). */
function remember_clear_current(): void
{
    $parsed = remember_parse_cookie();
    if ($parsed !== null) {
        [$selector] = $parsed;
        $changed = false;
        $tokens = remember_read_tokens($changed);
        if (isset($tokens[$selector])) {
            unset($tokens[$selector]);
            $changed = true;
        }
        if ($changed) {
            write_json(WW_REMEMBER_FILE, $tokens);
        }
    }
    if (isset($_COOKIE[WW_REMEMBER_COOKIE])) {
        remember_set_cookie('', time() - 42000);
    }
}

/** Widerruft alle gemerkten Geraete eines bestimmten Benutzers. */
function remember_revoke_user(string $username): int
{
    if ($username === '') {
        return 0;
    }
    $changed = false;
    $tokens = remember_read_tokens($changed);
    $removed = 0;
    $currentParsed = remember_parse_cookie();
    $currentSelector = $currentParsed !== null ? $currentParsed[0] : '';
    $clearCookie = false;

    foreach ($tokens as $selector => $entry) {
        if ((string)($entry['user'] ?? '') === $username) {
            unset($tokens[$selector]);
            $removed++;
            $changed = true;
            if ($selector === $currentSelector) {
                $clearCookie = true;
            }
        }
    }
    if ($changed) {
        write_json(WW_REMEMBER_FILE, $tokens);
    }
    if ($clearCookie) {
        remember_set_cookie('', time() - 42000);
    }
    return $removed;
}

/** Widerruft alle gemerkten Geraete saemtlicher Benutzer. */
function remember_revoke_all(): int
{
    $changed = false;
    $tokens = remember_read_tokens($changed);
    $count = count($tokens);
    write_json(WW_REMEMBER_FILE, []);
    if (isset($_COOKIE[WW_REMEMBER_COOKIE])) {
        remember_set_cookie('', time() - 42000);
    }
    return $count;
}
