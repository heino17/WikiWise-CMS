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

function require_auth(): void
{
    if (!is_logged_in()) {
        flash('error', 'Bitte melde dich an.');
        redirect(url('admin/login'));
        exit;
    }
}

function require_role(string $role): void
{
    require_auth();
    $user = current_user();
    if (($user['role'] ?? '') !== $role && ($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Zugriff verweigert.';
        exit;
    }
}

function login_user(string $username, string $password): bool
{
    $users = read_users();
    if (!isset($users[$username]) || !is_array($users[$username])) {
        return false;
    }
    $hash = (string)($users[$username]['password'] ?? '');
    if ($hash === '' || !password_verify($password, $hash)) {
        return false;
    }
    // Rehash if needed
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $users[$username]['password'] = password_hash($password, PASSWORD_DEFAULT);
        write_users($users);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'username' => $username,
        'role' => (string)($users[$username]['role'] ?? 'editor'),
        'email' => (string)($users[$username]['email'] ?? ''),
    ];
    return true;
}

function logout_user(): void
{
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

function create_user(string $username, string $password, string $role = 'editor', string $email = ''): bool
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
    $users[$username] = [
        'username' => $username,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => in_array($role, ['admin', 'editor'], true) ? $role : 'editor',
        'email' => $email,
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
    if (isset($data['password']) && $data['password'] !== '') {
        $users[$username]['password'] = password_hash((string)$data['password'], PASSWORD_DEFAULT);
    }
    if (isset($data['role']) && in_array($data['role'], ['admin', 'editor'], true)) {
        $users[$username]['role'] = $data['role'];
    }
    if (isset($data['email'])) {
        $users[$username]['email'] = (string)$data['email'];
    }
    return write_users($users);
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
    return write_users($users);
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
