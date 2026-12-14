<?php
declare(strict_types=1);

/**
 * Tier-Raetsel (3x3-Emoji-Auswahl) fuer Login und Kontaktformular.
 *
 * Serverseitig in der PHP-Session geprueft: Das HTML enthaelt nur die neun
 * Emojis und ein Einmal-Token, niemals die Loesung. Jede Kachel ist eine echte
 * Checkbox, sodass das Raetsel auch ohne JavaScript bedienbar bleibt; mit
 * assets/js/puzzle.js kommen Live-Zaehler, Schuettle-Effekt und ein
 * Neu-Laden-Knopf ohne Seitenwechsel dazu.
 */

const WW_PUZZLE_ANIMALS = ['🦊', '🐱', '🐶', '🐼', '🦁', '🐵', '🐰', '🐸', '🦉'];
const WW_PUZZLE_OTHERS = ['🍎', '🍌', '🍕', '☕', '🎂', '⚽', '🚗', '🌵', '📱', '⭐', '🎈', '🌸', '🚲', '🍦'];
const WW_PUZZLE_NEEDED = 3;
const WW_PUZZLE_TTL = 1800; // 30 Minuten

/** Prueft, ob das Tier-Raetsel fuer 'login' oder 'contact' aktiv ist. */
function puzzle_enabled(string $scope, ?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    if ($scope === 'login') {
        return !empty($settings['login_puzzle']);
    }
    if ($scope === 'contact') {
        return !empty($settings['contact_puzzle']);
    }
    return false;
}

/** Zulaessige Bereiche (Scopes) fuer das Tier-Raetsel. */
function puzzle_valid_scope(string $scope): bool
{
    return $scope === 'login' || $scope === 'contact';
}

/**
 * Erzeugt ein neues 3x3-Brett (3 Tiere + 6 andere Emojis), speichert die
 * Loesung in der Session und liefert die oeffentlichen Brettdaten zurueck.
 *
 * @return array{token:string,needed:int,tiles:array<int,array{index:int,emoji:string}>}
 */
function puzzle_generate(string $scope): array
{
    $animals = WW_PUZZLE_ANIMALS;
    $others = WW_PUZZLE_OTHERS;
    shuffle($animals);
    shuffle($others);

    $pool = [];
    foreach (array_slice($animals, 0, WW_PUZZLE_NEEDED) as $emoji) {
        $pool[] = ['emoji' => $emoji, 'animal' => true];
    }
    foreach (array_slice($others, 0, 9 - WW_PUZZLE_NEEDED) as $emoji) {
        $pool[] = ['emoji' => $emoji, 'animal' => false];
    }
    shuffle($pool);

    $tiles = [];
    $answers = [];
    foreach ($pool as $idx => $item) {
        $tiles[] = [
            'index' => $idx,
            'emoji' => $item['emoji'],
        ];
        if ($item['animal']) {
            $answers[] = $idx;
        }
    }
    sort($answers);

    $token = bin2hex(random_bytes(12));
    if (!isset($_SESSION['ww_puzzle']) || !is_array($_SESSION['ww_puzzle'])) {
        $_SESSION['ww_puzzle'] = [];
    }
    $_SESSION['ww_puzzle'][$scope] = [
        'token' => $token,
        'answers' => $answers,
        'created' => time(),
    ];

    return [
        'token' => $token,
        'needed' => WW_PUZZLE_NEEDED,
        'tiles' => $tiles,
    ];
}

/**
 * Prueft die eingereichte Auswahl gegen die Session und verbraucht das Token
 * sofort (kein Replay moeglich).
 */
function puzzle_verify(string $scope): bool
{
    if (!puzzle_valid_scope($scope)) {
        return false;
    }
    $stored = $_SESSION['ww_puzzle'][$scope] ?? null;
    unset($_SESSION['ww_puzzle'][$scope]);

    if (!is_array($stored)) {
        return false;
    }
    $created = (int)($stored['created'] ?? 0);
    if ($created <= 0 || (time() - $created) > WW_PUZZLE_TTL) {
        return false;
    }
    $expectedToken = (string)($stored['token'] ?? '');
    $postedToken = trim((string)($_POST['puzzle_token'] ?? ''));
    if ($expectedToken === '' || $postedToken === '' || !hash_equals($expectedToken, $postedToken)) {
        return false;
    }

    $rawPicks = $_POST['puzzle_picks'] ?? [];
    if (!is_array($rawPicks)) {
        return false;
    }
    $picks = [];
    foreach ($rawPicks as $val) {
        if (!is_scalar($val) || !preg_match('/^[0-8]$/', (string)$val)) {
            return false;
        }
        $picks[] = (int)$val;
    }
    $picks = array_values(array_unique($picks));
    sort($picks);

    $answers = array_map('intval', is_array($stored['answers'] ?? null) ? $stored['answers'] : []);
    sort($answers);

    return $answers !== [] && $picks === $answers;
}

