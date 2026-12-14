<?php
declare(strict_types=1);

/**
 * Kontaktformular.
 *
 * Die Kontaktseite ist eine echte Seite in pages.json mit dem Marker
 * `system => contact`. Damit funktionieren Menues, Seitenleiste, Sprach-
 * umschalter und Fluss ohne Sonderweg – der Schalter in den Einstellungen
 * entscheidet nur, ob die Seite veroeffentlicht ist und ob `/kontakt` antwortet.
 *
 * Nachrichten gehen zuerst ins Postfach (data/messages.json) und erst danach
 * per Mail raus: Faellt der Versand aus, ist die Nachricht trotzdem da.
 */

const WW_CONTACT_SYSTEM = 'contact';
const WW_CONTACT_MESSAGES_FILE = 'messages.json';
const WW_CONTACT_MAX_MESSAGES = 2000;
const WW_CONTACT_MIN_LEN = 10;
const WW_CONTACT_MAX_LEN = 5000;

function contact_defaults(): array
{
    return [
        'contact_enabled' => false,
        'contact_recipient' => '',
        'contact_subject_prefix' => '',
        'contact_privacy_url' => '',
        'contact_menu_header' => true,
        'contact_menu_sidebar' => false,
        'contact_menu_footer' => false,
        'contact_salt' => '',
        // Automatische Eingangsbestaetigung an den Besucher.
        'contact_autoreply' => false,
        'contact_autoreply_subject' => '',
        'contact_autoreply_text' => '',
        // Aufbewahrung: 0 = nie loeschen. Wird beim Oeffnen des Postfachs
        // angewandt, damit kein Cronjob noetig ist.
        'contact_retention_days' => 0,
    ];
}

function contact_enabled(): bool
{
    $settings = read_settings();
    return !empty($settings['contact_enabled']);
}

/**
 * Slug je Sprache fuer die automatische Kontaktseite.
 */
function contact_slug_for_lang(string $lang): string
{
    $slugs = [
        'de'    => 'kontakt',
        'en'    => 'contact',
        'ru'    => 'kontakty',
        'es'    => 'contacto',
        'fr'    => 'contact-fr',
        'ja'    => 'contact-jp',
        'ko'    => 'contact-kr',
        'zh-CN' => 'contact-zh',
    ];
    return $slugs[$lang] ?? 'contact';
}

/** Alle Seiten mit dem Kontakt-Marker, Schluessel ist der Slug. */
function contact_pages(array $pages = []): array
{
    $pages = $pages === [] ? read_pages() : $pages;
    $out = [];
    foreach ($pages as $slug => $page) {
        if (is_array($page) && (string)($page['system'] ?? '') === WW_CONTACT_SYSTEM) {
            $out[(string)$slug] = $page;
        }
    }
    return $out;
}

function contact_page_for_lang(string $lang, array $pages = []): ?array
{
    foreach (contact_pages($pages) as $page) {
        if ((string)($page['lang'] ?? '') === $lang) {
            return $page;
        }
    }
    return null;
}

function contact_page_title(string $lang): string
{
    $titles = [
        'de'    => 'Kontakt',
        'en'    => 'Contact',
        'ru'    => 'Контакты',
        'es'    => 'Contacto',
        'fr'    => 'Contact',
        'ja'    => 'お問い合わせ',
        'ko'    => '문의하기',
        'zh-CN' => '联系我们',
    ];
    if (isset($titles[$lang])) {
        return $titles[$lang];
    }
    $label = function_exists('lang_label') ? lang_label($lang) : $lang;
    return 'Contact (' . $label . ')';
}

/** Slug finden, der nicht von einer fremden Seite belegt ist. */
function contact_free_slug(string $slug, array $pages, ?array $ownPage = null): string
{
    $ownSlug = (string)($ownPage['slug'] ?? '');
    $candidate = $slug;
    $suffix = 2;
    while (isset($pages[$candidate]) && $candidate !== $ownSlug
        && (string)($pages[$candidate]['system'] ?? '') !== WW_CONTACT_SYSTEM) {
        $candidate = $slug . '-' . $suffix;
        $suffix++;
    }
    return $candidate;
}

