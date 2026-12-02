<?php
declare(strict_types=1);

$path = request_path();

// Dark mode toggle (auch vor der Installation erreichbar)
if ($path === '/theme/mode') {
    $toDark = (($_GET['to'] ?? '') === 'dark');
    $_SESSION['dark_mode'] = $toDark;
    setcookie('ww_dark', $toDark ? '1' : '0', time() + 365 * 24 * 3600, '/');
    redirect_after_theme_switch();
    exit;
}

// Farbwelt-Zyklus: naechste Palette aus der Liste, wie der Modus-Umschalter.
if ($path === '/theme/palette') {
    $palettes = array_keys(available_palettes());
    $index = array_search(current_palette(), $palettes, true);
    $next = $palettes[($index === false ? 0 : ($index + 1) % count($palettes))];
    $_SESSION['palette'] = $next;
    setcookie('ww_palette', $next, time() + 365 * 24 * 3600, '/');
    redirect_after_theme_switch();
    exit;
}

// Installer
if (!users_exist()) {
    if ($path === '/admin/install' || $path === '/admin') {
        if (is_post() && $path === '/admin/install') {
            require_csrf();
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $password2 = (string)($_POST['password2'] ?? '');
            $email = trim((string)($_POST['email'] ?? ''));
            $siteTitle = trim((string)($_POST['site_title'] ?? 'WikiWise CMS'));
            $errors = [];
            if ($username === '' || $password === '') {
                $errors[] = t('required_username_password');
            }
            if ($password !== $password2) {
                $errors[] = t('passwords_mismatch');
            }
            if (strlen($password) < 8) {
                $errors[] = t('password_min_length');
            }
            if (empty($errors) && create_user($username, $password, 'admin', $email)) {
                write_settings(['site_title' => $siteTitle !== '' ? $siteTitle : 'WikiWise CMS']);
                // starter page
                $pages = [];
                $pages['home'] = [
                    'title' => 'Startseite',
                    'slug' => 'home',
                    'lang' => 'de',
                    'translations' => [],
                    'content' => '<p>Willkommen bei WikiWise CMS. Diese Seite kannst du im Adminbereich bearbeiten.</p>',
                    'status' => 'published',
                    'in_menu' => true,
                    'menu_label' => 'Start',
                    'order' => 1,
                    'parent' => null,
                    'created' => now_iso(),
                    'updated' => now_iso(),
                ];
                write_pages($pages);
                write_menus(['header' => [['slug' => 'home', 'label' => 'Start', 'order' => 1, 'children' => []]], 'footer' => [], 'sidebar' => []]);
                flash('success', t('install_done'));
                redirect(url('admin/login'));
                exit;
            }
            if (empty($errors)) {
                $errors[] = t('user_create_error');
            }
            render(theme_path('admin', 'install'), ['errors' => $errors, 'old' => $_POST, 'settings' => read_settings()], theme_path('admin', 'layout'));
            exit;
        }
        render(theme_path('admin', 'install'), ['errors' => [], 'old' => [], 'settings' => read_settings()], theme_path('admin', 'layout'));
        exit;
    }
    // Any other path while not installed -> installer
    redirect(url('admin/install'));
    exit;
}

