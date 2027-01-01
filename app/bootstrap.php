<?php
declare(strict_types=1);

define('ROOT', __DIR__ . '/..');
define('DATA_DIR', ROOT . '/data');
define('APP_DIR', ROOT . '/app');

// Zentrale Versionsnummer (SemVer). Bei funktionalen Änderungen hochzählen –
// siehe AGENTS.md → „Versionierung“. Anzeige: Admin-Sidebar unten.
define('WIKIWISE_VERSION', '1.105.19');

/**
 * Zeitzone übernehmen.
 *
 * PHP laeuft auf vielen Hostern auf UTC, waehrend Server und Redakteur in
 * Ortszeit denken. Fuer Zeitplaene (publish_at/draft_at) und Zeitstempel waere
 * das eine feste Verschiebung. Darum gilt die Zone des Betriebssystems, solange
 * php.ini keine eigene Vorgabe macht (UTC ist die Voreinstellung von PHP und
 * sagt nichts darueber, wo der Server steht).
 */
(static function (): void {
    $current = date_default_timezone_get();
    if ($current !== '' && strtoupper($current) !== 'UTC') {
        return; // bewusst gesetzte Zone in php.ini bleibt unangetastet
    }
    $candidates = [];
    $env = (string)(getenv('TZ') ?: '');
    if ($env !== '') {
        $candidates[] = $env;
    }
    $link = @readlink('/etc/localtime');
    if (is_string($link) && preg_match('~/zoneinfo/(.+)$~', $link, $m)) {
        $candidates[] = $m[1];
    }
    $zoneFile = '/etc/timezone';
    if (is_readable($zoneFile)) {
        $raw = trim((string)@file_get_contents($zoneFile));
        if ($raw !== '') {
            $candidates[] = $raw;
        }
    }
    $known = timezone_identifiers_list();
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $known, true)) {
            date_default_timezone_set($candidate);
            return;
        }
    }
})();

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
// Integritätsprüfung und .kaputt-Sicherungen für data/*.json.
require APP_DIR . '/integrity.php';
require APP_DIR . '/storage.php';
// Prüfung, wo Uploads in Seiten/Einstellungen eingebunden sind (Löschschutz).
require APP_DIR . '/upload_usage.php';
require APP_DIR . '/backup.php';
require APP_DIR . '/demo.php';
require APP_DIR . '/auth.php';
// Zwei-Faktor-Anmeldung (TOTP-Apps, E-Mail-Code, Notfall-Codes).
require APP_DIR . '/totp.php';
require APP_DIR . '/twofa.php';
// „Angemeldet bleiben“ per Split-Token (eigene Datei data/remember.json).
require APP_DIR . '/remember.php';
// Anmeldeversuche: protokolliert Fehlversuche und sperrt nach zu vielen.
require APP_DIR . '/loginlog.php';
// Tier-Raetsel (3x3 Emoji-Auswahl) fuer Login und Kontaktformular.
require APP_DIR . '/puzzle.php';
// Vorschau-Links fuer Entwuerfe (eigene Datei data/preview.json).
require APP_DIR . '/preview.php';
// Fruehere Fassungen von Seiten (data/revisions.json).
require APP_DIR . '/revisions.php';
require APP_DIR . '/search.php';
require APP_DIR . '/gallery.php';
// Suchmaschinen-Angaben (Beschreibung, canonical, robots.txt) und dauerhafte
// Weiterleitungen umbenannter Seiten (data/redirects.json).
require APP_DIR . '/seo.php';
// RSS-2.0- und Atom-Feeds (/feed.xml, /atom.xml).
require APP_DIR . '/feed.php';
// Cookiefreie Besucherstatistik (data/stats.json, kein Backup-Inhalt).
require APP_DIR . '/stats.php';
require APP_DIR . '/redirects.php';
require APP_DIR . '/translations.php';
require APP_DIR . '/i18n.php';
// Mailversand und Kontaktformular. Die Reihenfolge ist relevant: contact.php
// nutzt rate_limit_check() aus auth.php.
require APP_DIR . '/mailer.php';
require APP_DIR . '/contact.php';
require APP_DIR . '/hooks.php';
require APP_DIR . '/plugins.php';
require APP_DIR . '/update.php';
// Theme-Werkstatt (Einstellungen -> Theme-Werkstatt, nur Admins).
require APP_DIR . '/themebuilder.php';

// Nur aktive Plugins laden (Schalter unter Einstellungen → Plugins).
plugin_load_all();

// Widerrufene Sitzungen sofort beenden, danach ggf. per Remember-Me-Cookie
// eine gueltige Sitzung wiederherstellen.
auth_check_session_validity();
remember_auto_login();

require APP_DIR . '/router.php';