/**
 * Bringt die Kontaktseiten in Form. Wird nach jedem Speichern der Einstellungen
 * aufgerufen und deckt damit gleichzeitig ab: einschalten, ausschalten,
 * Menuepunkte aendern und eine neu aktivierte Sprache.
 *
 * Ausgeschaltet bleiben die Seiten als Entwurf liegen – Titel, Menue-Label und
 * Uebersetzungen gehen nicht verloren, wenn man spaeter wieder einschaltet.
 */
function contact_sync(): array
{
    $settings = read_settings();
    $enabled = !empty($settings['contact_enabled']);
    $pages = read_pages();
    $existing = contact_pages($pages);
    $langs = function_exists('available_langs') ? available_langs() : ['de'];
    if ($langs === []) {
        $langs = [(string)($settings['default_lang'] ?? 'de')];
    }

    $flags = [
        'show_in_header' => !empty($settings['contact_menu_header']),
        'show_in_sidebar' => !empty($settings['contact_menu_sidebar']),
        'show_in_footer' => !empty($settings['contact_menu_footer']),
    ];

    // 1. Je Sprache eine Seite sicherstellen (auch im ausgeschalteten Zustand,
    //    damit ein spaeteres Einschalten sofort etwas anzuzeigen hat).
    $byLang = [];
    $maxOrder = 0;
    foreach ($pages as $page) {
        if (is_array($page)) {
            $maxOrder = max($maxOrder, (int)($page['order'] ?? 0));
        }
    }
    foreach ($langs as $lang) {
        $lang = (string)$lang;
        $page = null;
        foreach ($existing as $candidate) {
            if ((string)($candidate['lang'] ?? '') === $lang) {
                $page = $candidate;
                break;
            }
        }
        if ($page === null) {
            // Ohne Kontaktfunktion keine neue Seite anlegen: Eine Installation,
            // die das Formular nie benutzt hat, soll keine leere Entwurfsseite
            // im Baum haben.
            if (!$enabled) {
                continue;
            }
            $slug = contact_free_slug(contact_slug_for_lang($lang), $pages);
            $maxOrder += 10;
            $pages[$slug] = [
                'title' => contact_page_title($lang),
                'slug' => $slug,
                'lang' => $lang,
                'translations' => [],
                'content' => '',
                'tags' => [],
                'status' => 'draft',
                'show_title' => 'default',
                'show_in_header' => false,
                'show_in_sidebar' => false,
                'show_in_footer' => false,
                'in_menu' => false,
                'menu_label' => contact_page_title($lang),
                'order' => $maxOrder,
                'parent' => null,
                'created' => function_exists('now_iso') ? now_iso() : date('c'),
                'updated' => function_exists('now_iso') ? now_iso() : date('c'),
                'system' => WW_CONTACT_SYSTEM,
            ];
            $page = $pages[$slug];
        }
        $slug = (string)($page['slug'] ?? '');
        if ($slug === '') {
            continue;
        }
        $pages[$slug]['system'] = WW_CONTACT_SYSTEM;
        $pages[$slug]['lang'] = $lang;
        $pages[$slug]['status'] = $enabled ? 'published' : 'draft';
        foreach ($flags as $key => $value) {
            $pages[$slug][$key] = $enabled ? $value : false;
        }
        $pages[$slug]['in_menu'] = $enabled
            && ($pages[$slug]['show_in_header'] || $pages[$slug]['show_in_sidebar'] || $pages[$slug]['show_in_footer']);
        if (trim((string)($pages[$slug]['menu_label'] ?? '')) === '') {
            $pages[$slug]['menu_label'] = (string)($pages[$slug]['title'] ?? contact_page_title($lang));
        }
        $byLang[$lang] = $slug;
    }

    // 2. Uebersetzungen quer verlinken, damit der Sprachumschalter greift.
    foreach ($langs as $lang) {
        $lang = (string)$lang;
        if (!isset($byLang[$lang])) {
            continue;
        }
        $translations = [];
        foreach ($byLang as $otherLang => $otherSlug) {
            if ($otherLang !== $lang) {
                $translations[(string)$otherLang] = $otherSlug;
            }
        }
        $pages[$byLang[$lang]]['translations'] = $translations;
    }

    // 3. Salz fuer IP-Hashes: einmal erzeugt, danach stabil. Ohne Salz waere
    //    ein IP-Hash mit etwas Rechenzeit wieder zuzuordnen.
    if ($enabled && (string)($settings['contact_salt'] ?? '') === '') {
        $settings['contact_salt'] = bin2hex(random_bytes(16));
        write_settings($settings);
    }

    $ok = write_pages($pages);
    return ['ok' => $ok, 'slugs' => $byLang];
}