// Language switch
if ($path === '/lang/switch') {
    $to = (string)($_GET['to'] ?? '');
    $from = (string)($_GET['from'] ?? '');
    $view = (string)($_GET['view'] ?? '');
    if (!in_array($to, available_langs(), true)) {
        redirect(url('/'));
        exit;
    }

    // Im Admin wechselt nur die Oberflaechensprache; dort darf das auch
    // funktionieren, wenn es fuer die Sprache noch keine Seiten gibt.
    if (isset($_GET['redirect']) && $_GET['redirect'] === 'admin') {
        $_SESSION['lang'] = $to;
        setcookie('ww_lang', $to, time() + 365 * 24 * 3600, '/');
        redirect(url('admin'));
        exit;
    }

    $pages = read_pages();
    $redirectSlug = null;
    if ($from !== '' && isset($pages[$from])) {
        $translation = $pages[$from]['translations'][$to] ?? null;
        // Nur auf eine Uebersetzung springen, die wirklich in der Zielsprache
        // veroeffentlicht ist. Sonst landete man z. B. auf einer deutschen
        // Seite, waehrend die Oberflaeche auf Englisch steht.
        if (is_string($translation) && $translation !== ''
            && isset($pages[$translation])
            && (string)($pages[$translation]['lang'] ?? 'de') === $to
            && ($pages[$translation]['status'] ?? '') === 'published') {
            $redirectSlug = $translation;
        }
    }
    if ($redirectSlug === null) {
        $redirectSlug = home_slug_for_lang($to);
    }

    // Gibt es in der Zielsprache keine Seite, bleibt die Sprache unveraendert.
    // Sonst waeren Oberflaeche und angezeigte Seite dauerhaft unterschiedlich.
    if ($redirectSlug === null || !isset($pages[$redirectSlug])) {
        flash('error', t('lang_unavailable'));
        if ($view === 'fluss') {
            redirect(url('fluss'));
        } elseif ($from !== '' && isset($pages[$from])) {
            redirect(url($from));
        }
        redirect(url('/'));
        exit;
    }

    $_SESSION['lang'] = $to;
    setcookie('ww_lang', $to, time() + 365 * 24 * 3600, '/');

    // Aus dem Fluss heraus bleibt man im Fluss; ein Filter wird nur
    // mitgenommen, wenn es das Schlagwort in der Zielsprache gibt.
    if ($view === 'fluss') {
        $tag = trim((string)($_GET['tag'] ?? ''));
        $keep = '';
        if ($tag !== '') {
            $needle = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
            foreach (all_page_tags($pages, $to) as $candidate) {
                $key = function_exists('mb_strtolower') ? mb_strtolower($candidate, 'UTF-8') : strtolower($candidate);
                if ($key === $needle) {
                    $keep = $candidate;
                    break;
                }
            }
        }
        redirect(url('fluss' . ($keep !== '' ? '?tag=' . urlencode($keep) : '')));
        exit;
    }

    redirect(url($redirectSlug));
    exit;
}

// Fluss: alle veroeffentlichten Seiten der aktuellen Sprache hintereinander,
// in der Reihenfolge des Seitenbaums (wie die Menuepunkte).
if ($path === '/fluss') {
    show_river();
    exit;
}

// Public routes
if ($path === '/' || $path === '') {
    $lang = current_lang();
    $slug = home_slug_for_lang($lang);
    if ($slug === null) {
        render(theme_path('site', 'no_content'), ['settings' => read_settings(), 'menus' => []], theme_path('site', 'layout'));
        exit;
    }
    show_page($slug);
    exit;
}

if (preg_match('#^/([a-z0-9][a-z0-9-]*)$#', $path, $m)) {
    $slug = $m[1];
    // admin paths handled below; but /admin handled separately
    if ($slug !== 'admin') {
        show_page($slug);
        exit;
    }
}

// Admin routes
if ($path === '/admin/login') {
    if (is_logged_in()) {
        redirect(url('admin'));
        exit;
    }
    if (is_post()) {
        require_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!rate_limit_check('login:' . $ip, 5, 900)) {
            flash('error', t('too_many_attempts'));
            redirect(url('admin/login'));
            exit;
        }
        if (login_user($username, $password)) {
            flash('success', 'Willkommen, ' . $username . '!');
            redirect(url('admin'));
            exit;
        }
        flash('error', t('invalid_credentials'));
        redirect(url('admin/login'));
        exit;
    }
    render(theme_path('admin', 'login'), ['settings' => read_settings()], theme_path('admin', 'layout'));
    exit;
}

if ($path === '/admin/logout') {
    logout_user();
    flash('success', 'Abgemeldet.');
    redirect(url('/'));
    exit;
}

