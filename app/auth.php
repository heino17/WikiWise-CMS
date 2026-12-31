<?php
declare(strict_types=1);

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/**
 * Aktuelle Sitzungs-Kennung aus settings.json. Wird bei „Alle Geräte abmelden“
 * neu gewuerfelt, sodass alle offenen PHP-Sessions beim naechsten Klick sofort
 * ungueltig sind.
 */
function auth_session_epoch(): string
{
    $settings = read_settings();
    return (string)($settings['session_epoch'] ?? '');
}

/** Zwingt alle offenen Sitzungen in allen Browsern zur Neuanmeldung. */
function auth_rotate_session_epoch(): string
{
    $settings = read_settings();
    $epoch = bin2hex(random_bytes(8));
    $settings['session_epoch'] = $epoch;
    write_settings($settings);
    return $epoch;
}

/**
 * Verwirft eine laufende PHP-Session sofort, wenn „Alle Geräte abmelden“
 * gedrueckt wurde oder sich das Passwort geaendert hat.
 */
function auth_check_session_validity(): void
{
    $user = current_user();
    if ($user === null) {
        return;
    }
    $currentEpoch = auth_session_epoch();
    $sessionEpoch = (string)($user['epoch'] ?? '');
    if ($currentEpoch !== '' && !hash_equals($currentEpoch, $sessionEpoch)) {
        unset($_SESSION['user']);
        if (function_exists('remember_clear_current')) {
            remember_clear_current();
        }
        return;
    }
    $username = (string)($user['username'] ?? '');
    $sessionPwTag = (string)($user['pw'] ?? '');
    if ($username !== '' && $sessionPwTag !== '') {
        $users = read_users();
        $pwHash = (string)($users[$username]['password'] ?? '');
        $expectedPwTag = $pwHash !== '' ? substr(hash('sha256', $pwHash), 0, 16) : '';
        if ($expectedPwTag === '' || !hash_equals($expectedPwTag, $sessionPwTag)) {
            unset($_SESSION['user']);
            if (function_exists('remember_clear_current')) {
                remember_clear_current();
            }
        }
    }
}

function require_auth(): void
{
    if (!is_logged_in()) {
        flash('error', t('login_required'));
        redirect(url('admin/login'));
        exit;
    }
    $user = current_user();
    $username = (string)($user['username'] ?? '');
    $users = read_users();
    if ($username === '' || !isset($users[$username]) || !is_array($users[$username])) {
        unset($_SESSION['user']);
        flash('error', t('login_required'));
        redirect(url('admin/login'));
        exit;
    }
    // Globaler Sitzungs-Widerruf ("Alle Geraete abmelden") wirkt sofort.
    $currentEpoch = auth_session_epoch();
    $sessionEpoch = (string)($user['epoch'] ?? '');
    if ($currentEpoch !== '' && !hash_equals($currentEpoch, $sessionEpoch)) {
        unset($_SESSION['user']);
        if (function_exists('remember_clear_current')) {
            remember_clear_current();
        }
        flash('error', t('login_required'));
        redirect(url('admin/login'));
        exit;
    }
    // Passwortwechsel beendet auch bereits laufende Sitzungen sofort.
    $pwHash = (string)($users[$username]['password'] ?? '');
    $expectedPwTag = $pwHash !== '' ? substr(hash('sha256', $pwHash), 0, 16) : '';
    $sessionPwTag = (string)($user['pw'] ?? '');
    if ($sessionPwTag !== '' && $expectedPwTag !== '' && !hash_equals($expectedPwTag, $sessionPwTag)) {
        unset($_SESSION['user']);
        if (function_exists('remember_clear_current')) {
            remember_clear_current();
        }
        flash('error', t('login_required'));
        redirect(url('admin/login'));
        exit;
    }
    // Eine Sperre wirkt sofort, auch fuer bereits laufende Sitzungen.
    if (user_is_locked($username)) {
        unset($_SESSION['user']);
        flash('error', t('account_locked'));
        redirect(url('admin/login'));
        exit;
    }
}

/**
 * Administratoren sind nie sperrbar. Bei allen anderen entscheidet das
 * Feld "locked" in users.json.
 */
function user_is_locked(string $username): bool
{
    $users = read_users();
    if (!isset($users[$username]) || !is_array($users[$username])) {
        return false;
    }
    if (($users[$username]['role'] ?? '') === 'admin') {
        return false;
    }
    return !empty($users[$username]['locked']);
}

