<?php
declare(strict_types=1);

function read_json(string $file, mixed $default = []): mixed
{
    $path = data_path($file);
    if (!is_file($path)) {
        return $default;
    }
    $fp = @fopen($path, 'rb');
    if ($fp === false) {
        return $default;
    }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    if ($raw === false) {
        return $default;
    }
    if (trim($raw) === '') {
        // Leere Datei: alte (leere) Fassung sichern, bevor sie überschrieben wird.
        integrity_preserve_corrupt($file, $raw);
        return $default;
    }
    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Kaputtes JSON: die beschädigte Fassung unter data/corrupt/ ablegen,
        // damit sie beim nächsten Speichern nicht verloren geht.
        integrity_preserve_corrupt($file, $raw);
        return $default;
    }
    return $data;
}

function write_json(string $file, mixed $data): bool
{
    $path = data_path($file);
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(6));
    $fp = @fopen($tmp, 'wb');
    if ($fp === false) {
        return false;
    }
    flock($fp, LOCK_EX);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        flock($fp, LOCK_UN);
        fclose($fp);
        @unlink($tmp);
        return false;
    }
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return rename($tmp, $path);
}

/** Feste Liste der Dashboard-Karten (IDs in der Standard-Reihenfolge). */
function dashboard_card_ids(): array
{
    return ['status', 'home', 'pages', 'menus', 'uploads', 'snapshots', 'users', 'messages', 'size', 'stats', 'security'];
}

/**
 * Dashboard-Karten-Vorliebe eines Benutzers aus data/dashboard-cards.json:
 * Reihenfolge, sichtbare (angepinnte) Karten und ob die Reihe offen ist.
 * Pro Benutzer gespeichert, damit Browser-Speicher leeren nichts löscht und
 * sich Admin/Rédacteur gegenseitig nicht verstellen. Unbekannte oder fehlende
 * Einträge fallen auf die Standard-Reihenfolge und „alle sichtbar“ zurück.
 */
function dashboard_cards_prefs(string $username): array
{
    $defaults = [
        'order' => dashboard_card_ids(),
        'visible' => dashboard_card_ids(),
        'open' => true,
    ];
    if ($username === '') {
        return $defaults;
    }
    $all = read_json('dashboard-cards.json', []);
    $mine = is_array($all) && is_array($all[$username] ?? null) ? $all[$username] : [];
    $known = dashboard_card_ids();
    $order = [];
    foreach ((is_array($mine['order'] ?? null) ? $mine['order'] : []) as $id) {
        $id = (string)$id;
        if (in_array($id, $known, true) && !in_array($id, $order, true)) {
            $order[] = $id;
        }
    }
    foreach ($known as $id) {
        if (!in_array($id, $order, true)) { $order[] = $id; }
    }
    $visible = [];
    foreach ((is_array($mine['visible'] ?? null) ? $mine['visible'] : $known) as $id) {
        $id = (string)$id;
        if (in_array($id, $known, true) && !in_array($id, $visible, true)) {
            $visible[] = $id;
        }
    }
    return [
        'order' => $order,
        'visible' => $visible,
        'open' => !isset($mine['open']) || (bool)$mine['open'],
    ];
}

/** Vorliebe eines Benutzers sofort speichern (ohne extra Knopf, wie der Baum). */
function dashboard_cards_save(string $username, array $prefs): bool
{
    if ($username === '') {
        return false;
    }
    $clean = dashboard_cards_prefs($username); // nur bekannte IDs, volle Reihenfolge
    $known = dashboard_card_ids();
    $order = [];
    foreach ((is_array($prefs['order'] ?? null) ? $prefs['order'] : $clean['order']) as $id) {
        $id = (string)$id;
        if (in_array($id, $known, true) && !in_array($id, $order, true)) { $order[] = $id; }
    }
    foreach ($known as $id) {
        if (!in_array($id, $order, true)) { $order[] = $id; }
    }
    $visible = [];
    foreach ((is_array($prefs['visible'] ?? null) ? $prefs['visible'] : $clean['visible']) as $id) {
        $id = (string)$id;
        if (in_array($id, $known, true) && !in_array($id, $visible, true)) { $visible[] = $id; }
    }
    $all = read_json('dashboard-cards.json', []);
    if (!is_array($all)) { $all = []; }
    $all[$username] = ['order' => $order, 'visible' => $visible, 'open' => !empty($prefs['open'])];
    return write_json('dashboard-cards.json', $all);
}

function read_users(): array
{
    $data = read_json('users.json', []);
    return is_array($data) ? $data : [];
}

function write_users(array $users): bool
{
    return write_json('users.json', $users);
}

function read_pages(): array
{
    $data = read_json('pages.json', []);
    if (!is_array($data)) {
        return [];
    }
    foreach ($data as $slug => $p) {
        if (is_array($p)) {
            $data[$slug] = normalize_page($p);
        }
    }
    return $data;
}