/* ---------------------------------------------------------------- Postfach */

function contact_messages(): array
{
    $data = read_json(WW_CONTACT_MESSAGES_FILE, []);
    if (!is_array($data)) {
        return [];
    }
    $messages = [];
    foreach ($data as $item) {
        if (is_array($item) && isset($item['id'])) {
            $messages[] = $item;
        }
    }
    return $messages;
}

function contact_message(string $id): ?array
{
    foreach (contact_messages() as $message) {
        if ((string)$message['id'] === $id) {
            return $message;
        }
    }
    return null;
}

function contact_messages_write(array $messages): bool
{
    $ok = write_json(WW_CONTACT_MESSAGES_FILE, array_values($messages));
    if ($ok) {
        @chmod(data_path(WW_CONTACT_MESSAGES_FILE), 0600);
    }
    return $ok;
}

function contact_message_set_status(string $id, string $status): bool
{
    if (!in_array($status, ['new', 'read', 'spam', 'replied'], true)) {
        return false;
    }
    $messages = contact_messages();
    $found = false;
    foreach ($messages as $i => $message) {
        if ((string)$message['id'] === $id) {
            $messages[$i]['status'] = $status;
            if ($status !== 'spam') {
                $messages[$i]['spam_reason'] = '';
            }
            $found = true;
        }
    }
    return $found ? contact_messages_write($messages) : false;
}

/**
 * Antwort an eine Nachricht anhaengen. Die Antwort wird auch gespeichert, wenn
 * der Versand scheitert – dann steht im Postfach, was schiefging, und der Text
 * geht nicht verloren.
 */
function contact_message_add_reply(string $id, array $reply): bool
{
    $messages = contact_messages();
    $found = false;
    foreach ($messages as $i => $message) {
        if ((string)$message['id'] !== $id) {
            continue;
        }
        $replies = is_array($messages[$i]['replies'] ?? null) ? $messages[$i]['replies'] : [];
        $replies[] = $reply;
        $messages[$i]['replies'] = $replies;
        if (!empty($reply['ok'])) {
            $messages[$i]['status'] = 'replied';
            $messages[$i]['replied_at'] = (string)($reply['at'] ?? '');
        }
        $found = true;
    }
    return $found ? contact_messages_write($messages) : false;
}

/** Antworten einer Nachricht als Liste. */
function contact_message_replies(array $message): array
{
    $replies = is_array($message['replies'] ?? null) ? $message['replies'] : [];
    return array_values(array_filter($replies, static fn($r): bool => is_array($r)));
}

/**
 * Ziel des Datenschutz-Links.
 *
 * Ein Pfad wie `/datenschutzerklaerung` meint die Seite in dieser
 * Installation, nicht auf dem Serverdach: Liegt das CMS in einem Unterordner
 * (`/cms-wikiwise`), sucht der Browser bei einem nackten `/…` sonst eine
 * Ebene zu hoch. Vollstaendige Adressen, protokollrelative Angaben und
 * Anker bleiben unveraendert.
 */
