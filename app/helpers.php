<?php
declare(strict_types=1);

function root_path(string $path = ''): string
{
    return ROOT . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function data_path(string $file): string
{
    return DATA_DIR . '/' . ltrim($file, '/');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $token = (string)($_POST['csrf'] ?? '');
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** PHP-Wert wie „8M“, „512K“ oder „1G“ in Bytes; 0 = unbegrenzt. */
function ini_bytes(string $raw): int
{
    $value = trim($raw);
    if ($value === '' || $value === '0' || $value === '-1') {
        return 0;
    }
    $unit = strtolower(substr($value, -1));
    $number = (float)$value;
    $factor = 1;
    if ($unit === 'g') {
        $factor = 1073741824;
    } elseif ($unit === 'm') {
        $factor = 1048576;
    } elseif ($unit === 'k') {
        $factor = 1024;
    }
    return (int)round($number * $factor);
}

/**
 * Kleinere der beiden PHP-Upload-Grenzen in Bytes; 0 = unbegrenzt.
 * Gilt fuer Editor-Upload und Dateimanager gleichermassen.
 */
function upload_ini_max_size(): int
{
    $limit = 0;
    foreach (['upload_max_filesize', 'post_max_size'] as $key) {
        $bytes = ini_bytes((string)ini_get($key));
        if ($bytes > 0 && ($limit === 0 || $bytes < $limit)) {
            $limit = $bytes;
        }
    }
    return $limit;
}

/** Grenze in MB fuer Meldungen; bei unbegrenzt der Wert aus upload_max_filesize. */
function upload_ini_max_mb(): int
{
    $bytes = upload_ini_max_size();
    if ($bytes === 0) {
        $bytes = ini_bytes((string)ini_get('upload_max_filesize'));
    }
    return $bytes > 0 ? max(1, (int)floor($bytes / 1048576)) : 0;
}

/**
 * Hat PHP den Request-Body verworfen, weil er groesser als post_max_size war?
 * Dann sind $_POST und $_FILES leer, obwohl der Browser Daten geschickt hat.
 */
function request_body_too_large(): bool
{
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length <= 0) {
        return false;
    }
    $postMax = ini_bytes((string)ini_get('post_max_size'));
    return $postMax > 0 && $length > $postMax;
}

function require_csrf(): void
{
    if (!csrf_verify()) {
        // Ein zu grosser Body sieht wie ein CSRF-Fehler aus, ist aber keiner:
        // PHP hat die Formulardaten verworfen, bevor wir sie sehen konnten.
        if (request_body_too_large()) {
            http_response_code(413);
            echo error_body(t('request_too_large'));
            exit;
        }
        http_response_code(419);
        echo error_body(t('csrf_mismatch'));
        exit;
    }
}

/**
 * Fehlertext fuer Formulare und AJAX-Aufrufe. Der Editor und andere Skripte
 * erwarten JSON; fuer sie waere reiner Text nicht lesbar. Merker: ?ajax=1 in
 * der URL, weil $_POST bei verworfenem Body leer ist.
 */
function error_body(string $message): string
{
    $ajax = isset($_GET['ajax'])
        || (isset($_POST['ajax']) && $_POST['ajax'] !== '')
        || isset($_SERVER['HTTP_X_REQUESTED_WITH']);
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        return (string)json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    }
    return $message;
}

function slugify(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    // Kyrillisch vor iconv sauber ins Lateinische uebertragen, da glibc/C-Locale
    // sonst nicht-lateinische Buchstaben ersatzlos verwirft.
    $text = strtr($text, [
        'А' => 'A',  'Б' => 'B',  'В' => 'V',  'Г' => 'G',  'Д' => 'D',
        'Е' => 'E',  'Ё' => 'Yo', 'Ж' => 'Zh', 'З' => 'Z',  'И' => 'I',
        'Й' => 'Y',  'К' => 'K',  'Л' => 'L',  'М' => 'M',  'Н' => 'N',
        'О' => 'O',  'П' => 'P',  'Р' => 'R',  'С' => 'S',  'Т' => 'T',
        'У' => 'U',  'Ф' => 'F',  'Х' => 'Kh', 'Ц' => 'Ts', 'Ч' => 'Ch',
        'Ш' => 'Sh', 'Щ' => 'Shch','Ъ' => '',  'Ы' => 'Y',  'Ь' => '',
        'Э' => 'E',  'Ю' => 'Yu', 'Я' => 'Ya',
        'а' => 'a',  'б' => 'b',  'в' => 'v',  'г' => 'g',  'д' => 'd',
        'е' => 'e',  'ё' => 'yo', 'ж' => 'zh', 'з' => 'z',  'и' => 'i',
        'й' => 'y',  'к' => 'k',  'л' => 'l',  'м' => 'm',  'н' => 'n',
        'о' => 'o',  'п' => 'p',  'р' => 'r',  'с' => 's',  'т' => 't',
        'у' => 'u',  'ф' => 'f',  'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'shch','ъ' => '',  'ы' => 'y',  'ь' => '',
        'э' => 'e',  'ю' => 'yu', 'я' => 'ya',
    ]);
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    if ($text === '') {
        $text = 'page-' . bin2hex(random_bytes(4));
    }
    return $text;
}

function valid_slug(string $slug): bool
{
    return (bool)preg_match('/^[a-z0-9][a-z0-9-]*[a-z0-9]$|^[a-z0-9]$/', $slug);
}

/**
 * Haengt bei Bedarf eine Nummer an den Slug, bis er frei ist. Die
 * reservierte Fluss-Ansicht wird dabei uebersprungen.
 */
function unique_page_slug(string $slug, array $pages): string
{
    $slug = $slug !== '' ? $slug : 'page';
    $base = $slug;
    $suffix = 2;
    while ($slug === 'fluss' || isset($pages[$slug])) {
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
    return $slug;
}

/**
 * Legt eine Kopie einer Seite als Entwurf an. Inhalt, Sprache, Schlagworte
 * und Elternseite werden uebernommen; Uebersetzungen und Menue-Zuordnungen
 * starten leer, damit die Kopie nicht versehentlich im Frontend auftaucht.
 * Gibt den neuen Slug zurueck oder null, wenn die Quelle fehlt.
 */
function duplicate_page(array &$pages, string $slug): ?string
{
    if ($slug === '' || !isset($pages[$slug]) || !is_array($pages[$slug])) {
        return null;
    }
    $source = $pages[$slug];
    $newSlug = unique_page_slug((string)($source['slug'] ?? $slug), $pages);
    $title = (string)($source['title'] ?? $slug);
    $maxOrder = 0;
    foreach ($pages as $page) {
        if (is_array($page)) {
            $maxOrder = max($maxOrder, (int)($page['order'] ?? 0));
        }
    }
    $parent = trim((string)($source['parent'] ?? ''));
    $now = now_iso();
    $pages[$newSlug] = [
        'title' => $title,
        'slug' => $newSlug,
        'lang' => (string)($source['lang'] ?? 'de'),
        'translations' => [],
        'content' => (string)($source['content'] ?? ''),
        'tags' => normalize_tags($source['tags'] ?? []),
        'status' => 'draft',
        'show_in_header' => false,
        'show_in_sidebar' => false,
        'show_in_footer' => false,
        'in_menu' => false,
        'menu_label' => $title,
        'order' => $maxOrder + 10,
        'parent' => $parent !== '' ? $parent : null,
        'created' => $now,
        'updated' => $now,
    ];
    return $newSlug;
}

function now_iso(): string
{
    return (new DateTimeImmutable('now'))->format(DateTimeInterface::ATOM);
}

/* ------------------------------------------------- Veröffentlichungs-Zeiten */

/**
 * Liest einen Zeitwert aus dem Formular oder aus pages.json.
 *
 * Gespeichert wird bewusst die Ortszeit ohne Zone ("2026-12-15T09:00"), weil
 * das genau das ist, was im Feld steht: Wer "9 Uhr" einträgt, meint 9 Uhr im
 * Kalender seines Servers. Ein Umrechnen in UTC würde nur Fehler erzeugen,
 * wenn Server-Zeitzone und Kopf des Redakteurs auseinanderliegen.
 *
 * Akzeptiert werden "<input type=datetime-local>" (2026-12-15T09:00) und die
 * bequeme Form "2026-12-15 09:00". Alles andere gilt als "nicht gesetzt".
 */
function page_schedule_parse(mixed $value): ?DateTimeImmutable
{
    $raw = trim((string)$value);
    if ($raw === '') {
        return null;
    }
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s'] as $format) {
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $raw);
        if ($dt instanceof DateTimeImmutable) {
            return $dt;
        }
    }
    return null;
}

/** Zeitwert für das Formularfeld (datetime-local) bzw. leer. */
function page_schedule_value(mixed $value): string
{
    $dt = page_schedule_parse($value);
    return $dt !== null ? $dt->format('Y-m-d\TH:i') : '';
}

/**
 * Zustand einer Seite zu einem Zeitpunkt.
 *
 * Rückgabe:
 *   visible  – gilt die Seite gerade als veröffentlicht?
 *   pending  – Veröffentlichung ist angesetzt, aber noch nicht erreicht
 *   expired  – die Seite wurde per Zeitplan auf Entwurf zurückgestellt
 *   publish  – angesetzter Zeitpunkt (DateTimeImmutable|null)
 *   draft    – Zeitpunkt der Rückstellung (DateTimeImmutable|null)
 *
 * Der Schalter "Status" bleibt die Grundentscheidung; die Zeiten verschieben
 * ihn nur. Eine Seite, die als Entwurf gespeichert ist, wird also nie allein
 * durch ein Datum öffentlich.
 */
function page_schedule_state(array $page, ?DateTimeImmutable $now = null): array
{
    $now ??= new DateTimeImmutable('now');
    $publish = page_schedule_parse($page['publish_at'] ?? '');
    $draft = page_schedule_parse($page['draft_at'] ?? '');
    $published = (string)($page['status'] ?? 'draft') === 'published';
    $pending = $publish !== null && $now < $publish;
    // Gleiche Minute gilt als erreicht: Wer 9:00 einträgt, erwartet die Seite
    // um 9:00 und nicht erst um 9:01.
    $expired = $draft !== null && $now >= $draft;
    return [
        'visible' => $published && !$pending && !$expired,
        'pending' => $pending,
        'expired' => $expired,
        'publish' => $publish,
        'draft' => $draft,
    ];
}

