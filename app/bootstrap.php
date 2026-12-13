<?php
declare(strict_types=1);

define('ROOT', __DIR__ . '/..');
define('DATA_DIR', ROOT . '/data');
define('APP_DIR', ROOT . '/app');

// Zentrale Versionsnummer (SemVer). Bei funktionalen Änderungen hochzählen –
// siehe AGENTS.md → „Versionierung“. Anzeige: Admin-Sidebar unten.
define('WIKIWISE_VERSION', '1.21.0');

if (!is_dir(DATA_DIR)) {
    mkdir(DATA_DIR, 0755, true);
}
if (!is_dir(DATA_DIR . '/uploads')) {
    mkdir(DATA_DIR . '/uploads', 0755, true);
}

// Session hardening
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('wwcms');
    session_start();
}

require APP_DIR . '/helpers.php';
require APP_DIR . '/sanitize.php';
require APP_DIR . '/markdown.php';
require APP_DIR . '/storage.php';
require APP_DIR . '/backup.php';
require APP_DIR . '/demo.php';
require APP_DIR . '/auth.php';
// Anmeldeversuche: protokolliert Fehlversuche und sperrt nach zu vielen.
require APP_DIR . '/loginlog.php';
// Vorschau-Links fuer Entwuerfe (eigene Datei data/preview.json).
require APP_DIR . '/preview.php';
require APP_DIR . '/i18n.php';
// Mailversand und Kontaktformular. Die Reihenfolge ist relevant: contact.php
// nutzt rate_limit_check() aus auth.php.
require APP_DIR . '/mailer.php';
require APP_DIR . '/contact.php';
require APP_DIR . '/hooks.php';

// Load plugins
$pluginDir = ROOT . '/plugins';
if (is_dir($pluginDir)) {
    foreach (glob($pluginDir . '/*/plugin.php') ?: [] as $pluginFile) {
        require $pluginFile;
    }
}

require APP_DIR . '/router.php';
