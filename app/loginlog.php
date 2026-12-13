<?php
declare(strict_types=1);

/**
 * Anmeldeversuche.
 *
 * Bisher hinterliess ein Fehlversuch nur einen Zeitstempel beim Zaehler pro
 * IP. Wer am naechsten Tag nachsehen wollte, ob jemand probiert hat, fand
 * nichts mehr. Darum hier ein kleines Protokoll:
 *
 * - jede Anmeldung wird mit Zeitpunkt, versuchtem Namen, Ergebnis und einer
 *   IP-Kennung festgehalten,
 * - gezaehlt werden nur Fehlversuche, ein Erfolg setzt den Zaehler zurueck,
 * - die IP-Adresse steht nur als HMAC-Hash in der Datei (wie beim
 *   Kontaktformular), damit das Protokoll selbst keine Adressen sammelt,
 * - alte Eintraege fallen nach einer Frist und einer Obergrenze heraus.
 *
 * Die Datei ist Laufzeitdatum: Sie gehoert nicht in Sicherungen und nicht in
 * Demo-Exporte.
 */

const WW_LOGIN_LOG_FILE = 'login-log.json';
const WW_LOGIN_LOG_MAX = 500;
const WW_LOGIN_LOG_DAYS = 30;
// Ab so vielen Fehlversuchen ist die Anmeldung fuer dieses Fenster zu.
const WW_LOGIN_MAX_FAILS = 5;
const WW_LOGIN_FAIL_WINDOW = 900;

/* ------------------------------------------------------------------ Salz */

/**
 * Salz fuer die IP-Kennung. Es entsteht beim ersten Bedarf und bleibt danach
 * stabil, sonst waeren alte und neue Eintraege nicht vergleichbar.
 */
function login_log_salt(): string
{
    $settings = read_settings();
    $salt = (string)($settings['login_salt'] ?? '');
    if ($salt !== '') {
        return $salt;
    }
    $salt = bin2hex(random_bytes(16));
    $settings['login_salt'] = $salt;
    write_settings($settings);
    return $salt;
}

/** IP-Adresse des Aufrufers als kurzer Hash. Leer, wenn es keine gibt. */
function login_ip_hash(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '') {
        return '';
    }
    return substr(hash_hmac('sha256', $ip, login_log_salt()), 0, 32);
}

/* ---------------------------------------------------------------- Zaehler */

/** Schluessel im Zaehler. Aeltere Eintraege mit Klartext-IP bleiben liegen. */
function login_rate_key(string $ipHash): string
{
    return 'login:' . $ipHash;
}

/** Zeitstempel der Fehlversuche dieses Schluessels im laufenden Fenster. */
function login_fail_stamps(string $ipHash, int $window = WW_LOGIN_FAIL_WINDOW): array
{
    if ($ipHash === '') {
        return [];
    }
    $data = read_json('ratelimit.json', []);
    if (!is_array($data)) {
        return [];
    }
    $key = login_rate_key($ipHash);
    $list = is_array($data[$key] ?? null) ? $data[$key] : [];
    $now = time();
    return array_values(array_filter($list, static fn($t): bool => is_int($t) && ($now - $t) < $window));
}

function login_fail_count(string $ipHash, int $window = WW_LOGIN_FAIL_WINDOW): int
{
    return count(login_fail_stamps($ipHash, $window));
}

function login_is_blocked(string $ipHash): bool
{
    return login_fail_count($ipHash) >= WW_LOGIN_MAX_FAILS;
}

/**
 * Sekunden, bis der aelteste Fehlversuch aus dem Fenster faellt. 0, wenn
 * nichts gesperrt ist.
 */
function login_retry_after(string $ipHash): int
{
    $stamps = login_fail_stamps($ipHash);
    if (count($stamps) < WW_LOGIN_MAX_FAILS) {
        return 0;
    }
    sort($stamps);
    $oldest = (int)$stamps[0];
    return max(0, ($oldest + WW_LOGIN_FAIL_WINDOW) - time());
}

/** Einen Fehlversuch zaehlen. Erfolgreiche Anmeldungen zaehlen nicht mit. */
function login_record_failure(string $ipHash): void
{
    if ($ipHash === '') {
        return;
    }
    $data = read_json('ratelimit.json', []);
    if (!is_array($data)) {
        $data = [];
    }
    $key = login_rate_key($ipHash);
    $stamps = login_fail_stamps($ipHash);
    $stamps[] = time();
    $data[$key] = $stamps;
    write_json('ratelimit.json', $data);
}

/** Nach erfolgreicher Anmeldung: der Zaehler faengt wieder bei null an. */
function login_clear_failures(string $ipHash): void
{
    if ($ipHash === '') {
        return;
    }
    $data = read_json('ratelimit.json', []);
    if (!is_array($data)) {
        return;
    }
    $key = login_rate_key($ipHash);
    if (!isset($data[$key])) {
        return;
    }
    unset($data[$key]);
    write_json('ratelimit.json', $data);
}