function contact_privacy_href(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (preg_match('~^([a-z][a-z0-9+.-]*:|//|#)~i', $value)) {
        return $value;
    }
    // Wer den Unterordner schon mitgetippt hat, bekommt ihn nicht doppelt.
    $basePath = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
    if ($basePath !== '' && $basePath !== '/') {
        if ($value === $basePath) {
            return url('');
        }
        if (str_starts_with($value, $basePath . '/')) {
            return url(substr($value, strlen($basePath) + 1));
        }
    }
    return url($value);
}

function contact_message_delete(string $id): bool
{
    $messages = contact_messages();
    $kept = [];
    $found = false;
    foreach ($messages as $message) {
        if ((string)$message['id'] === $id) {
            $found = true;
            continue;
        }
        $kept[] = $message;
    }
    return $found ? contact_messages_write($kept) : false;
}

function contact_unread_count(): int
{
    $count = 0;
    foreach (contact_messages() as $message) {
        if ((string)($message['status'] ?? '') === 'new') {
            $count++;
        }
    }
    return $count;
}

function contact_message_count(string $status = ''): int
{
    $count = 0;
    foreach (contact_messages() as $message) {
        if ($status === '' || (string)($message['status'] ?? '') === $status) {
            $count++;
        }
    }
    return $count;
}

/** Zeitstempel einer Nachricht als lesbaren Text ("vor 2 Std."). */
function contact_message_age(array $message): string
{
    $time = strtotime((string)($message['created'] ?? '')) ?: 0;
    if ($time <= 0) {
        return '';
    }
    return function_exists('relative_time_label') ? relative_time_label($time) : date('d.m.Y H:i', $time);
}

/**
 * Aufbewahrungsfrist anwenden: Nachrichten loeschen, die aelter als die
 * eingestellte Zahl Tage sind. 0 bedeutet "nie loeschen" und ist der Standard –
 * geloescht wird nur, wenn jemand die Frist bewusst setzt.
 *
 * Rueckgabe: Anzahl geloeschter Nachrichten.
 */
function contact_purge_old(?int $days = null): int
{
    if ($days === null) {
        $settings = read_settings();
        $days = (int)($settings['contact_retention_days'] ?? 0);
    }
    if ($days <= 0) {
        return 0;
    }
    $limit = time() - ($days * 86400);
    $messages = contact_messages();
    $kept = [];
    foreach ($messages as $message) {
        $created = strtotime((string)($message['created'] ?? '')) ?: 0;
        // Unlesbare Zeitstempel bleiben stehen: Lieber eine alte Nachricht
        // behalten als eine neue versehentlich loeschen.
        if ($created > 0 && $created < $limit) {
            continue;
        }
        $kept[] = $message;
    }
    if (count($kept) === count($messages)) {
        return 0;
    }
    return contact_messages_write($kept) ? count($messages) - count($kept) : 0;
}

/* --------------------------------------------------------------- Antworten */

/**
 * Zitiert die Originalnachricht fuer die Antwortmail. Jede Zeile bekommt "> ",
 * damit lange Zeilen nicht als Zitat verloren gehen.
 */
function contact_quote_message(array $message): string
{
    $created = strtotime((string)($message['created'] ?? '')) ?: 0;
    $when = $created > 0 ? date('d.m.Y H:i', $created) : '';
    $who = trim((string)($message['name'] ?? ''));
    $mail = trim((string)($message['email'] ?? ''));
    $from = $who !== '' && $mail !== '' ? $who . ' <' . $mail . '>' : ($who !== '' ? $who : $mail);
    $header = $when !== '' ? $when . ($from !== '' ? ' schrieb ' . $from : '') : $from;
    $body = trim((string)($message['message'] ?? ''));
    $quoted = [];
    foreach (preg_split('/\R/', $body) ?: [] as $line) {
        $quoted[] = '> ' . $line;
    }
    return "\n\n---\n" . ($header !== '' ? $header . ":\n" : '') . implode("\n", $quoted) . "\n";
}