function require_role(string $role): void
{
    require_auth();
    $user = current_user();
    if (($user['role'] ?? '') !== $role && ($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo t('access_denied');
        exit;
    }
}

function login_user(string $username, string $password, ?string &$error = null): bool
{
    $error = null;
    $users = read_users();
    if (!isset($users[$username]) || !is_array($users[$username])) {
        return false;
    }
    $hash = (string)($users[$username]['password'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return false;
    }
    if (($users[$username]['role'] ?? '') !== 'admin' && !empty($users[$username]['locked'])) {
        $error = 'locked';
        return false;
    }
    // Rehash if needed
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $users[$username]['password'] = password_hash($password, PASSWORD_DEFAULT);
        write_users($users);
    }
    session_regenerate_id(true);
    $finalHash = (string)($users[$username]['password'] ?? '');
    // Zweiter Faktor: Ist fuer diesen Benutzer 2FA eingerichtet, entsteht
    // noch keine gueltige Sitzung, sondern nur der Pending-Zustand.
    // login_user() meldet dann '2fa' zurueck (siehe app/twofa.php).
    if (function_exists('twofa_enabled_for') && twofa_enabled_for($username)) {
        $error = '2fa';
        return true;
    }
    twofa_start_session($username, $finalHash);
    return true;
}

/** Legt die echte Admin-Sitzung an (nach Passwort bzw. nach 2FA-Code). */
function twofa_start_session(string $username, string $finalHash = ''): void
{
    $users = read_users();
    if ($finalHash === '') {
        $finalHash = (string)($users[$username]['password'] ?? '');
    }
    $_SESSION['user'] = [
        'username' => $username,
        'role' => (string)($users[$username]['role'] ?? 'editor'),
        'email' => (string)($users[$username]['email'] ?? ''),
        'epoch' => auth_session_epoch(),
        'pw' => $finalHash !== '' ? substr(hash('sha256', $finalHash), 0, 16) : '',
    ];
}

function logout_user(): void
{
    if (function_exists('remember_clear_current')) {
        remember_clear_current();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function users_exist(): bool
{
    return count(read_users()) > 0;
}

function create_user(string $username, string $password, string $role = 'editor', string $email = '', bool $locked = false): bool
{
    $username = trim($username);
    if ($username === '' || $password === '') {
        return false;
    }
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
        return false;
    }
    $users = read_users();
    if (isset($users[$username])) {
        return false;
    }
    $role = in_array($role, ['admin', 'editor'], true) ? $role : 'editor';
    $users[$username] = [
        'username' => $username,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
        'email' => $email,
        'locked' => $role === 'admin' ? false : $locked,
        'created' => now_iso(),
    ];
    return write_users($users);
}

function update_user(string $username, array $data): bool
{
    $users = read_users();
    if (!isset($users[$username])) {
        return false;
    }
    $revokeRemember = false;
    if (isset($data['password']) && $data['password'] !== '') {
        $users[$username]['password'] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
        $revokeRemember = true;
    }
    if (isset($data['role']) && in_array($data['role'], ['admin', 'editor'], true)) {
        $users[$username]['role'] = $data['role'];
    }
    if (array_key_exists('locked', $data)) {
        $users[$username]['locked'] = (bool)$data['locked'];
        if ($users[$username]['locked']) {
            $revokeRemember = true;
        }
    }
    // Administratoren bleiben immer entsperrt.
    if (($users[$username]['role'] ?? '') === 'admin') {
        $users[$username]['locked'] = false;
    }
    if (isset($data['email'])) {
        $users[$username]['email'] = (string)$data['email'];
    }
    $ok = write_users($users);
    if ($ok && $revokeRemember && function_exists('remember_revoke_user')) {
        remember_revoke_user($username);
    }
    return $ok;
}

function delete_user(string $username): bool
{
    $users = read_users();
    if (!isset($users[$username])) {
        return false;
    }
    // Prevent deleting last admin
    $admins = 0;
    foreach ($users as $u) {
        if (($u['role'] ?? '') === 'admin') {
            $admins++;
        }
    }
    if (($users[$username]['role'] ?? '') === 'admin' && $admins <= 1) {
        return false;
    }
    unset($users[$username]);
    $ok = write_users($users);
    if ($ok && function_exists('remember_revoke_user')) {
        remember_revoke_user($username);
    }
    return $ok;
}

function rate_limit_check(string $key, int $max = 5, int $window = 900): bool
{
    $file = 'ratelimit.json';
    $data = read_json($file, []);
    if (!is_array($data)) {
        $data = [];
    }
    $now = time();
    if (!isset($data[$key]) || !is_array($data[$key])) {
        $data[$key] = [];
    }
    $data[$key] = array_values(array_filter($data[$key], fn($t) => is_int($t) && ($now - $t) < $window));
    if (count($data[$key]) >= $max) {
        write_json($file, $data);
        return false;
    }
    $data[$key][] = $now;
    write_json($file, $data);
    return true;
}