/**
 * Alle gerade gesperrten IP-Kennungen mit Restzeit, fuer die Admin-Ansicht.
 * Die Liste ist klein: Es sind die Schluessel, die gerade am Limit stehen.
 */
function login_blocked_entries(): array
{
    $data = read_json('ratelimit.json', []);
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    $now = time();
    foreach ($data as $key => $list) {
        if (!is_string($key) || !str_starts_with($key, 'login:') || !is_array($list)) {
            continue;
        }
        $stamps = array_values(array_filter($list, static fn($t): bool => is_int($t) && ($now - $t) < WW_LOGIN_FAIL_WINDOW));
        if (count($stamps) < WW_LOGIN_MAX_FAILS) {
            continue;
        }
        sort($stamps);
        $out[] = [
            'ip' => substr($key, strlen('login:')),
            'count' => count($stamps),
            'retry_after' => max(0, ((int)$stamps[0] + WW_LOGIN_FAIL_WINDOW) - $now),
        ];
    }
    usort($out, static fn($a, $b): int => $b['count'] <=> $a['count']);
    return $out;
}

/* -------------------------------------------------------------- Protokoll */

/** Ergebniswerte, die im Protokoll stehen duerfen. */
function login_log_results(): array
{
    return ['ok', 'fail', 'locked', 'blocked'];
}

function login_log_entries(): array
{
    $raw = read_json(WW_LOGIN_LOG_FILE, []);
    if (!is_array($raw)) {
        return [];
    }
    $limit = time() - (WW_LOGIN_LOG_DAYS * 86400);
    $out = [];
    foreach ($raw as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $at = strtotime((string)($entry['at'] ?? '')) ?: 0;
        if ($at > 0 && $at < $limit) {
            continue;
        }
        $out[] = [
            'at' => (string)($entry['at'] ?? ''),
            'user' => (string)($entry['user'] ?? ''),
            'ip' => (string)($entry['ip'] ?? ''),
            'result' => in_array((string)($entry['result'] ?? ''), login_log_results(), true) ? (string)$entry['result'] : 'fail',
            'agent' => (string)($entry['agent'] ?? ''),
        ];
    }
    return $out;
}

/**
 * Einen Versuch festhalten. Namen auf eine sinnvolle Laenge kuerzen und
 * Steuerzeichen entfernen: Im Feld kann alles stehen, auch Unsinn.
 */
function login_log_add(string $username, string $result): void
{
    if (!in_array($result, login_log_results(), true)) {
        $result = 'fail';
    }
    $username = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $username) ?? '');
    if (function_exists('mb_substr')) {
        $username = mb_substr($username, 0, 64, 'UTF-8');
    } else {
        $username = substr($username, 0, 64);
    }
    $agent = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')) ?? '');
    if (function_exists('mb_substr')) {
        $agent = mb_substr($agent, 0, 120, 'UTF-8');
    } else {
        $agent = substr($agent, 0, 120);
    }

    $entries = login_log_entries();
    $entries[] = [
        'at' => now_iso(),
        'user' => $username,
        'ip' => login_ip_hash(),
        'result' => $result,
        'agent' => $agent,
    ];
    if (count($entries) > WW_LOGIN_LOG_MAX) {
        $entries = array_slice($entries, -WW_LOGIN_LOG_MAX);
    }
    if (write_json(WW_LOGIN_LOG_FILE, array_values($entries))) {
        @chmod(data_path(WW_LOGIN_LOG_FILE), 0600);
    }
}

function login_log_clear(): bool
{
    $ok = write_json(WW_LOGIN_LOG_FILE, []);
    if ($ok) {
        @chmod(data_path(WW_LOGIN_LOG_FILE), 0600);
    }
    return $ok;
}

/** Zahlen fuer die Kopfzeile der Ansicht. */
function login_log_stats(array $entries): array
{
    $now = time();
    $fails24 = 0;
    $lastOk = null;
    $lastFail = null;
    // Neueste zuerst, damit "zuletzt" auch das Letzte meint.
    foreach (array_reverse($entries) as $entry) {
        $at = strtotime((string)($entry['at'] ?? '')) ?: 0;
        $isFail = in_array((string)$entry['result'], ['fail', 'locked', 'blocked'], true);
        if ($isFail && $at > 0 && ($now - $at) <= 86400) {
            $fails24++;
        }
        if ($isFail && $lastFail === null) {
            $lastFail = $entry;
        }
        if ((string)$entry['result'] === 'ok' && $lastOk === null) {
            $lastOk = $entry;
        }
    }
    return [
        'fails_24h' => $fails24,
        'last_ok' => $lastOk,
        'last_fail' => $lastFail,
    ];
}

/** "vor 3 Minuten" fuer die Ansicht, ohne auf i18n-Helfer bauen zu muessen. */
function login_log_age(array $entry): string
{
    $at = strtotime((string)($entry['at'] ?? '')) ?: 0;
    if ($at <= 0) {
        return '';
    }
    return function_exists('relative_time_label') ? relative_time_label($at) : date('d.m.Y H:i', $at);
}