/**
 * Antwort auf eine Nachricht verschicken. Der Besucher sieht die eigene
 * Empfaengeradresse im Reply-To, damit eine Antwort wieder beim Betreiber
 * landet – auch wenn der Absender noreply@ ist.
 */
function contact_send_reply(array $message, string $subject, string $text): array
{
    $settings = read_settings();
    $to = trim((string)($message['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'invalid_recipient'];
    }
    $subject = mail_header_safe(str_replace(["\r", "\n"], ' ', $subject));
    if ($subject === '') {
        $subject = t('messages_reply_subject', (string)($settings['default_lang'] ?? 'de'));
    }
    $text = trim($text);
    if (contact_len($text) < 2) {
        return ['ok' => false, 'error' => 'empty'];
    }

    // Eigene Adresse als Antwortziel: Der Besucher antwortet dann direkt dem
    // Betreiber und nicht der technischen Absenderadresse.
    $replyTo = trim((string)($settings['contact_recipient'] ?? ''));
    $headers = [];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers['Reply-To'] = $replyTo;
    }

    $body = $text . contact_quote_message($message);
    $result = mail_send($to, $subject, $body, $headers);
    return [
        'ok' => !empty($result['ok']),
        'error' => (string)($result['error'] ?? ''),
    ];
}

/* ------------------------------------------------------------ Auto-Antwort */

/** Platzhalter in der Auto-Antwort ersetzen. */
function contact_fill_placeholders(string $text, array $message, string $lang): string
{
    $settings = read_settings();
    $site = (string)($settings['site_title'] ?? 'WikiWise CMS');
    $name = trim((string)($message['name'] ?? ''));
    $firstName = preg_split('/\s+/', $name)[0] ?? $name;
    $replace = [
        '%name%' => $name,
        '%vorname%' => $firstName,
        '%firstname%' => $firstName,
        '%site%' => $site,
        '%subject%' => (string)($message['subject'] ?? ''),
    ];
    return strtr($text, $replace);
}

/**
 * Eingangsbestaetigung an den Besucher. Nur bei echten Nachrichten (kein Spam)
 * und nur, wenn der Versand eingerichtet ist. Texte kommen aus den
 * Einstellungen; sind sie leer, gilt eine Vorgabe in der Sprache der Seite.
 */
function contact_send_autoreply(array $message): bool
{
    $settings = read_settings();
    if (empty($settings['contact_autoreply'])) {
        return false;
    }
    if (!mail_ready()) {
        return false;
    }
    $to = trim((string)($message['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $lang = (string)($message['lang'] ?? '');
    if ($lang === '' || !in_array($lang, function_exists('available_langs') ? available_langs() : [$lang], true)) {
        $lang = (string)($settings['default_lang'] ?? 'de');
    }

    $subject = trim((string)($settings['contact_autoreply_subject'] ?? ''));
    if ($subject === '') {
        $subject = t('contact_autoreply_default_subject', $lang);
    }
    $text = trim((string)($settings['contact_autoreply_text'] ?? ''));
    if ($text === '') {
        $text = t('contact_autoreply_default_text', $lang);
    }
    $subject = contact_fill_placeholders($subject, $message, $lang);
    $text = contact_fill_placeholders($text, $message, $lang);
    if (trim($text) === '') {
        return false;
    }

    $result = mail_send($to, $subject, $text . "\n\n---\n" . (string)($settings['site_title'] ?? 'WikiWise CMS') . "\n" . url('/'));
    return !empty($result['ok']);
}

/* ------------------------------------------------------------- CSV-Export */

/**
 * CSV-Zeilen fuer den Export. Semikolon und UTF-8-BOM, damit Excel die Datei
 * ohne Importdialog richtig oeffnet.
 */
function contact_csv(array $messages): string
{
    $statusLabels = [
        'new' => 'Neu',
        'read' => 'Gelesen',
        'replied' => 'Beantwortet',
        'spam' => 'Spam',
    ];
    $handle = fopen('php://temp', 'r+');
    if ($handle === false) {
        return '';
    }
    fwrite($handle, "\xEF\xBB\xBF");
    $safe = static function (string $value): string {
        // Tabellenkalkulationen fuehren Zellen mit = + - @ als Formel aus.
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        if ($value !== '' && strpbrk($value[0], "=+-@\t") !== false) {
            $value = "'" . $value;
        }
        return $value;
    };
    fputcsv($handle, ['Eingang', 'Name', 'E-Mail', 'Betreff', 'Nachricht', 'Status', 'Sprache', 'Seite', 'Antworten'], ';', '"', '\\');
    foreach ($messages as $message) {
        $created = strtotime((string)($message['created'] ?? '')) ?: 0;
        $status = (string)($message['status'] ?? 'new');
        fputcsv($handle, [
            $created > 0 ? date('Y-m-d H:i', $created) : '',
            $safe((string)($message['name'] ?? '')),
            $safe((string)($message['email'] ?? '')),
            $safe((string)($message['subject'] ?? '')),
            $safe((string)($message['message'] ?? '')),
            $statusLabels[$status] ?? $status,
            $safe((string)($message['lang'] ?? '')),
            $safe((string)($message['page'] ?? '')),
            (string)count(contact_message_replies($message)),
        ], ';', '"', '\\');
    }
    rewind($handle);
    $csv = (string)stream_get_contents($handle);
    fclose($handle);
    return $csv;
}


/* ------------------------------------------------------------- Formularweg */

/** Formularzustand (Fehler, alte Eingaben) aus der Sitzung, einmalig. */
function contact_form_state(): array
{
    $state = [
        'errors' => is_array($_SESSION['ww_contact_errors'] ?? null) ? $_SESSION['ww_contact_errors'] : [],
        'old' => is_array($_SESSION['ww_contact_old'] ?? null) ? $_SESSION['ww_contact_old'] : [],
    ];
    unset($_SESSION['ww_contact_errors'], $_SESSION['ww_contact_old']);
    return $state;
}

/**
 * Zeitstempel fuer die Zeitfalle setzen und zurueckgeben.
 *
 * Es werden die letzten Werte behalten: Wer zwei Tabs offen hat, darf auch das
 * aeltere Formular absenden. Ohne diese Liste wuerde der zweite Tab den ersten
 * ungueltig machen.
 */
function contact_form_timestamp(): int
{
    $now = time();
    $list = isset($_SESSION['ww_contact_ts']) && is_array($_SESSION['ww_contact_ts'])
        ? $_SESSION['ww_contact_ts']
        : [];
    $list[] = $now;
    $list = array_slice(array_values(array_unique(array_map('intval', $list))), -5);
    $_SESSION['ww_contact_ts'] = $list;
    return $now;
}

function contact_ip_hash(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === '') {
        return '';
    }
    $settings = read_settings();
    $salt = (string)($settings['contact_salt'] ?? '');
    return substr(hash_hmac('sha256', $ip, $salt !== '' ? $salt : 'wikiwise'), 0, 32);
}

function contact_clip(string $value, int $max): string
{
    $value = trim($value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }
    return substr($value, 0, $max);
}

function contact_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Spamverdacht. Nichts wird verworfen: Verdaechtiges landet im Spam-Ordner und
 * kann dort als "kein Spam" zurueckgeholt werden. Ein falsch positiver Treffer
 * waere sonst ein verlorener Kunde.
 */
function contact_spam_reason(string $name, string $subject, string $message): ?string
{
    $links = preg_match_all('#(?:https?://|www\.)#i', $message);
    if ($links !== false && $links > 3) {
        return 'links';
    }
    $haystack = ' ' . strtolower($name . ' ' . $subject . ' ' . $message) . ' ';
    $phrases = [
        'viagra', 'cialis', 'casino', 'online casino', 'seo services',
        'guest post', 'backlink', 'crypto investment', 'bitcoin doubler',
        'loan offer', 'replica watches', 'escort service', 'porn',
    ];
    foreach ($phrases as $phrase) {
        if (strpos($haystack, $phrase) !== false) {
            return 'words';
        }
    }
    return null;
}

/**
 * Verarbeitet ein abgeschicktes Formular: pruefen, speichern, benachrichtigen,
 * weiterleiten (Post/Redirect/Get, damit ein Neuladen nicht doppelt sendet).
 */
function contact_handle_submit(array $page): void
{
    $back = url((string)($page['slug'] ?? ''));
    $settings = read_settings();

    $name = contact_clip((string)($_POST['name'] ?? ''), 120);
    $email = contact_clip((string)($_POST['email'] ?? ''), 190);
    $subject = contact_clip((string)($_POST['subject'] ?? ''), 160);
    $message = contact_clip((string)($_POST['message'] ?? ''), WW_CONTACT_MAX_LEN);
    $privacy = !empty($_POST['privacy']);
    $honeypot = trim((string)($_POST['website'] ?? ''));
    $postedTs = (int)($_POST['form_ts'] ?? 0);
    $knownTs = isset($_SESSION['ww_contact_ts']) && is_array($_SESSION['ww_contact_ts'])
        ? array_map('intval', $_SESSION['ww_contact_ts'])
        : null;
    if ($knownTs !== null && $postedTs > 0 && in_array($postedTs, $knownTs, true)) {
        $_SESSION['ww_contact_ts'] = array_values(array_filter($knownTs, static fn(int $t): bool => $t !== $postedTs));
    }

    // Kopfzeilen sind keine Textzeilen: Zeilenumbrueche wuerden zusaetzliche
    // Mail-Header erlauben.
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    $name = str_replace(["\r", "\n"], ' ', $name);

    $errors = [];
    if ($name === '' || contact_len($name) < 2) {
        $errors['name'] = t('contact_err_name');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = t('contact_err_email');
    }
    if (contact_len($message) < WW_CONTACT_MIN_LEN) {
        $errors['message'] = t('contact_err_message');
    }
    if (!$privacy) {
        $errors['privacy'] = t('contact_err_privacy');
    }
    if (puzzle_enabled('contact', $settings) && !puzzle_verify('contact')) {
        $errors['puzzle'] = t('puzzle_error');
    }
    if ($postedTs <= 0 || ($knownTs !== null && $knownTs !== [] && !in_array($postedTs, $knownTs, true))) {
        // Ohne passenden Zeitstempel stammt das Absenden nicht von dieser Seite.
        // Ist die Sitzung abgelaufen, wird der Zeitstempel nicht mehr geprueft –
        // sonst waere eine lange getippte Nachricht verloren.
        $errors['form'] = t('contact_err_stale');
    }

    if ($errors !== []) {
        $_SESSION['ww_contact_errors'] = $errors;
        $_SESSION['ww_contact_old'] = [
            'name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message,
        ];
        flash('error', t('contact_err_fix'));
        redirect($back);
        return;
    }

    // Rate-Limit: pro IP und pro Adresse. Das Login nutzt dieselbe Sperre.
    $ipHash = contact_ip_hash();
    if ($ipHash !== '' && !rate_limit_check('contact-ip:' . $ipHash, 8, 3600)) {
        flash('error', t('contact_too_many'));
        redirect($back);
        return;
    }
    if (!rate_limit_check('contact-mail:' . sha1(strtolower($email)), 3, 3600)) {
        flash('error', t('contact_too_many'));
        redirect($back);
        return;
    }

    // Zeitfalle und Honeypot: Bots antworten in unter zwei Sekunden bzw. fuellen
    // das unsichtbare Feld. Beides wird als Spam gespeichert, nicht geloescht.
    $spamReason = null;
    if ($honeypot !== '') {
        $spamReason = 'honeypot';
    } elseif ($postedTs > 0 && (time() - $postedTs) < 2) {
        $spamReason = 'fast';
    } else {
        $spamReason = contact_spam_reason($name, $subject, $message);
    }

    $now = function_exists('now_iso') ? now_iso() : date('c');
    $record = [
        'id' => bin2hex(random_bytes(8)),
        'created' => $now,
        'name' => $name,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        'lang' => (string)($page['lang'] ?? ''),
        'page' => (string)($page['slug'] ?? ''),
        'ip' => $ipHash,
        'status' => $spamReason === null ? 'new' : 'spam',
        'spam_reason' => $spamReason ?? '',
        'notified' => false,
        'autoreplied' => false,
        'replies' => [],
        'replied_at' => '',
    ];

    $messages = contact_messages();
    array_unshift($messages, $record);
    if (count($messages) > WW_CONTACT_MAX_MESSAGES) {
        $messages = array_slice($messages, 0, WW_CONTACT_MAX_MESSAGES);
    }
    if (!contact_messages_write($messages)) {
        $_SESSION['ww_contact_errors'] = ['form' => t('contact_err_store')];
        $_SESSION['ww_contact_old'] = [
            'name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message,
        ];
        flash('error', t('contact_err_fix'));
        redirect($back);
        return;
    }

    if ($spamReason === null) {
        $notified = contact_notify($record);
        // Auto-Antwort erst nach der Benachrichtigung: Scheitert sie, bleibt die
        // Nachricht trotzdem im Postfach und wird als nicht bestaetigt markiert.
        $autoReplied = contact_send_autoreply($record);
        if ($notified || $autoReplied) {
            $messages = contact_messages();
            foreach ($messages as $i => $item) {
                if ((string)$item['id'] === $record['id']) {
                    if ($notified) {
                        $messages[$i]['notified'] = true;
                    }
                    if ($autoReplied) {
                        $messages[$i]['autoreplied'] = true;
                    }
                }
            }
            contact_messages_write($messages);
        }
    }

    // Auch bei Spam bedanken: Der Bot soll nicht merken, dass er erkannt wurde.
    flash('success', t('contact_thanks'));
    redirect($back);
}

/** Benachrichtigung an den Empfaenger. Der Besucher bekommt Reply-To. */
function contact_notify(array $record): bool
{
    $settings = read_settings();
    $recipient = trim((string)($settings['contact_recipient'] ?? ''));
    if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    if (!mail_ready()) {
        return false;
    }
    $site = (string)($settings['site_title'] ?? 'WikiWise CMS');
    $adminLang = (string)($settings['default_lang'] ?? 'de');
    $prefix = trim((string)($settings['contact_subject_prefix'] ?? ''));
    $who = (string)$record['name'];
    $subject = ($prefix !== '' ? $prefix . ' ' : '')
        . sprintf(t('contact_mail_subject', $adminLang), $who);
    $body = t('contact_mail_intro', $adminLang) . "\n\n"
        . t('contact_name', $adminLang) . ': ' . $record['name'] . "\n"
        . t('contact_email', $adminLang) . ': ' . $record['email'] . "\n"
        . t('contact_subject', $adminLang) . ': ' . ((string)$record['subject'] !== '' ? $record['subject'] : '–') . "\n\n"
        . $record['message'] . "\n\n"
        . '---' . "\n"
        . $site . ' · ' . date('d.m.Y H:i') . "\n"
        . url('admin/messages/view?id=' . urlencode((string)$record['id'])) . "\n";

    $result = mail_send((string)$recipient, $subject, $body, [
        'Reply-To' => $record['email'],
    ]);
    return !empty($result['ok']);
}