if ($path === '/admin' || strpos($path, '/admin/') === 0) {
    require_auth();
    // dispatch admin subpaths
    $sub = trim(substr($path, strlen('/admin')), '/');
    if ($sub === '' ) {
        render(theme_path('admin', 'dashboard'), dashboard_data(), theme_path('admin', 'layout'));
        exit;
    }
    if ($sub === 'pages') {
        handle_admin_pages_list();
        exit;
    }
    if ($sub === 'pages/new' || $sub === 'pages/edit') {
        handle_admin_page_form();
        exit;
    }
    if ($sub === 'pages/save') {
        handle_admin_page_save();
        exit;
    }
    if ($sub === 'pages/delete') {
        handle_admin_page_delete();
        exit;
    }
    if ($sub === 'menus') {
        handle_admin_menus_get();
        exit;
    }
    if ($sub === 'menus/save') {
        handle_admin_menus_save();
        exit;
    }
    if ($sub === 'users') {
        handle_admin_users();
        exit;
    }
    if ($sub === 'users/save') {
        handle_admin_user_save();
        exit;
    }
    if ($sub === 'users/delete') {
        handle_admin_user_delete();
        exit;
    }

    if ($sub === 'settings') {
        handle_admin_settings_get();
        exit;
    }
    if ($sub === 'settings/save') {
        handle_admin_settings_save();
        exit;
    }
    if ($sub === 'backup') {
        handle_admin_backup();
        exit;
    }
    if ($sub === 'backup-full') {
        handle_admin_backup_full();
        exit;
    }
    if ($sub === 'upload') {
        handle_upload();
        exit;
    }
    if ($sub === 'menu-order') {
        handle_admin_menu_order();
        exit;
    }
    if ($sub === 'page-tree') {
        handle_admin_page_tree();
        exit;
    }
    http_response_code(404);
    echo t('page_not_found');
    exit;
}

http_response_code(404);
render(theme_path('site', '404'), ['settings' => read_settings(), 'menus' => read_menus()], theme_path('site', 'layout'));

// ---------- helpers for public pages ----------
function show_page(string $slug): void
{
    if (!valid_slug($slug) && $slug !== 'home') {
        // allow home
    }
    $pages = read_pages();
    $page = $pages[$slug] ?? null;
    $settings = read_settings();
    if (!is_array($page)) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings], theme_path('site', 'layout'));
        return;
    }
    $status = (string)($page['status'] ?? 'draft');
    if ($status !== 'published' && !is_logged_in()) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings], theme_path('site', 'layout'));
        return;
    }
    $menus = read_menus();
    render(theme_path('site', 'page'), [
        'page' => $page,
        'settings' => $settings,
        'menus' => $menus,
    ], theme_path('site', 'layout'));
}

function show_river(): void
{
    $settings = read_settings();
    $lang = current_lang();
    $published = [];
    foreach (read_pages() as $slug => $p) {
        if (!is_array($p)) {
            continue;
        }
        if (($p['status'] ?? '') !== 'published') {
            continue;
        }
        if ((string)($p['lang'] ?? 'de') !== $lang) {
            continue;
        }
        $published[(string)$slug] = $p;
    }
    // Reihenfolge wie im Seitenbaum: Eltern vor Kindern, Geschwister nach
    // ihrem order-Wert. Das ist dieselbe Folge wie in der Seitenleiste.
    $riverPages = page_tree_items($published);
    // Schlagwort-Filter: Die Auswahl kommt aus den Seiten dieser Sprache.
    // Gross-/Kleinschreibung wird verglichen, ausgegeben wird die Schreibweise
    // des ersten Vorkommens.
    $riverAllTags = all_page_tags($published, $lang);
    $riverTag = '';
    $tagParam = trim((string)($_GET['tag'] ?? ''));
    if ($tagParam !== '') {
        foreach ($riverAllTags as $candidate) {
            $a = function_exists('mb_strtolower') ? mb_strtolower($candidate, 'UTF-8') : strtolower($candidate);
            $b = function_exists('mb_strtolower') ? mb_strtolower($tagParam, 'UTF-8') : strtolower($tagParam);
            if ($a === $b) {
                $riverTag = $candidate;
                break;
            }
        }
    }
    if ($riverTag !== '') {
        $riverPages = array_values(array_filter(
            $riverPages,
            fn(array $p): bool => page_has_tag($p, $riverTag)
        ));
    }
    // Ruecksprung-Link nur auf eine vorhandene, veroeffentlichte Seite legen.
    $from = trim((string)($_GET['from'] ?? ''));
    if ($from === '' || !isset($published[$from])) {
        $from = '';
    }
    render(theme_path('site', 'river'), [
        'settings' => $settings,
        'riverPages' => $riverPages,
        'riverAllTags' => $riverAllTags,
        'riverTag' => $riverTag,
        'riverFrom' => $from,
        'riverLang' => $lang,
    ], theme_path('site', 'layout'));
}