/** Kurzform für die vielen Stellen, die nur "ist die Seite öffentlich?" brauchen. */
function page_is_published(?array $page): bool
{
    if (!is_array($page)) {
        return false;
    }
    return page_schedule_state($page)['visible'];
}

/**
 * Ist die Seite (inkl. aller Elternseiten) oeffentlich sichtbar?
 *
 * Eine einzelne Seite gilt ueber ihren eigenen Status (page_is_published).
 * Werden Elternseite(n) per Entwurf/Schedule abgeschaltet, folgen ihre
 * Unterseiten "voruebergehend" mit: Sie bleiben in pages.json unveraendert
 * published, sind aber oeffentlich nicht erreichbar und tauchen in Menues,
 * Suche und Fluss nicht auf. Sobald der oberste Vorfahr wieder published
 * ist, sind auch die Nachfahren wieder da - ohne dass jemand sie einzeln
 * wieder einschalten muss. Fehlende Eltern (Slug nicht vorhanden) und
 * Eltern-Kreislaufe fallen auf den eigenen Status zurueck, damit kein
 * kaputter Verweis eine Seite verschluckt.
 *
 * @param array<string,mixed>|null $page
 * @param array<string,mixed>|null $pages  slug => page (fehlt: wird gelesen)
 */
function page_is_publicly_visible(?array $page, ?array $pages = null): bool
{
    if (!is_array($page) || !page_is_published($page)) {
        return false;
    }
    if ($pages === null) {
        $pages = function_exists('read_pages') ? read_pages() : [];
    }
    $parent = trim((string)($page['parent'] ?? ''));
    $seen = [];
    while ($parent !== '') {
        if (isset($seen[$parent])) {
            break;
        }
        $seen[$parent] = true;
        $parentPage = $pages[$parent] ?? null;
        if (!is_array($parentPage)) {
            break;
        }
        if (!page_is_published($parentPage)) {
            return false;
        }
        $parent = trim((string)($parentPage['parent'] ?? ''));
    }
    return true;
}

/** Anzeigename des Zustands, für Seitenliste, Baum und Editor. */
function page_status_label(array $page): string
{
    $state = page_schedule_state($page);
    if ($state['pending']) {
        return t('scheduled');
    }
    if ($state['expired']) {
        return t('draft');
    }
    return t((string)($page['status'] ?? 'draft'));
}

/** Zusatzzeile zum Zustand ("ab 15.12.2026, 09:00") oder leer. */
function page_status_note(array $page): string
{
    $state = page_schedule_state($page);
    $fmt = static fn(DateTimeImmutable $dt): string => $dt->format('d.m.Y, H:i');
    if ($state['pending']) {
        return sprintf(t('scheduled_from'), $fmt($state['publish']));
    }
    if ($state['expired']) {
        return sprintf(t('draft_since'), $fmt($state['draft']));
    }
    return '';
}

function render(string $template, array $data = [], string $layout = 'themes/site/layout.php'): void
{
    extract($data, EXTR_SKIP);
    $templatePath = ROOT . '/' . ltrim($template, '/');
    if (!is_file($templatePath)) {
        http_response_code(500);
        echo 'Template not found: ' . e($template);
        exit;
    }
    ob_start();
    require $templatePath;
    $content = ob_get_clean();
    $layoutPath = ROOT . '/' . ltrim($layout, '/');
    if (!is_file($layoutPath)) {
        echo $content;
        return;
    }
    require $layoutPath;
}

function base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        $https = true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        $https = true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443') {
        $https = true;
    }
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    return $scheme . '://' . $host . $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/**
 * Prueft, ob eine Upload-Adresse auf eine Datei unter data/uploads/ zeigt.
 * Query und Anker werden dabei ignoriert.
 */
function upload_url_file_exists(string $relative): bool
{
    $path = explode('#', $relative, 2)[0];
    $path = explode('?', $path, 2)[0];
    $path = ltrim(str_replace('\\', '/', rawurldecode($path)), '/');
    if ($path === '' || !str_starts_with($path, 'data/uploads/') || strpos($path, '..') !== false) {
        return false;
    }
    return is_file(ROOT . '/' . $path);
}

/**
 * Upload-Adressen in HTML-Attributen (src, href, poster) umschreiben.
 * Der Rueckruf bekommt die dekodierte Adresse und liefert die neue Adresse
 * oder null, wenn nichts geaendert werden soll.
 */
