<?php
declare(strict_types=1);

/**
 * Zwei-Faktor-Anmeldung (2FA), pro Benutzer schaltbar.
 *
 * Ablauf: Das Passwort wird wie bisher geprueft (login_user). Ist fuer den
 * Benutzer ein zweiter Faktor eingerichtet, entsteht noch **keine**
 * gueltige Sitzung, sondern nur ein „halb angemeldeter“ Zustand in der
 * Session (siehe twofa_begin()). Erst ein gueltiger Code – Authenticator
 * (TOTP), E-Mail-Code oder Notfall-Code – macht daraus eine volle Sitzung.
 *
 * Methoden (pro Benutzer):
 * - totp: 6-stelliger Code aus einer Authenticator-App (app/totp.php).
 * - mail: 6-stelliger Code per E-Mail, gueltig 10 Minuten, nur gehasht
 *   im Benutzerkonto gespeichert (data/users.json, Feld twofa_mail).
 *
 * Beide Methoden koennen gleichzeitig aktiv sein; der Code darf von
 * einem der beiden Wege kommen. Dazu kommen einmalig gueltige
 * Notfall-Codes (nur gehasht, Feld twofa_recovery).
 *
 * „Angemeldet bleiben“ (remember.php) gilt hier bewusst **nicht**:
 * Wer 2FA eingerichtet hat, muss sie bei jeder neuen Anmeldung
 * durchlaufen – sonst waere der zweite Faktor umgehbar.
 */

const WW_2FA_PENDING_KEY = 'ww_2fa_pending';
const WW_2FA_MAIL_TTL = 600;             // E-Mail-Code: 10 Minuten gueltig
const WW_2FA_RECOVERY_COUNT = 8;         // Notfall-Codes je Einrichtung
const WW_2FA_MAX_ATTEMPTS = 5;           // Fehlversuche, dann zurueck zum Login

/** Profil (Array) eines Benutzers aus users.json oder null. */
function twofa_user_record(string $username): ?array
{
    $users = read_users();
    $u = $users[$username] ?? null;
    return is_array($u) ? $u : null;
}

/** Ist 2FA fuer diesen Benutzer eingerichtet (mindestens eine Methode)? */
function twofa_user_enabled(array $user): bool
{
    $cfg = is_array($user['twofa'] ?? null) ? $user['twofa'] : [];
    if (!empty($cfg['totp_secret']) && !empty($cfg['totp_on'])) {
        return true;
    }
    return !empty($cfg['mail_on']);
}

/** Ist 2FA fuer den Benutzernamen eingeschaltet? (fuer Simple Checks) */
function twofa_enabled_for(string $username): bool
{
    $u = twofa_user_record($username);
    return $u !== null && twofa_user_enabled($u);
}

/**
 * Hemmt die automatische Wiederanmeldung per Remember-Cookie, sobald der
 * Benutzer 2FA eingerichtet hat. Wird aus remember_auto_login() gerufen.
 */
function twofa_blocks_remember(string $username): bool
{
    return twofa_enabled_for($username);
}

/** Aktuelle 2FA-Konfiguration eines Benutzers (mit Defaults). */
function twofa_config(array $user): array
{
    $cfg = is_array($user['twofa'] ?? null) ? $user['twofa'] : [];
    return [
        'totp_secret' => (string)($cfg['totp_secret'] ?? ''),
        'totp_on' => !empty($cfg['totp_on']),
        'mail_on' => !empty($cfg['mail_on']),
        'recovery' => is_array($cfg['recovery'] ?? null) ? array_values(array_filter($cfg['recovery'], 'is_string')) : [],
        'pending_secret' => (string)($cfg['pending_secret'] ?? ''),
    ];
}

/** Schreibt die 2FA-Konfiguration zurueck und widerruft gemerkte Geraete. */
function twofa_store(string $username, array $cfg): bool
{
    $users = read_users();
    if (!isset($users[$username]) || !is_array($users[$username])) {
        return false;
    }
    $users[$username]['twofa'] = [
        'totp_secret' => (string)($cfg['totp_secret'] ?? ''),
        'totp_on' => !empty($cfg['totp_on']),
        'mail_on' => !empty($cfg['mail_on']),
        'recovery' => is_array($cfg['recovery'] ?? null) ? array_values($cfg['recovery']) : [],
        'pending_secret' => (string)($cfg['pending_secret'] ?? ''),
    ];
    $ok = write_users($users);
    if ($ok && function_exists('remember_revoke_user')) {
        remember_revoke_user($username);
    }
    return $ok;
}

/** Name des Herausgebers fuer otpauth-URIs und E-Mail-Betreff. */
function twofa_issuer(): string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    $title = trim((string)($settings['site_title'] ?? ''));
    return $title !== '' ? $title : 'WikiWise CMS';
}

// ---------------------------------------------------------------------------
// Login-Schritt (Passwort ok, Code fehlt noch)
// ---------------------------------------------------------------------------