function write_pages(array $pages): bool
{
    foreach ($pages as $slug => $page) {
        if (is_array($page)) {
            $page['content'] = sanitize_page_html((string)($page['content'] ?? ''));
            $pages[$slug] = $page;
        }
    }
    $ok = write_json('pages.json', $pages);
    if ($ok) {
        // Menue-Mitgliedschaften aus den Seiten-Schaltern ableiten, damit
        // Seitenformular und Menueverwaltung nie auseinanderlaufen.
        write_menus(menus_from_pages($pages, read_menus()));
    }
    return $ok;
}

function read_menus(): array
{
    $data = read_json('menus.json', ['header' => [], 'footer' => [], 'sidebar' => []]);
    if (!is_array($data)) {
        $data = [];
    }
    foreach (['header', 'footer', 'sidebar'] as $pos) {
        if (!isset($data[$pos]) || !is_array($data[$pos])) {
            $data[$pos] = [];
        }
    }
    return $data;
}

function write_menus(array $menus): bool
{
    return write_json('menus.json', $menus);
}

function read_settings(): array
{
    $data = read_json('settings.json', []);
    if (!is_array($data)) {
        $data = [];
    }
    $defaults = [
        'site_title' => 'WikiWise CMS',
        'site_slogan' => '',
        'home_slug' => 'home',
        'default_lang' => 'de',
        'languages' => ['de', 'en'],
        'show_lang_switcher' => true,
        // Ersatzsprache fuer den Sprach-Fallback (leer = nur Standardsprache).
        'lang_fallback_lang' => '',
        // Werkzeugleiste im Kopf: Hell/Dunkel, Farbwelt, Fluss und Schlagworte.
        // Alles standardmaessig an, damit bestehende Installationen nach dem
        // Update nichts verlieren. Ohne Fluss sind auch Schlagworte aus.
        // Werkzeugleiste beim ersten Besuch (leerer Browser-Speicher): am
        // Desktop offen; das Phone startet weiterhin eingeklappt.
        'nav_tools_auto_open' => true,
        'nav_mode_toggle' => true,
        'nav_palette_toggle' => true,
        'river_enabled' => true,
        'tags_enabled' => true,
        // Demo-Export/Import inklusive Bibliothek anzeigen (Einstellungen → Extras).
        'demo_enabled' => true,
        // Cookiefreie Besucherstatistik (data/stats.json), standardmaessig an.
        'stats_enabled' => true,
        // Schalter je Plugin (Einstellungen → Plugins). Leer heisst: alle an.
        'plugins' => [],
        'theme' => 'default',
        'site_offline' => false,
        'sticky_header' => false,
        'show_page_title' => true,
        // Vorherige/Naechste-Seite-Navigation in allen Themes (Standard an).
        'pager_enabled' => true,
        // „Nach oben“-Knopf im Frontend (erscheint nach dem Scrollen).
        'to_top_enabled' => true,
        // Lose Bilder (ausserhalb einer Galerie) in der grossen Ansicht oeffnen.
        'lightbox_loose_images' => true,
        // Adress-Cloaking: geschützte Blöcke erst zur Laufzeit entschlüsseln.
        'address_cloak_enabled' => true,
        // Gesamte Seite beim Laden weich einblenden (Dauer in ms, 0 = aus).
        'page_fade_ms' => 500,
        // Vorverzoegerung der Seiten-Einblendung in ms (0 = sofort starten).
        'page_fade_delay_ms' => 0,
        'cookie_banner_enabled' => false,
        'sidebar_width' => 250,
        'sidebar_enabled' => true,
        'page_width' => 1169,
        // Maximale Gesamtbreite des Frontend-Rahmens (mindestens page_width).
        'site_width' => 1500,
        'sidebar_auto_open' => true,
        'palette' => 'pergament',
        'dark_mode' => false,
        // Aufbewahrte Seitenversionen je Seite (0 = aus), global einstellbar.
        'revisions_limit' => 20,
        'custom_light' => [],
        'custom_dark' => [],
        'bg_light' => '',
        'bg_light_opacity' => 100,
        'bg_dark' => '',
        'bg_dark_opacity' => 100,
        'header_bg_light' => '',
        'header_bg_light_opacity' => 100,
        'header_bg_dark' => '',
        'header_bg_dark_opacity' => 100,
        'header_nav_sidebar' => false,
        // Kontaktformular: Schalter, Empfaenger und Menuepunkte. Zugangsdaten
        // fuer den Versand liegen bewusst nicht hier (siehe app/mailer.php).
        'contact_enabled' => false,
        'contact_recipient' => '',
        'contact_subject_prefix' => '',
        'contact_privacy_url' => '',
        'contact_menu_header' => true,
        'contact_menu_sidebar' => false,
        'contact_menu_footer' => false,
        'contact_salt' => '',
        // Salz fuer die IP-Kennung im Anmeldeprotokoll. Entsteht beim ersten
        // Login; ohne Salz waere ein Hash mit etwas Rechenzeit wieder
        // zuzuordnen.
        'login_salt' => '',
    ];
    return array_merge($defaults, $data);
}

function write_settings(array $settings): bool
{
    return write_json('settings.json', $settings);
}