function upload_urls_rewrite_attrs(string $html, callable $rewrite): string
{
    if ($html === '' || stripos($html, 'data/uploads/') === false) {
        return $html;
    }
    $out = preg_replace_callback(
        '#\b(src|href|poster)\s*=\s*(["\'])([^"\']*)\2#i',
        static function (array $m) use ($rewrite): string {
            $original = $m[3];
            $decoded = html_entity_decode($original, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $new = $rewrite($decoded);
            if (!is_string($new) || $new === '' || $new === $decoded) {
                return $m[0];
            }
            return $m[1] . '=' . $m[2] . htmlspecialchars($new, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[2];
        },
        $html
    );
    return $out ?? $html;
}

/**
 * Upload-Adressen im Seiteninhalt auf die aktuelle Installation umschreiben
 * (fuer Ausgabe, Vorschau, Editor und Export). Relative Angaben wie
 * data/uploads/… oder ../data/uploads/… werden ebenso aufgeloest wie alte
 * absolute Adressen mit /data/uploads/…, sofern die Datei lokal vorhanden ist.
 */
function content_upload_urls_absolute(string $html): string
{
    return upload_urls_rewrite_attrs($html, static function (string $url): ?string {
        $raw = trim($url);
        if ($raw === '' || $raw[0] === '#' || preg_match('~^(?:mailto|tel|sms|javascript|data|about|blob):~i', $raw)) {
            return null;
        }
        if (str_starts_with($raw, 'data/uploads/')) {
            return url($raw);
        }
        if (preg_match('~^(?:\.\./)+data/uploads/~', $raw)) {
            return url((string)preg_replace('~^(?:\.\./)+~', '', $raw));
        }
        if (preg_match('~^(?:https?:)?//~i', $raw) || str_starts_with($raw, '/')) {
            $pos = strpos($raw, '/data/uploads/');
            if ($pos === false) {
                return null;
            }
            $relative = substr($raw, $pos + 1);
            return upload_url_file_exists($relative) ? url($relative) : null;
        }
        return null;
    });
}

/**
 * Gegenstueck zum Speichern: lokale Upload-Adressen werden relativ zu
 * data/uploads/ abgelegt, damit ein Domain- oder Ordnerwechsel sie nicht
 * bricht. Fremde Adressen ohne lokale Datei bleiben unangetastet.
 */
function content_upload_urls_relative(string $html): string
{
    return upload_urls_rewrite_attrs($html, static function (string $url): ?string {
        $raw = trim($url);
        if ($raw === '' || $raw[0] === '#' || preg_match('~^(?:mailto|tel|sms|javascript|data|about|blob):~i', $raw)) {
            return null;
        }
        if (str_starts_with($raw, 'data/uploads/')) {
            return null;
        }
        if (preg_match('~^(?:\.\./)+data/uploads/~', $raw)) {
            return (string)preg_replace('~^(?:\.\./)+~', '', $raw);
        }
        if (preg_match('~^(?:https?:)?//~i', $raw) || str_starts_with($raw, '/')) {
            $pos = strpos($raw, '/data/uploads/');
            if ($pos === false) {
                return null;
            }
            $relative = substr($raw, $pos + 1);
            return upload_url_file_exists($relative) ? $relative : null;
        }
        return null;
    });
}

/**
 * Interne Seiten-Links beim Speichern relativieren: absolute Adressen, die
 * exakt auf diese Installation zeigen (gleicher Host + Installationspfad),
 * werden auf den reinen Slug zurueckgeschrieben ("galerie", "galerie#anker",
 * mit Query). Fremde Hosts/Pfade und Uploads bleiben unangetastet — Uploads
 * erledigt content_upload_urls_relative(). So bleibt ein Domain- oder
 * Ordnerwechsel (z. B. Backup-Umzug) folgenlos.
 */
function content_internal_links_relative(string $html): string
{
    if ($html === '' || stripos($html, 'http') === false) {
        return $html;
    }
    $base = rtrim(base_url(), '/');
    if ($base === '') {
        return $html;
    }
    $out = preg_replace_callback(
        '#\bhref\s*=\s*(["\'])([^"\']*)\1#i',
        static function (array $m) use ($base): string {
            $decoded = trim(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($decoded === '' || $decoded[0] === '#') {
                return $m[0];
            }
            if (strncasecmp($decoded, $base, strlen($base)) !== 0) {
                return $m[0];
            }
            $rest = substr($decoded, strlen($base));
            // Nur "", "/", "/slug..." zur eigenen Installation gehoeren hierher;
            // ein laengerer Pfad-Praefix (cms-wikiwiseX) ist eine andere Installation.
            if ($rest === '') {
                $rest = '/';
            }
            if ($rest[0] !== '/' || str_starts_with($rest, '//')) {
                return $m[0];
            }
            $rel = ltrim($rest, '/');
            if ($rel === '' || stripos($rel, 'data/uploads/') === 0 || stripos($rel, '/data/uploads/') !== false) {
                return $m[0];
            }
            return 'href=' . $m[1] . htmlspecialchars($rel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . $m[1];
        },
        $html
    );
    return $out ?? $html;
}

/**
 * Verweise auf Favicon und Apple-Touch-Icon (Phönix blickt nach rechts).
 * Werden in allen Site-Layouts über head_meta.php und im Admin-Layout gesetzt.
 */
function favicon_links(): string
{
    return '<link rel="icon" href="' . e(url('assets/favicon.ico')) . '" sizes="any">' . "\n    "
        . '<link rel="apple-touch-icon" href="' . e(url('assets/apple-touch-icon.png')) . '">';
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function active_theme(): string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    $theme = (string)($settings['theme'] ?? 'default');
    if ($theme === '' || !is_dir(ROOT . '/themes/' . $theme)) {
        $theme = 'default';
    }
    return $theme;
}

/** Gewuenschtes Theme einer Seite (leer = Standard). Fehlt der Ordner, gilt das Standard-Theme. */
function page_theme_for_page(array $page): string
{
    $theme = trim((string)($page['page_theme'] ?? ''));
    if ($theme === '' || !is_dir(ROOT . '/themes/' . $theme)) {
        return active_theme();
    }
    return $theme;
}

function theme_path(string $area, string $template, ?string $theme = null): string
{
    $rel = trim($area, '/') . '/' . ltrim($template, '/') . '.php';
    if ($theme === null || trim($theme) === '') {
        $theme = active_theme();
    } elseif (!is_dir(ROOT . '/themes/' . $theme)) {
        $theme = 'default';
    } else {
        $theme = trim($theme);
    }
    $candidate = 'themes/' . $theme . '/' . $rel;
    if (is_file(ROOT . '/' . $candidate)) {
        return $candidate;
    }
    return 'themes/default/' . $rel;
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $uri = is_string($uri) ? $uri : '/';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($base !== '' && $base !== '/' && strpos($uri, $base) === 0) {
        $uri = substr($uri, strlen($base));
    }
    $uri = '/' . trim($uri, '/');
    if ($uri === '//') {
        $uri = '/';
    }
    return $uri;
}

/**
 * Schlagworte in eine saubere, eindeutige Liste bringen.
 *
 * Akzeptiert einen Text (getrennt durch Komma, Semikolon oder Zeilenumbruch)
 * oder ein Array. Leere Werte fallen weg, doppelte Eintraege werden ohne
 * Ruecksicht auf Gross-/Kleinschreibung entfernt; die Reihenfolge des ersten
 * Vorkommens bleibt erhalten. Ein Schlagwort darf hoechstens 50 Zeichen lang
 * sein, eine Seite hoechstens 30 Schlagworte tragen.
 */
function normalize_tags(mixed $raw): array
{
    $items = [];
    $collect = function ($value) use (&$collect, &$items): void {
        if (is_array($value)) {
            foreach ($value as $item) {
                $collect($item);
            }
            return;
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return;
        }
        $parts = preg_split('/[,;\r\n]+/u', (string)$value);
        if ($parts === false) {
            $parts = [(string)$value];
        }
        foreach ($parts as $part) {
            $items[] = $part;
        }
    };
    $collect($raw);

    $tags = [];
    $seen = [];
    foreach ($items as $item) {
        $tag = trim((string)$item);
        $tag = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $tag) ?? $tag;
        $tag = preg_replace('/\s+/u', ' ', $tag) ?? $tag;
        $tag = trim($tag);
        if ($tag === '') {
            continue;
        }
        $tag = function_exists('mb_substr') ? mb_substr($tag, 0, 50, 'UTF-8') : substr($tag, 0, 50);
        $tag = trim($tag);
        if ($tag === '') {
            continue;
        }
        $key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = true;
        $tags[] = $tag;
        if (count($tags) >= 30) {
            break;
        }
    }
    return $tags;
}

/**
 * Sortierschluessel fuer Schlagworte: Kleinschreibung und Umlaute wie ihre
 * Grundbuchstaben, damit „Ärger“ bei A einsortiert wird und nicht hinter Z.
 */
function tag_sort_key(string $tag): string
{
    $key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
    return strtr($key, [
        'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ]);
}

/**
 * Alle vergebenen Schlagworte, alphabetisch und ohne Doppelte.
 * $lang leer = alle Sprachen; sonst nur Seiten dieser Sprache.
 */
function all_page_tags(array $pages, string $lang = ''): array
{
    $seen = [];
    foreach ($pages as $p) {
        if (!is_array($p)) {
            continue;
        }
        if ($lang !== '' && (string)($p['lang'] ?? 'de') !== $lang) {
            continue;
        }
        foreach (normalize_tags($p['tags'] ?? []) as $tag) {
            $key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
            if (!isset($seen[$key])) {
                $seen[$key] = $tag;
            }
        }
    }
    $tags = array_values($seen);
    usort($tags, fn(string $a, string $b): int => tag_sort_key($a) <=> tag_sort_key($b));
    return $tags;
}

/** Traegt diese Seite das Schlagwort? Gross-/Kleinschreibung zaehlt nicht. */
function page_has_tag(array $page, string $tag): bool
{
    $needle = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
    foreach (normalize_tags($page['tags'] ?? []) as $candidate) {
        $key = function_exists('mb_strtolower') ? mb_strtolower($candidate, 'UTF-8') : strtolower($candidate);
        if ($key === $needle) {
            return true;
        }
    }
    return false;
}

/**
 * Ist der Fluss im Frontend eingeschaltet? Ohne den Schalter gibt es weder
 * den Knopf im Kopf noch die Seite /fluss (404).
 */
function river_enabled(?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    return !isset($settings['river_enabled']) || !empty($settings['river_enabled']);
}

/**
 * Sind Schlagworte im Frontend sichtbar? Sie haengen am Fluss: Ist der Fluss
 * aus, verschwinden auch die Schlagwort-Links und der Filter.
 */
function frontend_tags_enabled(?array $settings = null): bool
{
    $settings = $settings ?? read_settings();
    return river_enabled($settings) && (!isset($settings['tags_enabled']) || !empty($settings['tags_enabled']));
}

/**
 * Link zum Fluss, gefiltert nach einem Schlagwort. $fromSlug merkt sich die
 * Seite, von der der Klick kam – „Fluss verlassen“ springt dorthin zurueck.
 */
function tag_river_url(string $tag, string $fromSlug = ''): string
{
    $query = ['tag' => $tag];
    if ($fromSlug !== '') {
        $query['from'] = $fromSlug;
    }
    return url('fluss?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
}

function normalize_page(array $p): array
{
    if (!isset($p['show_in_header'])) {
        $in = !empty($p['in_menu']);
        $p['show_in_header'] = $in;
        $p['show_in_sidebar'] = $in;
        $p['show_in_footer'] = $in;
    }
    $p['show_in_header'] = !empty($p['show_in_header']);
    $p['show_in_sidebar'] = !empty($p['show_in_sidebar']);
    $p['show_in_footer'] = !empty($p['show_in_footer']);
    if (!isset($p['order'])) {
        $p['order'] = 0;
    }
    $p['order'] = (int)$p['order'];
    if (!isset($p['lang'])) {
        $p['lang'] = 'de';
    }
    if (!isset($p['translations']) || !is_array($p['translations'])) {
        $p['translations'] = [];
    }
    $p['tags'] = normalize_tags($p['tags'] ?? []);
    $p['content'] = sanitize_page_html((string)($p['content'] ?? ''));
    $p['in_menu'] = $p['show_in_header'] || $p['show_in_sidebar'] || $p['show_in_footer'];
    $p['menu_label'] = (string)($p['title'] ?? '');
    $showTitle = (string)($p['show_title'] ?? 'default');
    $p['show_title'] = in_array($showTitle, ['default', 'show', 'hide'], true) ? $showTitle : 'default';
    $showPager = (string)($p['show_pager'] ?? 'default');
    $p['show_pager'] = in_array($showPager, ['default', 'show', 'hide'], true) ? $showPager : 'default';
    return $p;
}

/**
 * Vorherige / naechste Seite fuer die Pagination in allen Themes.
 *
 * Die Geschwisterliste besteht aus veroeffentlichten, sichtbaren Seiten
 * gleicher Sprache und gleicher Elternseite, sortiert nach order und slug.
 * Seiten mit show_pager = hide werden aus der Kette ausgenommen, sodass
 * auch die Nachbarseiten ueber sie hinwegspringen. Der globale Schalter
 * pager_enabled (Einstellungen → Theme-Werkstatt) schaltet die Pagination
 * ab, kann aber pro Seite mit show_pager = show uebersteuert werden.
 *
 * $sameTheme = true schraenkt wie im Tagebuch-Theme auf dasselbe Seitenthema ein.
 *
 * Rueckgabe: [prevPage|null, nextPage|null]
 */
function page_pager_neighbors(array $allPages, array $page, bool $sameTheme = false): array
{
    $mode = (string)($page['show_pager'] ?? 'default');
    if ($mode === 'hide') {
        return [null, null];
    }
    $settings = function_exists('read_settings') ? read_settings() : [];
    $globalOn = !isset($settings['pager_enabled']) || !empty($settings['pager_enabled']);
    if (!$globalOn && $mode !== 'show') {
        return [null, null];
    }

    $currentSlug = (string)($page['slug'] ?? '');
    $parent = (string)($page['parent'] ?? '');
    $lang = (string)($page['lang'] ?? 'de');
    $theme = $sameTheme && function_exists('page_theme_for_page') ? page_theme_for_page($page) : '';

    $items = [];
    foreach ($allPages as $slug => $row) {
        if (!is_array($row) || (string)($row['show_pager'] ?? 'default') === 'hide') {
            continue;
        }
        if (!page_is_publicly_visible($row, $allPages)) {
            continue;
        }
        if ((string)($row['lang'] ?? 'de') !== $lang || (string)($row['parent'] ?? '') !== $parent) {
            continue;
        }
        if ($theme !== '' && function_exists('page_theme_for_page') && page_theme_for_page($row) !== $theme) {
            continue;
        }
        $row['slug'] = (string)$slug;
        $items[(string)$slug] = $row;
    }
    usort($items, static function (array $a, array $b): int {
        $order = ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
        return $order !== 0 ? $order : strcmp((string)($a['slug'] ?? ''), (string)($b['slug'] ?? ''));
    });
    $ordered = array_values($items);
    foreach ($ordered as $idx => $item) {
        if ((string)($item['slug'] ?? '') !== $currentSlug) {
            continue;
        }
        return [
            $idx > 0 ? $ordered[$idx - 1] : null,
            $idx + 1 < count($ordered) ? $ordered[$idx + 1] : null,
        ];
    }
    return [null, null];
}

/** Gemeinsame Pagination fuer alle Themes (Navigation Vorherige / Naechste Seite). */
function render_page_pager(?array $prev, ?array $next): string
{
    if ($prev === null && $next === null) {
        return '';
    }
    $html = '<nav class="ww-pager" aria-label="Pagination">';
    foreach ([['prev', $prev, 'prev_page', '← '], ['next', $next, 'next_page', ' →']] as [$side, $item, $labelKey, $arrow]) {
        if ($item === null) {
            continue;
        }
        $slug = (string)($item['slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        $label = $side === 'prev' ? $arrow . e(t($labelKey)) : e(t($labelKey)) . $arrow;
        $html .= '<a class="ww-pager-link ww-pager-' . $side . '" href="' . e(url($slug)) . '">'
            . '<span class="ww-pager-label">' . $label . '</span>'
            . '<span class="ww-pager-title">' . e(page_display_title($item, $slug)) . '</span>'
            . '</a>';
    }
    return $html . '</nav>';
}

function menu_pages(string $area, ?string $lang = null): array
{
    if ($lang === null) {
        $lang = $GLOBALS['WW_CURRENT_LANG'] ?? null;
    }
    if ($lang === null) {
        $settings = function_exists('read_settings') ? read_settings() : [];
        $lang = (string)($settings['default_lang'] ?? 'de');
    }
    $labels = [];
    if (function_exists('read_menus')) {
        $menus = read_menus();
        foreach (($menus[$area] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemSlug = (string)($item['slug'] ?? '');
            $itemLabel = trim((string)($item['label'] ?? ''));
            if ($itemSlug !== '' && $itemLabel !== '') {
                $labels[$itemSlug] = $itemLabel;
            }
        }
    }
    $key = 'show_in_' . $area;
    $allPages = read_pages();
    $items = [];
    foreach ($allPages as $slug => $p) {
        if (!page_is_publicly_visible($p, $allPages)) {
            continue;
        }
        if (empty($p[$key])) {
            continue;
        }
        if ((string)($p['lang'] ?? 'de') !== (string)$lang) {
            continue;
        }
        $pageSlug = (string)($p['slug'] ?? $slug);
        if (isset($labels[$pageSlug])) {
            $p['menu_label'] = $labels[$pageSlug];
        }
        $items[] = $p;
    }
    if (function_exists('translation_menu_fallback_pages')) {
        $items = translation_menu_fallback_pages($area, (string)$lang, $items, $allPages, $labels);
    }
    usort($items, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
    return $items;
}

function menu_areas(): array
{
    return ['header', 'footer', 'sidebar'];
}

/**
 * Erzeugt den Inhalt von menus.json aus den Menue-Schaltern der Seiten.
 * Bestehende Labels bleiben erhalten, neue Eintraege bekommen den Seitentitel.
 * Struktur und Reihenfolge kommen aus pages.json, die Labels aus menus.json.
 */
function menus_from_pages(array $pages, array $existing = []): array
{
    $menus = [];
    foreach (menu_areas() as $area) {
        $labels = [];
        foreach (($existing[$area] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $slug = (string)($item['slug'] ?? '');
            if ($slug !== '') {
                $labels[$slug] = (string)($item['label'] ?? '');
            }
        }
        $items = [];
        foreach ($pages as $slug => $page) {
            if (!page_is_published($page)) {
                continue;
            }
            if (empty($page['show_in_' . $area])) {
                continue;
            }
            $slug = (string)$slug;
            $label = $labels[$slug] ?? '';
            if ($label === '') {
                $label = (string)($page['menu_label'] ?? '');
            }
            if ($label === '') {
                $label = (string)($page['title'] ?? $slug);
            }
            $items[] = [
                'slug' => $slug,
                'label' => $label,
                'order' => (int)($page['order'] ?? 0),
                'children' => [],
            ];
        }
        usort($items, static function (array $a, array $b): int {
            return ($a['order'] <=> $b['order']) ?: strcmp($a['slug'], $b['slug']);
        });
        $menus[$area] = $items;
    }
    return $menus;
}

/**
 * Uebertraegt die Auswahl der Menueverwaltung auf die Menue-Schalter der
 * veroeffentlichten Seiten. Entwuerfe bleiben unangetastet, weil sie in der
 * Menueverwaltung nicht gelistet werden.
 */
function apply_menus_to_pages(array $menus, array $pages): array
{
    $selected = [];
    foreach (menu_areas() as $area) {
        $selected[$area] = [];
        foreach (($menus[$area] ?? []) as $item) {
            if (is_array($item) && isset($item['slug'])) {
                $selected[$area][(string)$item['slug']] = true;
            }
        }
    }
    foreach ($pages as $slug => $page) {
        if (!page_is_published($page)) {
            continue;
        }
        foreach (menu_areas() as $area) {
            $page['show_in_' . $area] = isset($selected[$area][(string)$slug]);
        }
        $page['in_menu'] = $page['show_in_header'] || $page['show_in_sidebar'] || $page['show_in_footer'];
        $pages[$slug] = $page;
    }
    return $pages;
}

function menu_tree_ancestors(array $pages, string $activeSlug): array
{
    if ($activeSlug === '') {
        return [];
    }
    $parents = [];
    foreach ($pages as $p) {
        $s = (string)($p['slug'] ?? '');
        if ($s !== '') {
            $parents[$s] = (string)($p['parent'] ?? '');
        }
    }
    $ancestors = [$activeSlug => true];
    $curr = $parents[$activeSlug] ?? '';
    while ($curr !== '' && !isset($ancestors[$curr])) {
        $ancestors[$curr] = true;
        $curr = $parents[$curr] ?? '';
    }
    return $ancestors;
}

/**
 * Elternverweise fuer den Menuebaum zurechtruecken: Zeigt eine Seite auf eine
 * Elternseite, die im aktuellen Menue nicht vorkommt (falscher/fehlender
 * Slug, andere Sprache, Elternseite nicht in diesem Bereich), oder bildet sie
 * mit anderen einen Kreis, wird sie als Wurzel eingehaengt statt still zu
 * verschwinden. Leere Elternangaben werden zu null.
 */
function menu_tree_normalize_parents(array $pages): array
{
    $bySlug = [];
    foreach ($pages as $i => $p) {
        $slug = (string)($p['slug'] ?? '');
        if ($slug !== '') {
            $bySlug[$slug] = $i;
        }
    }
    foreach ($pages as $i => $p) {
        $slug = (string)($p['slug'] ?? '');
        $parent = trim((string)($p['parent'] ?? ''));
        if ($slug === '' || $parent === '' || $parent === $slug || !isset($bySlug[$parent])) {
            $pages[$i]['parent'] = null;
            continue;
        }
        $seen = [];
        $cur = $slug;
        $cycle = false;
        while (true) {
            if (isset($seen[$cur])) {
                $cycle = true;
                break;
            }
            $seen[$cur] = true;
            $idx = $bySlug[$cur] ?? null;
            if ($idx === null) {
                break;
            }
            $par = trim((string)($pages[$idx]['parent'] ?? ''));
            if ($par === '' || $par === $cur || !isset($bySlug[$par])) {
                break;
            }
            $cur = $par;
        }
        if ($cycle) {
            $pages[$i]['parent'] = null;
        }
    }
    return $pages;
}

function render_menu_tree(array $pages, ?string $parent, bool $admin = false, string $activeSlug = '', int $depth = 0, bool $collapsedByDefault = false): string
{
    if ($parent === null) {
        $pages = menu_tree_normalize_parents($pages);
    }
    $children = array_values(array_filter($pages, fn($p) => ($p['parent'] ?? null) === $parent));
    if (empty($children)) {
        return '';
    }
    $openAncestors = ($collapsedByDefault && $activeSlug !== '') ? menu_tree_ancestors($pages, $activeSlug) : [];
    $html = '<ul class="menu-list">';
    foreach ($children as $p) {
        $slug = (string)($p['slug'] ?? '');
        $label = trim((string)($p['menu_label'] ?? ''));
        if ($label === '') {
            $label = (string)($p['title'] ?? $slug);
        }
        $href = url($slug);
        $hasChildren = !empty(array_filter($pages, fn($c) => ($c['parent'] ?? null) === $slug));
        $isActive = ($slug !== '' && $slug === $activeSlug);
        $drag = $admin ? ' draggable="true"' : '';
        $collapsedClass = ($collapsedByDefault && $hasChildren && !isset($openAncestors[$slug])) ? ' collapsed' : '';
        $wrapRow = ($collapsedByDefault && !$admin);
        $html .= '<li data-slug="' . e($slug) . '"' . $drag . ' class="menu-item' . ($isActive ? ' active' : '') . ($hasChildren ? ' has-children' : '') . $collapsedClass . '" style="--ebene: ' . (int)$depth . ';">';
        if ($wrapRow) {
            $html .= '<div class="menu-row">';
        }
        if ($admin) {
            $html .= '<span class="menu-grip">☰</span>';
        }
        if ($hasChildren) {
            $html .= '<button type="button" class="menu-toggle" aria-label="' . e(t('tree_toggle_label')) . '">▾</button>';
        } else {
            $html .= '<span class="menu-toggle-placeholder"></span>';
        }
        $fallbackBadge = '';
        if (!$admin && !empty($p['is_fallback'])) {
            $fbRaw = (string)($p['fallback_lang'] ?? $p['lang'] ?? '');
            $fbCode = function_exists('lang_short') ? lang_short($fbRaw) : strtoupper($fbRaw);
            if ($fbCode !== '') {
                $fallbackBadge = ' <span class="menu-lang-fallback" title="' . e(t('lang_fallback_menu_hint')) . '">' . e($fbCode) . '</span>';
            }
        }
        $dataLabel = (!$collapsedByDefault && !$admin) ? ' data-label="' . e($label) . '"' : '';
        $html .= '<a class="menu-title" href="' . e($href) . '"' . $dataLabel . '>' . e($label) . $fallbackBadge . '</a>';
        if ($wrapRow) {
            $html .= '</div>';
        }
        $nested = render_menu_tree($pages, $slug, $admin, $activeSlug, $depth + 1, $collapsedByDefault);
        if ($nested !== '') {
            $html .= '<div class="menu-children">' . $nested . '</div>';
        }
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

function page_tree_items(array $pages): array
{
    $bySlug = [];
    foreach ($pages as $slug => $p) {
        if (is_array($p)) {
            $p['slug'] = (string)$slug;
            $bySlug[(string)$slug] = $p;
        }
    }
    $children = [];
    $roots = [];
    foreach ($bySlug as $slug => $p) {
        $parent = (string)($p['parent'] ?? '');
        if ($parent !== '' && isset($bySlug[$parent])) {
            $children[$parent][] = $slug;
        } else {
            $roots[] = $slug;
        }
    }
    $sortSlugs = function (array $slugs) use ($bySlug): array {
        usort($slugs, function ($a, $b) use ($bySlug) {
            $order = ((int)($bySlug[$a]['order'] ?? 0)) <=> ((int)($bySlug[$b]['order'] ?? 0));
            return $order !== 0 ? $order : strcmp((string)$a, (string)$b);
        });
        return $slugs;
    };
    $out = [];
    $seen = [];
    $walk = function (string $parent) use (&$walk, &$out, &$seen, $roots, $children, $bySlug, $sortSlugs): void {
        foreach ($sortSlugs($parent === '' ? $roots : ($children[$parent] ?? [])) as $slug) {
            if (isset($seen[$slug])) {
                continue;
            }
            $seen[$slug] = true;
            $out[] = $bySlug[$slug];
            $walk($slug);
        }
    };
    $walk('');
    // Kaputte Elternverweise oder Kreise duerfen keine Seite verschlucken.
    foreach ($bySlug as $slug => $p) {
        if (!isset($seen[$slug])) {
            $out[] = $p;
        }
    }
    return $out;
}

function page_tree_depth_map(array $items): array
{
    $bySlug = [];
    foreach ($items as $p) {
        $bySlug[(string)($p['slug'] ?? '')] = $p;
    }
    $depths = [];
    foreach ($items as $p) {
        $slug = (string)($p['slug'] ?? '');
        $depth = 0;
        $seen = [];
        $parent = (string)($p['parent'] ?? '');
        while ($parent !== '' && isset($bySlug[$parent]) && !isset($seen[$parent])) {
            $seen[$parent] = true;
            $depth++;
            $parent = (string)($bySlug[$parent]['parent'] ?? '');
        }
        $depths[$slug] = $depth;
    }
    return $depths;
}

function render_page_tree(array $items, string $mode = 'admin', string $activeSlug = '', bool $editable = false): string
{
    $depths = page_tree_depth_map($items);
    $childCount = [];
    foreach ($items as $p) {
        $parent = (string)($p['parent'] ?? '');
        if ($parent !== '') {
            $childCount[$parent] = ($childCount[$parent] ?? 0) + 1;
        }
    }
    $menuLabels = [];
    // Im Menü-Baum (/admin/menus) zeigt die Seitenstruktur die Beschriftung
    // aus der Menü-Tabelle unten (Menü-Label statt Seitentitel, z. B.
    // „Was es kann“ statt „CMS README“). In der öffentlichen Sidebar gilt
    // dasselbe für das Sidebar-Menü. Als Rückfall dient pages[].menu_label.
    $treeAreas = $mode === 'admin'
        ? array_values(array_filter(['header', 'sidebar', 'footer'], static fn($a) => in_array($a, menu_areas(), true)))
        : ['sidebar'];
    if (($mode === 'sidebar' || $mode === 'admin') && function_exists('read_menus')) {
        $menus = read_menus();
        foreach ($treeAreas as $treeArea) {
        foreach (($menus[$treeArea] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemSlug = (string)($item['slug'] ?? '');
            $itemLabel = trim((string)($item['label'] ?? ''));
            if ($itemSlug !== '' && $itemLabel !== '' && !isset($menuLabels[$itemSlug])) {
                $menuLabels[$itemSlug] = $itemLabel;
            }
        }
        }
    }
    $admin = ($mode === 'admin' || $editable) ? '1' : '0';
    $html = '<ul class="tree-list" data-page-tree="' . e($mode) . '" data-admin="' . $admin
        . '" data-saved-text="' . e(t('tree_saved')) . '" data-failed-text="' . e(t('tree_failed')) . '">';
    foreach ($items as $p) {
        $slug = (string)($p['slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        $parent = (string)($p['parent'] ?? '');
        $hasChildren = ($childCount[$slug] ?? 0) > 0;
        $isActive = ($slug === $activeSlug);
        $title = (string)($p['title'] ?? $slug);
        if ($mode === 'sidebar' && isset($menuLabels[$slug])) {
            $title = $menuLabels[$slug];
        } elseif ($mode === 'admin') {
            // Seitenstruktur auf /admin/menus: Beschriftung aus der Menü-Tabelle
            // unten anzeigen (gespeicherte Menü-Labels, sonst pages[].menu_label),
            // erst dann den Seitentitel als Rückfall.
            $pageMenuLabel = trim((string)($p['menu_label'] ?? ''));
            $title = $menuLabels[$slug] ?? ($pageMenuLabel !== '' ? $pageMenuLabel : $title);
        }
        $href = $mode === 'admin'
            ? url('admin/pages/edit') . '?slug=' . urlencode($slug)
            : url($slug === 'home' ? '/' : $slug);
        $classes = ['tree-row'];
        if ($mode === 'sidebar') {
            $classes[] = 'menu-item';
        }
        if ($isActive) {
            $classes[] = 'active';
        }
        if ($hasChildren) {
            $classes[] = 'has-children';
        }
        $lang = (string)($p['lang'] ?? 'de');
        // Tab-Stopps: In der Seitenleiste ist der Link der einzige Stopp der
        // Zeile; im Admin gibt es keinen Link, dort bleibt die Zeile selbst
        // fokussierbar (Enter klappt auf/zu). Frueher waren es zwei Stopps je
        // Zeile, weil Zeile und Link beide in der Reihe standen.
        $rowTab = $mode === 'admin' ? ' tabindex="0"' : '';
        $html .= '<li class="' . e(implode(' ', $classes)) . '" data-slug="' . e($slug) . '" data-parent="' . e($parent) . '" data-lang="' . e($lang) . '" style="--ebene: ' . (int)($depths[$slug] ?? 0) . '"' . $rowTab . ' title="' . e(t('tree_hint')) . '">';
        $html .= $admin === '1'
            ? '<span class="tree-grip" draggable="true" title="' . e(t('tree_hint')) . '">⠿</span>'
            : '<span class="tree-grip-placeholder"></span>';
        // Der Aufklapp-Knopf bleibt fuer die Maus da, ist aber kein eigener
        // Tab-Stopp mehr: Mit der Tastatur klappen ←/→ auf und zu. aria-expanded
        // wird vom Skript beim Umschalten mitgefuehrt.
        $html .= $hasChildren
            ? '<button type="button" class="tree-toggle" tabindex="-1" aria-expanded="true" aria-label="' . e(t('tree_toggle_label')) . '">▾</button>'
            : '<span class="tree-toggle-placeholder"></span>';
        $html .= $mode === 'admin'
            ? '<span class="tree-title">' . e($title) . '</span>'
            : '<span class="tree-title"><a href="' . e($href) . '"' . ($isActive ? ' aria-current="page"' : '') . '>' . e($title) . '</a></span>';
        if ($mode === 'admin') {
            $metaStatus = page_status_label($p);
            $html .= '<span class="tree-meta">' . e($metaStatus) . ' · ' . e((string)($p['lang'] ?? '')) . '</span>';
        }
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

function installed_langs(): array
{
    $files = glob(ROOT . '/lang/*.php') ?: [];
    $langs = [];
    foreach ($files as $file) {
        $code = basename($file, '.php');
        if ($code !== '' && preg_match('/^[a-z0-9_-]+$/i', $code)) {
            $langs[] = $code;
        }
    }
    if (empty($langs)) {
        return ['de', 'en'];
    }
    // Bekannte Kernsprachen in fester Reihenfolge voranstellen.
    $ordered = [];
    foreach (['de', 'en', 'ru', 'es', 'fr', 'ja', 'ko', 'zh-CN'] as $preferred) {
        if (in_array($preferred, $langs, true)) {
            $ordered[] = $preferred;
        }
    }
    sort($langs);
    foreach ($langs as $l) {
        if (!in_array($l, $ordered, true)) {
            $ordered[] = $l;
        }
    }
    return $ordered;
}

function lang_label(string $code): string
{
    $labels = [
        'de'    => '🇩🇪 Deutsch',
        'en'    => '🇺🇸 American',
        'ru'    => '🇷🇺 Русский',
        'es'    => '🇪🇸 Español',
        'fr'    => '🇫🇷 Français',
        'ja'    => '🇯🇵 日本語',
        'ko'    => '🇰🇷 한국어',
        'zh-CN' => '🇨🇳 简体中文',
    ];
    return $labels[$code] ?? strtoupper($code);
}

/** Flaggen-Emoji je Sprache (fuer kompakte Tabellen-Spalten). */
function lang_flag(string $code): string
{
    $flags = [
        'de'    => '🇩🇪',
        'en'    => '🇺🇸',
        'ru'    => '🇷🇺',
        'es'    => '🇪🇸',
        'fr'    => '🇫🇷',
        'ja'    => '🇯🇵',
        'ko'    => '🇰🇷',
        'zh-CN' => '🇨🇳',
    ];
    return $flags[$code] ?? lang_short($code);
}

/** Sprachname ohne Flagge (z. B. fuer Sortierung, Tooltips, aria-label). */
function lang_name(string $code): string
{
    $names = [
        'de'    => 'Deutsch',
        'en'    => 'American',
        'ru'    => 'Русский',
        'es'    => 'Español',
        'fr'    => 'Français',
        'ja'    => '日本語',
        'ko'    => '한국어',
        'zh-CN' => '简体中文',
    ];
    return $names[$code] ?? lang_short($code);
}

/** Kurzes Sprach-Kuerzel fuer Badges (zeigt bei Englisch bewusst US statt EN). */
function lang_short(string $code): string
{
    $short = [
        'de'    => 'DE',
        'en'    => 'US',
        'ru'    => 'RU',
        'es'    => 'ES',
        'fr'    => 'FR',
        'ja'    => 'JP',
        'ko'    => 'KR',
        'zh-CN' => 'zh-CN',
    ];
    return $short[$code] ?? strtoupper($code);
}

function available_langs(): array
{
    $installed = installed_langs();
    $settings = function_exists('read_settings') ? read_settings() : [];
    $default = (string)($settings['default_lang'] ?? ($installed[0] ?? 'de'));
    if (!in_array($default, $installed, true)) {
        $default = $installed[0] ?? 'de';
    }
    $raw = $settings['languages'] ?? $installed;
    $enabled = [];
    if (is_array($raw)) {
        foreach ($raw as $l) {
            $enabled[(string)$l] = true;
        }
    }
    $enabled[$default] = true;
    $langs = [];
    foreach ($installed as $l) {
        if (isset($enabled[$l])) {
            $langs[] = $l;
        }
    }
    return $langs;
}

function available_palettes(): array
{
    $defaults = [
        'pergament' => 'Pergament',
        'nord' => 'Nord',
        'wacholder' => 'Wacholder',
        'sol' => 'Sol',
        'flexoki' => 'Flexoki',
        'vanille' => 'Vanille',
        'wueste' => 'Wüste',
        'daemmerung' => 'Dämmerung',
        'nacht' => 'Nacht',
        'marjan' => 'Marjan',
        'eigene' => 'Eigene',
    ];
    if (!function_exists('t')) {
        return $defaults;
    }
    $result = [];
    foreach ($defaults as $id => $fallback) {
        $key = 'palette_' . $id;
        $label = t($key);
        $result[$id] = ($label !== $key) ? $label : $fallback;
    }
    return $result;
}

function built_in_palettes(): array
{
    $palettes = available_palettes();
    unset($palettes['eigene']);
    return $palettes;
}

function custom_base_palette(array $settings): string
{
    $base = (string)($settings['custom_base'] ?? 'pergament');
    return array_key_exists($base, built_in_palettes()) ? $base : 'pergament';
}

function current_palette(): string
{
    $palettes = available_palettes();
    if (isset($_SESSION['palette'])) {
        $palette = (string)$_SESSION['palette'];
        if (array_key_exists($palette, $palettes)) {
            return $palette;
        }
    }
    if (isset($_COOKIE['ww_palette'])) {
        $palette = (string)$_COOKIE['ww_palette'];
        if (array_key_exists($palette, $palettes)) {
            return $palette;
        }
    }
    $settings = function_exists('read_settings') ? read_settings() : [];
    $palette = (string)($settings['palette'] ?? 'pergament');
    return array_key_exists($palette, $palettes) ? $palette : 'pergament';
}

function redirect_after_theme_switch(): void
{
    $from = (string)($_GET['from'] ?? '');
    $pages = read_pages();
    if ($from !== '' && isset($pages[$from])) {
        redirect(url($from));
    }
    if (isset($_GET['redirect'])) {
        // Nur interne Admin-Pfade erlauben (kein offenes Redirect).
        $back = ltrim((string)$_GET['redirect'], '/');
        if ($back === 'admin' || (strpos($back, 'admin') === 0 && !preg_match('~[\\\\:]~', $back))) {
            redirect(url($back));
        }
        redirect(url('admin'));
    }
    if (is_logged_in()) {
        redirect(url('admin'));
    }
    $slug = home_slug_for_lang(current_lang());
    redirect(is_string($slug) && $slug !== '' ? url($slug) : url('/'));
}

function custom_color_keys(): array
{
    // Alle festen Farbvariablen einer Welt. Alpha-Werte (Schleier, Schatten,
    // Textur) bleiben bewusst bei der Vorlage: Sie werden aus Deckkraft und
    // Mischung gebildet und lassen sich mit einem Farbfeld nicht sinnvoll
    // setzen. Die Reihenfolge gruppiert die Felder (Flächen, Text, Akzent,
    // Zustände, Code/Tabellen/Zitate).
    $defaults = [
        'bg_base' => 'Grundfarbe (Basis)',
        'bg_primary' => 'Hintergrund',
        'bg_secondary' => 'Sekundärfläche',
        'bg_hover' => 'Hover-Fläche',
        'bg_active' => 'Aktive Fläche',
        'border_color' => 'Rahmen',
        'text_primary' => 'Text',
        'text_secondary' => 'Sekundärtext',
        'text_muted' => 'Gedämpfter Text',
        'accent_color' => 'Akzent',
        'accent_hover' => 'Akzent (Hover)',
        'on_accent' => 'Akzent-Text',
        'link_color' => 'Links',
        'danger_color' => 'Gefahr',
        'danger_hover' => 'Gefahr (Hover)',
        'success_color' => 'Erfolg',
        'code_bg' => 'Code-Fläche',
        'table_header_bg' => 'Tabellenkopf',
        'blockquote_border' => 'Zitatlinie',
        'header_bg' => 'Header-Hintergrund',
        'header_nav_bg' => 'Header-Menü-Hintergrund',
        'header_text' => 'Header-Text',
        'header_link' => 'Header-Menü (Links)',
        'header_link_hover' => 'Header-Menü (Hover)',
        'header_link_active' => 'Header-Menü (Aktiv)',
    ];
    if (!function_exists('t')) {
        return $defaults;
    }
    $result = [];
    foreach ($defaults as $key => $fallback) {
        $translationKey = 'custom_color_' . $key;
        $label = t($translationKey);
        $result[$key] = ($label !== $translationKey) ? $label : $fallback;
    }
    return $result;
}

function custom_color_alpha_keys(): array
{
    // Textfarben bleiben bewusst voll deckend (Lesbarkeit); Deckkraft-Regler
    // gibt es fuer Flaechen, Rahmen, Akzente und Zustaende.
    return [
        'bg_primary', 'bg_secondary', 'bg_hover', 'bg_active',
        'border_color', 'accent_color', 'accent_hover',
        'danger_color', 'danger_hover', 'success_color',
        'code_bg', 'table_header_bg', 'blockquote_border',
        'header_bg', 'header_nav_bg',
    ];
}

function custom_font_weight_keys(): array
{
    return ['header_link', 'header_link_hover', 'header_link_active'];
}

function custom_font_weight_options(): array
{
    $defaults = [
        '' => 'Normal',
        'medium' => 'Mittel',
        'mediumplus' => 'Mittel+',
        'semibold' => 'Halbfett',
        'bold' => 'Fett',
    ];
    if (!function_exists('t')) {
        return $defaults;
    }
    $result = [];
    $keyMap = [
        '' => 'custom_font_weight_normal',
        'medium' => 'custom_font_weight_medium',
        'mediumplus' => 'custom_font_weight_mediumplus',
        'semibold' => 'custom_font_weight_semibold',
        'bold' => 'custom_font_weight_bold',
    ];
    foreach ($defaults as $value => $fallback) {
        $label = t($keyMap[$value]);
        $result[$value] = ($label === $keyMap[$value]) ? $fallback : $label;
    }
    return $result;
}

function header_font_family_options(): array
{
    // Gleiche Auswahl wie im Editor (font_family_formats in page_form.php)
    // plus sechs selbst gehostete OFL-Schriften (assets/fonts/, siehe fonts.css).
    return [
        '' => 'system-ui, -apple-system, Segoe UI, Roboto, sans-serif',
        'arial' => 'Arial, Helvetica, sans-serif',
        'georgia' => 'Georgia, serif',
        'verdana' => 'Verdana, Geneva, sans-serif',
        'courier' => 'Courier New, Courier, monospace',
        'cinzel' => 'Cinzel, Georgia, serif',
        'marcellus' => 'Marcellus, Georgia, serif',
        'cormorant' => 'Cormorant Garamond, Georgia, serif',
        'italiana' => 'Italiana, Georgia, serif',
        'greatvibes' => 'Great Vibes, Georgia, serif',
        'metalmania' => 'Metal Mania, Georgia, serif',
    ];
}

function header_font_family_css(string $font): string
{
    $font = strtolower(trim($font));
    if ($font === '') {
        return ''; // leer = Theme-/Systemschrift unangetastet
    }
    return header_font_family_options()[$font] ?? '';
}

/**
 * Grundgroesse je Header-Schriftart (in Prozent zur Systemschrift).
 * Manche Schriften wirken bei 100 % viel zu klein (Great Vibes ist ein
 * feines Script): Sie bekommen einen festen Aufschlag, der sich mit dem
 * Groessen-Regler verschiebt. Regler 100 = System 100 %, Great Vibes 150 %;
 * Regler 110 = System 110 %, Great Vibes 160 %.
 */
function header_font_base_percent(string $font): int
{
    $map = [
        'greatvibes' => 150,
        'cinzel' => 110,
        'italiana' => 115,
        'cormorant' => 110,
        'marcellus' => 105,
    ];
    return $map[strtolower(trim($font))] ?? 100;
}

/** Tatsaechliche Groesse: Basis der Schriftart + (Regler - 100). */
function header_font_effective_percent(string $font, $percent): int
{
    $pct = max(80, min(150, (int)$percent));
    return max(50, header_font_base_percent($font) + ($pct - 100));
}

function header_font_size_css($percent, string $font = ''): string
{
    $pct = header_font_effective_percent($font, $percent);
    return $pct === 100 ? '' : rtrim(rtrim(number_format($pct / 100, 2, '.', ''), '0'), '.');
}

function header_letter_spacing_css($hundredths): string
{
    $v = max(-5, min(30, (int)$hundredths));
    return $v === 0 ? '' : rtrim(rtrim(number_format($v / 100, 2, '.', ''), '0'), '.') . 'em';
}

function custom_font_weight_css(string $weight): string
{
    $map = [
        'medium' => '500',
        'mediumplus' => '500',
        'semibold' => '600',
        'bold' => '700',
    ];
    return $map[strtolower(trim($weight))] ?? '';
}

function custom_color_value(array $settings, string $group, string $key): string
{
    $value = strtolower(trim((string)($settings[$group][$key] ?? '')));
    // #888888 war der Platzhalter der alten Farbfelder und gilt als nicht gesetzt.
    // 'transparent' und rgba(...) (Deckkraft-Regler) sind gueltige Werte.
    return ($value === '' || $value === '#888888') ? '' : $value;
}

/**
 * Gespeicherten Farbwert in Hex und Deckkraft (0-100) zerlegen.
 * Liefert zusaetzlich, ob der Wert voll transparent ist.
 *
 * @return array{hex:string, alpha:int, transparent:bool}
 */
function custom_color_split(string $value): array
{
    $value = strtolower(trim($value));
    if ($value === '' || $value === '#888888') {
        return ['hex' => '', 'alpha' => 100, 'transparent' => false];
    }
    if ($value === 'transparent') {
        return ['hex' => '', 'alpha' => 0, 'transparent' => true];
    }
    if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
        return ['hex' => $value, 'alpha' => 100, 'transparent' => false];
    }
    if (preg_match('/^rgba\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*([0-9]*\.?[0-9]+)\s*\)$/', $value, $m)) {
        $r = max(0, min(255, (int)$m[1]));
        $g = max(0, min(255, (int)$m[2]));
        $b = max(0, min(255, (int)$m[3]));
        $a = max(0.0, min(1.0, (float)$m[4]));
        $pct = (int)round($a * 100);
        return [
            'hex' => sprintf('#%02x%02x%02x', $r, $g, $b),
            'alpha' => $pct,
            'transparent' => $pct <= 0,
        ];
    }
    return ['hex' => '', 'alpha' => 100, 'transparent' => false];
}

/**
 * Hex-Farbe und Deckkraft (0-100) als CSS-Wert zusammenbauen.
 */
function custom_color_with_alpha(string $hex, int $percent): string
{
    $hex = strtolower(trim($hex));
    $percent = max(0, min(100, $percent));
    if ($percent <= 0) {
        return 'transparent';
    }
    if (!preg_match('/^#[0-9a-f]{6}$/', $hex) || $percent >= 100) {
        return $hex;
    }
    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));
    return sprintf('rgba(%d, %d, %d, %.2f)', $r, $g, $b, $percent / 100);
}

function palette_body_class(string $palette, bool $dark, string $extra = '', array $settings = []): string
{
    $classes = [];
    if ($palette !== '' && $palette !== 'pergament' && $palette !== 'eigene') {
        $classes[] = 'pal-' . $palette;
    }
    if ($palette === 'eigene') {
        // Die eigene Welt beginnt mit einer festen Vorlage. Ohne gesetzte
        // Farben bleibt sie dadurch lesbar statt grau.
        $base = custom_base_palette($settings);
        if ($base !== 'pergament') {
            $classes[] = 'pal-' . $base;
        }
        $classes[] = 'custom-palette';
        if (!empty($settings['header_nav_sidebar'])) {
            $classes[] = 'has-header-nav-sidebar';
        }
    }
    if ($dark) {
        $classes[] = 'dark-mode';
    }
    if (!empty($settings['texture_header'])) {
        $classes[] = 'has-texture-header';
    }
    if (!empty($settings['texture_dots'])) {
        $classes[] = 'has-texture-dots';
    }
    if ($extra !== '') {
        $classes[] = $extra;
    }
    return trim(implode(' ', $classes));
}

function custom_color_groups(): array
{
    $groups = [
        'surfaces' => [
            'label' => 'Flächen & Rahmen',
            'keys' => ['bg_base', 'bg_primary', 'bg_secondary', 'bg_hover', 'bg_active', 'border_color'],
        ],
        'text' => [
            'label' => 'Text',
            'keys' => ['text_primary', 'text_secondary', 'text_muted'],
        ],
        'accent' => [
            'label' => 'Akzent & Links',
            'keys' => ['accent_color', 'accent_hover', 'on_accent', 'link_color'],
        ],
        'states' => [
            'label' => 'Zustände',
            'keys' => ['danger_color', 'danger_hover', 'success_color'],
        ],
        'content' => [
            'label' => 'Code, Tabellen & Zitate',
            'keys' => ['code_bg', 'table_header_bg', 'blockquote_border'],
        ],
        'header' => [
            'label' => 'Header',
            'keys' => ['header_bg', 'header_nav_bg', 'header_text', 'header_link', 'header_link_hover', 'header_link_active'],
        ],
    ];
    if (function_exists('t')) {
        foreach ($groups as $id => $group) {
            $key = 'custom_group_' . $id;
            $label = t($key);
            $groups[$id]['label'] = ($label !== $key) ? $label : $group['label'];
        }
    }
    return $groups;
}

function texture_strength_value(array $settings): int
{
    $raw = isset($settings['texture_strength']) ? (int)$settings['texture_strength'] : 100;
    return max(25, min(300, $raw));
}

function header_bg_image_css(array $settings): string
{
    $dark = function_exists('current_dark_mode') ? current_dark_mode() : !empty($settings['dark_mode']);
    $file = trim((string)($dark
        ? ($settings['header_bg_dark'] ?? ($settings['header_bg_image'] ?? ''))
        : ($settings['header_bg_light'] ?? ($settings['header_bg_image'] ?? ''))));
    if ($file === '') {
        return '';
    }
    $rawOpacity = $dark
        ? ($settings['header_bg_dark_opacity'] ?? ($settings['header_bg_opacity'] ?? 100))
        : ($settings['header_bg_light_opacity'] ?? ($settings['header_bg_opacity'] ?? 100));
    $opacity = max(0, min(100, (int)$rawOpacity)) / 100;
    $imgUrl = url('data/uploads/' . $file);
    $safeUrl = str_replace(['\\', "'", "\n", "\r"], ['\\\\', "\\'", '', ''], $imgUrl);
    $alpha = rtrim(rtrim(number_format($opacity, 2, '.', ''), '0'), '.');
    if ($alpha === '') {
        $alpha = '0';
    }
    return "<style id=\"ww-header-bg-style\">\n"
        . ".site-header { position: relative; isolation: isolate; }\n"
        . ".site-header > * { position: relative; z-index: 1; }\n"
        . ".site-header::after { content: ''; position: absolute; inset: 0; z-index: 0; pointer-events: none; "
        . "background-image: url('" . $safeUrl . "'); background-position: center; background-repeat: no-repeat; "
        . "background-size: cover; opacity: " . $alpha . "; border-radius: inherit; }\n"
        . "</style>\n";
}

/**
 * Header-Schatten der eigenen Farbwelt als box-shadow-Wert.
 * Farbe + Deckkraft getrennt gespeichert (Opacity 0 = aus); Blur und Spread
 * in px, optional inset fuer einen Schatten nach innen.
 */
function custom_header_shadow_css(array $settings, string $group): string
{
    $opacity = max(0, min(100, (int)($settings[$group]['header_shadow_opacity'] ?? 0)));
    if ($opacity <= 0) {
        return '';
    }
    $color = strtolower(trim((string)($settings[$group]['header_shadow_color'] ?? '#000000')));
    if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
        $color = '#000000';
    }
    $blur = max(0, min(80, (int)($settings[$group]['header_shadow_blur'] ?? 16)));
    $spread = max(-40, min(80, (int)($settings[$group]['header_shadow_spread'] ?? 0)));
    $inset = !empty($settings[$group]['header_shadow_inset']);
    return ($inset ? 'inset ' : '') . '0 0 ' . $blur . 'px ' . $spread . 'px ' . custom_color_with_alpha($color, $opacity);
}

/**
 * Clip-Pfad fuer den Header-Schatten, wenn er nur unten sichtbar sein soll.
 * Oben, links und rechts wird am Header-Rand abgeschnitten; nach unten bleibt
 * reichlich Raum, damit Menue-Dropdowns nicht beschnitten werden.
 */
function custom_header_shadow_clip(array $settings, string $group): string
{
    $opacity = max(0, min(100, (int)($settings[$group]['header_shadow_opacity'] ?? 0)));
    if ($opacity <= 0 || !empty($settings[$group]['header_shadow_inset'])) {
        return '';
    }
    if (empty($settings[$group]['header_shadow_bottom'])) {
        return '';
    }
    // Obere Ecken folgen dem Radius des Headers, damit kein Schatten-
    // Dreieck in den abgerundeten Ecken stehen bleibt.
    return 'inset(0 0 -100vh 0 round var(--header-shadow-clip-radius, 0px) var(--header-shadow-clip-radius, 0px) 0 0)';
}

function palette_css_vars(array $settings, bool $dark, bool $important = false, ?string $palette = null): string
{
    // Die aktive Welt kann per Cookie/Session von der gespeicherten abweichen.
    $palette = $palette ?? current_palette();
    $parts = [];
    $suffix = $important ? ' !important' : '';

    $strength = texture_strength_value($settings);
    if ($strength !== 100) {
        $factor = rtrim(rtrim(number_format($strength / 100, 2, '.', ''), '0'), '.');
        $parts[] = '--textur-staerke: ' . $factor . $suffix;
    }

    if ($palette === 'eigene') {
        $group = $dark ? 'custom_dark' : 'custom_light';
        foreach (array_keys(custom_color_keys()) as $key) {
            $value = custom_color_value($settings, $group, $key);
            if ($value === '') {
                continue;
            }
            $parts[] = '--' . str_replace('_', '-', $key) . ': ' . $value . $suffix;
            if ($key === 'header_nav_bg' && $value !== 'transparent') {
                $parts[] = '--header-nav-pad: .25rem .35rem' . $suffix;
            }
        }
        $baseWeight = custom_font_weight_css((string)($settings[$group]['header_link_weight'] ?? ''));
        $baseWeightNum = $baseWeight !== '' ? (int)$baseWeight : 400;
        $maxWeightNum = $baseWeightNum;
        foreach (custom_font_weight_keys() as $wKey) {
            $wCss = custom_font_weight_css((string)($settings[$group][$wKey . '_weight'] ?? ''));
            if ($wCss !== '') {
                $parts[] = '--' . str_replace('_', '-', $wKey) . '-weight: ' . $wCss . $suffix;
                if ((int)$wCss > $maxWeightNum) {
                    $maxWeightNum = (int)$wCss;
                }
            }
        }
        if ($maxWeightNum > 400) {
            $parts[] = '--header-link-max-weight: ' . $maxWeightNum . $suffix;
        }
        // Mittel+ laeuft als 500 mit Fake-Bold-Schatten: 550 wird in
        // statischen Schriften sonst zu 600 gesnappt (= Halbfett). Ein
        // farbgleicher Schatten auf 500 liegt optisch zwischen 500 und
        // 600, ohne die Stufe zu wechseln.
        $hasMediumPlus = false;
        foreach (custom_font_weight_keys() as $wKey) {
            if (strtolower(trim((string)($settings[$group][$wKey . '_weight'] ?? ''))) === 'mediumplus') { $hasMediumPlus = true; break; }
        }
        if ($hasMediumPlus) {
            $parts[] = '--header-link-faux-shadow: 0 0 .4px currentColor' . $suffix;
        }
        $headerFontCss = header_font_family_css((string)($settings[$group]['header_font_family'] ?? ''));
        if ($headerFontCss !== '') {
            $parts[] = '--header-font-family: ' . $headerFontCss . $suffix;
        }
        $headerScale = header_font_size_css($settings[$group]['header_font_size'] ?? 100, (string)($settings[$group]['header_font_family'] ?? ''));
        if ($headerScale !== '') {
            $parts[] = '--header-font-scale: ' . $headerScale . $suffix;
        }
        $headerSpacing = header_letter_spacing_css($settings[$group]['header_letter_spacing'] ?? 0);
        if ($headerSpacing !== '') {
            $parts[] = '--header-letter-spacing: ' . $headerSpacing . $suffix;
        }
        $headerShadow = custom_header_shadow_css($settings, $group);
        if ($headerShadow !== '') {
            $parts[] = '--header-shadow: ' . $headerShadow . $suffix;
        }
        $headerShadowClip = custom_header_shadow_clip($settings, $group);
        if ($headerShadowClip !== '') {
            $parts[] = '--header-shadow-clip: ' . $headerShadowClip . $suffix;
        }
    }
    return implode('; ', $parts);
}

function home_slug_for_lang(string $lang, ?array $pages = null): ?string
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    $home = (string)($settings['home_slug'] ?? 'home');
    $pages = $pages ?? read_pages();
    if (isset($pages[$home]) && (string)($pages[$home]['lang'] ?? 'de') === $lang && page_is_published($pages[$home])) {
        return $home;
    }
    if (isset($pages[$home]['translations'][$lang])) {
        $trSlug = (string)$pages[$home]['translations'][$lang];
        if (isset($pages[$trSlug]) && (string)($pages[$trSlug]['lang'] ?? '') === $lang && page_is_published($pages[$trSlug])) {
            return $trSlug;
        }
    }
    foreach ($pages as $slug => $p) {
        if (page_is_published($p) && (string)($p['lang'] ?? 'de') === $lang) {
            return (string)$slug;
        }
    }
    return null;
}

/**
 * Ist der Hell/Dunkel-Modus festgelegt? Das ist er, sobald der Umschalter
 * in der Werkzeugleiste ausgeschaltet ist. Dann gilt allein der
 * Standard-Modus (1. Besuch) aus den Einstellungen: Alte Cookies und
 * Sitzungen sowie direkte /theme/mode-Links bleiben wirkungslos.
 */
function dark_mode_locked(?array $settings = null): bool
{
    $settings = $settings ?? (function_exists('read_settings') ? read_settings() : []);
    return isset($settings['nav_mode_toggle']) && empty($settings['nav_mode_toggle']);
}

/**
 * Sagt dem Browser bei gesperrtem Modus, dass er nicht selbsttätig auf
 * Dunkel (oder Hell) umschalten soll (z. B. Chrome-Auto-Dark).
 */
function mode_color_scheme_meta(?array $settings = null): string
{
    $settings = $settings ?? (function_exists('read_settings') ? read_settings() : []);
    if (!dark_mode_locked($settings)) {
        return '';
    }
    $mode = !empty($settings['dark_mode']) ? 'dark' : 'light';
    return '    <meta name="color-scheme" content="only ' . $mode . '">' . "\n";
}

function current_dark_mode(): bool
{
    $settings = function_exists('read_settings') ? read_settings() : [];
    if (dark_mode_locked($settings)) {
        return !empty($settings['dark_mode']);
    }
    if (isset($_SESSION['dark_mode'])) {
        return (bool)$_SESSION['dark_mode'];
    }
    if (isset($_COOKIE['ww_dark'])) {
        return $_COOKIE['ww_dark'] === '1';
    }
    return !empty($settings['dark_mode']);
}

/**
 * Dateigröße lesbar machen. Anders als admin_files_human_size() auch im
 * GB-Bereich, weil eine Installation mit vielen Uploads schnell dort landet.
 */
function format_bytes(int $bytes): string
{
    if ($bytes >= 1099511627776) {
        return round($bytes / 1099511627776, 1) . ' TB';
    }
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 1) . ' GB';
    }
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

/** Zwischenspeicher für die Installationsgröße (Laufzeitdatei in data/). */
function install_size_cache_file(): string
{
    return data_path('install-size.json');
}

/**
 * Verzeichnis durchlaufen und Bytes/Dateien zählen. Symlinks werden
 * übersprungen: Sie zeigen auf bereits gezählte Dateien und würden doppelt
 * landen. `.git` bleibt außen vor – Versionsverwaltung ist nicht Teil der
 * Installation. Unlesbare Verzeichnisse setzen `$partial`.
 */
function install_size_walk(string $dir, array &$stats, bool $isRoot = false): void
{
    $handle = @opendir($dir);
    if ($handle === false) {
        $stats['partial'] = true;
        return;
    }
    while (($entry = readdir($handle)) !== false) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        if ($isRoot && in_array($entry, ['.git', '.svn', '.hg'], true)) {
            continue;
        }
        if (is_link($path)) {
            continue;
        }
        if (is_dir($path)) {
            install_size_walk($path, $stats);
            continue;
        }
        $size = @filesize($path);
        if ($size === false) {
            $stats['partial'] = true;
            continue;
        }
        $stats['bytes'] += (int)$size;
        $stats['files']++;
        // Posten, die man getrennt im Blick behalten will.
        if (strpos($path, DATA_DIR . '/uploads/') === 0) {
            $stats['uploadsBytes'] += (int)$size;
        } elseif (strpos($path, DATA_DIR . '/snapshots/') === 0) {
            $stats['snapshotsBytes'] += (int)$size;
        } elseif (strpos($path, DATA_DIR . '/updates/') === 0) {
            $stats['updatesBytes'] = ($stats['updatesBytes'] ?? 0) + (int)$size;
        }
    }
    closedir($handle);
}

/** Größe wirklich neu messen (ohne Zwischenspeicher). */
function install_size_scan(): array
{
    $stats = [
        'bytes' => 0,
        'files' => 0,
        'uploadsBytes' => 0,
        'snapshotsBytes' => 0,
        'updatesBytes' => 0,
        'partial' => false,
    ];
    install_size_walk(ROOT, $stats, true);
    $result = [
        'bytes' => $stats['bytes'],
        'files' => $stats['files'],
        'uploadsBytes' => $stats['uploadsBytes'],
        'snapshotsBytes' => $stats['snapshotsBytes'],
        'updatesBytes' => $stats['updatesBytes'],
        'partial' => $stats['partial'],
        'computed' => time(),
    ];
    // Der Zwischenspeicher selbst zählt nicht mit; er liegt in data/ und wird
    // hier geschrieben, damit das Dashboard ihn nicht bei jedem Aufruf misst.
    @file_put_contents(
        install_size_cache_file(),
        (string)json_encode($result, JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
    return $result + ['cached' => false];
}

/**
 * Installationsgröße, standardmäßig aus dem Zwischenspeicher.
 *
 * Ein Durchlauf über den ganzen Ordner kostet bei ein paar hundert Dateien
 * rund 10 ms, mit vielen Uploads entsprechend mehr. Das Dashboard wird
 * häufig geöffnet – deshalb wird das Ergebnis 10 Minuten behalten; der
 * Knopf in der Karte misst sofort neu ($force).
 */
function install_size(int $ttl = 600, bool $force = false): array
{
    $empty = [
        'bytes' => 0, 'files' => 0, 'uploadsBytes' => 0, 'snapshotsBytes' => 0, 'updatesBytes' => 0,
        'partial' => false, 'computed' => 0, 'cached' => false,
    ];
    if (!$force) {
        $raw = @file_get_contents(install_size_cache_file());
        if ($raw !== false && $raw !== '') {
            $data = json_decode($raw, true);
            if (is_array($data) && isset($data['bytes'], $data['files'], $data['computed'])) {
                $age = time() - (int)$data['computed'];
                if ($age >= 0 && $age < $ttl) {
                    return array_merge($empty, $data, ['cached' => true]);
                }
            }
        }
    }
    return install_size_scan();
}

/** Zwischenspeicher verwerfen, z. B. nach Uploads oder Snapshots. */
function install_size_forget(): void
{
    $file = install_size_cache_file();
    if (is_file($file)) {
        @unlink($file);
    }
}

/** „gerade eben“, „vor 4 Min.“, „vor 2 Std.“, „vor 3 Tagen“. */
function relative_time_label(int $timestamp): string
{
    $age = max(0, time() - $timestamp);
    if ($age < 60) {
        return t('time_just_now');
    }
    if ($age < 3600) {
        return sprintf(t('time_minutes_ago'), (int)floor($age / 60));
    }
    if ($age < 86400) {
        return sprintf(t('time_hours_ago'), (int)floor($age / 3600));
    }
    return sprintf(t('time_days_ago'), (int)floor($age / 86400));
}