/** Merkt sich den „halb angemeldeten“ Zustand nach erfolgreichem Passwort. */
function twofa_begin(string $username, bool $rememberWanted): void
{
    $_SESSION[WW_2FA_PENDING_KEY] = [
        'user' => $username,
        'remember' => $rememberWanted,
        'attempts' => 0,
        'since' => time(),
    ];
}

/** Aktueller Pending-Eintrag oder null (inkl. Zeit-Check). */
function twofa_pending(): ?array
{
    $p = $_SESSION[WW_2FA_PENDING_KEY] ?? null;
    if (!is_array($p) || (string)($p['user'] ?? '') === '') {
        return null;
    }
    // Nach 15 Minuten faellt der Zwischenschritt weg – dann hilft nur ein
    // frischer Login mit Passwort.
    if (time() - (int)($p['since'] ?? 0) > 900) {
        twofa_forget();
        return null;
    }
    return $p;
}

function twofa_forget(): void
{
    unset($_SESSION[WW_2FA_PENDING_KEY]);
}

/** Zaehlt einen Fehlversuch; true, wenn das Limit erreicht ist. */
function twofa_register_attempt(): bool
{
    $p = twofa_pending();
    if ($p === null) {
        return true;
    }
    $p['attempts'] = (int)($p['attempts'] ?? 0) + 1;
    $_SESSION[WW_2FA_PENDING_KEY] = $p;
    return $p['attempts'] >= WW_2FA_MAX_ATTEMPTS;
}

/**
 * Prueft einen eingegebenen Code fuer den Pending-Benutzer.
 * Reihenfolge: TOTP -> E-Mail-Code -> Notfall-Code. Bei Erfolg wird der
 * benutzte Code verbraucht (E-Mail/Notfall einmalig).
 *
 * @return string 'ok' | 'invalid' | 'expired'
 */
function twofa_verify_code(string $username, string $code): string
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return 'invalid';
    }
    $cfg = twofa_config($user);
    $code = trim($code);

    // 1) Authenticator-App (TOTP)
    if ($cfg['totp_on'] && $cfg['totp_secret'] !== '' && totp_verify($cfg['totp_secret'], $code)) {
        return 'ok';
    }

    // 2) E-Mail-Code (6-stellig, gehasht, ablauffaehig, einmalig)
    $mail = is_array($user['twofa_mail'] ?? null) ? $user['twofa_mail'] : [];
    $mailHash = (string)($mail['hash'] ?? '');
    $mailExp = (int)($mail['expires'] ?? 0);
    $digits = preg_replace('/[^0-9]/', '', $code) ?? '';
    if ($mailHash !== '') {
        if ($mailExp <= time()) {
            // abgelaufen -> entfernen, damit kein alter Code weiter probiert werden kann
            twofa_clear_mail_code($username);
            if (preg_match('/^\d{6}$/', $digits)) {
                return 'expired';
            }
        } elseif (preg_match('/^\d{6}$/', $digits) && hash_equals($mailHash, hash('sha256', $digits))) {
            twofa_clear_mail_code($username);
            return 'ok';
        }
    }

    // 3) Notfall-Code (Format xxxx-xxxx-xx o. ae.; Bindestriche egal)
    $norm = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    if ($norm !== '' && $cfg['recovery'] !== []) {
        foreach ($cfg['recovery'] as $i => $hash) {
            if (password_verify($norm, (string)$hash)) {
                unset($cfg['recovery'][$i]);
                $cfg['recovery'] = array_values($cfg['recovery']);
                twofa_store($username, $cfg);
                return 'ok';
            }
        }
    }
    return 'invalid';
}

/** Entfernt den gespeicherten E-Mail-Code eines Benutzers. */
function twofa_clear_mail_code(string $username): void
{
    $users = read_users();
    if (!isset($users[$username]) || !is_array($users[$username])) {
        return;
    }
    unset($users[$username]['twofa_mail']);
    write_users($users);
}

/**
 * Erzeugt einen neuen E-Mail-Code, speichert nur seinen Hash und versendet
 * ihn. Rueckgabe: ['ok'=>bool,'error'=>string]
 */