function dashboard_data(): array
{
    $pages = read_pages();
    $users = read_users();
    return [
        'page_count' => count($pages),
        'user_count' => count($users),
        'settings' => read_settings(),
        'recent' => array_slice($pages, 0, 5, true),
    ];
}

// ---------- admin handlers ----------
function handle_admin_pages_list(): void
{
    $pages = read_pages();
    render(theme_path('admin', 'pages'), [
        'pages' => $pages,
        'settings' => read_settings(),
        'menus' => read_menus(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_page_form(): void
{
    $slug = trim((string)($_GET['slug'] ?? ''));
    $pages = read_pages();
    $page = null;
    if ($slug !== '' && isset($pages[$slug])) {
        $page = $pages[$slug];
    }
    render(theme_path('admin', 'page_form'), [
        'page' => $page,
        'pages' => $pages,
        'settings' => read_settings(),
        'menus' => read_menus(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_page_save(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $originalSlug = trim((string)($_POST['original_slug'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $slugInput = trim((string)($_POST['slug'] ?? ''));
    $content = (string)($_POST['content'] ?? '');
    $status = (string)($_POST['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }
    $settings = read_settings();
    $pages = read_pages();
    $existingPage = ($originalSlug !== '' && isset($pages[$originalSlug]) && is_array($pages[$originalSlug]))
        ? $pages[$originalSlug]
        : null;
    // Fehlt das Sprachfeld (z. B. bei einem alten/abgeschnittenen Formular),
    // bleibt die Sprache der Seite erhalten statt auf Deutsch zurueckzufallen.
    $langFallback = $existingPage !== null
        ? (string)($existingPage['lang'] ?? ($settings['default_lang'] ?? 'de'))
        : (string)($settings['default_lang'] ?? 'de');
    $lang = trim((string)($_POST['lang'] ?? $langFallback));
    if (!in_array($lang, (array)($settings['languages'] ?? ['de', 'en']), true)) {
        $lang = $langFallback;
    }
    $translations = [];
    if (array_key_exists('translations', $_POST) && is_array($_POST['translations'])) {
        foreach ($_POST['translations'] as $tlang => $tslug) {
            $tlang = (string)$tlang;
            $tslug = trim((string)$tslug);
            if ($tslug !== '' && valid_slug($tslug)) {
                $translations[$tlang] = $tslug;
            }
        }
    } elseif ($existingPage !== null && is_array($existingPage['translations'] ?? null)) {
        // Kein Uebersetzungsfeld im Formular: bestehende Zuordnungen behalten.
        $translations = $existingPage['translations'];
    }
    $showHeader = isset($_POST['show_in_header']);
    $showSidebar = isset($_POST['show_in_sidebar']);
    $showFooter = isset($_POST['show_in_footer']);
    $order = (int)($_POST['order'] ?? 0);
    $parent = trim((string)($_POST['parent'] ?? ''));
    if ($parent === '') {
        $parent = null;
    }

    if ($title === '') {
        flash('error', t('title_required'));
        redirect(url('admin/pages/edit') . ($originalSlug !== '' ? '?slug=' . urlencode($originalSlug) : ''));
        return;
    }
    $slug = $slugInput !== '' ? slugify($slugInput) : slugify($title);
    if ($slug === '' || !valid_slug($slug)) {
        flash('error', t('invalid_slug'));
        redirect(url('admin/pages'));
        return;
    }
    // /fluss ist die Fluss-Ansicht; eine Seite mit diesem Slug waere nicht
    // erreichbar. Deshalb hier frueh und deutlich ablehnen.
    if ($slug === 'fluss') {
        flash('error', t('slug_reserved'));
        redirect(url('admin/pages/edit') . ($originalSlug !== '' ? '?slug=' . urlencode($originalSlug) : ''));
        return;
    }

    // Eine Seite kann nicht ihre eigene Uebersetzung sein, und die
    // Uebersetzungsliste gilt nur fuer andere Sprachen.
    unset($translations[$lang]);
    foreach ($translations as $tlang => $tslug) {
        if ($tslug === $slug) {
            unset($translations[$tlang]);
        }
    }

    $now = now_iso();
    if ($originalSlug === '' && $order <= 0) {
        $max = 0;
        foreach ($pages as $pp) {
            $max = max($max, (int)($pp['order'] ?? 0));
        }
        $order = $max + 10;
    }
    $created = $now;
    if ($existingPage !== null) {
        $created = (string)($existingPage['created'] ?? $now);
    }
    // Schlagworte: Das Editorfeld schickt sie kommagetrennt. Fehlt das Feld
    // ganz (z. B. altes Formular), bleiben die bisherigen erhalten.
    $tags = array_key_exists('tags', $_POST)
        ? normalize_tags($_POST['tags'])
        : normalize_tags($existingPage['tags'] ?? []);
    if ($originalSlug !== '' && $originalSlug !== $slug) {
        unset($pages[$originalSlug]);
    }
    if (isset($pages[$slug]) && $originalSlug !== $slug) {
        flash('error', t('slug_exists'));
        redirect(url('admin/pages'));
        return;
    }

    $pages[$slug] = [
        'title' => $title,
        'slug' => $slug,
        'lang' => $lang,
        'translations' => $translations,
        'content' => $content,
        'tags' => $tags,
        'status' => $status,
        'show_in_header' => $showHeader,
        'show_in_sidebar' => $showSidebar,
        'show_in_footer' => $showFooter,
        'in_menu' => $showHeader || $showSidebar || $showFooter,
        'menu_label' => $title,
        'order' => $order,
        'parent' => $parent,
        'created' => $created,
        'updated' => $now,
    ];
    if (write_pages($pages)) {
        do_action('page_saved', $slug, $pages[$slug] ?? []);
        flash('success', t('page_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    redirect(url('admin/pages'));
}

function handle_admin_page_delete(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $slug = trim((string)($_POST['slug'] ?? ''));
    $pages = read_pages();
    if ($slug !== '' && isset($pages[$slug])) {
        unset($pages[$slug]);
        write_pages($pages);
        do_action('page_deleted', $slug);
        flash('success', t('page_deleted'));
    } else {
        flash('error', t('page_not_found'));
    }
    redirect(url('admin/pages'));
}

function handle_admin_users(): void
{
    require_role('admin');
    render(theme_path('admin', 'users'), [
        'users' => read_users(),
        'settings' => read_settings(),
        'menus' => read_menus(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_user_save(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/users'));
        return;
    }
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $role = (string)($_POST['role'] ?? 'editor');
    $email = trim((string)($_POST['email'] ?? ''));
    $original = trim((string)($_POST['original_username'] ?? ''));

    if ($original !== '' && $original !== $username) {
        // rename not supported; keep original
        $username = $original;
    }

    if ($original === '') {
        // create
        if (create_user($username, $password, $role, $email)) {
            do_action('user_saved', $username);
            flash('success', t('user_created'));
        } else {
            flash('error', t('user_create_failed'));
        }
    } else {
        $data = ['role' => $role, 'email' => $email];
        if ($password !== '') {
            $data['password'] = $password;
        }
        if (update_user($username, $data)) {
            do_action('user_saved', $username);
            flash('success', t('user_updated'));
        } else {
            flash('error', t('update_failed'));
        }
    }
    redirect(url('admin/users'));
}

function handle_admin_user_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/users'));
        return;
    }
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    if ($username === (current_user()['username'] ?? '')) {
        flash('error', t('cannot_delete_self'));
        redirect(url('admin/users'));
        return;
    }
    if (delete_user($username)) {
        do_action('user_deleted', $username);
        flash('success', t('user_deleted'));
    } else {
        flash('error', t('delete_failed_last_admin'));
    }
    redirect(url('admin/users'));
}

function handle_admin_menus_get(): void
{
    require_role('admin');
    render(theme_path('admin', 'menus'), [
        'menus' => read_menus(),
        'pages' => read_pages(),
        'settings' => read_settings(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_menus_save(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/menus'));
        return;
    }
    require_csrf();
    $pages = read_pages();
    $menus = ['header' => [], 'footer' => [], 'sidebar' => []];
    foreach (['header', 'footer', 'sidebar'] as $pos) {
        $selected = $_POST['menu'][$pos] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }
        $items = [];
        foreach ($selected as $slug) {
            $slug = (string)$slug;
            if (!isset($pages[$slug])) {
                continue;
            }
            // Die Reihenfolge kommt aus der Seitenstruktur, nicht aus einem
            // zusaetzlichen Zahlenfeld in dieser Tabelle.
            $order = (int)($pages[$slug]['order'] ?? 0);
            $label = trim((string)($_POST['label'][$pos][$slug] ?? ''));
            if ($label === '') {
                $label = (string)($pages[$slug]['menu_label'] ?? $pages[$slug]['title']);
            }
            $items[] = ['slug' => $slug, 'label' => $label, 'order' => $order, 'children' => []];
        }
        usort($items, fn($a, $b) => $a['order'] <=> $b['order']);
        $menus[$pos] = $items;
    }
    if (write_menus($menus)) {
        do_action('menus_saved', $menus);
        flash('success', t('menus_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    redirect(url('admin/menus'));
}

function handle_admin_settings_get(): void
{
    require_role('admin');
    render(theme_path('admin', 'settings'), [
        'settings' => read_settings(),
        'menus' => read_menus(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_settings_save(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/settings'));
        return;
    }
    require_csrf();
    $current = read_settings();
    $settings = $current;
    $settings['site_title'] = trim((string)($_POST['site_title'] ?? $current['site_title']));
    $settings['home_slug'] = trim((string)($_POST['home_slug'] ?? $current['home_slug']));
    $theme = trim((string)($_POST['theme'] ?? $current['theme'] ?? 'default'));
    if ($theme !== '' && is_dir(ROOT . '/themes/' . $theme)) {
        $settings['theme'] = $theme;
    }
    $settings['sticky_header'] = isset($_POST['sticky_header']);
    // Seitenleiste im Frontend: global an/aus und Verhalten beim ersten Besuch.
    // Checkboxen ohne verstecktes Feld: fehlt der Wert, ist der Schalter aus.
    $settings['sidebar_enabled'] = isset($_POST['sidebar_enabled']);
    // Solange die Seitenleiste aus ist, ist der zweite Schalter ausgegraut und
    // wird nicht mitgeschickt; sein Wert bleibt dann erhalten.
    $settings['sidebar_auto_open'] = $settings['sidebar_enabled']
        ? isset($_POST['sidebar_auto_open'])
        : !empty($current['sidebar_auto_open']);
    // Breite der Frontend-Seitenleiste; begrenzt, damit das Layout nicht kippt.
    $sidebarWidth = (int)($_POST['sidebar_width'] ?? $current['sidebar_width'] ?? 250);
    $settings['sidebar_width'] = max(160, min(480, $sidebarWidth));
    // Breite der Textspalte (article.page) im Frontend; begrenzt, damit sie
    // lesbar bleibt und auf keinen Fall breiter als ein sehr grosser Monitor.
    $pageWidth = (int)($_POST['page_width'] ?? $current['page_width'] ?? 1169);
    $settings['page_width'] = max(320, min(2400, $pageWidth));
    $palette = trim((string)($_POST['palette'] ?? $current['palette'] ?? 'pergament'));
    if (array_key_exists($palette, available_palettes())) {
        $settings['palette'] = $palette;
    }
    // Vorlage der eigenen Welt (nie "eigene" selbst, sonst gibt es keine Basis).
    $base = trim((string)($_POST['custom_base'] ?? $current['custom_base'] ?? 'pergament'));
    $settings['custom_base'] = array_key_exists($base, built_in_palettes()) ? $base : 'pergament';
    // Der Modus wird ueber Session/Cookie geschaltet; der gespeicherte Wert
    // bleibt der Default und darf hier nicht durch ein fehlendes Feld
    // zurueckgesetzt werden.
    foreach (['custom_light', 'custom_dark'] as $group) {
        $out = [];
        $posted = $_POST[$group] ?? [];
        if (is_array($posted)) {
            foreach ($posted as $key => $val) {
                $key = (string)$key;
                $val = trim((string)$val);
                if (array_key_exists($key, custom_color_keys())
                    && preg_match('/^#[0-9a-fA-F]{6}$/', $val)
                    && strtolower($val) !== '#888888') {
                    $out[$key] = $val;
                }
            }
        }
        $settings[$group] = $out;
    }
    $settings['bg_light'] = trim((string)($_POST['bg_light'] ?? $current['bg_light'] ?? ''));
    $settings['bg_light_opacity'] = max(0, min(100, (int)($_POST['bg_light_opacity'] ?? $current['bg_light_opacity'] ?? 100)));
    $settings['bg_dark'] = trim((string)($_POST['bg_dark'] ?? $current['bg_dark'] ?? ''));
    $settings['bg_dark_opacity'] = max(0, min(100, (int)($_POST['bg_dark_opacity'] ?? $current['bg_dark_opacity'] ?? 100)));
    if ($settings['home_slug'] === '' || !valid_slug($settings['home_slug'])) {
        $settings['home_slug'] = $current['home_slug'];
    }
    if (write_settings($settings)) {
        do_action('settings_saved', $settings);
        flash('success', t('settings_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    redirect(url('admin/settings'));
}

function handle_upload(): void
{
    $ajax = !empty($_GET['ajax']) || !empty($_POST['ajax']);
    if (!is_post()) {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        redirect(url('admin'));
        return;
    }
    require_csrf();
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Keine Datei.']);
            exit;
        }
        flash('error', t('no_file'));
        redirect(url('admin'));
        return;
    }
    $file = $_FILES['file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['error' => 'Upload-Fehler.']); exit; }
        flash('error', t('upload_error'));
        redirect(url('admin'));
        return;
    }
    $maxSize = 5 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxSize) {
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['error' => 'Datei zu groß (max 5 MB).']); exit; }
        flash('error', t('file_too_large'));
        redirect(url('admin'));
        return;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['error' => 'Dateityp nicht erlaubt.']); exit; }
        flash('error', t('file_type_not_allowed'));
        redirect(url('admin'));
        return;
    }
    $ext = $allowed[$mime];
    $uploadDir = DATA_DIR . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Gleiche Bilder nicht doppelt ablegen: Hash mit vorhandenen Uploads
    // vergleichen und bei Treffer deren Dateinamen weiterverwenden.
    $hash = hash_file('sha256', $file['tmp_name']);
    $name = '';
    $reused = false;
    if ($hash !== false) {
        foreach (glob($uploadDir . '/*') ?: [] as $existing) {
            if (!is_file($existing) || filesize($existing) !== ($file['size'] ?? 0)) {
                continue;
            }
            if (hash_file('sha256', $existing) === $hash) {
                $name = basename($existing);
                $reused = true;
                break;
            }
        }
    }
    if (!$reused) {
        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $name)) {
            if ($ajax) { header('Content-Type: application/json'); echo json_encode(['error' => t('save_failed')]); exit; }
            flash('error', t('save_failed'));
            redirect(url('admin'));
            return;
        }
    }

    $location = url('data/uploads/' . $name);
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['location' => $location]);
        exit;
    }
    flash('success', ($reused ? t('upload_duplicate') : t('upload_ok')) . ' ' . $name);
    redirect(url('admin'));
}

function handle_admin_backup(): void
{
    require_role('admin');
    if (!class_exists('ZipArchive')) {
        flash('error', t('zip_unavailable'));
        redirect(url('admin'));
        return;
    }
    $stamp = date('Y-m-d-His');
    $zipPath = sys_get_temp_dir() . '/wikiwise-backup-' . $stamp . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        flash('error', t('backup_failed_create'));
        redirect(url('admin'));
        return;
    }
    $root = DATA_DIR;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            $zip->addFile($file->getPathname(), 'data/' . $relative);
        }
    }
    $zip->close();
    if (!is_file($zipPath)) {
        flash('error', t('backup_failed'));
        redirect(url('admin'));
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="wikiwise-backup-' . $stamp . '.zip"');
    header('Content-Length: ' . filesize($zipPath));
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

function handle_admin_menu_order(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Method not allowed']);
        exit;
    }
    require_csrf();
    $order = $_POST['order'] ?? [];
    if (!is_array($order)) {
        $order = [];
    }
    $pages = read_pages();
    // Build children map (all pages)
    $children = [];
    foreach ($pages as $slug => $p) {
        $parent = $p['parent'] ?? null;
        if ($parent !== null && $parent !== '') {
            $children[$parent][] = $slug;
        }
    }
    $i = 0;
    $assign = function ($slug) use (&$pages, &$children, &$i, &$assign) {
        if (!isset($pages[$slug])) {
            return;
        }
        $pages[$slug]['order'] = $i;
        $i += 10;
        foreach ($children[$slug] ?? [] as $child) {
            $assign($child);
        }
    };
    foreach ($order as $slug) {
        $slug = (string)$slug;
        $assign($slug);
    }
    write_pages($pages);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}

function handle_admin_page_tree(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Method not allowed']);
        exit;
    }
    require_csrf();
    $pages = read_pages();
    $order = $_POST['order'] ?? [];
    $parents = $_POST['parent'] ?? [];
    if (!is_array($order)) {
        $order = [];
    }
    if (!is_array($parents)) {
        $parents = [];
    }

    // Elternverweise aus dem Formular uebernehmen, aber nur gueltige Ziele.
    $newParents = [];
    foreach ($pages as $slug => $p) {
        $newParents[$slug] = (string)($p['parent'] ?? '');
    }
    foreach ($parents as $slug => $parent) {
        $slug = (string)$slug;
        $parent = trim((string)$parent);
        if (!isset($pages[$slug])) {
            continue;
        }
        if ($parent !== '' && !isset($pages[$parent])) {
            continue;
        }
        if ($parent === $slug) {
            continue;
        }
        $newParents[$slug] = $parent;
    }

    // Ein Kreis wuerde die Baumansicht unendlich tief machen - lieber
    // garnichts schreiben als eine kaputte Hierarchie.
    foreach ($newParents as $slug => $parent) {
        $seen = [$slug => true];
        while ($parent !== '') {
            if (isset($seen[$parent])) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'error' => 'cycle']);
                exit;
            }
            $seen[$parent] = true;
            $parent = $newParents[$parent] ?? '';
        }
    }

    $sequence = [];
    $used = [];
    foreach ($order as $slug) {
        $slug = (string)$slug;
        if (isset($pages[$slug]) && !isset($used[$slug])) {
            $sequence[] = $slug;
            $used[$slug] = true;
        }
    }
    // Seiten, die das Formular nicht geschickt hat, hinten anhaengen.
    foreach ($pages as $slug => $p) {
        if (!isset($used[$slug])) {
            $sequence[] = (string)$slug;
        }
    }
    foreach ($sequence as $i => $slug) {
        $pages[$slug]['parent'] = $newParents[$slug] === '' ? null : $newParents[$slug];
        $pages[$slug]['order'] = $i;
    }
    $ok = write_pages($pages);
    if ($ok) {
        do_action('pages_reordered', $pages);
    }
    header('Content-Type: application/json');
    echo json_encode(['ok' => $ok]);
    exit;
}

function handle_admin_backup_full(): void
{
    set_time_limit(300);
    ignore_user_abort(true);
    require_role('admin');
    if (!class_exists('ZipArchive')) {
        flash('error', t('zip_unavailable'));
        redirect(url('admin'));
        return;
    }
    $stamp = date('Y-m-d-His');
    $zipPath = sys_get_temp_dir() . '/wikiwise-full-backup-' . $stamp . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        flash('error', t('backup_failed_create'));
        redirect(url('admin'));
        return;
    }
    $root = ROOT;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    $count = 0;
    try {
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relative = substr($file->getPathname(), strlen($root) + 1);
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
                $zip->addFile($file->getPathname(), $relative);
                $count++;
            }
        }
    } catch (Throwable $e) {
        // ignore
    }
    $zip->close();
    if (!is_file($zipPath)) {
        flash('error', t('backup_failed'));
        redirect(url('admin'));
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="wikiwise-full-backup-' . $stamp . '.zip"');
    header('Content-Length: ' . filesize($zipPath));
    readfile($zipPath);
    flush();
    @unlink($zipPath);
    exit;
}