/** JSON-Endpoint (/puzzle/refresh?scope=login|contact) fuer ein neues Brett. */
function puzzle_handle_refresh(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $scope = trim((string)($_GET['scope'] ?? ''));
    if (!puzzle_valid_scope($scope) || !puzzle_enabled($scope)) {
        http_response_code(400);
        echo json_encode(['error' => 'invalid_scope'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $board = puzzle_generate($scope);
    echo json_encode($board, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Rendert das komplette Tier-Raetsel fuer ein Formular (inkl. CSS/JS einmalig).
 */
function puzzle_render(string $scope, ?string $error = null): string
{
    if (!puzzle_valid_scope($scope) || !puzzle_enabled($scope)) {
        return '';
    }
    $board = puzzle_generate($scope);
    $refreshUrl = url('puzzle/refresh') . '?scope=' . rawurlencode($scope);

    static $assetsLoaded = false;
    $out = '';
    if (!$assetsLoaded) {
        $assetsLoaded = true;
        $out .= '<link rel="stylesheet" href="' . e(url('assets/css/puzzle.css')) . '">' . "\n";
        $out .= '<script src="' . e(url('assets/js/puzzle.js')) . '" defer></script>' . "\n";
    }

    $idPrefix = 'ww-puzzle-' . $scope;
    $out .= '<div class="ww-puzzle' . ($error ? ' is-invalid' : '') . '" data-ww-puzzle'
        . ' data-scope="' . e($scope) . '"'
        . ' data-needed="' . (int)$board['needed'] . '"'
        . ' data-refresh-url="' . e($refreshUrl) . '"'
        . ' data-msg-incomplete="' . e(t('puzzle_error')) . '"'
        . ' data-msg-progress="' . e(t('puzzle_progress')) . '"'
        . ' data-msg-ready="' . e(t('puzzle_ready')) . '">' . "\n";
    $out .= '  <input type="hidden" name="puzzle_token" value="' . e($board['token']) . '" data-puzzle-token>' . "\n";
    $out .= '  <div class="ww-puzzle-head">' . "\n";
    $out .= '    <span class="ww-puzzle-task" id="' . e($idPrefix) . '-label">' . e(t('puzzle_task')) . '</span>' . "\n";
    $out .= '    <button type="button" class="ww-puzzle-refresh" data-puzzle-refresh title="' . e(t('puzzle_refresh')) . '" aria-label="' . e(t('puzzle_refresh')) . '">↻</button>' . "\n";
    $out .= '  </div>' . "\n";
    $out .= '  <div class="ww-puzzle-grid" role="group" aria-labelledby="' . e($idPrefix) . '-label" data-puzzle-grid>' . "\n";
    foreach ($board['tiles'] as $tile) {
        $idx = (int)$tile['index'];
        $out .= '    <label class="ww-puzzle-tile">'
            . '<input type="checkbox" name="puzzle_picks[]" value="' . $idx . '" data-puzzle-pick>'
            . '<span class="ww-puzzle-emoji" aria-hidden="true">' . e($tile['emoji']) . '</span>'
            . '</label>' . "\n";
    }
    $out .= '  </div>' . "\n";
    $out .= '  <div class="ww-puzzle-foot">' . "\n";
    $out .= '    <span class="ww-puzzle-status" data-puzzle-status aria-live="polite">'
        . e(str_replace(['{n}', '{total}'], ['0', (string)$board['needed']], t('puzzle_progress')))
        . '</span>' . "\n";
    $out .= '  </div>' . "\n";
    if ($error !== null && $error !== '') {
        $out .= '  <span class="ww-contact-error ww-puzzle-error" role="alert">' . e($error) . '</span>' . "\n";
    }
    $out .= '</div>' . "\n";

    return $out;
}