function twofa_send_mail_code(string $username): array
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return ['ok' => false, 'error' => 'no_user'];
    }
    $email = trim((string)($user['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'no_email'];
    }
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $users = read_users();
    $users[$username]['twofa_mail'] = [
        'hash' => hash('sha256', $code),
        'expires' => time() + WW_2FA_MAIL_TTL,
    ];
    if (!write_users($users)) {
        return ['ok' => false, 'error' => 'save_failed'];
    }
    $subject = sprintf(t('twofa_mail_subject'), twofa_issuer());
    $text = sprintf(t('twofa_mail_body'), $code, (int)(WW_2FA_MAIL_TTL / 60), $username, twofa_issuer());
    $res = mail_send($email, $subject, $text);
    if (empty($res['ok'])) {
        twofa_clear_mail_code($username);
        return ['ok' => false, 'error' => (string)($res['error'] ?? 'send_failed')];
    }
    return ['ok' => true, 'error' => ''];
}

// ---------------------------------------------------------------------------
// Notfall-Codes
// ---------------------------------------------------------------------------

/**
 * Erzeugt neue Notfall-Codes (Klartext nur hier – fuer die Anzeige einmal)
 * und speichert nur ihre Hashes. Format: xxxx-xxxx (8 Zeichen, ohne 0/O/1/I-Verwechslungen).
 *
 * @return string[] Klartext-Codes
 */
function twofa_new_recovery_codes(string $username): array
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $plain = [];
    $hashes = [];
    for ($i = 0; $i < WW_2FA_RECOVERY_COUNT; $i++) {
        $raw = '';
        for ($j = 0; $j < 8; $j++) {
            $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $plain[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        $hashes[] = password_hash($raw, PASSWORD_DEFAULT);
    }
    $user = twofa_user_record($username);
    $cfg = $user !== null ? twofa_config($user) : [];
    $cfg['recovery'] = $hashes;
    twofa_store($username, $cfg);
    return $plain;
}

/** Anzahl noch gueltiger Notfall-Codes. */
function twofa_recovery_remaining(string $username): int
{
    $u = twofa_user_record($username);
    if ($u === null) {
        return 0;
    }
    return count(twofa_config($u)['recovery']);
}

// ---------------------------------------------------------------------------
// Einrichtung (Bestätigungs-Flow)
// ---------------------------------------------------------------------------

/**
 * Vorbereitungscode fuer eine TOTP-Einrichtung merken (noch nicht aktiv).
 * Das Geheimnis liegt nur kurz im Benutzerkonto, bis der erste Code bestaetigt ist.
 */
function twofa_begin_totp_setup(string $username): string
{
    $secret = totp_new_secret();
    $user = twofa_user_record($username);
    $cfg = $user !== null ? twofa_config($user) : [];
    $cfg['pending_secret'] = $secret;
    twofa_store($username, $cfg);
    return $secret;
}

/** TOTP-Einrichtung mit erstem gueltigem Code bestaetigen und scharf schalten. */
function twofa_confirm_totp_setup(string $username, string $code): bool
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return false;
    }
    $cfg = twofa_config($user);
    $secret = (string)($cfg['pending_secret'] ?? '');
    if ($secret === '' || !totp_verify($secret, $code)) {
        return false;
    }
    $cfg['totp_secret'] = $secret;
    $cfg['totp_on'] = true;
    $cfg['pending_secret'] = '';
    return twofa_store($username, $cfg);
}

/** E-Mail-Methode ein-/ausschalten (nur mit gueltiger Adresse sinnvoll). */
function twofa_set_mail(string $username, bool $on): bool
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return false;
    }
    $cfg = twofa_config($user);
    $cfg['mail_on'] = $on;
    return twofa_store($username, $cfg);
}

/** Eine Methode oder alles ausschalten (Klartext loeschen). */
function twofa_disable(string $username, string $which = 'all'): bool
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return false;
    }
    $cfg = twofa_config($user);
    if ($which === 'totp' || $which === 'all') {
        $cfg['totp_on'] = false;
        $cfg['totp_secret'] = '';
        $cfg['pending_secret'] = '';
    }
    if ($which === 'mail' || $which === 'all') {
        $cfg['mail_on'] = false;
        twofa_clear_mail_code($username);
    }
    if ($which === 'all') {
        $cfg['recovery'] = [];
    }
    return twofa_store($username, $cfg);
}

/**
 * Kompletter Reset durch eine Admin-Person (Handy verloren o. ae.):
 * Methoden aus, Geheimnis und Notfall-Codes loeschen, E-Mail-Code weg,
 * gemerkte Geraete widerrufen.
 */
function twofa_admin_reset(string $username): bool
{
    return twofa_disable($username, 'all');
}

/**
 * 2FA-Status fuer Anzeigen (Benutzerliste/Profil).
 *
 * @return array{enabled:bool, totp:bool, mail:bool, recovery:int, has_email:bool}
 */
function twofa_status(string $username): array
{
    $user = twofa_user_record($username);
    if ($user === null) {
        return ['enabled' => false, 'totp' => false, 'mail' => false, 'recovery' => 0, 'has_email' => false];
    }
    $cfg = twofa_config($user);
    return [
        'enabled' => twofa_user_enabled($user),
        'totp' => !empty($cfg['totp_on']) && $cfg['totp_secret'] !== '',
        'mail' => !empty($cfg['mail_on']),
        'recovery' => count($cfg['recovery']),
        'has_email' => trim((string)($user['email'] ?? '')) !== '' && filter_var(trim((string)($user['email'] ?? '')), FILTER_VALIDATE_EMAIL) !== false,
    ];
}
