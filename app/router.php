<?php
declare(strict_types=1);

$path = request_path();

// Dark mode toggle (auch vor der Installation erreichbar)
if ($path === '/theme/mode') {
    // Ist der Umschalter aus, ist der Modus fest auf den Standard-Modus
    // gestellt: weder ein direkter Link noch ein alter Cookie/Sitzungswert
    // darf daran etwas ändern. Alte Merker werden dabei verworfen.
    if (dark_mode_locked(read_settings())) {
        unset($_SESSION['dark_mode']);
        setcookie('ww_dark', '', time() - 3600, '/');
        redirect_after_theme_switch();
        exit;
    }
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
    // „redirect“ kommt aus dem Admin-Layout (auch von Installation und Login,
    // wo es noch keine Frontend-Seiten gibt) und nennt die Seite, auf der man
    // bleibt. Nur interne Admin-Pfade erlauben – kein offenes Redirect.
    $back = ltrim((string)($_GET['redirect'] ?? ''), '/');
    if ($back !== '' && preg_match('~^admin(?:/[a-z0-9_-]+)*/?$~i', $back)) {
        $_SESSION['lang'] = $to;
        setcookie('ww_lang', $to, time() + 365 * 24 * 3600, '/');
        redirect(url($back));
        exit;
    }

    $pages = read_pages();
    $redirectSlug = null;
    if ($from !== '' && isset($pages[$from])) {
        $redirectSlug = translation_target_for_lang($pages, $from, $to);
    }
    if ($redirectSlug === null && translation_fallback_enabled()) {
        // Fallback-Kette: Ersatzsprache zuerst (z. B. Englisch), dann die
        // Standardsprache – dieselbe Seite, wenn moeglich, sonst deren
        // Startseite, zuletzt die Ausgangsseite mit Hinweis-Balken.
        if ($from !== '' && isset($pages[$from]) && function_exists('translation_fallback_target')) {
            $redirectSlug = translation_fallback_target($pages, $from, $to);
        }
        if ($redirectSlug === null) {
            $redirectSlug = home_slug_for_lang($to, $pages);
            foreach (translation_fallback_chain($to) as $code) {
                if ($redirectSlug === null) {
                    $redirectSlug = home_slug_for_lang($code, $pages);
                }
            }
            if ($redirectSlug === null && $from !== '' && isset($pages[$from]) && page_is_published($pages[$from])) {
                // Letzte Stufe: auf dem Inhalt bleiben, Hinweis-Balken zeigt es.
                $redirectSlug = $from;
            }
        }
    } elseif ($redirectSlug === null) {
        $redirectSlug = home_slug_for_lang($to, $pages);
    }

    // Gibt es in der Zielsprache keine Seite, bleibt die Sprache unveraendert.
    // Sonst waeren Oberflaeche und angezeigte Seite dauerhaft unterschiedlich.
    // Ist der Fluss aus, zaehlt view=fluss nicht: die Sprachwahl bleibt dann
    // auf der uebersetzten Seite bzw. der Startseite statt in ein 404 zu laufen.
    $riverView = $view === 'fluss' && river_enabled();
    if ($redirectSlug === null || !isset($pages[$redirectSlug])) {
        flash('error', t('lang_unavailable'));
        if ($riverView) {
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
    if ($riverView) {
        $tag = trim((string)($_GET['tag'] ?? ''));
        $keep = '';
        if ($tag !== '' && frontend_tags_enabled()) {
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

    // Aus der Suche heraus bleibt man in der Suche und nimmt den Begriff mit.
    if ($view === 'suche') {
        $q = trim((string)($_GET['q'] ?? ''));
        redirect(url(search_path_for($to) . ($q !== '' ? '?q=' . rawurlencode($q) : '')));
        exit;
    }

    redirect(url($redirectSlug));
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
            // Haeufigste Ursache fuer eine scheiternde Installation: data/ ist
            // fuer den Webserver nicht beschreibbar. Das vorab pruefen, statt
            // nur "Benutzer konnte nicht angelegt werden" zu melden.
            if (empty($errors) && !is_writable(DATA_DIR)) {
                $errors[] = t('install_data_not_writable');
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

                // Optional: direkt mit Demo-Inhalten starten. Die Demo bringt
                // Seiten, Menues, Marke und Aussehen mit; Benutzerkonten
                // bleiben unangetastet, der frische Stand wird vorher als
                // Snapshot gesichert. Quelle: hochgeladene Datei oder eine
                // der mitgelieferten Demos aus dem Ordner demos/.
                $demoNote = '';
                $demoError = '';
                $source = demo_pick_source(
                    $_FILES['demo'] ?? null,
                    (string)($_POST['demo_choice'] ?? '')
                );
                if (isset($source['error'])) {
                    $demoError = sprintf(
                        t('install_demo_failed'),
                        $source['error'] === 'library_not_demo'
                            ? t('demo_err_library_not_demo')
                            : t('demo_err_library')
                    );
                } elseif (!empty($source['upload']) || isset($source['path'])) {
                    set_time_limit(300);
                    $import = !empty($source['upload'])
                        ? backup_restore_uploaded_file($source['file'], true)
                        : backup_restore_from_zip((string)$source['path'], true);
                    if (!empty($import['ok'])) {
                        $demoTitle = trim((string)($import['demo_title'] ?? ''));
                        $demoNote = $demoTitle !== ''
                            ? sprintf(t('install_demo_ok_title'), $demoTitle)
                            : t('install_demo_ok');
                    } else {
                        $demoError = sprintf(
                            t('install_demo_failed'),
                            admin_backup_error_message((string)($import['error'] ?? ''))
                        );
                    }
                }
                flash('success', $demoNote !== '' ? t('install_done') . ' ' . $demoNote : t('install_done'));
                if ($demoError !== '') {
                    flash('error', $demoError);
                }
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

// robots.txt: sagt Crawlern, was sie nicht brauchen (Verwaltung, Vorschau,
// Suche, Umschalter). Liegt bewusst vor der Offline-Sperre – die Datei muss
// auch dann erreichbar sein, wenn sie "alles sperren" meldet.
if ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    seo_cache_headers();
    echo seo_robots_txt();
    exit;
}

// sitemap.xml: alle veroeffentlichten Seiten, bei jedem Abruf frisch gebaut.
// Bewusst vor der Offline-Sperre, damit sie auch dann antwortet (dann leer).
if ($path === '/sitemap.xml') {
    seo_send_sitemap();
    exit;
}

// RSS-/Atom-Feed: veroeffentlichte Seiten einer Sprache, bei jedem Abruf
// frisch gebaut. Ausgeschaltet (Einstellungen -> Extras) gibt es die Adressen
// nicht. Bewusst vor der Offline-Sperre wie die Sitemap – dann bleibt der
// Feed leer statt 503.
if ($path === '/feed.xml' || $path === '/atom.xml') {
    if (!feed_enabled()) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => read_settings(), 'menus' => read_menus()], theme_path('site', 'layout'));
        exit;
    }
    feed_send($path === '/atom.xml' ? 'atom' : 'rss');
    exit;
}

// Offline-Modus: Frontend fuer Besucher sperren. Admin, Login und
// Einstellungen bleiben erreichbar; angemeldete Nutzer sehen die Seite
// weiterhin als Vorschau, damit sie offline gefahrlos bearbeitet werden kann.
$publicSettings = read_settings();
$isAdminPath = $path === '/admin' || strpos($path, '/admin/') === 0;
if (!empty($publicSettings['site_offline']) && !is_logged_in() && !$isAdminPath) {
    http_response_code(503);
    header('Retry-After: 3600');
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex');
    render(theme_path('site', 'offline'), [
        'settings' => $publicSettings,
        'menus' => read_menus(),
        'siteOfflineView' => true,
    ], theme_path('site', 'layout'));
    exit;
}

// Fluss: alle veroeffentlichten Seiten der aktuellen Sprache hintereinander,
// in der Reihenfolge des Seitenbaums (wie die Menuepunkte).
if ($path === '/fluss') {
    show_river();
    exit;
}

// Vorschau-Link: zeigt eine Seite auch als Entwurf, wenn der Schluessel passt.
// Der Link entsteht im Editor; ohne gueltigen Schluessel bleibt es bei 404.
if (preg_match('#^/vorschau/([a-z0-9][a-z0-9-]*)/?$#', $path, $m)) {
    show_preview($m[1]);
    exit;
}

// Suche: /suche (deutsch) und /search (englisch) sind gleichwertig. Der Pfad
// steht vor der generischen Seiten-Weiterleitung, damit eine Seite mit dem
// Slug "suche" nicht die Suche ueberschreibt (und umgekehrt).
if ($path === '/suche' || $path === '/search') {
    show_search(trim($path, '/'));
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
        // Umbenannte Seite? Dann dauerhaft auf die neue Adresse (301),
        // bevor die 404-Seite greift.
        send_page_redirect($slug);
        show_page($slug);
        exit;
    }
}

// Admin routes
if ($path === '/puzzle/refresh') {
    puzzle_handle_refresh();
    exit;
}

if ($path === '/admin/login') {
    if (is_logged_in()) {
        redirect(url('admin'));
        exit;
    }
    if (is_post()) {
        require_csrf();
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ipHash = login_ip_hash();
        // Nur Fehlversuche zaehlen. Frueher lief der Zaehler vor der Pruefung,
        // dadurch sperrten sich auch fuenf erfolgreiche Anmeldungen aus.
        if (login_is_blocked($ipHash)) {
            login_log_add($username, 'blocked');
            flash('error', t('too_many_attempts'));
            redirect(url('admin/login'));
            exit;
        }
        if (puzzle_enabled('login') && !puzzle_verify('login')) {
            flash('error', t('puzzle_error'));
            redirect(url('admin/login'));
            exit;
        }
        $loginError = null;
        if (login_user($username, $password, $loginError)) {
            if ($loginError === '2fa') {
                // Passwort stimmt, zweiter Faktor fehlt noch.
                twofa_begin($username, !empty($_POST['remember']));
                redirect(url('admin/login/2fa'));
                exit;
            }
            if (!empty($_POST['remember']) && remember_enabled()) {
                remember_issue($username);
            } else {
                remember_clear_current();
            }
            login_clear_failures($ipHash);
            login_log_add($username, 'ok');
            flash('success', sprintf(t('welcome_user'), $username));
            redirect(url('admin'));
            exit;
        }
        login_record_failure($ipHash);
        login_log_add($username, $loginError === 'locked' ? 'locked' : 'fail');
        flash('error', $loginError === 'locked' ? t('account_locked') : t('invalid_credentials'));
        redirect(url('admin/login'));
        exit;
    }
    render(theme_path('admin', 'login'), ['settings' => read_settings()], theme_path('admin', 'layout'));
    exit;
}

if ($path === '/admin/login/2fa') {
    if (is_logged_in()) {
        redirect(url('admin'));
        exit;
    }
    $pending = twofa_pending();
    if ($pending === null) {
        flash('error', t('twofa_session_expired'));
        redirect(url('admin/login'));
        exit;
    }
    $pendingUser = (string)$pending['user'];
    $status = twofa_status($pendingUser);
    if (is_post()) {
        require_csrf();
        $ipHash = login_ip_hash();
        if (login_is_blocked($ipHash)) {
            login_log_add($pendingUser, 'blocked');
            twofa_forget();
            flash('error', t('too_many_attempts'));
            redirect(url('admin/login'));
            exit;
        }
        $action = (string)($_POST['action'] ?? 'verify');
        if ($action === 'mail') {
            $send = twofa_send_mail_code($pendingUser);
            if (!empty($send['ok'])) {
                flash('success', t('twofa_mail_sent'));
            } else {
                flash('error', $send['error'] === 'no_email' ? t('twofa_no_email') : t('twofa_mail_failed'));
            }
            redirect(url('admin/login/2fa'));
            exit;
        }
        $code = trim((string)($_POST['code'] ?? ''));
        $result = twofa_verify_code($pendingUser, $code);
        if ($result === 'ok') {
            $rememberWanted = !empty($pending['remember']);
            twofa_forget();
            twofa_start_session($pendingUser);
            if ($rememberWanted && remember_enabled() && !twofa_enabled_for($pendingUser)) {
                remember_issue($pendingUser);
            } else {
                remember_clear_current();
            }
            login_clear_failures($ipHash);
            login_log_add($pendingUser, 'ok');
            flash('success', sprintf(t('welcome_user'), $pendingUser));
            redirect(url('admin'));
            exit;
        }
        $tooMany = twofa_register_attempt();
        login_record_failure($ipHash);
        login_log_add($pendingUser, 'fail');
        if ($tooMany) {
            twofa_forget();
            flash('error', t('twofa_too_many'));
            redirect(url('admin/login'));
            exit;
        }
        flash('error', $result === 'expired' ? t('twofa_code_expired') : t('twofa_code_invalid'));
        redirect(url('admin/login/2fa'));
        exit;
    }
    render(theme_path('admin', 'login-2fa'), [
        'settings' => read_settings(),
        'pending_user' => $pendingUser,
        'twofa_status' => $status,
        'attempts_left' => max(0, WW_2FA_MAX_ATTEMPTS - (int)($pending['attempts'] ?? 0)),
    ], theme_path('admin', 'layout'));
    exit;
}

if ($path === '/admin/logout') {
    $logoutMsg = t('logged_out');
    logout_user();
    session_start();
    session_regenerate_id(true);
    flash('success', $logoutMsg);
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
    if ($sub === 'pages/duplicate') {
        handle_admin_page_duplicate();
        exit;
    }
    if ($sub === 'pages/import') {
        handle_admin_page_markdown_import();
        exit;
    }
    if ($sub === 'pages/export') {
        handle_admin_page_markdown_export();
        exit;
    }
    if ($sub === 'pages/delete') {
        handle_admin_page_delete();
        exit;
    }
    if ($sub === 'redirects/delete') {
        handle_admin_redirect_delete();
        exit;
    }
    if ($sub === 'pages/preview') {
        handle_admin_page_preview_link();
        exit;
    }
    if ($sub === 'pages/revisions') {
        handle_admin_page_revisions();
        exit;
    }
    if ($sub === 'pages/revisions/preview') {
        handle_admin_page_revision_preview();
        exit;
    }
    if ($sub === 'pages/revisions-limit') {
        handle_admin_pages_revisions_limit();
        exit;
    }
    if ($sub === 'pages/revisions/restore') {
        handle_admin_page_revision_restore();
        exit;
    }
    if ($sub === 'translations') {
        handle_admin_translations();
        exit;
    }
    if ($sub === 'tags') {
        handle_admin_tags();
        exit;
    }
    if ($sub === 'tags/rename') {
        handle_admin_tags_rename();
        exit;
    }
    if ($sub === 'tags/delete') {
        handle_admin_tags_delete();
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
    if ($sub === 'users/lock') {
        handle_admin_user_lock();
        exit;
    }
    if ($sub === 'users/delete') {
        handle_admin_user_delete();
        exit;
    }
    if ($sub === 'users/2fa-reset') {
        handle_admin_user_2fa_reset();
        exit;
    }
    if ($sub === '2fa') {
        handle_admin_2fa();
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
    if ($sub === 'security') {
        handle_admin_security();
        exit;
    }
    if ($sub === 'security/clear') {
        handle_admin_security_clear();
        exit;
    }
    if ($sub === 'security/remember') {
        handle_admin_security_remember();
        exit;
    }
    if ($sub === 'security/revoke-remember') {
        handle_admin_security_revoke_remember();
        exit;
    }
    if ($sub === 'security/puzzle') {
        handle_admin_security_puzzle();
        exit;
    }
    if ($sub === 'stats') {
        handle_admin_stats();
        exit;
    }
    if ($sub === 'stats/clear') {
        handle_admin_stats_clear();
        exit;
    }
    if ($sub === 'update') {
        handle_admin_update();
        exit;
    }
    if ($sub === 'update/check') {
        handle_admin_update_check();
        exit;
    }
    if ($sub === 'update/run') {
        handle_admin_update_run();
        exit;
    }
    if ($sub === 'update/backup-delete') {
        handle_admin_update_backup_delete();
        exit;
    }
    if ($sub === 'theme-builder') {
        handle_admin_themebuilder();
        exit;
    }
    if ($sub === 'backups') {
        handle_admin_backups();
        exit;
    }
    if ($sub === 'backups/snapshot') {
        handle_admin_backup_snapshot();
        exit;
    }
    if ($sub === 'backups/restore') {
        handle_admin_backup_restore();
        exit;
    }
    if ($sub === 'backups/restore-upload') {
        handle_admin_backup_restore_upload();
        exit;
    }
    if ($sub === 'backups/delete') {
        handle_admin_backup_delete();
        exit;
    }
    if ($sub === 'backups/download') {
        handle_admin_backup_snapshot_download();
        exit;
    }
    if ($sub === 'backups/demo-export') {
        handle_admin_demo_export();
        exit;
    }
    if ($sub === 'backups/readme-sync') {
        handle_admin_demo_readme_sync();
        exit;
    }
    if ($sub === 'demo-import') {
        handle_admin_demo_import();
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
    // Galerie-Bilder aus dem Editor: eigene Grenzen (1920 x 1080, kleine
    // Dateien), damit im Seiteninhalt keine 8-MB-Fotos landen.
    if ($sub === 'gallery/upload') {
        gallery_handle_upload();
        exit;
    }
    if ($sub === 'gallery/folder/create') {
        gallery_handle_folder_create();
        exit;
    }
    if ($sub === 'gallery/folder/delete') {
        gallery_handle_folder_delete();
        exit;
    }
    if ($sub === 'gallery/folder/rename') {
        gallery_handle_folder_rename();
        exit;
    }
    if ($sub === 'files') {
        handle_admin_files();
        exit;
    }
    if ($sub === 'files/upload') {
        handle_admin_files_upload();
        exit;
    }
    if ($sub === 'files/folder-create') {
        handle_admin_files_folder_create();
        exit;
    }
    if ($sub === 'files/folder-rename') {
        handle_admin_files_folder_rename();
        exit;
    }
    if ($sub === 'files/folder-delete') {
        handle_admin_files_folder_delete();
        exit;
    }
    if ($sub === 'files/gallery/folder-create') {
        handle_admin_files_gallery_folder_create();
        exit;
    }
    if ($sub === 'files/gallery/folder-rename') {
        handle_admin_files_gallery_folder_rename();
        exit;
    }
    if ($sub === 'files/gallery/folder-delete') {
        handle_admin_files_gallery_folder_delete();
        exit;
    }
    if ($sub === 'files/gallery/delete') {
        handle_admin_files_gallery_delete();
        exit;
    }
    if ($sub === 'files/rename') {
        handle_admin_files_rename();
        exit;
    }
    if ($sub === 'files/gallery/rename') {
        handle_admin_files_gallery_rename();
        exit;
    }
    if ($sub === 'files/copy') {
        handle_admin_files_copy();
        exit;
    }
    if ($sub === 'files/move') {
        handle_admin_files_move();
        exit;
    }
    if ($sub === 'files/gallery/copy') {
        handle_admin_files_gallery_copy();
        exit;
    }
    if ($sub === 'files/gallery/move') {
        handle_admin_files_gallery_move();
        exit;
    }
    if ($sub === 'size/refresh') {
        handle_admin_size_refresh();
        exit;
    }
    if ($sub === 'messages') {
        handle_admin_messages();
        exit;
    }
    if ($sub === 'messages/view') {
        handle_admin_messages_view();
        exit;
    }
    if ($sub === 'messages/reply') {
        handle_admin_messages_reply();
        exit;
    }
    if ($sub === 'messages/export') {
        handle_admin_messages_export();
        exit;
    }
    if ($sub === 'messages/action') {
        handle_admin_messages_action();
        exit;
    }
    if ($sub === 'files/delete') {
        handle_admin_files_delete();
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
    if ($sub === 'dashboard-cards') {
        handle_admin_dashboard_cards();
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
    // Geplante Seiten sind bis zum Stichtag ebenfalls nicht oeffentlich,
    // zeitlich zurueckgestellte ebenso – fuer Angemeldete bleiben sie sichtbar.
    if (!page_is_publicly_visible($page, $pages) && !is_logged_in()) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings], theme_path('site', 'layout'));
        return;
    }
    $menus = read_menus();
    // Systemseiten: Die Kontaktseite ist eine echte Seite, damit Menues und
    // Sprachumschalter ohne Sonderweg funktionieren – nur die Ausgabe kommt
    // aus einem anderen Template, das Formular unter dem Inhalt ergaenzt.
    if ((string)($page['system'] ?? '') === WW_CONTACT_SYSTEM) {
        if (!contact_enabled()) {
            http_response_code(404);
            render(theme_path('site', '404'), ['settings' => $settings, 'menus' => $menus], theme_path('site', 'layout'));
            return;
        }
        if (is_post()) {
            contact_handle_submit($page);
            return; // contact_handle_submit() leitet weiter.
        }
        stats_record_view($slug, $settings);
        $pageTheme = page_theme_for_page($page);
        render(theme_path('site', 'contact', $pageTheme), [
            'page' => $page,
            'settings' => $settings,
            'menus' => $menus,
        ], theme_path('site', 'layout', $pageTheme));
        return;
    }
    stats_record_view($slug, $settings);
    $pageTheme = page_theme_for_page($page);
    render(theme_path('site', 'page', $pageTheme), [
        'page' => $page,
        'settings' => $settings,
        'menus' => $menus,
    ], theme_path('site', 'layout', $pageTheme));
}

/**
 * Seite über einen Vorschau-Link zeigen. Bewusst ohne Statusprüfung – genau
 * das ist der Zweck –, aber nur mit passendem Schlüssel, ohne Suchmaschinen
 * (`noindex`) und ohne Zwischenspeicher.
 */
function show_preview(string $slug): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, max-age=0');
    $settings = read_settings();
    $pages = read_pages();
    $page = $pages[$slug] ?? null;
    $given = (string)($_GET['t'] ?? '');
    if (!is_array($page) || !preview_token_matches($slug, $given)) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings], theme_path('site', 'layout'));
        return;
    }
    // Formulare (Kontaktseite) werden in der Vorschau nicht abgeschickt: Sonst
    // verschickte ein Test am Entwurf schon echte Mails.
    if (is_post()) {
        redirect(url('vorschau/' . rawurlencode($slug) . '?t=' . rawurlencode($given)));
        return;
    }
    $menus = read_menus();
    $data = [
        'page' => $page,
        'settings' => $settings,
        'menus' => $menus,
        'previewMode' => true,
        'previewSlug' => $slug,
    ];
    $pageTheme = page_theme_for_page($page);
    if ((string)($page['system'] ?? '') === WW_CONTACT_SYSTEM && contact_enabled()) {
        render(theme_path('site', 'contact', $pageTheme), $data, theme_path('site', 'layout', $pageTheme));
        return;
    }
    render(theme_path('site', 'page', $pageTheme), $data, theme_path('site', 'layout', $pageTheme));
}

/**
 * Suche im Frontend.
 *
 * $slug ist der aufgerufene Pfad ("suche" oder "search"). Ist die Suche
 * abgeschaltet, gehoert der Pfad einer gleichnamigen Seite – so kann niemand
 * eine bestehende Seite durch die Routen-Regel verdecken.
 */
function show_search(string $slug = ''): void
{
    $settings = read_settings();
    $menus = read_menus();
    if (!search_enabled()) {
        $pages = read_pages();
        if ($slug !== '' && isset($pages[$slug]) && is_array($pages[$slug])) {
            show_page($slug);
            return;
        }
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings, 'menus' => $menus], theme_path('site', 'layout'));
        return;
    }
    $lang = current_lang();
    $query = trim((string)($_GET['q'] ?? ''));
    // Sehr lange Eingaben bringen keine besseren Treffer und kosten nur Zeit.
    $query = search_substr($query, 0, 120);
    $terms = search_terms($query);
    $candidates = search_candidates($lang);
    $results = $terms !== [] ? search_pages($candidates, $lang, $terms) : [];
    // Suchergebnisse gehoeren nicht in den Index: Sie entstehen aus einer
    // Eingabe und sind fuer Suchmaschinen nur eine leere Seite.
    header('X-Robots-Tag: noindex');
    // Live-Vorschlaege im Suchfeld: dieselbe Suche, nur als JSON und auf die
    // ersten Treffer gekuerzt. Der Ausschnitt ist wie auf der Suchseite
    // bereits escaped und mit <mark> versehen.
    if ((string)($_GET['format'] ?? '') === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $suggestions = [];
        foreach (array_slice($results, 0, 6) as $result) {
            $suggestionTitle = trim((string)($result['display_title'] ?? $result['title'] ?? ''));
            if ($suggestionTitle === '') {
                $suggestionTitle = (string)($result['title'] ?? '');
            }
            $suggestions[] = [
                'title' => $suggestionTitle,
                'url' => (string)($result['url'] ?? ''),
                'excerpt' => (string)($result['excerpt'] ?? ''),
            ];
        }
        echo json_encode([
            'query' => $query,
            'results' => $suggestions,
            'total' => count($results),
            'allUrl' => search_url($query),
            'allLabel' => t('search_all_results'),
            'emptyLabel' => t('search_suggest_empty'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return;
    }
    // Treffer in anderen Sprachen: Wer auf Deutsch sucht, waehrend die
    // Information nur auf Englisch steht, soll das sehen und wechseln koennen.
    $otherHits = [];
    if ($terms !== [] && $results === []) {
        foreach (available_langs() as $other) {
            $other = (string)$other;
            if ($other === $lang) {
                continue;
            }
            $count = count(search_pages(search_candidates($other), $other, $terms, 500));
            if ($count > 0) {
                $otherHits[$other] = $count;
            }
        }
    }
    render(theme_path('site', 'search'), [
        'settings' => $settings,
        'menus' => $menus,
        'searchQuery' => $query,
        'searchTerms' => $terms,
        'searchResults' => $results,
        'searchTotal' => count($candidates),
        'searchOtherHits' => $otherHits,
    ], theme_path('site', 'layout'));
}

function show_river(): void
{
    $settings = read_settings();
    if (!river_enabled($settings)) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings, 'menus' => read_menus()], theme_path('site', 'layout'));
        return;
    }
    $lang = current_lang();
    $published = [];
    $allRiverPages = read_pages();
    foreach ($allRiverPages as $slug => $p) {
        if (!is_array($p)) {
            continue;
        }
        if (!page_is_publicly_visible($p, $allRiverPages)) {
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
    // des ersten Vorkommens. Sind Schlagworte im Frontend aus, bleibt der
    // Filter leer und ein alter ?tag=-Parameter wird ignoriert.
    $riverAllTags = frontend_tags_enabled($settings) ? all_page_tags($published, $lang) : [];
    $riverTag = '';
    $tagParam = trim((string)($_GET['tag'] ?? ''));
    if ($riverAllTags !== [] && $tagParam !== '') {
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
    // Frische Update-Pruefung einmal ausloesen (gecacht: 1x/Stunde),
    // damit das Sidebar-Badge schon beim Betreten des Dashboards da
    // ist und nicht erst nach dem Klick auf Aktualisierung.
    if ((current_user()['role'] ?? '') === 'admin' && function_exists('update_check_on_dashboard')) {
        update_check_on_dashboard();
    }
    $pages = read_pages();
    $users = read_users();
    $settings = read_settings();

    $homeSlug = (string)($settings['home_slug'] ?? 'home');
    $adminLang = function_exists('current_lang') ? (string)current_lang() : (string)($settings['default_lang'] ?? 'de');
    if (function_exists('home_slug_for_lang')) {
        $langHome = home_slug_for_lang($adminLang, $pages);
        if (is_string($langHome) && $langHome !== '' && isset($pages[$langHome])) {
            $homeSlug = $langHome;
        }
    }
    $homePage = $pages[$homeSlug] ?? null;
    $homeTitle = is_array($homePage) && trim((string)($homePage['title'] ?? '')) !== ''
        ? (string)$homePage['title']
        : $homeSlug;

    $menuByLang = [];
    foreach (available_langs() as $l) {
        $menuByLang[(string)$l] = 0;
    }
    $menuTotal = 0;
    foreach ($pages as $p) {
        if (!is_array($p) || !page_is_published($p)) {
            continue;
        }
        $inMenu = !empty($p['show_in_header']) || !empty($p['show_in_sidebar']) || !empty($p['show_in_footer']);
        if (!$inMenu) {
            continue;
        }
        $lang = (string)($p['lang'] ?? ($settings['default_lang'] ?? 'de'));
        $menuByLang[$lang] = ($menuByLang[$lang] ?? 0) + 1;
        $menuTotal++;
    }

    $uploadCount = count(admin_files_entries());
    // Kontakt-Postfach: Karte nur, wenn die Funktion an ist oder Nachrichten
    // vorliegen. Die Zaehlung liest eine kleine JSON-Datei.
    $contactEnabled = function_exists('contact_enabled') && contact_enabled();
    $messageTotal = 0;
    $messageUnread = 0;
    $messageSpam = 0;
    if (function_exists('contact_message_count')) {
        $messageTotal = contact_message_count();
        $messageUnread = contact_message_count('new');
        $messageSpam = contact_message_count('spam');
    }
    // Installationsgroesse: aus dem Zwischenspeicher (10 Minuten), damit das
    // Dashboard nicht bei jedem Aufruf den ganzen Ordner durchlaeuft.
    $installSize = install_size();
    $snapshotCount = function_exists('backup_list_snapshots') ? count(backup_list_snapshots()) : 0;

    // Anmeldeprotokoll: nur fuer Admins. Gelesen wird die kleine
    // Protokolldatei, die ohnehin hoechstens 500 Eintraege haelt.
    $securityInfo = null;
    if ((current_user()['role'] ?? '') === 'admin' && function_exists('login_log_stats')) {
        $securityEntries = login_log_entries();
        $securityStats = login_log_stats($securityEntries);
        $securityInfo = [
            'fails_24h' => (int)($securityStats['fails_24h'] ?? 0),
            'last_ok' => is_array($securityStats['last_ok'] ?? null) ? $securityStats['last_ok'] : null,
            'blocked' => count(login_blocked_entries()),
            'total' => count($securityEntries),
        ];
    }

    // Besucherstatistik: nur fuer Admins, eine kleine JSON-Datei.
    $statsToday = 0;
    $statsMonth = 0;
    if ((current_user()['role'] ?? '') === 'admin') {
        $statsData = stats_read();
        $statsToday = stats_day_views($statsData, 0);
        $statsMonth = stats_recent_views($statsData, 30);
    }

    $serverInfo = null;
    if ((current_user()['role'] ?? '') === 'admin') {
        $freeBytes = @disk_free_space(DATA_DIR);
        $freeLabel = '';
        if (is_float($freeBytes) || is_int($freeBytes)) {
            $freeLabel = $freeBytes >= 1073741824
                ? number_format($freeBytes / 1073741824, 1, '.', '') . ' GB'
                : number_format($freeBytes / 1048576, 0, '.', '') . ' MB';
        }
        $effectiveUploadBytes = admin_files_effective_max_size(admin_files_config());
        $effectiveUploadMb = $effectiveUploadBytes > 0
            ? max(1, (int)floor($effectiveUploadBytes / 1048576))
            : 0;
        $serverInfo = [
            'php_version' => PHP_VERSION,
            'sapi' => PHP_SAPI,
            'php_ini' => (string)(php_ini_loaded_file() ?: '—'),
            'upload_max' => (string)ini_get('upload_max_filesize'),
            'post_max' => (string)ini_get('post_max_size'),
            'max_file_uploads' => (string)ini_get('max_file_uploads'),
            'effective_upload_mb' => $effectiveUploadMb,
            'memory_limit' => (string)ini_get('memory_limit'),
            'max_execution_time' => (string)ini_get('max_execution_time') . 's',
            'software' => (string)($_SERVER['SERVER_SOFTWARE'] ?? '—'),
            'https' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https',
            'extensions' => [
                'zip' => extension_loaded('zip') && class_exists('ZipArchive'),
                'fileinfo' => extension_loaded('fileinfo'),
                'mbstring' => extension_loaded('mbstring'),
                'dom' => extension_loaded('dom'),
                'gd' => extension_loaded('gd'),
            ],
            'data_writable' => is_writable(DATA_DIR),
            'uploads_writable' => is_writable(DATA_DIR . '/uploads'),
            'disk_free' => $freeLabel,
        ];
    }

    return [
        'contact_enabled' => $contactEnabled,
        'message_total' => $messageTotal,
        'message_unread' => $messageUnread,
        'message_spam' => $messageSpam,
        'page_count' => count($pages),
        'user_count' => count($users),
        'site_offline' => !empty($settings['site_offline']),
        'home_slug' => $homeSlug,
        'home_title' => $homeTitle,
        'menu_total' => $menuTotal,
        'menu_by_lang' => $menuByLang,
        'upload_count' => $uploadCount,
        'install_size' => $installSize,
        'snapshot_count' => $snapshotCount,
        'security_info' => $securityInfo,
        'stats_today' => $statsToday,
        'stats_30d' => $statsMonth,
        'server_info' => $serverInfo,
        'settings' => $settings,
        'dashboard_cards' => dashboard_cards_prefs((string)((current_user() ?? [])['username'] ?? '')),
        'recent' => array_slice($pages, 0, 5, true),
    ];
}

// ---------- admin handlers ----------
function handle_admin_pages_list(): void
{
    $allPages = read_pages();
    $sitemapEntries = seo_sitemap_entries($allPages);
    $sitemapStamp = 0;
    foreach ($sitemapEntries as $entry) {
        $stamp = $entry['lastmod'] !== null ? (int)strtotime((string)$entry['lastmod']) : 0;
        if ($stamp > $sitemapStamp) {
            $sitemapStamp = $stamp;
        }
    }
    // Seiten in deaktivierten Sprachen ausblenden (z. B. zurueckgebliebene
    // Kontakt-Systemseiten); sie tauchen erst wieder auf, wenn die Sprache
    // unter Einstellungen -> Sprachen aktiviert wird.
    $activeLangs = available_langs();
    $pages = [];
    foreach ($allPages as $slug => $p) {
        if (!in_array((string)($p['lang'] ?? 'de'), $activeLangs, true)) {
            continue;
        }
        $pages[$slug] = $p;
    }
    $revisionsUsage = revisions_usage();
    render(theme_path('admin', 'pages'), [
        'pages' => $pages,
        'settings' => read_settings(),
        'menus' => read_menus(),
        'redirects' => read_redirects(),
        'sitemapUrl' => url('sitemap.xml'),
        'sitemapCount' => count($sitemapEntries),
        'sitemapStamp' => $sitemapStamp > 0 ? $sitemapStamp : null,
        'revisionsLimit' => revisions_limit(),
        'revisionsCountAll' => (int)$revisionsUsage['count'],
        'revisionsSizeLabel' => admin_files_human_size((int)$revisionsUsage['bytes']),
    ], theme_path('admin', 'layout'));
}

/**
 * Eine gemerkte Weiterleitung wieder entfernen (z. B. wenn der Umzug ein
 * Versehen war). Die alte Adresse liefert danach wieder 404.
 */
function handle_admin_redirect_delete(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $from = strtolower(trim((string)($_POST['from'] ?? '')));
    $map = read_redirects();
    if ($from !== '' && isset($map[$from])) {
        unset($map[$from]);
        write_redirects($map);
        flash('success', t('redirect_removed'));
    } else {
        flash('error', t('redirect_not_found'));
    }
    redirect(url('admin/pages'));
}

function handle_admin_tags(): void
{
    $pages = read_pages();
    $lower = static fn(string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
    $groups = [];
    foreach ($pages as $slug => $p) {
        if (!is_array($p)) {
            continue;
        }
        $pageSlug = (string)($p['slug'] ?? $slug);
        $pageTitle = trim((string)($p['title'] ?? '')) !== '' ? (string)$p['title'] : $pageSlug;
        foreach (normalize_tags($p['tags'] ?? []) as $tag) {
            $key = $lower($tag);
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'name' => $tag,
                    'variants' => [],
                    'pages' => [],
                ];
            }
            $groups[$key]['variants'][$tag] = true;
            $groups[$key]['pages'][$pageSlug] = $pageTitle;
        }
    }
    $tagList = [];
    foreach ($groups as $g) {
        $variants = array_keys($g['variants']);
        $pageRefs = [];
        foreach ($g['pages'] as $s => $title) {
            $pageRefs[] = ['slug' => $s, 'title' => $title];
        }
        usort($pageRefs, fn(array $a, array $b): int => tag_sort_key($a['title']) <=> tag_sort_key($b['title']));
        $tagList[] = [
            'name' => $g['name'],
            'variants' => $variants,
            'pages' => $pageRefs,
        ];
    }
    usort($tagList, fn(array $a, array $b): int => tag_sort_key($a['name']) <=> tag_sort_key($b['name']));

    render(theme_path('admin', 'tags'), [
        'tags' => $tagList,
        'settings' => read_settings(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_tags_rename(): void
{
    if (!is_post()) {
        redirect(url('admin/tags'));
        return;
    }
    require_csrf();
    $oldTag = trim((string)($_POST['old_tag'] ?? ''));
    $newTagRaw = trim((string)($_POST['new_tag'] ?? ''));
    $replacementTags = normalize_tags($newTagRaw);
    if ($oldTag === '' || $replacementTags === []) {
        flash('error', t('tag_rename_empty'));
        redirect(url('admin/tags'));
        return;
    }

    $lower = static fn(string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
    $needle = $lower($oldTag);
    $pages = read_pages();
    $matched = 0;
    $updated = 0;
    $now = now_iso();

    foreach ($pages as $slug => $p) {
        if (!is_array($p)) {
            continue;
        }
        $origTags = normalize_tags($p['tags'] ?? []);
        $hasMatch = false;
        $rebuilt = [];
        foreach ($origTags as $tag) {
            if ($lower($tag) === $needle) {
                $hasMatch = true;
                foreach ($replacementTags as $rep) {
                    $rebuilt[] = $rep;
                }
            } else {
                $rebuilt[] = $tag;
            }
        }
        if (!$hasMatch) {
            continue;
        }
        $matched++;
        $newTags = normalize_tags($rebuilt);
        if ($newTags !== $origTags) {
            $pages[$slug]['tags'] = $newTags;
            $pages[$slug]['updated'] = $now;
            $updated++;
        }
    }

    if ($matched === 0) {
        flash('error', t('tag_not_found'));
    } elseif ($updated === 0) {
        flash('success', t('tag_rename_unchanged'));
    } else {
        write_pages($pages);
        flash('success', sprintf(t('tag_renamed'), $oldTag, implode(', ', $replacementTags), $updated));
    }
    redirect(url('admin/tags'));
}

function handle_admin_tags_delete(): void
{
    if (!is_post()) {
        redirect(url('admin/tags'));
        return;
    }
    require_csrf();
    $tagToRemove = trim((string)($_POST['tag'] ?? ''));
    if ($tagToRemove === '') {
        flash('error', t('tag_not_found'));
        redirect(url('admin/tags'));
        return;
    }

    $lower = static fn(string $v): string => function_exists('mb_strtolower') ? mb_strtolower($v, 'UTF-8') : strtolower($v);
    $needle = $lower($tagToRemove);
    $pages = read_pages();
    $updated = 0;
    $now = now_iso();

    foreach ($pages as $slug => $p) {
        if (!is_array($p)) {
            continue;
        }
        $origTags = normalize_tags($p['tags'] ?? []);
        $remaining = [];
        foreach ($origTags as $tag) {
            if ($lower($tag) !== $needle) {
                $remaining[] = $tag;
            }
        }
        if (count($remaining) !== count($origTags)) {
            $pages[$slug]['tags'] = $remaining;
            $pages[$slug]['updated'] = $now;
            $updated++;
        }
    }

    if ($updated === 0) {
        flash('error', t('tag_not_found'));
    } else {
        write_pages($pages);
        flash('success', sprintf(t('tag_deleted'), $tagToRemove, $updated));
    }
    redirect(url('admin/tags'));
}

function handle_admin_translations(): void
{
    $pages = read_pages();
    $langs = translation_all_langs($pages);
    $groups = translation_groups($pages, $langs);
    $stats = translation_lang_stats($groups, $langs);
    render(theme_path('admin', 'translations'), [
        'settings' => read_settings(),
        'langs' => $langs,
        'groups' => $groups,
        'stats' => $stats,
        'fallback_enabled' => translation_fallback_enabled(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_page_form(): void
{
    $slug = trim((string)($_GET['slug'] ?? ''));
    $pages = read_pages();
    $page = null;
    if ($slug !== '' && isset($pages[$slug])) {
        $page = $pages[$slug];
    } else {
        // Direktstart aus der Uebersetzungs-Uebersicht (?lang=fr&translate_from=ueber-uns):
        // Zielsprache und alle vorhandenen Verknuepfungen der Gruppe vorbelegen.
        $prefillLang = trim((string)($_GET['lang'] ?? ''));
        $fromSlug = trim((string)($_GET['translate_from'] ?? ''));
        if ($prefillLang !== '' || ($fromSlug !== '' && isset($pages[$fromSlug]))) {
            $prefillTranslations = [];
            $source = ($fromSlug !== '' && isset($pages[$fromSlug]) && is_array($pages[$fromSlug])) ? $pages[$fromSlug] : null;
            if ($source !== null) {
                $srcLang = (string)($source['lang'] ?? translation_default_lang());
                if ($srcLang !== '' && $srcLang !== $prefillLang) {
                    $prefillTranslations[$srcLang] = $fromSlug;
                }
                foreach (translation_groups($pages) as $g) {
                    if (isset($g['by_lang'][$srcLang]) && (string)($g['by_lang'][$srcLang]['slug'] ?? '') === $fromSlug) {
                        foreach ($g['by_lang'] as $gl => $gp) {
                            if ($gl !== $prefillLang && !empty($gp['slug'])) {
                                $prefillTranslations[$gl] = (string)$gp['slug'];
                            }
                        }
                        break;
                    }
                }
            }
            $page = [
                'slug' => '',
                'lang' => $prefillLang !== '' ? $prefillLang : translation_default_lang(),
                'translations' => $prefillTranslations,
                'show_in_header' => $source !== null ? !empty($source['show_in_header']) : true,
                'show_in_sidebar' => $source !== null ? !empty($source['show_in_sidebar']) : true,
                'show_in_footer' => $source !== null ? !empty($source['show_in_footer']) : false,
                'order' => $source !== null ? (int)($source['order'] ?? 0) : 0,
            ];
        } else {
            // Neue Seite: Header- und Sidebar-Menue standardmaessig an
            // (Footer bleibt aus). Als Entwurf erscheint sie fuer Besucher
            // ohnehin nicht im Menue, bis sie veroeffentlicht wird.
            $page = [
                'slug' => '',
                'show_in_header' => true,
                'show_in_sidebar' => true,
                'show_in_footer' => false,
            ];
        }
    }
    $previewToken = ($page !== null && !empty($page['slug'])) ? preview_token((string)$page['slug']) : '';
    render(theme_path('admin', 'page_form'), [
        'page' => $page,
        'pages' => $pages,
        'settings' => read_settings(),
        'menus' => read_menus(),
        'previewLink' => $previewToken !== '' ? preview_url((string)$page['slug']) : '',
        'revisionsCount' => ($page !== null && !empty($page['slug'])) ? revisions_count((string)$page['slug']) : 0,
    ], theme_path('admin', 'layout'));
}

function handle_admin_page_save(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    // Der normale Speichern-Button bleibt im Editor; nur "Speichern/schliessen"
    // schickt "close" und fuehrt zurueck zur Seitenliste.
    $closeAfterSave = ((string)($_POST['save_action'] ?? 'stay')) === 'close';
    // Schalter neben "Inhalt": Anker nur anhaengen, wenn er an ist (fehlt das
    // Feld - altes Formular - gilt wie bisher "an").
    $contentAnchorSuffix = (!isset($_POST['content_anchor']) || (string)$_POST['content_anchor'] === '1') ? '#content-field' : '';
    $originalSlug = trim((string)($_POST['original_slug'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $slugInput = trim((string)($_POST['slug'] ?? ''));
    $content = content_internal_links_relative(content_upload_urls_relative((string)($_POST['content'] ?? '')));
    $status = (string)($_POST['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'published'], true)) {
        $status = 'draft';
    }
    $settings = read_settings();
    $pages = read_pages();
    $existingPage = ($originalSlug !== '' && isset($pages[$originalSlug]) && is_array($pages[$originalSlug]))
        ? $pages[$originalSlug]
        : null;
    $systemKey = $existingPage !== null ? (string)($existingPage['system'] ?? '') : '';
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
    // Fehlende Felder heisst nicht automatisch "aus": Neue Seiten
    // (kein Bestand) starten mit Header/Sidebar an, Footer aus -
    // wie im Formular vorangeklickt. Bestehende Seiten behalten
    // ihre Werte, wenn ein altes Formular die Felder nicht schickt.
    if ($existingPage === null && !isset($_POST['show_in_header']) && !isset($_POST['show_in_sidebar'])) {
        $showHeader = true;
        $showSidebar = true;
        $showFooter = false;
    } else {
        $showHeader = isset($_POST['show_in_header']);
        $showSidebar = isset($_POST['show_in_sidebar']);
        $showFooter = isset($_POST['show_in_footer']);
        if ($existingPage !== null && !array_key_exists('show_in_header', $_POST) && !array_key_exists('show_in_sidebar', $_POST)) {
            // Altes Formular ohne Menue-Felder: Bestand uebernehmen.
            $showHeader = !empty($existingPage['show_in_header']);
            $showSidebar = !empty($existingPage['show_in_sidebar']);
            $showFooter = !empty($existingPage['show_in_footer']);
        }
    }
    $order = (int)($_POST['order'] ?? 0);
    $parent = trim((string)($_POST['parent'] ?? ''));
    if ($parent === '') {
        $parent = null;
    }

    if ($title === '') {
        flash('error', t('title_required'));
        redirect(url('admin/pages/edit') . ($originalSlug !== '' ? '?slug=' . urlencode($originalSlug) : '') . $contentAnchorSuffix);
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
        redirect(url('admin/pages/edit') . ($originalSlug !== '' ? '?slug=' . urlencode($originalSlug) : '') . $contentAnchorSuffix);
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

    // Systemseiten behalten Slug, Sprache, Status und Menuepunkte: Sie werden
    // ueber den Schalter in den Einstellungen gesteuert, damit Formular und
    // Menue nie auseinanderlaufen. Titel, Inhalt und Schlagworte bleiben
    // bearbeitbar.
    if ($systemKey !== '') {
        $slug = $originalSlug;
        $lang = (string)($existingPage['lang'] ?? $lang);
        // Der Status haengt am Schalter: Ist das Formular aus, bleibt die
        // Systemseite Entwurf, auch wenn nur der Titel geaendert wurde.
        $status = contact_enabled() ? 'published' : 'draft';
        $showHeader = !empty($existingPage['show_in_header']);
        $showSidebar = !empty($existingPage['show_in_sidebar']);
        $showFooter = !empty($existingPage['show_in_footer']);
        $parent = $existingPage['parent'] ?? null;
        $order = (int)($existingPage['order'] ?? 0);
        $translations = is_array($existingPage['translations'] ?? null) ? $existingPage['translations'] : [];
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
    // Beschreibung für Suchmaschinen und beim Teilen. Wie bei den
    // Schlagworten: fehlt das Feld, bleibt die bisherige Beschreibung stehen.
    $description = array_key_exists('description', $_POST)
        ? seo_clean_description((string)$_POST['description'])
        : seo_clean_description((string)($existingPage['description'] ?? ''));
    // Interne Redaktionsnotiz (nur im Admin sichtbar). Fehlt das POST-Feld,
    // bleibt die bisherige Notiz unveraendert erhalten.
    $noteRaw = array_key_exists('note', $_POST)
        ? (string)$_POST['note']
        : (string)($existingPage['note'] ?? '');
    $note = trim(str_replace(["\r\n", "\r"], "\n", $noteRaw));
    if ($note !== '') {
        $note = function_exists('mb_substr') ? mb_substr($note, 0, 1000, 'UTF-8') : substr($note, 0, 1000);
    }
    if ($originalSlug !== '' && $originalSlug !== $slug) {
        unset($pages[$originalSlug]);
        // Ein verschickter Vorschau-Link haengt am Slug. Beim Umbenennen wandert
        // er mit, damit er nicht stillschweigend auf eine fremde Seite zeigt.
        $movedToken = preview_token($originalSlug);
        if ($movedToken !== '') {
            preview_token_forget($originalSlug);
            $store = read_preview_tokens();
            $store[$slug] = ['token' => $movedToken, 'created' => now_iso()];
            write_preview_tokens($store);
        }
    }
    if (isset($pages[$slug]) && $originalSlug !== $slug) {
        flash('error', t('slug_exists'));
        redirect(url('admin/pages'));
        return;
    }

    // Zeitplan: beide Felder sind optional und dürfen fehlen (altes Formular,
    // Systemseiten). Ein ungültiger Wert wird verworfen und gemeldet, statt die
    // ganze Seite nicht zu speichern.
    $scheduleError = '';
    $publishRaw = array_key_exists('publish_at', $_POST) ? (string)$_POST['publish_at'] : ($existingPage['publish_at'] ?? '');
    $draftRaw = array_key_exists('draft_at', $_POST) ? (string)$_POST['draft_at'] : ($existingPage['draft_at'] ?? '');
    $publishAt = '';
    $draftAt = '';
    if (trim((string)$publishRaw) !== '') {
        $parsed = page_schedule_parse($publishRaw);
        if ($parsed === null) {
            $scheduleError = t('schedule_invalid');
            // Alter Zeitplan bleibt stehen: Eine kaputte Eingabe soll nicht
            // stillschweigend einen gueltigen Termin loeschen.
            $publishAt = page_schedule_value($existingPage['publish_at'] ?? '');
        } else {
            $publishAt = $parsed->format('Y-m-d\TH:i');
        }
    }
    if (trim((string)$draftRaw) !== '') {
        $parsed = page_schedule_parse($draftRaw);
        if ($parsed === null) {
            $scheduleError = t('schedule_invalid');
            $draftAt = page_schedule_value($existingPage['draft_at'] ?? '');
        } else {
            $draftAt = $parsed->format('Y-m-d\TH:i');
        }
    }
    // Ein Veröffentlichungsdatum in der Zukunft ist die Ansage "bitte planen".
    // Steht der Schalter noch auf Entwurf, wird er deshalb mitgesetzt – sonst
    // bliebe die Seite für immer unsichtbar und das Feld wirkungslos.
    if ($publishAt !== '' && $status === 'draft') {
        $publishDate = page_schedule_parse($publishAt);
        if ($publishDate !== null && $publishDate > new DateTimeImmutable('now')) {
            $status = 'published';
        }
    }

    // Seiten-Theme: leer = Standard-Theme. Nur existierende Theme-Ordner erlauben.
    $pageTheme = trim((string)($_POST['page_theme'] ?? ($existingPage['page_theme'] ?? '')));
    if ($pageTheme !== '' && !is_dir(ROOT . '/themes/' . $pageTheme)) {
        $pageTheme = '';
    }
    // Portfolio-Galerieordner: nur Theme 'portfolio' nutzt ihn; leer = kein Ordner. Kein Mischbetrieb mit ww-gallery.
    $portfolioFolder = trim((string)($_POST['portfolio_folder'] ?? ($existingPage['portfolio_folder'] ?? '')));
    if (!function_exists('gallery_is_valid_folder') || !gallery_is_valid_folder($portfolioFolder) || $portfolioFolder === '' || !is_dir(gallery_folder_dir($portfolioFolder))) {
        $portfolioFolder = '';
    }
    // Bei anderem Theme wird der Ordner nur ignoriert, nicht geloescht:
    // Wechselt man spaeter zurueck zu 'portfolio', ist die Wahl wieder da.
    // (Das Theme selbst entscheidet beim Rendern, ob ein Ordner genutzt wird.)
    $showTitle = trim((string)($_POST['show_title'] ?? ($existingPage['show_title'] ?? 'default')));
    if (!in_array($showTitle, ['default', 'show', 'hide'], true)) {
        $showTitle = 'default';
    }
    $showPager = trim((string)($_POST['show_pager'] ?? ($existingPage['show_pager'] ?? 'default')));
    if (!in_array($showPager, ['default', 'show', 'hide'], true)) {
        $showPager = 'default';
    }
    $pages[$slug] = [
        'title' => $title,
        'slug' => $slug,
        'lang' => $lang,
        'translations' => $translations,
        'content' => $content,
        'tags' => $tags,
        'status' => $status,
        'show_title' => $showTitle,
        'show_pager' => $showPager,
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
    if ($publishAt !== '') {
        $pages[$slug]['publish_at'] = $publishAt;
    }
    if ($draftAt !== '') {
        $pages[$slug]['draft_at'] = $draftAt;
    }
    if ($description !== '') {
        $pages[$slug]['description'] = $description;
    }
    if ($note !== '') {
        $pages[$slug]['note'] = $note;
    }
    if ($pageTheme !== '') {
        $pages[$slug]['page_theme'] = $pageTheme;
    }
    if ($portfolioFolder !== '') {
        $pages[$slug]['portfolio_folder'] = $portfolioFolder;
    }
    if ($systemKey !== '') {
        $pages[$slug]['system'] = $systemKey;
    }
    if (write_pages($pages)) {
        // Fruehere Fassung ablegen, bevor die neue gilt. Nur wenn sich wirklich
        // etwas geaendert hat – sonst entstehen beim reinen Speichern Dubletten.
        if ($existingPage !== null && revisions_changed($existingPage, $pages[$slug] ?? [])) {
            revisions_record($originalSlug !== '' ? $originalSlug : $slug, $existingPage);
            if ($originalSlug !== '' && $originalSlug !== $slug) {
                revisions_move($originalSlug, $slug);
            }
        }
        // Neue Adresse, alte bleibt erreichbar: Der Umzug wird als 301
        // gemerkt, damit Lesezeichen und Suchtreffer nicht ins Leere laufen.
        if ($originalSlug !== '' && $originalSlug !== $slug) {
            redirect_remember($originalSlug, $slug);
        }
        do_action('page_saved', $slug, $pages[$slug] ?? []);
        // Ungueltige Zeitangabe: Seite ist gespeichert, aber der Zeitplan wurde
        // nicht uebernommen – das muss sichtbar sein, sonst wirkt das Feld kaputt.
        flash($scheduleError !== '' ? 'error' : 'success', $scheduleError !== '' ? $scheduleError : t('page_saved'));
        if ($closeAfterSave) {
            redirect(url('admin/pages'));
        }
        // Nach dem Speichern im Editor bleiben, auch wenn der Slug geaendert wurde.
        redirect(url('admin/pages/edit') . '?slug=' . urlencode($slug) . $contentAnchorSuffix);
    }
    flash('error', t('save_failed'));
    redirect(url('admin/pages/edit') . ($originalSlug !== '' ? '?slug=' . urlencode($originalSlug) : '') . $contentAnchorSuffix);
}

function handle_admin_page_duplicate(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $slug = trim((string)($_POST['slug'] ?? ''));
    $pages = read_pages();
    if ($slug !== '' && isset($pages[$slug]) && (string)($pages[$slug]['system'] ?? '') !== '') {
        flash('error', t('page_system_locked'));
        redirect(url('admin/pages'));
        return;
    }
    $newSlug = duplicate_page($pages, $slug);
    if ($newSlug === null) {
        flash('error', t('page_not_found'));
        redirect(url('admin/pages'));
        return;
    }
    if (write_pages($pages)) {
        do_action('page_saved', $newSlug, $pages[$newSlug] ?? []);
        flash('success', sprintf(t('page_duplicated'), $newSlug));
        redirect(url('admin/pages/edit') . '?slug=' . urlencode($newSlug));
    } else {
        flash('error', t('save_failed'));
        redirect(url('admin/pages/edit') . '?slug=' . urlencode($slug));
    }
}

function handle_admin_page_markdown_import(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();

    $files = $_FILES['files'] ?? null;
    if (!is_array($files) || !isset($files['name'])) {
        flash('error', t('markdown_no_files'));
        redirect(url('admin/pages'));
        return;
    }

    $names = is_array($files['name']) ? array_values($files['name']) : [$files['name']];
    $errorCodes = isset($files['error']) && is_array($files['error']) ? array_values($files['error']) : [($files['error'] ?? UPLOAD_ERR_NO_FILE)];
    $tmpNames = isset($files['tmp_name']) && is_array($files['tmp_name']) ? array_values($files['tmp_name']) : [($files['tmp_name'] ?? '')];
    $sizes = isset($files['size']) && is_array($files['size']) ? array_values($files['size']) : [($files['size'] ?? 0)];
    $total = count($names);

    if ($total > 50) {
        flash('error', t('markdown_import_limit'));
        redirect(url('admin/pages'));
        return;
    }

    $settings = read_settings();
    $pages = read_pages();
    $lang = (string)($settings['default_lang'] ?? 'de');
    if (!in_array($lang, (array)($settings['languages'] ?? ['de', 'en']), true)) {
        $lang = 'de';
    }
    $maxOrder = 0;
    foreach ($pages as $existing) {
        $maxOrder = max($maxOrder, (int)($existing['order'] ?? 0));
    }

    $maxBytes = 1024 * 1024;
    $imported = [];
    $saved = [];
    $errors = [];

    for ($index = 0; $index < $total; $index++) {
        $rawName = (string)($names[$index] ?? '');
        $safeName = ww_markdown_normalize_text($rawName);
        $label = $safeName !== null ? basename($safeName) : ('#' . ($index + 1));
        $errorCode = (int)($errorCodes[$index] ?? UPLOAD_ERR_NO_FILE);

        if ($rawName === '' && $errorCode === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            $errors[] = $label . ': ' . t('upload_error');
            continue;
        }
        if ($safeName === null) {
            $errors[] = $label . ': ' . t('markdown_file_text');
            continue;
        }

        $extension = strtolower((string)pathinfo($safeName, PATHINFO_EXTENSION));
        if (!in_array($extension, ['md', 'markdown'], true)) {
            $errors[] = $label . ': ' . t('markdown_file_type');
            continue;
        }

        $tmp = (string)($tmpNames[$index] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            $errors[] = $label . ': ' . t('upload_error');
            continue;
        }

        $size = (int)($sizes[$index] ?? 0);
        if ($size > $maxBytes) {
            $errors[] = $label . ': ' . t('markdown_file_too_large');
            continue;
        }

        $raw = @file_get_contents($tmp, false, null, 0, $maxBytes + 1);
        if (!is_string($raw) || strlen($raw) > $maxBytes) {
            $errors[] = $label . ': ' . t('markdown_file_too_large');
            continue;
        }

        $text = ww_markdown_normalize_text($raw);
        if ($text === null || strpos($text, "\0") !== false) {
            $errors[] = $label . ': ' . t('markdown_file_text');
            continue;
        }

        $title = ww_markdown_filename_title($safeName);
        $slug = slugify((string)pathinfo($safeName, PATHINFO_FILENAME));
        $slug = ww_markdown_unique_slug($slug, $pages);
        $maxOrder += 10;
        $now = now_iso();

        $page = [
            'title' => $title,
            'slug' => $slug,
            'lang' => $lang,
            'translations' => [],
            'content' => content_internal_links_relative(content_upload_urls_relative(ww_markdown_to_html($text))),
            'tags' => [],
            'status' => 'draft',
            'show_in_header' => false,
            'show_in_sidebar' => false,
            'show_in_footer' => false,
            'in_menu' => false,
            'menu_label' => $title,
            'order' => $maxOrder,
            'parent' => null,
            'created' => $now,
            'updated' => $now,
        ];
        $pages[$slug] = $page;
        $saved[] = [$slug, $page];
        $imported[] = $title . ' (' . $slug . ')';
    }

    if ($saved !== []) {
        if (write_pages($pages)) {
            foreach ($saved as $entry) {
                do_action('page_saved', (string)$entry[0], (array)$entry[1]);
            }
            $list = implode(', ', array_slice($imported, 0, 8));
            if (count($imported) > 8) {
                $list .= ' …';
            }
            flash('success', t('markdown_imported') . ' ' . $list);
        } else {
            flash('error', t('markdown_import_failed') . ' ' . t('save_failed'));
        }
    } elseif ($errors === []) {
        flash('error', t('markdown_no_files'));
    }

    if ($errors !== []) {
        $uniqueErrors = array_values(array_unique($errors));
        $list = implode(' ', array_slice($uniqueErrors, 0, 5));
        if (count($uniqueErrors) > 5) {
            $list .= ' …';
        }
        flash('error', t('markdown_import_errors') . ' ' . $list);
    }

    redirect(url('admin/pages'));
}

function handle_admin_page_markdown_export(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();

    if (!class_exists('ZipArchive')) {
        flash('error', t('zip_unavailable'));
        redirect(url('admin/pages'));
        return;
    }

    $pages = read_pages();
    if ($pages === []) {
        flash('error', t('no_pages'));
        redirect(url('admin/pages'));
        return;
    }

    $tmp = tempnam(sys_get_temp_dir(), 'ww_md_export_');
    if ($tmp === false) {
        flash('error', t('markdown_export_failed'));
        redirect(url('admin/pages'));
        return;
    }

    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        @unlink($tmp);
        flash('error', t('markdown_export_failed'));
        redirect(url('admin/pages'));
        return;
    }

    ksort($pages, SORT_NATURAL | SORT_FLAG_CASE);
    $usedNames = [];
    foreach ($pages as $slug => $page) {
        if (!is_array($page)) {
            continue;
        }
        $slugStr = (string)$slug;
        $lang = preg_replace('/[^a-z0-9_-]/i', '', (string)($page['lang'] ?? 'de')) ?: 'de';
        $safeSlug = preg_replace('/[^a-z0-9_-]/i', '-', $slugStr) ?: 'page';
        $safeSlug = trim($safeSlug, '-') ?: 'page';
        $entryName = $lang . '/' . $safeSlug . '.md';
        $n = 2;
        while (isset($usedNames[$entryName])) {
            $entryName = $lang . '/' . $safeSlug . '-' . $n . '.md';
            $n++;
        }
        $usedNames[$entryName] = true;
        $zip->addFromString($entryName, ww_page_to_markdown($page, $slugStr));
    }

    $zip->close();

    if (!is_file($tmp)) {
        flash('error', t('markdown_export_failed'));
        redirect(url('admin/pages'));
        return;
    }

    $filename = 'wikiwise-pages-' . date('Ymd-His') . '.zip';
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string)filesize($tmp));
    header('X-Content-Type-Options: nosniff');
    readfile($tmp);
    @unlink($tmp);
    exit;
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
    if ($slug !== '' && isset($pages[$slug]) && (string)($pages[$slug]['system'] ?? '') !== '') {
        flash('error', t('page_system_locked'));
        redirect(url('admin/pages'));
        return;
    }
    if ($slug !== '' && isset($pages[$slug])) {
        unset($pages[$slug]);
        write_pages($pages);
        preview_token_forget($slug);
        revisions_forget($slug);
        // Weiterleitungen auf eine geloeschte Seite wuerden ins Nichts zeigen.
        redirect_forget_page($slug);
        do_action('page_deleted', $slug);
        flash('success', t('page_deleted'));
    } else {
        flash('error', t('page_not_found'));
    }
    redirect(url('admin/pages'));
}

/**
 * Vorschau-Link einer Seite erzeugen, erneuern oder entziehen. Der Link selbst
 * ist keine Anmeldung: Er zeigt genau diese eine Seite, auch als Entwurf.
 */
function handle_admin_page_preview_link(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $slug = trim((string)($_POST['slug'] ?? ''));
    $action = (string)($_POST['action'] ?? 'create');
    $pages = read_pages();
    if ($slug === '' || !isset($pages[$slug])) {
        flash('error', t('page_not_found'));
        redirect(url('admin/pages'));
        return;
    }
    $back = url('admin/pages/edit') . '?slug=' . urlencode($slug);
    if ($action === 'remove') {
        preview_token_forget($slug);
        flash('success', t('preview_link_removed'));
        redirect($back);
    }
    if ($action === 'rotate') {
        preview_token_rotate($slug);
        flash('success', t('preview_link_rotated'));
        redirect($back);
    }
    preview_token_ensure($slug);
    flash('success', t('preview_link_created'));
    redirect($back);
}

/** Versionen einer Seite anzeigen (nur angemeldete Redakteure/Admins). */
function handle_admin_page_revisions(): void
{
    $slug = trim((string)($_GET['slug'] ?? ''));
    $pages = read_pages();
    if ($slug === '' || !isset($pages[$slug])) {
        flash('error', t('page_not_found'));
        redirect(url('admin/pages'));
        return;
    }
    render(theme_path('admin', 'revisions'), [
        'slug' => $slug,
        'page' => $pages[$slug],
        'revisions' => revisions_for($slug),
        'settings' => read_settings(),
        'menus' => read_menus(),
    ], theme_path('admin', 'layout'));
}

/** Globale Einstellung: wie viele Versionen je Seite aufbewahrt werden. */
function handle_admin_pages_revisions_limit(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $raw = trim((string)($_POST['revisions_limit'] ?? ''));
    if ($raw === '' || !preg_match('/^\d+$/', $raw) || (int)$raw > 500) {
        flash('error', t('revisions_limit_invalid'));
        redirect(url('admin/pages'));
        return;
    }
    $limit = max(0, min(500, (int)$raw));
    $settings = read_settings();
    $settings['revisions_limit'] = $limit;
    if (!write_settings($settings)) {
        flash('error', t('save_failed'));
        redirect(url('admin/pages'));
        return;
    }
    $removed = revisions_trim($limit);
    flash('success', sprintf(t('revisions_limit_saved'), $limit, $removed));
    redirect(url('admin/pages'));
}

/**
 * Eine fruehere Fassung als Vorschau anzeigen, bevor sie wiederhergestellt
 * wird. Laeuft fuer Angemeldete ueber das normale Site-Layout, aber ohne
 * Statuspruefung, ohne Statistik und mit deutlichem Hinweis-Banner.
 */
function handle_admin_page_revision_preview(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, max-age=0');
    $slug = trim((string)($_GET['slug'] ?? ''));
    $revisionId = trim((string)($_GET['revision'] ?? ''));
    $settings = read_settings();
    $menus = read_menus();
    $pages = read_pages();
    $revision = ($slug !== '' && isset($pages[$slug])) ? revisions_find($slug, $revisionId) : null;
    if ($revision === null || !is_array($revision['page'] ?? null)) {
        http_response_code(404);
        render(theme_path('site', '404'), ['settings' => $settings, 'menus' => $menus], theme_path('site', 'layout'));
        return;
    }
    $page = normalize_page($revision['page']);
    $page['slug'] = $slug;
    $time = (string)($revision['time'] ?? '');
    $ts = strtotime($time);
    $user = trim((string)($revision['user'] ?? ''));
    $data = [
        'page' => $page,
        'settings' => $settings,
        'menus' => $menus,
        'previewMode' => true,
        'previewSlug' => $slug,
        'revisionPreview' => [
            'time' => $ts !== false ? date('d.m.Y H:i', $ts) : $time,
            'user' => $user !== '' ? $user : '—',
            'back' => url('admin/pages/revisions') . '?slug=' . urlencode($slug),
        ],
    ];
    if ((string)($page['system'] ?? '') === WW_CONTACT_SYSTEM && contact_enabled()) {
        render(theme_path('site', 'contact'), $data, theme_path('site', 'layout'));
        return;
    }
    render(theme_path('site', 'page'), $data, theme_path('site', 'layout'));
}

/** Eine fruehere Fassung wiederherstellen. Die aktuelle wird vorher abgelegt. */
function handle_admin_page_revision_restore(): void
{
    if (!is_post()) {
        redirect(url('admin/pages'));
        return;
    }
    require_csrf();
    $slug = trim((string)($_POST['slug'] ?? ''));
    $revisionId = trim((string)($_POST['revision'] ?? ''));
    $pages = read_pages();
    if ($slug === '' || !isset($pages[$slug])) {
        flash('error', t('page_not_found'));
        redirect(url('admin/pages'));
        return;
    }
    $back = url('admin/pages/revisions') . '?slug=' . urlencode($slug);
    $revision = revisions_find($slug, $revisionId);
    if ($revision === null || !is_array($revision['page'] ?? null)) {
        flash('error', t('revisions_not_found'));
        redirect($back);
        return;
    }
    $current = $pages[$slug];
    $restored = revisions_prepare_restore($revision['page'], $current, $slug);
    $pages[$slug] = $restored;
    if (write_pages($pages)) {
        // Die bisherige Fassung bleibt erhalten: Eine Wiederherstellung ist
        // damit genauso umkehrbar wie jedes normale Speichern.
        if (revisions_changed($current, $restored)) {
            revisions_record($slug, $current);
        }
        do_action('page_saved', $slug, $pages[$slug] ?? []);
        flash('success', t('revisions_restored'));
        redirect(url('admin/pages/edit') . '?slug=' . urlencode($slug));
    }
    flash('error', t('save_failed'));
    redirect($back);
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
    $locked = !empty($_POST['locked']);
    $original = trim((string)($_POST['original_username'] ?? ''));

    if ($original !== '' && $original !== $username) {
        // rename not supported; keep original
        $username = $original;
    }

    if ($original === '') {
        // create
        if (create_user($username, $password, $role, $email, $locked)) {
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

function handle_admin_user_lock(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/users'));
        return;
    }
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $locked = !empty($_POST['locked']);
    $users = read_users();
    if ($username === '' || !isset($users[$username]) || !is_array($users[$username])) {
        flash('error', t('user_not_found'));
        redirect(url('admin/users'));
        return;
    }
    if (($users[$username]['role'] ?? '') === 'admin') {
        flash('error', t('admin_never_locked'));
        redirect(url('admin/users'));
        return;
    }
    $users[$username]['locked'] = $locked;
    if (write_users($users)) {
        do_action('user_saved', $username);
        flash('success', $locked ? sprintf(t('user_locked'), $username) : sprintf(t('user_unlocked'), $username));
    } else {
        flash('error', t('update_failed'));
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

/** Admin-Notausgang: 2FA einer Benutzerperson komplett zurücksetzen. */
function handle_admin_user_2fa_reset(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/users'));
        return;
    }
    require_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $users = read_users();
    if ($username === '' || !isset($users[$username])) {
        flash('error', t('user_not_found'));
        redirect(url('admin/users'));
        return;
    }
    if (twofa_admin_reset($username)) {
        do_action('user_saved', $username);
        flash('success', sprintf(t('twofa_reset_done'), $username));
    } else {
        flash('error', t('update_failed'));
    }
    redirect(url('admin/users'));
}

/**
 * Eigenes 2FA-Konto verwalten (Einrichten, Methoden an/aus, Notfall-Codes).
 * QR-Code und Geheimnis werden nur bei der Einrichtung gezeigt; alle
 * Aktionen sind POST + CSRF. Deaktivieren verlangt hier kein Passwort
 * (die Sitzung ist ja schon die erste Haelfte), loescht aber alles
 * Sofort und widerruft gemerkte Geraete.
 */
function handle_admin_2fa(): void
{
    require_auth();
    $username = (string)(current_user()['username'] ?? '');
    if ($username === '') {
        redirect(url('admin/login'));
        return;
    }
    if (is_post()) {
        require_csrf();
        $action = (string)($_POST['action'] ?? '');
        $back = url('admin/2fa');
        if ($action === 'begin_totp') {
            twofa_begin_totp_setup($username);
            redirect($back);
            return;
        }
        if ($action === 'confirm_totp') {
            $code = trim((string)($_POST['code'] ?? ''));
            if (twofa_confirm_totp_setup($username, $code)) {
                $codes = twofa_new_recovery_codes($username);
                $_SESSION['ww_2fa_new_codes'] = $codes;
                flash('success', t('twofa_totp_on_done'));
            } else {
                flash('error', t('twofa_code_invalid'));
            }
            redirect($back);
            return;
        }
        if ($action === 'cancel_totp') {
            $u = twofa_user_record($username);
            if ($u !== null) {
                $cfg = twofa_config($u);
                $cfg['pending_secret'] = '';
                twofa_store($username, $cfg);
            }
            redirect($back);
            return;
        }
        if ($action === 'begin_mail') {
            $send = twofa_send_mail_code($username);
            if (!empty($send['ok'])) {
                $_SESSION['ww_2fa_mail_setup'] = true;
                flash('success', t('twofa_mail_sent'));
            } else {
                flash('error', $send['error'] === 'no_email' ? t('twofa_no_email') : t('twofa_mail_failed'));
            }
            redirect($back);
            return;
        }
        if ($action === 'confirm_mail') {
            $code = trim((string)($_POST['code'] ?? ''));
            $digits = preg_replace('/[^0-9]/', '', $code) ?? '';
            $u = twofa_user_record($username);
            $mail = is_array($u['twofa_mail'] ?? null) ? $u['twofa_mail'] : [];
            $ok = $u !== null && (int)($mail['expires'] ?? 0) > time()
                && hash_equals((string)($mail['hash'] ?? ''), hash('sha256', $digits));
            if ($ok) {
                twofa_clear_mail_code($username);
                twofa_set_mail($username, true);
                unset($_SESSION['ww_2fa_mail_setup']);
                $st = twofa_status($username);
                if (($st['recovery'] ?? 0) === 0) {
                    $_SESSION['ww_2fa_new_codes'] = twofa_new_recovery_codes($username);
                }
                flash('success', t('twofa_mail_on_done'));
            } else {
                flash('error', t('twofa_code_invalid'));
            }
            redirect($back);
            return;
        }
        if ($action === 'disable_totp') {
            twofa_disable($username, 'totp');
            flash('success', t('twofa_totp_off_done'));
            redirect($back);
            return;
        }
        if ($action === 'disable_mail') {
            twofa_disable($username, 'mail');
            flash('success', t('twofa_mail_off_done'));
            redirect($back);
            return;
        }
        if ($action === 'disable_all') {
            twofa_disable($username, 'all');
            flash('success', t('twofa_all_off_done'));
            redirect($back);
            return;
        }
        if ($action === 'new_recovery') {
            $_SESSION['ww_2fa_new_codes'] = twofa_new_recovery_codes($username);
            flash('success', t('twofa_recovery_new_done'));
            redirect($back);
            return;
        }
        redirect($back);
        return;
    }
    $u = twofa_user_record($username);
    $cfg = $u !== null ? twofa_config($u) : [];
    $pendingSecret = (string)($cfg['pending_secret'] ?? '');
    $qrSvg = '';
    if ($pendingSecret !== '' && empty($cfg['totp_on'])) {
        $account = trim((string)($u['email'] ?? '')) !== '' ? (string)$u['email'] : $username;
        $qrSvg = totp_qr_svg(totp_otpauth_uri($pendingSecret, $account, twofa_issuer()));
    }
    $newCodes = $_SESSION['ww_2fa_new_codes'] ?? [];
    unset($_SESSION['ww_2fa_new_codes']);
    render(theme_path('admin', 'twofa'), [
        'settings' => read_settings(),
        'menus' => read_menus(),
        'target_username' => $username,
        'twofa_status' => twofa_status($username),
        'pending_secret' => $pendingSecret,
        'qr_svg' => $qrSvg,
        'recovery_plain' => is_array($newCodes) ? $newCodes : [],
        'mail_pending' => !empty($_SESSION['ww_2fa_mail_setup']),
    ], theme_path('admin', 'layout'));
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
                $label = trim((string)($_POST['menu_label'][$slug] ?? ''));
            }
            if ($label === '') {
                $label = (string)($pages[$slug]['menu_label'] ?? $pages[$slug]['title']);
            }
            $items[] = ['slug' => $slug, 'label' => $label, 'order' => $order, 'children' => []];
        }
        usort($items, fn($a, $b) => $a['order'] <=> $b['order']);
        $menus[$pos] = $items;
    }
    // Auswahl der Menueverwaltung auch in den Seitenschaltern speichern.
    // Sonst wuerde das Frontend (pages.json) die Aenderung nicht sehen.
    $pages = apply_menus_to_pages($menus, $pages);
    if (write_pages($pages)) {
        // Labels aus dem Formular haben Vorrang vor den abgeleiteten Labels.
        write_menus($menus);
        do_action('menus_saved', $menus);
        flash('success', t('menus_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    redirect(url('admin/menus'));
}

/** Theme-Werkstatt: Listenansicht ist der Settings-Tab; hier nur Aktionen
 *  POST /admin/theme-builder  mit action=copy|save|delete|activate.
 *  Erfolg/Fehler als Flash + Redirect auf /admin/settings#themebuilder. */
function handle_admin_themebuilder(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/settings') . '#themebuilder');
        return;
    }
    require_csrf();
    $action = trim((string)($_POST['action'] ?? ''));
    $back = url('admin/settings') . '#themebuilder';
    $err = null;
    if ($action === 'copy') {
        $from = trim((string)($_POST['from'] ?? ''));
        $to = trim((string)($_POST['to'] ?? ''));
        $ok = themebuilder_copy($from, $to, $err);
        flash($ok ? 'success' : 'error', $ok ? sprintf(t('themebuilder_copied'), $from, $to) : (string)$err);
    } elseif ($action === 'save') {
        $theme = trim((string)($_POST['theme'] ?? ''));
        $rel = trim((string)($_POST['file'] ?? ''));
        $content = (string)($_POST['content'] ?? '');
        $ok = themebuilder_save_file($theme, $rel, $content, $err);
        flash($ok ? 'success' : 'error', $ok ? sprintf(t('themebuilder_saved'), $rel) : (string)$err);
        if ($ok) {
            redirect(url('admin/settings') . '?tb_theme=' . urlencode($theme) . '&tb_file=' . urlencode($rel) . '#tb-edit');
            return;
        }
    } elseif ($action === 'delete') {
        $name = trim((string)($_POST['name'] ?? ''));
        $ok = themebuilder_delete($name, $err);
        flash($ok ? 'success' : 'error', $ok ? sprintf(t('themebuilder_deleted'), $name) : (string)$err);
    } elseif ($action === 'activate') {
        $name = trim((string)($_POST['name'] ?? ''));
        $ok = themebuilder_activate($name, $err);
        flash($ok ? 'success' : 'error', $ok ? sprintf(t('themebuilder_activated'), $name) : (string)$err);
    } elseif ($action === 'pager') {
        // Globaler Pager-Schalter aus der Theme-Werkstatt.
        $settings = read_settings();
        $settings['pager_enabled'] = isset($_POST['pager_enabled']);
        $ok = write_json('settings.json', $settings);
        flash($ok ? 'success' : 'error', $ok ? t('settings_saved') : 'Einstellungen nicht speicherbar.');
    } else {
        flash('error', 'Unbekannte Aktion.');
    }
    redirect($back);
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
    // Slogan unter dem Seitentitel; kurz halten, damit die Kopfzeile nicht kippt.
    $siteSlogan = trim((string)($_POST['site_slogan'] ?? $current['site_slogan'] ?? ''));
    $settings['site_slogan'] = function_exists('mb_substr')
        ? mb_substr($siteSlogan, 0, 160, 'UTF-8')
        : substr($siteSlogan, 0, 160);
    // Optionales Logo im Frontend-Header (Dateiname aus data/uploads, links/rechts, Max-Hoehe).
    $settings['site_logo_enabled'] = isset($_POST['site_logo_enabled']);
    $rawLogo = trim((string)($_POST['site_logo'] ?? $current['site_logo'] ?? ''));
    $settings['site_logo'] = $rawLogo !== '' ? basename(str_replace('\\', '/', $rawLogo)) : '';
    $logoPos = trim((string)($_POST['site_logo_position'] ?? $current['site_logo_position'] ?? 'left'));
    $settings['site_logo_position'] = in_array($logoPos, ['left', 'right'], true) ? $logoPos : 'left';
    $logoMaxHeight = (int)($_POST['site_logo_max_height'] ?? $current['site_logo_max_height'] ?? 40);
    $settings['site_logo_max_height'] = max(20, min(120, $logoMaxHeight));
    $settings['home_slug'] = trim((string)($_POST['home_slug'] ?? $current['home_slug']));
    // Das aktive Theme wird nur noch in der Theme-Werkstatt umgeschaltet
    // (dort eigene Formulare). Das grosse Settings-Formular behaelt den
    // aktuellen Wert, damit ein Speichern hier das aktive Theme nicht
    // zuruecksetzt - die Werkstatt bleibt die einzige Schaltstelle.
    $settings['theme'] = (string)($current['theme'] ?? 'default');
    $settings['sticky_header'] = isset($_POST['sticky_header']);
    $settings['show_page_title'] = isset($_POST['show_page_title']);
    // Nach-oben-Knopf im Frontend: reine Darstellung, standardmaessig an.
    $settings['to_top_enabled'] = isset($_POST['to_top_enabled']);
    // Suche im Frontend: eigener Schalter, weil nicht jede Installation eine
    // Suchseite im Menue haben will. Standard ist aus.
    $settings['search_enabled'] = isset($_POST['search_enabled']);
    // Werkzeugleiste im Kopf: Hell/Dunkel, Farbwelt, Fluss und Schlagworte.
    // Fehlt die Checkbox, ist das Werkzeug aus. Solange der Fluss aus ist,
    // bleibt der Schalter fuer Schlagworte ausgegraut und behaelt seinen Wert
    // (gleiches Muster wie Seitenleiste und "beim ersten Besuch geoeffnet").
    // Start-Zustand der Werkzeugleiste bei leerem Browser-Speicher (Desktop).
    $settings['nav_tools_auto_open'] = isset($_POST['nav_tools_auto_open']);
    $settings['nav_mode_toggle'] = isset($_POST['nav_mode_toggle']);
    $settings['nav_palette_toggle'] = isset($_POST['nav_palette_toggle']);
    $settings['river_enabled'] = isset($_POST['river_enabled']);
    $settings['tags_enabled'] = $settings['river_enabled']
        ? isset($_POST['tags_enabled'])
        : !empty($current['tags_enabled']);
    // RSS-Knopf in der Werkzeugleiste: reine Darstellung, standardmaessig an.
    // Der Feed selbst bleibt davon unberuehrt (Schalter unter Extras).
    $settings['feed_button'] = isset($_POST['feed_button']);
    $settings['cookie_banner_enabled'] = isset($_POST['cookie_banner_enabled']);
    // Lose Bilder gross ansehen: Checkbox ohne verstecktes Feld.
    $settings['lightbox_loose_images'] = isset($_POST['lightbox_loose_images']);
    $settings['address_cloak_enabled'] = isset($_POST['address_cloak_enabled']);
    // Seiten-Einblendung: Dauer in ms (0-2000), 0 = aus.
    $settings['page_fade_ms'] = max(0, min(2000, (int)($_POST['page_fade_ms'] ?? $current['page_fade_ms'] ?? 500)));
    $settings['page_fade_delay_ms'] = max(0, min(1000, (int)($_POST['page_fade_delay_ms'] ?? $current['page_fade_delay_ms'] ?? 0)));
    $settings['dark_mode'] = ((string)($_POST['dark_mode'] ?? '0') === '1');
    // Offline-Schalter: Checkbox ohne verstecktes Feld, fehlt sie, ist die
    // Seite wieder online.
    $settings['site_offline'] = isset($_POST['site_offline']);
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
    // Gesamtbreite des Frontend-Rahmens; darf nie schmaler als die
    // Textspalte sein, damit die Artikelbreite erhalten bleibt.
    $siteWidth = (int)($_POST['site_width'] ?? $current['site_width'] ?? 1500);
    $settings['site_width'] = max($settings['page_width'], max(320, min(3000, $siteWidth)));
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
    $alphaKeys = custom_color_alpha_keys();
    foreach (['custom_light', 'custom_dark'] as $group) {
        $out = [];
        $posted = $_POST[$group] ?? [];
        $postedTransparent = $_POST[$group . '_transparent'] ?? [];
        $postedAlpha = $_POST[$group . '_alpha'] ?? [];
        $postedOverride = $_POST[$group . '_override'] ?? null;
        if (!is_array($posted)) {
            $posted = [];
        }
        if (!is_array($postedTransparent)) {
            $postedTransparent = [];
        }
        if (!is_array($postedAlpha)) {
            $postedAlpha = [];
        }
        $hasOverrideMap = is_array($postedOverride);
        foreach (array_keys(custom_color_keys()) as $key) {
            $alphaAllowed = in_array($key, $alphaKeys, true);
            if ($alphaAllowed && !empty($postedTransparent[$key])) {
                $out[$key] = 'transparent';
                continue;
            }
            if ($hasOverrideMap && empty($postedOverride[$key])) {
                continue;
            }
            if (!array_key_exists($key, $posted)) {
                continue;
            }
            $val = trim((string)$posted[$key]);
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $val)
                && strtolower($val) !== '#888888') {
                if (in_array($key, $alphaKeys, true)) {
                    $pct = array_key_exists($key, $postedAlpha)
                        ? (int)$postedAlpha[$key]
                        : 100;
                    $out[$key] = custom_color_with_alpha($val, max(0, min(100, $pct)));
                } else {
                    $out[$key] = $val;
                }
            }
        }
        foreach (custom_font_weight_keys() as $wKey) {
            $wField = $wKey . '_weight';
            $wVal = array_key_exists($wField, $posted)
                ? strtolower(trim((string)$posted[$wField]))
                : strtolower(trim((string)($current[$group][$wField] ?? '')));
            if (custom_font_weight_css($wVal) !== '') {
                $out[$wField] = $wVal;
            }
        }
        $fontVal = array_key_exists('header_font_family', $posted)
            ? strtolower(trim((string)$posted['header_font_family']))
            : strtolower(trim((string)($current[$group]['header_font_family'] ?? '')));
        if (header_font_family_css($fontVal) !== '') {
            $out['header_font_family'] = $fontVal;
        }
        $sizeVal = array_key_exists('header_font_size', $posted) ? (int)$posted['header_font_size'] : (int)($current[$group]['header_font_size'] ?? 100);
        if (header_font_size_css($sizeVal, $fontVal) !== '') {
            $out['header_font_size'] = max(80, min(150, $sizeVal));
        }
        $spacingVal = array_key_exists('header_letter_spacing', $posted) ? (int)$posted['header_letter_spacing'] : (int)($current[$group]['header_letter_spacing'] ?? 0);
        if (header_letter_spacing_css($spacingVal) !== '') {
            $out['header_letter_spacing'] = max(-5, min(30, $spacingVal));
        }
        // Header-Schatten: Deckkraft 0 bedeutet aus; sonst alle Werte speichern.
        $shadowOpacity = max(0, min(100, (int)($posted['header_shadow_opacity'] ?? 0)));
        if ($shadowOpacity > 0) {
            $shadowColor = strtolower(trim((string)($posted['header_shadow_color'] ?? '#000000')));
            if (!preg_match('/^#[0-9a-f]{6}$/', $shadowColor)) {
                $shadowColor = '#000000';
            }
            $out['header_shadow_color'] = $shadowColor;
            $out['header_shadow_blur'] = max(0, min(80, (int)($posted['header_shadow_blur'] ?? 16)));
            $out['header_shadow_spread'] = max(-40, min(80, (int)($posted['header_shadow_spread'] ?? 0)));
            $out['header_shadow_opacity'] = $shadowOpacity;
            if (!empty($posted['header_shadow_inset'])) {
                $out['header_shadow_inset'] = '1';
            } elseif (!empty($posted['header_shadow_bottom'])) {
                $out['header_shadow_bottom'] = '1';
            }
        }
        $settings[$group] = $out;
    }
    $settings['bg_light'] = trim((string)($_POST['bg_light'] ?? $current['bg_light'] ?? ''));
    $settings['bg_light_opacity'] = max(0, min(100, (int)($_POST['bg_light_opacity'] ?? $current['bg_light_opacity'] ?? 100)));
    $settings['bg_dark'] = trim((string)($_POST['bg_dark'] ?? $current['bg_dark'] ?? ''));
    $settings['bg_dark_opacity'] = max(0, min(100, (int)($_POST['bg_dark_opacity'] ?? $current['bg_dark_opacity'] ?? 100)));
    $settings['header_bg_light'] = trim((string)($_POST['header_bg_light'] ?? $current['header_bg_light'] ?? ''));
    $settings['header_bg_light_opacity'] = max(0, min(100, (int)($_POST['header_bg_light_opacity'] ?? $current['header_bg_light_opacity'] ?? 100)));
    $settings['header_bg_dark'] = trim((string)($_POST['header_bg_dark'] ?? $current['header_bg_dark'] ?? ''));
    $settings['header_bg_dark_opacity'] = max(0, min(100, (int)($_POST['header_bg_dark_opacity'] ?? $current['header_bg_dark_opacity'] ?? 100)));
    $settings['header_nav_sidebar'] = isset($_POST['header_nav_sidebar']);
    $settings['texture_header'] = isset($_POST['texture_header']);
    $settings['texture_dots'] = isset($_POST['texture_dots']);
    $textureStrength = isset($_POST['texture_strength'])
        ? (int)$_POST['texture_strength']
        : (int)($current['texture_strength'] ?? 100);
    $settings['texture_strength'] = max(25, min(300, $textureStrength));
    if ($settings['home_slug'] === '' || !valid_slug($settings['home_slug'])) {
        $settings['home_slug'] = $current['home_slug'];
    }

    // Sprachen: Standardsprache + aktive Sprachen (Standardsprache bleibt immer aktiv).
    $installedLangs = installed_langs();
    $defaultLang = trim((string)($_POST['default_lang'] ?? ($current['default_lang'] ?? ($installedLangs[0] ?? 'de'))));
    if (!in_array($defaultLang, $installedLangs, true)) {
        $defaultLang = (string)($current['default_lang'] ?? ($installedLangs[0] ?? 'de'));
    }
    $postedLangs = $_POST['enabled_languages'] ?? [];
    if (!is_array($postedLangs)) {
        $postedLangs = [];
    }
    $enabledLangs = [];
    foreach ($installedLangs as $code) {
        if ($code === $defaultLang || in_array($code, $postedLangs, true)) {
            $enabledLangs[] = $code;
        }
    }
    $settings['default_lang'] = $defaultLang;
    $settings['languages'] = $enabledLangs;
    $settings['show_lang_switcher'] = isset($_POST['show_lang_switcher']);
    $settings['lang_fallback'] = isset($_POST['lang_fallback']);
    // Ersatzsprache fuer den Fallback (leer = nur Standardsprache). Nur eine
    // aktivierte, installierte Sprache (auch die Standardsprache selbst ist erlaubt).
    $fallbackLang = trim((string)($_POST['lang_fallback_lang'] ?? ''));
    if ($fallbackLang === '' || !in_array($fallbackLang, $enabledLangs, true)) {
        $fallbackLang = '';
    }
    $settings['lang_fallback_lang'] = $fallbackLang;

    // Extras: Demo-Funktion ein-/ausschalten. Fehlt die Checkbox (Schalter
    // aus), verschwinden Export, Import und die Bibliothek aus dem Admin;
    // die Demo-Handler lehnen dann auch direkte POSTs ab.
    $settings['demo_enabled'] = isset($_POST['demo_enabled']);
    // Besucherstatistik: reine Zaehlung im Frontend, standardmaessig an.
    $settings['stats_enabled'] = isset($_POST['stats_enabled']);
    // RSS-/Atom-Feed: standardmaessig an; aus heisst, /feed.xml und /atom.xml
    // gibt es nicht und der Seitenkopf verlinkt sie nicht.
    $settings['feed_enabled'] = isset($_POST['feed_enabled']);
    // Plugins: je Plugin ein Schalter (Einstellungen → Plugins). Fehlt die
    // Checkbox, wird das Plugin beim naechsten Start nicht geladen; neue
    // Plugins ohne Eintrag bleiben standardmaessig an (plugin_enabled()).
    if (function_exists('plugin_catalog')) {
        $postedPlugins = $_POST['plugins'] ?? [];
        if (!is_array($postedPlugins)) {
            $postedPlugins = [];
        }
        $pluginStates = [];
        foreach (array_keys(plugin_catalog()) as $pluginSlug) {
            $pluginStates[$pluginSlug] = !empty($postedPlugins[$pluginSlug]);
        }
        $settings['plugins'] = $pluginStates;
    }

    // Kontaktformular: Schalter, Empfaenger, Texte und Menuepunkte. Die Seite
    // selbst legt contact_sync() an bzw. veroeffentlicht sie.
    $settings['contact_enabled'] = isset($_POST['contact_enabled']);
    $recipient = trim((string)($_POST['contact_recipient'] ?? ''));
    $settings['contact_recipient'] = filter_var($recipient, FILTER_VALIDATE_EMAIL) ? $recipient : '';
    $settings['contact_subject_prefix'] = function_exists('contact_clip')
        ? contact_clip((string)($_POST['contact_subject_prefix'] ?? ''), 60)
        : trim((string)($_POST['contact_subject_prefix'] ?? ''));
    $privacyUrl = trim((string)($_POST['contact_privacy_url'] ?? ''));
    // Nur http(s) oder ein Pfad im eigenen Projekt – kein javascript:.
    if ($privacyUrl !== '' && !preg_match('#^(https?://|/)#i', $privacyUrl)) {
        $privacyUrl = '';
    }
    $settings['contact_privacy_url'] = $privacyUrl;
    $settings['contact_menu_header'] = isset($_POST['contact_menu_header']);
    $settings['contact_menu_sidebar'] = isset($_POST['contact_menu_sidebar']);
    $settings['contact_menu_footer'] = isset($_POST['contact_menu_footer']);

    // Auto-Antwort an den Besucher. Leere Texte fallen auf die sprachabhaengige
    // Vorgabe zurueck (siehe contact_send_autoreply()).
    $settings['contact_autoreply'] = isset($_POST['contact_autoreply']);
    $settings['contact_autoreply_subject'] = function_exists('contact_clip')
        ? contact_clip((string)($_POST['contact_autoreply_subject'] ?? ''), 160)
        : trim((string)($_POST['contact_autoreply_subject'] ?? ''));
    $autoText = trim((string)($_POST['contact_autoreply_text'] ?? ''));
    $settings['contact_autoreply_text'] = function_exists('contact_clip')
        ? contact_clip($autoText, 4000)
        : $autoText;

    // Aufbewahrung: 0 = nie loeschen. Obergrenze 10 Jahre, damit ein
    // Zahlendreher nicht alles sofort wegwirft.
    $retention = (int)($_POST['contact_retention_days'] ?? 0);
    $settings['contact_retention_days'] = max(0, min(3650, $retention));

    // Versand: eigene Datei (data/mail.json), damit Zugangsdaten nicht in
    // settings.json und damit in keinem Backup landen.
    $mailError = '';
    if (array_key_exists('mail_mode', $_POST) || array_key_exists('mail_host', $_POST)) {
        $mailCfg = [
            'mode' => (string)($_POST['mail_mode'] ?? 'smtp'),
            'host' => (string)($_POST['mail_host'] ?? ''),
            'port' => (int)($_POST['mail_port'] ?? 587),
            'secure' => (string)($_POST['mail_secure'] ?? 'tls'),
            'user' => (string)($_POST['mail_user'] ?? ''),
            'pass' => (string)($_POST['mail_pass'] ?? ''),
            'from' => (string)($_POST['mail_from'] ?? ''),
            'from_name' => (string)($_POST['mail_from_name'] ?? ''),
            'verify' => isset($_POST['mail_verify']),
            'pass_clear' => isset($_POST['mail_pass_clear']),
        ];
        if (!mail_config_write($mailCfg)) {
            $mailError = t('mail_save_failed');
        }
    }
    $testRequested = ((string)($_POST['mail_action'] ?? '') === 'test');

    if (write_settings($settings)) {
        if (function_exists('contact_sync')) {
            contact_sync();
        }
        // Neue Frist sofort anwenden, damit die Wirkung nicht erst beim
        // naechsten Oeffnen des Postfachs sichtbar wird.
        if (function_exists('contact_purge_old')) {
            contact_purge_old();
        }
        // Falls die aktuell gewaehlte Sitzungs-Sprache deaktiviert wurde,
        // sofort auf die neue Standardsprache wechseln.
        if (isset($_SESSION['lang']) && !in_array((string)$_SESSION['lang'], $enabledLangs, true)) {
            $_SESSION['lang'] = $defaultLang;
            setcookie('ww_lang', $defaultLang, time() + 365 * 24 * 3600, '/');
        }
        do_action('settings_saved', $settings);
        flash('success', t('settings_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    if ($mailError !== '') {
        flash('error', $mailError);
    }
    if ($testRequested) {
        $testTo = (string)($settings['contact_recipient'] ?? '');
        if ($testTo === '') {
            $testTo = mail_from_address();
        }
        $result = mail_send_test($testTo);
        if (!empty($result['ok'])) {
            flash('success', sprintf(t('mail_test_ok'), $testTo));
        } else {
            flash('error', sprintf(t('mail_test_failed'), (string)($result['error'] ?? '')));
        }
    }
    redirect(url('admin/settings'));
}

function handle_upload(): void
{
    $ajax = !empty($_GET['ajax']) || !empty($_POST['ajax']);
    $fail = static function (string $message) use ($ajax): void {
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['error' => $message]);
            exit;
        }
        flash('error', $message);
        redirect(url('admin'));
        exit;
    };

    if (!is_post()) {
        if ($ajax) {
            $fail('Method not allowed');
        }
        redirect(url('admin'));
        return;
    }
    require_csrf();
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        $fail(t('no_file'));
    }
    $file = $_FILES['file'];
    $fileError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    // PHP lehnt zu grosse Dateien selbst ab; dann die echte Grenze nennen
    // statt eines allgemeinen Upload-Fehlers.
    if ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
        $fail(sprintf(t('file_too_large'), upload_ini_max_mb()));
    }
    if ($fileError !== UPLOAD_ERR_OK) {
        $fail(t('upload_error'));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/aac' => 'aac',
        'audio/aiff' => 'aiff',
        'audio/x-aiff' => 'aiff',
        'audio/x-caf' => 'caf',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/wave' => 'wav',
        'audio/flac' => 'flac',
        'audio/x-flac' => 'flac',
        'audio/ogg' => 'oga',
        'audio/opus' => 'opus',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'application/ogg' => 'ogv',
        'video/quicktime' => 'mov',
    ];
    if (!isset($allowed[$mime])) {
        $fail(t('file_type_not_allowed'));
    }

    // Grosse gilt allein aus der php.ini (upload_max_filesize/post_max_size).
    // Eine eigene Grenze im Code waere nur eine zweite Stelle zum Pflegen.
    $maxSize = upload_ini_max_size();
    if ($maxSize > 0 && (int)($file['size'] ?? 0) > $maxSize) {
        $fail(sprintf(t('file_too_large'), upload_ini_max_mb()));
    }

    $ext = $allowed[$mime];
    $uploadDir = DATA_DIR . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Gleiche Dateien nicht doppelt ablegen: Hash mit vorhandenen Uploads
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
        // Lesbaren Originalnamen behalten (Umlaute bleiben erhalten, s.
        // admin_files_safe_name); nur bei Namensgleichheit nummerieren.
        $name = admin_files_safe_name((string)($file['name'] ?? ''), $ext);
        if (file_exists($uploadDir . '/' . $name)) {
            $stem = pathinfo($name, PATHINFO_FILENAME);
            $n = 2;
            do {
                $candidate = $stem . '-' . $n . '.' . $ext;
                $n++;
            } while (file_exists($uploadDir . '/' . $candidate));
            $name = $candidate;
        }
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $name)) {
            $fail(t('save_failed'));
        }
    }

    $location = url('data/uploads/' . rawurlencode($name));
    // Die Karte auf dem Dashboard zeigt die Groesse; nach einem Upload ist der
    // gemerkte Wert veraltet.
    install_size_forget();
    if ($ajax) {
        header('Content-Type: application/json');
        echo json_encode(['location' => $location]);
        exit;
    }
    flash('success', ($reused ? t('upload_duplicate') : t('upload_ok')) . ' ' . $name);
    redirect(url('admin'));
}

/**
 * Allgemeine Dateiablage: offener als der Editor-Upload, aber ohne aktive
 * Inhalte. Die Policy ist ueber admin_files_config erweiterbar.
 */
function admin_files_config(): array
{
    $default = [
        // 0 = keine eigene Obergrenze: Es gelten allein die PHP-Grenzen
        // (upload_max_filesize/post_max_size). Wer mehr erlaubt, muss nur die
        // php.ini anfassen; ein Filter kann bei Bedarf kleiner begrenzen.
        'maxSize' => 0,
        'blockedExtensions' => [
            'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phtml', 'pht',
            'phar', 'phps', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'zsh', 'ksh',
            'jsp', 'asp', 'aspx', 'exe', 'dll', 'so', 'dylib', 'com', 'bat', 'cmd',
            'js', 'mjs', 'cjs', 'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz',
            'xml', 'xsl', 'xslt',
        ],
        'blockedMimes' => [
            'text/html', 'application/xhtml+xml', 'image/svg+xml',
            'application/javascript', 'text/javascript', 'application/x-javascript',
            'application/xml', 'text/xml', 'application/x-httpd-php',
            'application/x-httpd-php-source', 'application/x-perl',
            'application/x-python', 'application/x-shellscript',
        ],
        'blockedMimePrefixes' => [
            'text/html', 'text/javascript', 'application/javascript',
            'application/x-httpd-php', 'image/svg',
        ],
    ];
    $config = apply_filters('admin_files_config', $default);
    if (!is_array($config)) {
        return $default;
    }
    foreach (['blockedExtensions', 'blockedMimes', 'blockedMimePrefixes'] as $key) {
        if (!isset($config[$key]) || !is_array($config[$key])) {
            $config[$key] = $default[$key];
            continue;
        }
        $config[$key] = array_values(array_map('strtolower', array_map('strval', $config[$key])));
    }
    // 0 bleibt 0: „keine eigene Obergrenze“, nur die PHP-Werte zaehlen.
    $config['maxSize'] = isset($config['maxSize']) ? max(0, (int)$config['maxSize']) : (int)$default['maxSize'];
    return $config;
}

function admin_files_ini_bytes(string $raw): int
{
    return ini_bytes($raw);
}

function admin_files_effective_max_size(array $config): int
{
    // Eigene Obergrenze nur, wenn gesetzt (> 0). Danach zieht jede kleinere
    // PHP-Grenze die effektive Groesse nach unten. Rueckgabe 0 heisst: keine
    // feste Grenze bekannt (beide ini-Werte unbegrenzt) – Aufrufer pruefen das.
    $limit = max(0, (int)($config['maxSize'] ?? 0));
    foreach (['upload_max_filesize', 'post_max_size'] as $iniKey) {
        $bytes = admin_files_ini_bytes((string)ini_get($iniKey));
        if ($bytes > 0 && ($limit === 0 || $bytes < $limit)) {
            $limit = $bytes;
        }
    }
    return $limit;
}

function admin_files_dir(): string
{
    return DATA_DIR . '/uploads';
}

function admin_files_human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function admin_files_is_blocked(string $ext, string $mime, array $config): bool
{
    $ext = strtolower($ext);
    $mime = strtolower($mime);
    if ($ext !== '' && in_array($ext, $config['blockedExtensions'], true)) {
        return true;
    }
    if ($mime !== '' && in_array($mime, $config['blockedMimes'], true)) {
        return true;
    }
    foreach ($config['blockedMimePrefixes'] as $prefix) {
        if ($prefix !== '' && strpos($mime, $prefix) === 0) {
            return true;
        }
    }
    return false;
}

/** Dateinamen lesbar lassen, aber keine Pfade oder Sonderzeichen durchlassen. */
function admin_files_safe_name(string $original, string $ext): string
{
    $name = basename(str_replace('\\', '/', $original));
    $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', $name) ?? '';
    $name = ltrim($name, '.');
    $name = preg_replace('/\s+/u', '-', $name) ?? $name;
    $name = preg_replace('/[^\pL\pN._-]+/u', '-', $name) ?? $name;
    $name = trim($name, '-.');

    if ($name === '' || strpos($name, '.') === false) {
        $name = bin2hex(random_bytes(6)) . '.' . $ext;
    } elseif (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== $ext) {
        $name .= '.' . $ext;
    }

    if (function_exists('mb_strlen') && mb_strlen($name, 'UTF-8') > 120) {
        $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 100, 'UTF-8') . '.' . $ext;
    } elseif (strlen($name) > 120) {
        $name = substr($name, 0, max(1, 120 - strlen($ext) - 1)) . '.' . $ext;
    }
    return $name;
}

/**
 * Dateien-Unterordner (Tab „Dateien“): eine Ebene unter data/uploads/.
 * Der Ordner „gallery“ ist reserviert (Galerien-Tab) und wird hier nie
 * als Dateien-Ordner gezählt oder angeboten. Der Hauptordner heisst
 * intern '' (Anzeige: „Allgemein“), sein Verwendungs-Schluessel ist nur
 * der Dateiname; Unterordner-Schluessel sind „ordner/datei.endung“.
 */
function files_folder_is_valid(string $folder): bool
{
    return $folder === '' || ($folder !== 'gallery' && gallery_is_valid_folder($folder));
}

function files_folder_dir(string $folder = ''): string
{
    $base = admin_files_dir();
    if ($folder === '' || !files_folder_is_valid($folder)) {
        return $base;
    }
    return $base . '/' . $folder;
}

/** Schl\u00fcssel relativ zu data/uploads/ fuer eine Datei im Dateien-Tab. */
function files_file_key(string $folder, string $name): string
{
    $folder = trim($folder);
    $name = basename($name);
    return ($folder !== '' ? $folder . '/' : '') . $name;
}

/**
 * Alle Dateien-Tab-Ordner: zuerst '' (Hauptordner), dann Unterordner A-Z,
 * jeweils mit Dateianzahl (nur direkte Dateien, keine Dotfiles/Links).
 *
 * @return array<int, array{name:string,count:int}>
 */
function files_list_folders(): array
{
    $base = admin_files_dir();
    $countIn = static function (string $dir): int {
        $n = 0;
        foreach (glob($dir . '/*') ?: [] as $f) {
            $b = basename($f);
            if ($b !== '' && $b[0] !== '.' && is_file($f) && !is_link($f)) {
                $n++;
            }
        }
        return $n;
    };
    $folders = [['name' => '', 'count' => $countIn($base)]];
    if (!is_dir($base)) {
        return $folders;
    }
    $sub = [];
    foreach (scandir($base) ?: [] as $entry) {
        if ($entry === '' || $entry[0] === '.' || $entry === 'gallery' || !gallery_is_valid_folder($entry)) {
            continue;
        }
        $path = $base . '/' . $entry;
        if (!is_dir($path) || is_link($path)) {
            continue;
        }
        $sub[] = $entry;
    }
    natcasesort($sub);
    foreach ($sub as $name) {
        $folders[] = ['name' => $name, 'count' => $countIn($base . '/' . $name)];
    }
    return $folders;
}

/** Legt einen neuen Dateien-Unterordner an (Umlaute bleiben, s. gallery_normalize_folder). */
function files_create_folder(string $rawName): array
{
    $slug = gallery_normalize_folder($rawName);
    if ($slug === '' || $slug === 'gallery' || !gallery_is_valid_folder($slug)) {
        return ['ok' => false, 'error' => t('files_folder_invalid')];
    }
    $base = admin_files_dir();
    if (!is_dir($base) && !@mkdir($base, 0755, true)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    $target = $base . '/' . $slug;
    if (is_dir($target) || file_exists($target)) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    if (!@mkdir($target, 0755, true)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    install_size_forget();
    return ['ok' => true, 'folder' => $slug];
}

/** Zerlegt einen Dateien-Schluessel „ordner/datei“ bzw. „datei“ (Hauptordner). */
function files_parse_key(string $key): ?array
{
    $key = trim(str_replace('\\', '/', $key));
    if ($key === '' || str_starts_with($key, '/') || str_contains($key, "\0")) {
        return null;
    }
    $parts = explode('/', $key);
    if (count($parts) === 1) {
        $folder = '';
        $name = $parts[0];
    } elseif (count($parts) === 2) {
        [$folder, $name] = $parts;
    } else {
        return null;
    }
    if ($name === '' || $name[0] === '.' || basename($name) !== $name) {
        return null;
    }
    if (!files_folder_is_valid($folder)) {
        return null;
    }
    return ['folder' => $folder, 'name' => $name];
}

/**
 * Kopiert (oder verschiebt) Dateien des Dateien-Tabs in einen Zielordner.
 * Schluessel sind „ordner/datei“ (Hauptordner: nur Dateiname); gemischte
 * Quellordner sind erlaubt (wichtig fuer die Ansicht „Alle Ordner“).
 * Gleicher Inhalt im Ziel wird uebersprungen (beim Verschieben wird die
 * Quelle dann entfernt); Namenskollision -> -2, -3, ...; beim Verschieben
 * bleiben verwendete Dateien immer stehen. Die gallery/ ist tabu.
 *
 * @param string[] $keys
 * @return array{ok:bool,copied:int,skipped:int,failed:int,error?:string}
 */
function files_copy_or_move_files(array $keys, string $toFolder, bool $move): array
{
    $toFolder = trim($toFolder);
    $folderNames = [];
    foreach (files_list_folders() as $ff) { $folderNames[] = (string)$ff['name']; }
    if (!in_array($toFolder, $folderNames, true)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('files_folder_invalid')];
    }
    $dstDir = files_folder_dir($toFolder);
    if (!is_dir($dstDir) && !@mkdir($dstDir, 0755, true)) {
        return ['ok' => false, 'copied' => 0, 'skipped' => 0, 'failed' => 0, 'error' => t('save_failed')];
    }
    $copied = 0; $skipped = 0; $failed = 0;
    foreach ($keys as $rawKey) {
        $parsed = files_parse_key((string)$rawKey);
        if ($parsed === null) { $failed++; continue; }
        $fromFolder = $parsed['folder'];
        $name = $parsed['name'];
        if (!in_array($fromFolder, $folderNames, true)) { $failed++; continue; }
        $srcDir = files_folder_dir($fromFolder);
        $src = $srcDir . '/' . $name;
        if (!is_file($src) || is_link($src)) { $failed++; continue; }
        // Bereits im Zielordner: stehen lassen (nie die Quelle loeschen).
        if ($srcDir === $dstDir) { $skipped++; continue; }
        $key = files_file_key($fromFolder, $name);
        if ($move && function_exists('upload_is_used') && upload_is_used($key)) {
            $skipped++;
            continue;
        }
        $existing = gallery_same_file_exists($src, $dstDir);
        $sameName = $dstDir . '/' . $name;
        if ($existing === null && is_file($sameName)
            && (int)@filesize($sameName) === (int)@filesize($src)
            && @hash_file('sha256', $sameName) === @hash_file('sha256', $src)) {
            $existing = $name;
        }
        if ($existing !== null) {
            if ($move) {
                if (@unlink($src)) { $copied++; } else { $failed++; }
            } else {
                $skipped++;
            }
            continue;
        }
        $targetName = $name;
        $target = $dstDir . '/' . $targetName;
        if (file_exists($target)) {
            $stem = (string)(pathinfo($targetName, PATHINFO_FILENAME) ?? $targetName);
            $ext = (string)(pathinfo($targetName, PATHINFO_EXTENSION) ?? '');
            $n = 2;
            do {
                $targetName = $stem . '-' . $n . ($ext !== '' ? '.' . $ext : '');
                $target = $dstDir . '/' . $targetName;
                $n++;
            } while (file_exists($target));
        }
        if (!@copy($src, $target)) { $failed++; continue; }
        if ($move && !@unlink($src)) { $failed++; continue; }
        $copied++;
    }
    if ($copied > 0 || $skipped > 0) {
        install_size_forget();
        return ['ok' => true, 'copied' => $copied, 'skipped' => $skipped, 'failed' => $failed];
    }
    return ['ok' => false, 'copied' => 0, 'skipped' => $skipped, 'failed' => $failed,
        'error' => t($move ? 'files_move_failed' : 'files_copy_failed')];
}

/**
 * Benennt eine nicht verwendete Datei des Dateien-Tabs um (Stamm neu,
 * originale Endung bleibt). Wie gallery_rename_image, aber fuer beliebige
 * Dateitypen und ohne Zugriff auf den reservierten gallery/-Bereich.
 * Umlaute bleiben erhalten; Namenskonflikt wird verweigert (kein -2).
 *
 * @return array{ok:bool,name?:string,error?:string}
 */
function files_rename_file(string $folder, string $name, string $rawNewStem): array
{
    $folder = trim($folder);
    $name = basename($name);
    if (!files_folder_is_valid($folder) || $name === '' || $name[0] === '.') {
        return ['ok' => false, 'error' => t('files_rename_failed')];
    }
    $key = files_file_key($folder, $name);
    if (function_exists('upload_is_used') && upload_is_used($key)) {
        return ['ok' => false, 'error' => sprintf(t('files_rename_inuse'), $name)];
    }
    $dir = files_folder_dir($folder);
    $src = $dir . '/' . $name;
    if (!is_file($src) || is_link($src)) {
        return ['ok' => false, 'error' => t('files_rename_failed')];
    }
    $rawBase = basename(str_replace('\\', '/', trim($rawNewStem)));
    $stem = (string)(pathinfo($rawBase, PATHINFO_FILENAME) ?? '');
    $stem = preg_replace('/[\x00-\x1F\x7F]+/u', '', $stem) ?? '';
    if (class_exists('Normalizer')) {
        $norm = \Normalizer::normalize($stem, \Normalizer::FORM_C);
        if (is_string($norm) && $norm !== '') { $stem = $norm; }
    }
    $stem = function_exists('mb_strtolower') ? mb_strtolower($stem, 'UTF-8') : strtolower($stem);
    $stem = preg_replace('/[^\pL\pN_-]+/u', '-', $stem) ?? '';
    $stem = preg_replace('/-{2,}/', '-', $stem) ?? $stem;
    $stem = trim($stem, '-_');
    if (function_exists('mb_strlen') && mb_strlen($stem, 'UTF-8') > 80) {
        $stem = rtrim(mb_substr($stem, 0, 80, 'UTF-8'), '-_');
    } elseif (strlen($stem) > 80) {
        $stem = rtrim(substr($stem, 0, 80), '-_');
    }
    if ($stem === '') {
        return ['ok' => false, 'error' => t('files_rename_invalid')];
    }
    $ext = strtolower((string)(pathinfo($name, PATHINFO_EXTENSION) ?? ''));
    $newName = $stem . ($ext !== '' ? '.' . $ext : '');
    if ($newName === $name) {
        return ['ok' => true, 'name' => $newName];
    }
    $dst = $dir . '/' . $newName;
    if (file_exists($dst) || is_link($dst)) {
        return ['ok' => false, 'error' => sprintf(t('files_rename_exists'), $newName)];
    }
    if (!@rename($src, $dst)) {
        return ['ok' => false, 'error' => t('files_rename_failed')];
    }
    install_size_forget();
    return ['ok' => true, 'name' => $newName];
}

/**
 * Benennt einen Dateien-Unterordner um und laesst Verweise in Seiten und
 * Einstellungen (Logo/Hintergrund) automatisch mitwandern, damit keine
 * Links brechen. Pfade koennen roh oder URL-kodiert gespeichert sein.
 *
 * @return array{ok:bool,folder?:string,updated?:int,error?:string}
 */


function files_rename_folder(string $oldFolder, string $rawNewName): array
{
    $oldFolder = trim($oldFolder);
    if ($oldFolder === '' || $oldFolder === 'gallery' || !gallery_is_valid_folder($oldFolder)) {
        return ['ok' => false, 'error' => t('files_folder_invalid')];
    }
    $newSlug = gallery_normalize_folder($rawNewName);
    if ($newSlug === '' || $newSlug === 'gallery' || !gallery_is_valid_folder($newSlug)) {
        return ['ok' => false, 'error' => t('files_folder_invalid')];
    }
    if ($newSlug === $oldFolder) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    $oldDir = files_folder_dir($oldFolder);
    if (!is_dir($oldDir) || is_link($oldDir)) {
        return ['ok' => false, 'error' => t('files_folder_not_found')];
    }
    $newDir = files_folder_dir($newSlug);
    if (is_dir($newDir) || file_exists($newDir)) {
        return ['ok' => false, 'error' => t('gallery_folder_exists')];
    }
    if (!@rename($oldDir, $newDir)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    $pairs = [
        ['data/uploads/' . rawurlencode($oldFolder) . '/', 'data/uploads/' . rawurlencode($newSlug) . '/'],
        ['data/uploads/' . $oldFolder . '/', 'data/uploads/' . $newSlug . '/'],
    ];
    $updated = 0;
    if (function_exists('read_pages') && function_exists('write_pages')) {
        $pages = read_pages();
        $changed = false;
        foreach ($pages as &$page) {
            if (!is_array($page)) {
                continue;
            }
            $content = (string)($page['content'] ?? '');
            $orig = $content;
            foreach ($pairs as [$o, $n]) {
                if ($o !== $n && strpos($content, $o) !== false) {
                    $content = str_replace($o, $n, $content);
                }
            }
            if ($content !== $orig) {
                $page['content'] = $content;
                $updated++;
                $changed = true;
            }
        }
        unset($page);
        if ($changed) {
            write_pages($pages);
        }
    }
    if (function_exists('read_settings') && function_exists('write_settings')) {
        $settings = read_settings();
        $changed = false;
        foreach (['site_logo', 'bg_light', 'bg_dark', 'header_bg_light', 'header_bg_dark', 'header_bg_image'] as $field) {
            $val = trim((string)($settings[$field] ?? ''));
            if ($val === '') {
                continue;
            }
            foreach ([[$oldFolder . '/', $newSlug . '/'], [rawurlencode($oldFolder) . '/', rawurlencode($newSlug) . '/']] as [$o, $n]) {
                if (strpos($val, $o) === 0) {
                    $settings[$field] = $n . substr($val, strlen($o));
                    $updated++;
                    $changed = true;
                    break;
                }
            }
        }
        if ($changed) {
            write_settings($settings);
        }
    }
    install_size_forget();
    return ['ok' => true, 'folder' => $newSlug, 'updated' => $updated];
}

/**
 * Loescht einen Dateien-Unterordner samt Inhalt. Enth\u00e4lt er verwendete
 * Dateien, bleibt er komplett stehen (Schutz wie beim Galerie-Ordner).
 *
 * @return array{ok:bool,deleted_files?:int,error?:string}
 */
function files_delete_folder(string $folder): array
{
    $folder = trim($folder);
    if ($folder === '' || $folder === 'gallery' || !gallery_is_valid_folder($folder)) {
        return ['ok' => false, 'error' => t('files_folder_invalid')];
    }
    $dir = files_folder_dir($folder);
    if (!is_dir($dir) || is_link($dir)) {
        return ['ok' => false, 'error' => t('files_folder_not_found')];
    }
    if (function_exists('upload_is_used')) {
        $used = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_file($path) && upload_is_used(files_file_key($folder, $entry))) {
                $used[] = $entry;
            }
        }
        if ($used !== []) {
            return ['ok' => false, 'error' => sprintf(t('files_folder_inuse'), implode(', ', $used))];
        }
    }
    $deleted = 0;
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $dir . '/' . $entry;
        if (is_file($path) || is_link($path)) {
            if (@unlink($path)) {
                $deleted++;
            }
        }
    }
    if (!@rmdir($dir)) {
        return ['ok' => false, 'error' => t('files_folder_delete_failed')];
    }
    install_size_forget();
    return ['ok' => true, 'deleted_files' => $deleted];
}

/** Dateien einer Ebene ('' = Hauptordner) fuer den Dateien-Tab auflisten. */
function admin_files_entries_in_folder(string $folder = ''): array
{
    $imageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];
    $videoExt = ['mp4', 'webm', 'ogv', 'ogg', 'mov', 'm4v'];
    $audioExt = ['mp3', 'm4a', 'm4b', 'aac', 'aif', 'aiff', 'caf', 'wav', 'flac', 'oga', 'opus', 'wma'];
    $dir = files_folder_dir($folder);
    $entries = [];
    foreach (glob($dir . '/*') ?: [] as $file) {
        if (!is_file($file) || is_link($file)) {
            continue;
        }
        $name = basename($file);
        if ($name === '' || $name[0] === '.') {
            continue;
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, $imageExt, true)) {
            $type = 'image';
        } elseif (in_array($ext, $videoExt, true)) {
            $type = 'video';
        } elseif (in_array($ext, $audioExt, true)) {
            $type = 'audio';
        } elseif ($ext === 'pdf') {
            $type = 'pdf';
        } else {
            $type = 'file';
        }
        $size = (int)filesize($file);
        $encFolder = $folder !== '' ? rawurlencode($folder) . '/' : '';
        $entries[] = [
            'name' => $name,
            'folder' => $folder,
            'key' => files_file_key($folder, $name),
            'url' => url('data/uploads/' . $encFolder . rawurlencode($name)),
            'type' => $type,
            'ext' => $ext,
            'size' => $size,
            'sizeLabel' => admin_files_human_size($size),
            'modified' => (int)filemtime($file),
        ];
    }
    usort($entries, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);
    return $entries;
}

function admin_files_entries(): array
{
    return admin_files_entries_in_folder('');
}

/** $_FILES fuer einzelne und multiple Uploads auf ein Format bringen. */
function admin_files_normalize_uploads(): array
{
    $out = [];
    if (isset($_FILES['files']) && is_array($_FILES['files'])) {
        $group = $_FILES['files'];
        if (isset($group['name']) && is_array($group['name'])) {
            foreach ($group['name'] as $i => $name) {
                if ((int)($group['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $out[] = [
                    'name' => (string)$name,
                    'type' => (string)($group['type'][$i] ?? ''),
                    'tmp_name' => (string)($group['tmp_name'][$i] ?? ''),
                    'error' => (int)($group['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                    'size' => (int)($group['size'][$i] ?? 0),
                ];
            }
        } else {
            $out[] = $group;
        }
    } elseif (isset($_FILES['file']) && is_array($_FILES['file'])) {
        $out[] = $_FILES['file'];
    }
    return $out;
}

/** Eine Datei speichern. Erfolg und doppelte Dateien werden unterschieden. */
function admin_files_store(array $file, array $config, string $folder = '', bool $allowDuplicateReuse = true): array
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    $effectiveMax = admin_files_effective_max_size($config);
    // Beschriftung der Fehlermeldung: die effektive Grenze, ersatzweise der
    // Wert aus der php.ini (falls beide ini-Werte unbegrenzt sind).
    $maxMb = $effectiveMax > 0
        ? max(1, (int)floor($effectiveMax / 1048576))
        : max(1, (int)floor(admin_files_ini_bytes((string)ini_get('upload_max_filesize')) / 1048576));
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => sprintf(t('files_too_large'), $maxMb)];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => t('upload_error')];
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => t('upload_error')];
    }
    if ($effectiveMax > 0 && (int)($file['size'] ?? 0) > $effectiveMax) {
        return ['ok' => false, 'error' => sprintf(t('files_too_large'), $maxMb)];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = strtolower((string)$finfo->file($tmp));
    $original = basename(str_replace('\\', '/', (string)($file['name'] ?? '')));
    $origExt = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $origExt = preg_replace('/[^a-z0-9]/', '', $origExt) ?? '';

    $fallback = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif',
        'image/webp' => 'webp', 'application/pdf' => 'pdf', 'video/mp4' => 'mp4',
        'video/webm' => 'webm', 'video/ogg' => 'ogv', 'application/ogg' => 'ogv',
        'video/quicktime' => 'mov', 'application/zip' => 'zip',
        'application/gzip' => 'gz', 'text/plain' => 'txt', 'text/csv' => 'csv',
        'application/json' => 'json',
    ];
    $ext = $origExt !== '' ? $origExt : (string)($fallback[$mime] ?? 'bin');
    if (admin_files_is_blocked($ext, $mime, $config)) {
        return ['ok' => false, 'error' => t('file_type_not_allowed')];
    }

    $name = admin_files_safe_name($original, $ext);
    $dir = files_folder_dir($folder);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }

    // Identische Dateien einmal ablegen, statt Kopien zu haeufen.
    $hash = hash_file('sha256', $tmp);
    if ($allowDuplicateReuse && $hash !== false) {
        foreach (glob($dir . '/*') ?: [] as $existing) {
            if (!is_file($existing) || filesize($existing) !== (int)($file['size'] ?? 0)) {
                continue;
            }
            if (hash_file('sha256', $existing) === $hash) {
                return ['ok' => true, 'name' => basename($existing), 'duplicate' => true, 'folder' => $folder];
            }
        }
    }

    $target = $dir . '/' . $name;
    if (file_exists($target)) {
        $name = pathinfo($name, PATHINFO_FILENAME) . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $dir . '/' . $name;
    }
    if (!move_uploaded_file($tmp, $target)) {
        return ['ok' => false, 'error' => t('save_failed')];
    }
    return ['ok' => true, 'name' => $name, 'duplicate' => false, 'folder' => $folder];
}

function handle_admin_files(): void
{
    require_role('admin');
    $tab = (string)($_GET['tab'] ?? '') === 'gallery' ? 'gallery' : 'files';
    $galleryFolders = gallery_list_folders();
    $galleryTotal = 0;
    $validFolderNames = [];
    foreach ($galleryFolders as $gf) {
        $galleryTotal += (int)$gf['count'];
        $validFolderNames[] = (string)$gf['name'];
    }
    $activeFolder = trim((string)($_GET['folder'] ?? ''));
    if (!in_array($activeFolder, $validFolderNames, true)) {
        $activeFolder = '';
    }
    $galleryImages = $tab === 'gallery' ? gallery_list_images($activeFolder) : [];

    // Dateien-Tab: Ordner-Auswahl ('' = Hauptordner). Der Filter-Wert ist
    // 'alle' fuer alle Ebenen, '__root__' fuer nur den Hauptordner;
    // ohne ?folder= bleibt es bei der bisherigen Hauptordner-Sicht.
    $fileFolders = files_list_folders();
    $fileFolderNames = [];
    $fileTotal = 0;
    foreach ($fileFolders as $ff) {
        $fileFolderNames[] = (string)$ff['name'];
        $fileTotal += (int)$ff['count'];
    }
    $fileFilterRaw = isset($_GET['folder']) ? trim((string)$_GET['folder']) : null;
    $activeFileFolder = '';
    $fileFilter = 'root';
    if ($fileFilterRaw === 'alle' || $fileFilterRaw === '__all__' || $fileFilterRaw === 'all') {
        $fileFilter = 'all';
    } elseif ($fileFilterRaw === '__root__' || $fileFilterRaw === '') {
        $fileFilter = 'root';
        $activeFileFolder = '';
    } elseif ($fileFilterRaw !== null && in_array($fileFilterRaw, $fileFolderNames, true) && $fileFilterRaw !== '') {
        $fileFilter = 'folder';
        $activeFileFolder = $fileFilterRaw;
    }
    $fileItems = [];
    $fileItemFolders = []; // folder-name => [name => entry] fuer dedup bei 'alle'
    if ($fileFilter === 'all') {
        foreach ($fileFolders as $ff) {
            foreach (admin_files_entries_in_folder((string)$ff['name']) as $entry) {
                $fileItems[] = $entry;
            }
        }
        usort($fileItems, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);
    } else {
        $fileItems = admin_files_entries_in_folder($activeFileFolder);
    }

    render(theme_path('admin', 'files'), [
        'settings' => read_settings(),
        'files' => $fileItems,
        'fileFolders' => $fileFolders,
        'fileTotal' => $fileTotal,
        'activeFileFolder' => $activeFileFolder,
        'fileFilter' => $fileFilter,
        'config' => admin_files_config(),
        'activeTab' => $tab,
        'galleryFolders' => $galleryFolders,
        'galleryTotal' => $galleryTotal,
        'activeGalleryFolder' => $activeFolder,
        'galleryImages' => $galleryImages,
        'uploadUsage' => upload_usage_map(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_files_gallery_folder_create(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $res = gallery_create_folder((string)($_POST['name'] ?? ''));
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('save_failed')));
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    $folder = (string)$res['folder'];
    flash('success', str_replace('{name}', $folder, t('gallery_folder_created')));
    redirect(url('admin/files') . '?tab=gallery&folder=' . rawurlencode($folder));
}

function handle_admin_files_gallery_folder_rename(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $oldFolder = trim((string)($_POST['folder'] ?? ''));
    $newName = (string)($_POST['new_name'] ?? '');
    $res = gallery_rename_folder($oldFolder, $newName);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('save_failed')));
        $qs = '?tab=gallery' . ($oldFolder !== '' ? '&folder=' . rawurlencode($oldFolder) : '');
        redirect(url('admin/files') . $qs);
        return;
    }
    $newFolder = (string)$res['folder'];
    $updatedPages = (int)($res['updated_pages'] ?? 0);
    $tpl = $updatedPages > 0 ? t('gallery_folder_renamed_pages') : t('gallery_folder_renamed');
    flash('success', str_replace(
        ['{old}', '{new}', '{n}'],
        [$oldFolder, $newFolder, (string)$updatedPages],
        $tpl
    ));
    redirect(url('admin/files') . '?tab=gallery&folder=' . rawurlencode($newFolder));
}

function handle_admin_files_gallery_folder_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $res = gallery_delete_folder($folder);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('gallery_folder_delete_failed')));
        redirect(url('admin/files') . '?tab=gallery&folder=' . rawurlencode($folder));
        return;
    }
    flash('success', sprintf(t('gallery_folder_deleted'), $folder, (int)($res['deleted_files'] ?? 0)));
    redirect(url('admin/files') . '?tab=gallery');
}

function handle_admin_files_gallery_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $name = basename((string)($_POST['name'] ?? ''));
    $qs = '?tab=gallery' . ($folder !== '' ? '&folder=' . rawurlencode($folder) : '');
    $relative = 'gallery/' . ($folder !== '' ? $folder . '/' : '') . $name;
    if (upload_is_used($relative)) {
        flash('error', sprintf(t('upload_delete_inuse'), upload_usage_describe($relative)));
        redirect(url('admin/files') . $qs);
        return;
    }
    if (gallery_delete_image($folder, $name)) {
        flash('success', t('files_deleted') . ' ' . $name);
    } else {
        flash('error', t('files_delete_failed'));
    }
    redirect(url('admin/files') . $qs);
}


function handle_admin_files_rename(): void
{
    require_role('admin');
    if (!is_post()) { redirect(url('admin/files')); return; }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $folderNames = [];
    foreach (files_list_folders() as $ff) { $folderNames[] = (string)$ff['name']; }
    if (!in_array($folder, $folderNames, true)) { $folder = ''; }
    $name = basename((string)($_POST['name'] ?? ''));
    $newStem = trim((string)($_POST['new_name'] ?? ''));
    $view = trim((string)($_POST['view'] ?? ''));
    if ($view === 'all' || $view === '__all__') {
        $qs = '?folder=' . rawurlencode('__all__');
    } else {
        $qs = '?folder=' . rawurlencode($folder === '' ? '__root__' : $folder);
    }
    $key = files_file_key($folder, $name);
    if (upload_is_used($key)) {
        flash('error', sprintf(t('files_rename_inuse'), $name));
        redirect(url('admin/files') . $qs);
        return;
    }
    $res = files_rename_file($folder, $name, $newStem);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('files_rename_failed')));
        redirect(url('admin/files') . $qs);
        return;
    }
    flash('success', sprintf(t('files_rename_done'), $name, (string)$res['name']));
    redirect(url('admin/files') . $qs);
}

function handle_admin_files_gallery_rename(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $name = basename((string)($_POST['name'] ?? ''));
    $newStem = trim((string)($_POST['new_name'] ?? ''));
    $qs = '?tab=gallery' . ($folder !== '' ? '&folder=' . rawurlencode($folder) : '');
    $relative = 'gallery/' . ($folder !== '' ? $folder . '/' : '') . $name;
    if (upload_is_used($relative)) {
        flash('error', sprintf(t('gallery_rename_inuse'), $name));
        redirect(url('admin/files') . $qs);
        return;
    }
    $res = gallery_rename_image($folder, $name, $newStem);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('gallery_rename_failed')));
        redirect(url('admin/files') . $qs);
        return;
    }
    flash('success', sprintf(t('gallery_rename_done'), $name, (string)$res['name']));
    redirect(url('admin/files') . $qs);
}

function handle_admin_files_gallery_copy(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $from = trim((string)($_POST['from_folder'] ?? ''));
    $to = trim((string)($_POST['to_folder'] ?? '')); if ($to === '__root__') { $to = ''; }
    $names = $_POST['names'] ?? [];
    $names = is_array($names) ? array_values(array_filter(array_map('strval', $names), static fn($n): bool => $n !== '')) : [];
    $qs = '?tab=gallery' . ($from !== '' ? '&folder=' . rawurlencode($from) : '');
    if ($names === []) {
        flash('error', t('gallery_copy_none'));
        redirect(url('admin/files') . $qs);
        return;
    }
    $res = gallery_copy_images($from, $names, $to);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('gallery_copy_failed')));
        redirect(url('admin/files') . $qs);
        return;
    }
    $msg = sprintf(t('gallery_copy_done'), (int)$res['copied'], (int)$res['skipped'], $to === '' ? t('gallery_folder_root') : $to);
    if (!empty($res['failed'])) {
        $msg .= ' ' . sprintf(t('gallery_copy_failed_n'), (int)$res['failed']);
    }
    flash('success', $msg);
    $destQs = '?tab=gallery&folder=' . rawurlencode($to);
    redirect(url('admin/files') . $destQs);
}

function handle_admin_files_gallery_move(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files') . '?tab=gallery');
        return;
    }
    require_csrf();
    $from = trim((string)($_POST['from_folder'] ?? ''));
    $to = trim((string)($_POST['to_folder'] ?? '')); if ($to === '__root__') { $to = ''; }
    $names = $_POST['names'] ?? [];
    $names = is_array($names) ? array_values(array_filter(array_map('strval', $names), static fn($n): bool => $n !== '')) : [];
    $qs = '?tab=gallery' . ($from !== '' ? '&folder=' . rawurlencode($from) : '');
    if ($names === []) {
        flash('error', t('gallery_copy_none'));
        redirect(url('admin/files') . $qs);
        return;
    }
    // Defense in depth: verwendete Bilder gar nicht erst verschieben
    // (gallery_move_images prueft das zusaetzlich im Kern).
    $movable = [];
    foreach ($names as $name) {
        $base = basename($name);
        $relative = 'gallery/' . ($from !== '' ? $from . '/' : '') . $base;
        if (!upload_is_used($relative)) {
            $movable[] = $base;
        }
    }
    if ($movable === []) {
        flash('error', t('gallery_move_inuse'));
        redirect(url('admin/files') . $qs);
        return;
    }
    $res = gallery_move_images($from, $movable, $to);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('gallery_move_failed')));
        redirect(url('admin/files') . $qs);
        return;
    }
    $msg = sprintf(t('gallery_move_done'), (int)$res['copied'], (int)$res['skipped'], $to === '' ? t('gallery_folder_root') : $to);
    if (!empty($res['failed'])) {
        $msg .= ' ' . sprintf(t('gallery_copy_failed_n'), (int)$res['failed']);
    }
    flash('success', $msg);
    redirect(url('admin/files') . '?tab=gallery&folder=' . rawurlencode($to));
}


function files_copy_move_redirect_back(): string
{
    $view = trim((string)($_POST['view'] ?? ''));
    if ($view === 'all' || $view === '__all__') {
        return '?folder=' . rawurlencode('__all__');
    }
    if ($view === 'folder') {
        $folder = trim((string)($_POST['back_folder'] ?? ''));
        $folderNames = [];
        foreach (files_list_folders() as $ff) { $folderNames[] = (string)$ff['name']; }
        if ($folder !== '' && in_array($folder, $folderNames, true)) {
            return '?folder=' . rawurlencode($folder);
        }
    }
    return '?folder=' . rawurlencode('__root__');
}

function handle_admin_files_copy(): void
{
    require_role('admin');
    if (!is_post()) { redirect(url('admin/files')); return; }
    require_csrf();
    $to = trim((string)($_POST['to_folder'] ?? '')); if ($to === '__root__') { $to = ''; }
    $keys = $_POST['keys'] ?? [];
    $keys = is_array($keys) ? array_values(array_filter(array_map('strval', $keys), static fn($k): bool => trim($k) !== '')) : [];
    if ($keys === []) {
        flash('error', t('files_copy_none'));
        redirect(url('admin/files') . files_copy_move_redirect_back());
        return;
    }
    $res = files_copy_or_move_files($keys, $to, false);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('files_copy_failed')));
        redirect(url('admin/files') . files_copy_move_redirect_back());
        return;
    }
    $msg = sprintf(t('files_copy_done'), (int)$res['copied'], (int)$res['skipped'], $to === '' ? t('files_folder_root') : $to);
    if (!empty($res['failed'])) { $msg .= ' ' . sprintf(t('files_copy_failed_n'), (int)$res['failed']); }
    flash('success', $msg);
    redirect(url('admin/files') . '?folder=' . rawurlencode($to === '' ? '__root__' : $to));
}

function handle_admin_files_move(): void
{
    require_role('admin');
    if (!is_post()) { redirect(url('admin/files')); return; }
    require_csrf();
    $to = trim((string)($_POST['to_folder'] ?? '')); if ($to === '__root__') { $to = ''; }
    $keys = $_POST['keys'] ?? [];
    $keys = is_array($keys) ? array_values(array_filter(array_map('strval', $keys), static fn($k): bool => trim($k) !== '')) : [];
    if ($keys === []) {
        flash('error', t('files_copy_none'));
        redirect(url('admin/files') . files_copy_move_redirect_back());
        return;
    }
    $movable = [];
    foreach ($keys as $key) {
        $parsed = files_parse_key($key);
        if ($parsed === null) { $movable[] = $key; continue; }
        $fileKey = files_file_key($parsed['folder'], $parsed['name']);
        if (!upload_is_used($fileKey)) { $movable[] = $key; }
    }
    if ($movable === []) {
        flash('error', t('files_move_inuse'));
        redirect(url('admin/files') . files_copy_move_redirect_back());
        return;
    }
    $res = files_copy_or_move_files($movable, $to, true);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('files_move_failed')));
        redirect(url('admin/files') . files_copy_move_redirect_back());
        return;
    }
    $msg = sprintf(t('files_move_done'), (int)$res['copied'], (int)$res['skipped'], $to === '' ? t('files_folder_root') : $to);
    if (!empty($res['failed'])) { $msg .= ' ' . sprintf(t('files_copy_failed_n'), (int)$res['failed']); }
    flash('success', $msg);
    redirect(url('admin/files') . '?folder=' . rawurlencode($to === '' ? '__root__' : $to));
}

function handle_admin_files_folder_create(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files'));
        return;
    }
    require_csrf();
    $res = files_create_folder((string)($_POST['name'] ?? ''));
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('save_failed')));
        redirect(url('admin/files'));
        return;
    }
    $folder = (string)$res['folder'];
    flash('success', str_replace('{name}', $folder, t('files_folder_created')));
    redirect(url('admin/files') . '?folder=' . rawurlencode($folder));
}

function handle_admin_files_folder_rename(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files'));
        return;
    }
    require_csrf();
    $oldFolder = trim((string)($_POST['folder'] ?? ''));
    $res = files_rename_folder($oldFolder, (string)($_POST['new_name'] ?? ''));
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('save_failed')));
        redirect(url('admin/files') . '?folder=' . rawurlencode($oldFolder));
        return;
    }
    $newFolder = (string)$res['folder'];
    $updated = (int)($res['updated'] ?? 0);
    $tpl = $updated > 0 ? t('files_folder_renamed_refs') : t('files_folder_renamed');
    flash('success', str_replace(['{old}', '{new}', '{n}'], [$oldFolder, $newFolder, (string)$updated], $tpl));
    redirect(url('admin/files') . '?folder=' . rawurlencode($newFolder));
}

function handle_admin_files_folder_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files'));
        return;
    }
    require_csrf();
    $folder = trim((string)($_POST['folder'] ?? ''));
    $res = files_delete_folder($folder);
    if (empty($res['ok'])) {
        flash('error', (string)($res['error'] ?? t('save_failed')));
        redirect(url('admin/files'));
        return;
    }
    flash('success', sprintf(t('files_folder_deleted'), $folder, (int)($res['deleted_files'] ?? 0)));
    redirect(url('admin/files'));
}

function handle_admin_files_upload(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files'));
        return;
    }
    require_csrf();

    $folder = trim((string)($_POST['folder'] ?? ''));
    $folderNames = [];
    foreach (files_list_folders() as $ff) { $folderNames[] = (string)$ff['name']; }
    if (!in_array($folder, $folderNames, true)) { $folder = ''; }
    $qs = '?folder=' . rawurlencode($folder === '' ? '__root__' : $folder);
    $config = admin_files_config();
    $uploads = admin_files_normalize_uploads();
    if ($uploads === []) {
        flash('error', t('no_file'));
        redirect(url('admin/files') . $qs);
        return;
    }

    $ok = [];
    $errors = [];
    foreach ($uploads as $file) {
        $result = admin_files_store($file, $config, $folder);
        if (!empty($result['ok'])) {
            $ok[] = (string)$result['name'];
        } else {
            $errors[] = (string)($result['error'] ?? t('upload_error'));
        }
    }

    if ($ok !== []) {
        install_size_forget();
        $list = implode(', ', array_slice($ok, 0, 8));
        if (count($ok) > 8) {
            $list .= ' …';
        }
        flash('success', t('files_uploaded') . ' ' . $list);
    }
    if ($errors !== []) {
        flash('error', t('files_upload_failed') . ' ' . implode(' ', array_unique(array_slice($errors, 0, 3))));
    }
    redirect(url('admin/files') . $qs);
}

/**
 * Installationsgroesse sofort neu messen. POST mit CSRF, damit ein
 * versehentlicher Klick oder ein Link-Vorabruf den Zwischenspeicher nicht
 * loescht; danach zurueck aufs Dashboard.
 */
function handle_admin_size_refresh(): void
{
    if (!is_post()) {
        redirect(url('admin'));
        return;
    }
    require_csrf();
    install_size(0, true);
    flash('success', t('install_size_refreshed'));
    redirect(url('admin'));
}

/* ------------------------------------------------------- Kontakt-Postfach */

function handle_admin_messages(): void
{
    require_role('admin');
    $filter = (string)($_GET['filter'] ?? 'all');
    if (!in_array($filter, ['all', 'new', 'read', 'replied', 'spam'], true)) {
        $filter = 'all';
    }
    // Aufbewahrungsfrist beim Oeffnen anwenden: kein Cronjob noetig, und die
    // Liste zeigt nie Nachrichten, die eigentlich schon weg sein sollten.
    $purged = contact_purge_old();
    if ($purged > 0) {
        flash('success', sprintf(t('messages_purged'), $purged));
    }
    $all = contact_messages();
    $shown = [];
    foreach ($all as $message) {
        $status = (string)($message['status'] ?? 'new');
        if ($filter === 'all' || $status === $filter) {
            $shown[] = $message;
        }
    }
    render(theme_path('admin', 'messages'), [
        'messages' => $shown,
        'filter' => $filter,
        'counts' => [
            'all' => count($all),
            'new' => contact_message_count('new'),
            'read' => contact_message_count('read'),
            'replied' => contact_message_count('replied'),
            'spam' => contact_message_count('spam'),
        ],
        'retentionDays' => (int)(read_settings()['contact_retention_days'] ?? 0),
        'contactEnabled' => contact_enabled(),
        'settings' => read_settings(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_messages_view(): void
{
    require_role('admin');
    $id = trim((string)($_GET['id'] ?? ''));
    $message = $id !== '' ? contact_message($id) : null;
    if ($message === null) {
        flash('error', t('messages_not_found'));
        redirect(url('admin/messages'));
        return;
    }
    // Beim Oeffnen gilt die Nachricht als gelesen – wie im Mailprogramm.
    if ((string)($message['status'] ?? '') === 'new') {
        contact_message_set_status($id, 'read');
        $message['status'] = 'read';
    }
    render(theme_path('admin', 'message'), [
        'message' => $message,
        'settings' => read_settings(),
        'contactEnabled' => contact_enabled(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_messages_action(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/messages'));
        return;
    }
    require_csrf();
    $id = trim((string)($_POST['id'] ?? ''));
    $action = (string)($_POST['action'] ?? '');
    $filter = (string)($_POST['filter'] ?? '');
    $back = url('admin/messages' . (in_array($filter, ['new', 'read', 'replied', 'spam'], true) ? '?filter=' . $filter : ''));

    if ($id === '' || contact_message($id) === null) {
        flash('error', t('messages_not_found'));
        redirect($back);
        return;
    }

    if ($action === 'delete') {
        if (contact_message_delete($id)) {
            flash('success', t('messages_deleted'));
        } else {
            flash('error', t('save_failed'));
        }
    } elseif ($action === 'spam') {
        if (contact_message_set_status($id, 'spam')) {
            flash('success', t('messages_marked_spam'));
        } else {
            flash('error', t('save_failed'));
        }
    } elseif ($action === 'ham') {
        // Wurde die Nachricht schon beantwortet, faellt sie dahin zurueck und
        // nicht auf "gelesen".
        $target = contact_message($id);
        $hasReply = false;
        foreach (contact_message_replies(is_array($target) ? $target : []) as $reply) {
            if (!empty($reply['ok'])) {
                $hasReply = true;
                break;
            }
        }
        if (contact_message_set_status($id, $hasReply ? 'replied' : 'read')) {
            flash('success', t('messages_marked_ham'));
        } else {
            flash('error', t('save_failed'));
        }
    } elseif ($action === 'read') {
        contact_message_set_status($id, 'read');
    }
    redirect($back);
}

/**
 * Antwort aus dem CMS. Die Mail geht an den Besucher, das Reply-To an die
 * eigene Empfaengeradresse. Der Text wird in der Nachricht gespeichert, auch
 * wenn der Versand scheitert – dann steht der Fehler im Postfach.
 */
function handle_admin_messages_reply(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/messages'));
        return;
    }
    require_csrf();
    $id = trim((string)($_POST['id'] ?? ''));
    $back = url('admin/messages/view?id=' . urlencode($id));
    $message = $id !== '' ? contact_message($id) : null;
    if ($message === null) {
        flash('error', t('messages_not_found'));
        redirect(url('admin/messages'));
        return;
    }

    $subject = trim((string)($_POST['reply_subject'] ?? ''));
    $text = trim((string)($_POST['reply_text'] ?? ''));
    // Kopfzeilen sind keine Textzeilen.
    $subject = str_replace(["\r", "\n"], ' ', $subject);
    if ($subject === '') {
        $subject = t('messages_reply_subject', (string)(read_settings()['default_lang'] ?? 'de'));
    }
    if (contact_len($text) < 2) {
        flash('error', t('messages_reply_empty'));
        redirect($back);
        return;
    }

    $ok = false;
    $error = '';
    if (!mail_ready()) {
        $error = 'not_configured';
    } else {
        $result = contact_send_reply($message, $subject, $text);
        $ok = !empty($result['ok']);
        $error = (string)($result['error'] ?? '');
    }

    // Antwort immer protokollieren, damit der Text nicht verloren geht.
    $record = [
        'at' => function_exists('now_iso') ? now_iso() : date('c'),
        'subject' => $subject,
        'text' => $text,
        'by' => (string)(current_user()['username'] ?? ''),
        'ok' => $ok,
        'error' => $ok ? '' : $error,
    ];
    contact_message_add_reply($id, $record);

    if ($ok) {
        flash('success', t('messages_reply_sent'));
    } elseif ($error === 'not_configured') {
        flash('error', t('messages_reply_no_mail'));
    } else {
        flash('error', sprintf(t('messages_reply_failed'), $error));
    }
    redirect($back);
}

/** CSV-Export des Postfachs; der Filter der Liste wird uebernommen. */
function handle_admin_messages_export(): void
{
    require_role('admin');
    $filter = (string)($_GET['filter'] ?? 'all');
    if (!in_array($filter, ['all', 'new', 'read', 'replied', 'spam'], true)) {
        $filter = 'all';
    }
    $messages = [];
    foreach (contact_messages() as $message) {
        $status = (string)($message['status'] ?? 'new');
        if ($filter === 'all' || $status === $filter) {
            $messages[] = $message;
        }
    }
    $csv = contact_csv($messages);
    $name = 'nachrichten-' . ($filter === 'all' ? 'alle' : $filter) . '-' . date('Y-m-d') . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . (string)strlen($csv));
    header('Cache-Control: no-store');
    echo $csv;
    exit;
}

function handle_admin_files_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/files'));
        return;
    }
    require_csrf();

    $name = basename((string)($_POST['name'] ?? ''));
    $folder = trim((string)($_POST['folder'] ?? ''));
    $folderNames = [];
    foreach (files_list_folders() as $ff) { $folderNames[] = (string)$ff['name']; }
    if (!in_array($folder, $folderNames, true)) { $folder = ''; }
    $qs = '?folder=' . rawurlencode($folder === '' ? '__root__' : $folder);
    $dir = files_folder_dir($folder);
    $realDir = realpath($dir);
    $realFile = ($name !== '' && $name[0] !== '.') ? realpath($dir . '/' . $name) : false;
    if ($realDir === false || $realFile === false
        || strpos($realFile, $realDir . DIRECTORY_SEPARATOR) !== 0
        || !is_file($realFile)) {
        flash('error', t('files_delete_failed'));
        redirect(url('admin/files') . $qs);
        return;
    }
    $key = files_file_key($folder, $name);
    if (upload_is_used($key)) {
        flash('error', sprintf(t('upload_delete_inuse'), upload_usage_describe($key)));
        redirect(url('admin/files') . $qs);
        return;
    }
    if (@unlink($realFile)) {
        install_size_forget();
        flash('success', t('files_deleted') . ' ' . $name);
    } else {
        flash('error', t('files_delete_failed'));
    }
    redirect(url('admin/files') . $qs);
}

/**
 * Seite „Aktualisierung“: zeigt installierte und neueste Version aus dem
 * GitHub-Repository und bietet das Einspielen an.
 */
function handle_admin_update(): void
{
    require_role('admin');
    $force = !empty($_GET['check']);
    $info = update_latest_tag($force);
    $latestVersion = (string)($info['version'] ?? '');
    render(theme_path('admin', 'update'), [
        'settings' => read_settings(),
        'currentVersion' => WIKIWISE_VERSION,
        'latest' => $info,
        'updateAvailable' => !empty($info['ok']) && update_is_newer($latestVersion, WIKIWISE_VERSION),
        'writable' => update_writable_ok(),
        'zipAvailable' => class_exists('ZipArchive'),
        'repo' => update_repo(),
        'backups' => update_backup_list(),
    ], theme_path('admin', 'layout'));
}

/** Erneut bei GitHub nachsehen (Cache umgehen) und zurueck zur Seite. */
function handle_admin_update_check(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/update'));
        return;
    }
    require_csrf();
    update_latest_tag(true);
    redirect(url('admin/update'));
}

/** Einzelne Update-Sicherung aus data/updates/ löschen (mit Bestätigungsdialog im Formular). */
function handle_admin_update_backup_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/update'));
        return;
    }
    require_csrf();
    $name = basename((string)($_POST['backup'] ?? ''));
    if ($name !== '' && update_backup_delete($name)) {
        if (function_exists('install_size_forget')) {
            install_size_forget();
        }
        flash('success', sprintf(t('update_backup_deleted'), $name));
    } else {
        flash('error', t('update_backup_delete_failed'));
    }
    redirect(url('admin/update'));
}

/** Neueste Version herunterladen und die Programmdateien ersetzen. */
function handle_admin_update_run(): void
{
    require_role('admin');
    if (!is_post()) {
        redirect(url('admin/update'));
        return;
    }
    require_csrf();
    if (!class_exists('ZipArchive')) {
        flash('error', t('update_zip_unavailable'));
        redirect(url('admin/update'));
        return;
    }
    if (!update_writable_ok()) {
        flash('error', t('update_not_writable'));
        redirect(url('admin/update'));
        return;
    }
    $info = update_latest_tag(false);
    if (empty($info['ok']) || empty($info['url'])) {
        $err = (string)($info['error'] ?? '');
        flash('error', sprintf(t('update_check_failed'), $err !== '' ? $err : '?'));
        redirect(url('admin/update'));
        return;
    }
    $latestVersion = (string)($info['version'] ?? '');
    if (!update_is_newer($latestVersion, WIKIWISE_VERSION)) {
        flash('success', t('update_no_update'));
        redirect(url('admin/update'));
        return;
    }
    set_time_limit(300);
    $tmp = rtrim(sys_get_temp_dir(), '/\\') . '/ww-update-' . bin2hex(random_bytes(5)) . '.zip';
    $error = null;
    if (!update_download((string)$info['url'], $tmp, $error)) {
        @unlink($tmp);
        flash('error', sprintf(t('update_download_failed'), (string)($error ?? '')));
        redirect(url('admin/update'));
        return;
    }
    $result = update_install($tmp, $latestVersion, $error);
    @unlink($tmp);
    if ($result === null) {
        flash('error', t('update_failed') . ' ' . (string)($error ?? ''));
        redirect(url('admin/update'));
        return;
    }
    flash('success', sprintf(t('update_done'), (string)$result['version'], (int)$result['files'])
        . ' ' . sprintf(t('update_backup_hint'), (string)$result['backup']));
    redirect(url('admin/update'));
}

function handle_admin_backup(): void
{
    require_role('admin');
    if (!backup_zip_available()) {
        flash('error', t('zip_unavailable'));
        redirect(url('admin/backups'));
        return;
    }
    set_time_limit(300);
    $lock = backup_acquire_lock();
    if ($lock === false) {
        flash('error', t('backup_err_locked'));
        redirect(url('admin/backups'));
        return;
    }
    $stamp = date('Y-m-d-His');
    $zipPath = sys_get_temp_dir() . '/wikiwise-backup-' . $stamp . '-' . bin2hex(random_bytes(4)) . '.zip';
    $error = null;
    if (!backup_create_data_zip($zipPath, $error)) {
        backup_release_lock($lock);
        @unlink($zipPath);
        flash('error', t('backup_failed_create'));
        redirect(url('admin/backups'));
        return;
    }
    backup_release_lock($lock);
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="wikiwise-backup-' . $stamp . '.zip"');
    header('Content-Length: ' . (string)filesize($zipPath));
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

/**
 * Gibt die aktuelle Installation als Demo-Archiv aus: Seiten, Menues,
 * Aussehens-Einstellungen und Uploads, aber keine Benutzerkonten.
 */
function handle_admin_demo_export(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    if (!demo_feature_guard()) {
        redirect(url('admin/backups'));
        return;
    }
    if (!backup_zip_available()) {
        flash('error', t('backup_err_zip_unavailable'));
        redirect(url('admin/backups'));
        return;
    }
    set_time_limit(300);
    $lock = backup_acquire_lock();
    if ($lock === false) {
        flash('error', t('backup_err_locked'));
        redirect(url('admin/backups'));
        return;
    }
    $theme = active_theme();
    $demoName = demo_export_sanitize_name((string)($_POST['name'] ?? ''), $theme);
    $usedOnly = (string)($_POST['used_only'] ?? '1') !== '0';
    $stamp = date('Y-m-d-His');
    $zipPath = sys_get_temp_dir() . '/' . $demoName . '-' . $stamp . '-' . bin2hex(random_bytes(4)) . '.zip';
    $error = null;
    $ok = demo_write_zip($zipPath, $error, [
        'name' => $demoName,
        'used_only' => $usedOnly,
    ]);
    backup_release_lock($lock);
    if (!$ok) {
        @unlink($zipPath);
        $message = $error === 'demo_no_pages'
            ? t('demo_err_no_pages')
            : t('demo_err_export');
        flash('error', $message);
        redirect(url('admin/backups'));
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $demoName . '.zip"');
    header('Content-Length: ' . (string)filesize($zipPath));
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

/**
 * README-Seiten (cms-readme, readme-features) aus README.md und
 * README_features.md im Installationsordner aktualisieren.
 */
function handle_admin_demo_readme_sync(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    if (!demo_feature_guard()) {
        redirect(url('admin/backups'));
        return;
    }
    $result = demo_readme_sync();
    if (empty($result['ok'])) {
        $parts = array_merge((array)($result['missing'] ?? []), (array)($result['errors'] ?? []));
        $message = $parts !== []
            ? sprintf(t('readme_sync_missing'), implode(', ', array_unique($parts)))
            : t('readme_sync_failed');
        flash('error', $message);
        redirect(url('admin/backups'));
        return;
    }
    $updated = array_values(array_unique((array)($result['updated'] ?? [])));
    $created = array_values(array_unique((array)($result['created'] ?? [])));
    $missing = array_values(array_unique(array_merge((array)($result['missing'] ?? []), (array)($result['errors'] ?? []))));
    if ($updated !== [] && $created !== []) {
        flash('success', sprintf(t('readme_sync_ok_both'), implode(', ', $updated), implode(', ', $created)));
    } elseif ($updated !== []) {
        flash('success', sprintf(t('readme_sync_ok'), implode(', ', $updated)));
    } elseif ($created !== []) {
        flash('success', sprintf(t('readme_sync_created'), implode(', ', $created)));
    } elseif ($missing === []) {
        flash('success', t('readme_sync_unchanged'));
    }
    if ($missing !== []) {
        flash('error', sprintf(t('readme_sync_missing'), implode(', ', $missing)));
    }
    $githubFiles = array_values(array_unique((array)($result['github'] ?? [])));
    if ($githubFiles !== []) {
        flash('error', sprintf(t('readme_sync_github_fallback'), implode(', ', $githubFiles)));
    }
    $cacheFallback = array_values(array_unique((array)($result['cache_fallback'] ?? [])));
    if ($cacheFallback !== []) {
        flash('error', sprintf(t('readme_sync_cache_fallback'), implode(', ', $cacheFallback)));
    }
    $cachedFiles = array_values(array_unique((array)($result['cached'] ?? [])));
    if ($cachedFiles !== []) {
        flash('success', sprintf(t('readme_sync_saved_cache'), implode(', ', $cachedFiles)));
    }
    $cacheFailed = array_values(array_unique((array)($result['cache_failed'] ?? [])));
    if ($cacheFailed !== []) {
        flash('error', sprintf(t('readme_sync_cache_failed'), implode(', ', $cacheFailed)));
    }
    redirect(url('admin/backups'));
}

/**
 * Demo-Import direkt aus dem Dashboard. Gleiche Grenzen wie auf der
 * Sicherungsseite, nur mit Rueckkehr zum Dashboard.
 */
function handle_admin_demo_import(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    if (!demo_feature_guard()) {
        redirect(url('admin'));
        return;
    }
    require_csrf();
    if ((string)($_POST['confirm'] ?? '') !== '1') {
        flash('error', t('backup_confirm_required'));
        redirect(url('admin'));
        return;
    }
    $source = demo_pick_source(
        $_FILES['demo'] ?? null,
        (string)($_POST['demo_choice'] ?? '')
    );
    if (isset($source['error'])) {
        flash('error', $source['error'] === 'library_not_demo'
            ? t('demo_err_library_not_demo')
            : t('demo_err_library'));
        redirect(url('admin'));
        return;
    }
    if (empty($source['upload']) && !isset($source['path'])) {
        flash('error', t('backup_err_upload'));
        redirect(url('admin'));
        return;
    }
    set_time_limit(300);
    $result = !empty($source['upload'])
        ? backup_restore_uploaded_file($source['file'], true)
        : backup_restore_from_zip((string)$source['path'], true);
    if (empty($result['ok'])) {
        $message = admin_backup_error_message((string)($result['error'] ?? ''));
        if (!empty($result['rollback_failed'])) {
            $message .= ' ' . t('backup_rollback_failed');
        }
        flash('error', $message);
        redirect(url('admin'));
        return;
    }
    if (!backup_revalidate_session()) {
        flash('error', t('backup_restored_logged_out'));
        redirect(url('admin/login'));
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }
    $title = trim((string)($result['demo_title'] ?? ''));
    $uploads = (int)($result['uploads'] ?? 0);
    flash('success', $title !== ''
        ? sprintf(t('demo_import_ok_title'), $title, demo_upload_note($uploads))
        : sprintf(t('demo_import_ok'), demo_upload_note($uploads), (string)($result['snapshot'] ?? '')));
    redirect(url('admin'));
}

/* -------------------------------------------------------------- Sicherheit */

function handle_admin_security(): void
{
    require_role('admin');
    $entries = login_log_entries();
    render(theme_path('admin', 'security'), [
        'settings' => read_settings(),
        // Neueste zuerst, hoechstens 50 Zeilen: Aeltere stehen weiter in der
        // Datei, fuer die Ansicht reicht der letzte Tag.
        'entries' => array_slice(array_reverse($entries), 0, 50),
        'total' => count($entries),
        'stats' => login_log_stats($entries),
        'blocked' => login_blocked_entries(),
        'max_fails' => WW_LOGIN_MAX_FAILS,
        'window_minutes' => (int)(WW_LOGIN_FAIL_WINDOW / 60),
        'retention_days' => WW_LOGIN_LOG_DAYS,
        'max_entries' => WW_LOGIN_LOG_MAX,
        'remember_days' => remember_days(),
        'remember_min_days' => WW_REMEMBER_MIN_DAYS,
        'remember_max_days' => WW_REMEMBER_MAX_DAYS,
        'remember_count' => remember_active_count(),
        'login_puzzle' => puzzle_enabled('login'),
        'contact_puzzle' => puzzle_enabled('contact'),
        'integrity' => integrity_scan(true),
        'integrity_copies' => integrity_copies(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_security_puzzle(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    $settings = read_settings();
    $settings['login_puzzle'] = !empty($_POST['login_puzzle']);
    $settings['contact_puzzle'] = !empty($_POST['contact_puzzle']);
    if (write_settings($settings)) {
        flash('success', t('security_puzzle_saved'));
    } else {
        flash('error', t('save_failed'));
    }
    redirect(url('admin/security'));
}

function handle_admin_security_remember(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    $raw = trim((string)($_POST['remember_days'] ?? ''));
    $days = is_numeric($raw) ? (int)$raw : WW_REMEMBER_DEFAULT_DAYS;
    if ($days < WW_REMEMBER_MIN_DAYS) {
        $days = WW_REMEMBER_MIN_DAYS;
    } elseif ($days > WW_REMEMBER_MAX_DAYS) {
        $days = WW_REMEMBER_MAX_DAYS;
    }
    $settings = read_settings();
    $settings['remember_days'] = $days;
    if (write_settings($settings)) {
        if ($days === 0) {
            remember_revoke_all();
        }
        flash('success', t('security_remember_saved'));
    } else {
        flash('error', t('security_remember_save_failed'));
    }
    redirect(url('admin/security'));
}

function handle_admin_security_revoke_remember(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    remember_revoke_all();
    auth_rotate_session_epoch();
    $msg = t('security_remember_revoked_all');
    logout_user();
    session_start();
    session_regenerate_id(true);
    flash('success', $msg);
    redirect(url('admin/login'));
}

function handle_admin_security_clear(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    if (login_log_clear()) {
        flash('success', t('security_cleared'));
    } else {
        flash('error', t('security_clear_failed'));
    }
    redirect(url('admin/security'));
}

function handle_admin_stats(): void
{
    require_role('admin');
    $data = stats_read();
    $pages = read_pages();
    $chart = stats_chart($data, 30);
    $todayKey = date('Y-m-d');
    $todayPages = is_array($data['days'][$todayKey]['pages'] ?? null) ? $data['days'][$todayKey]['pages'] : [];
    $topRows = [];
    foreach (stats_top_pages($data, 30, 10) as $slug => $views) {
        $slug = (string)$slug;
        $page = $pages[$slug] ?? null;
        $exists = is_array($page) && page_is_published($page);
        $title = is_array($page) ? trim((string)($page['title'] ?? '')) : '';
        $topRows[] = [
            'slug' => $slug,
            'title' => $title !== '' ? $title : t('stats_page_gone'),
            'exists' => $exists,
            'lang' => is_array($page) ? (string)($page['lang'] ?? '') : '',
            'today' => (int)($todayPages[$slug] ?? 0),
            'views' => (int)$views,
        ];
    }
    render(theme_path('admin', 'stats'), [
        'settings' => read_settings(),
        'today' => stats_day_views($data, 0),
        'yesterday' => stats_day_views($data, 1),
        'week' => stats_recent_views($data, 7),
        'month' => stats_recent_views($data, 30),
        'total' => (int)($data['total'] ?? 0),
        'chart' => $chart,
        'topRows' => $topRows,
        'retentionDays' => WW_STATS_RETENTION_DAYS,
        'statsEnabled' => stats_enabled(),
    ], theme_path('admin', 'layout'));
}

function handle_admin_stats_clear(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    if (stats_clear()) {
        flash('success', t('stats_cleared'));
    } else {
        flash('error', t('stats_clear_failed'));
    }
    redirect(url('admin/stats'));
}

function handle_admin_backups(): void
{
    require_role('admin');
    $snapshotDir = backup_snapshots_dir();
    render(theme_path('admin', 'backup'), [
        'settings' => read_settings(),
        'snapshots' => backup_list_snapshots(),
        'zip_available' => backup_zip_available(),
        'max_upload' => backup_max_upload_bytes(),
        'retention' => WW_BACKUP_SNAPSHOT_RETENTION,
        'snapshot_dir_ready' => is_dir($snapshotDir) ? is_writable($snapshotDir) : is_writable(DATA_DIR),
        'integrity' => integrity_scan(true),
        'demo_preview' => demo_feature_enabled() ? demo_export_preview() : null,
        'readme_sync' => demo_feature_enabled() ? demo_readme_sync_status() : [],
    ], theme_path('admin', 'layout'));
}

function handle_admin_backup_snapshot(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    if (!backup_zip_available()) {
        flash('error', t('backup_err_zip_unavailable'));
        redirect(url('admin/backups'));
        return;
    }
    set_time_limit(300);
    $lock = backup_acquire_lock();
    if ($lock === false) {
        flash('error', t('backup_err_locked'));
        redirect(url('admin/backups'));
        return;
    }
    $error = null;
    $name = backup_create_snapshot('snapshot', $error);
    if ($name === null) {
        backup_release_lock($lock);
        flash('error', admin_backup_error_message((string)$error));
        redirect(url('admin/backups'));
        return;
    }
    backup_prune_snapshots();
    backup_release_lock($lock);
    flash('success', sprintf(t('backup_snapshot_created'), $name));
    redirect(url('admin/backups'));
}

function handle_admin_backup_restore(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    $name = (string)($_POST['name'] ?? '');
    $path = backup_snapshot_path($name);
    if ($path === null) {
        flash('error', t('backup_snapshot_not_found'));
        redirect(url('admin/backups'));
        return;
    }
    set_time_limit(300);
    admin_backup_finish_restore(backup_restore_from_zip($path));
}

function handle_admin_backup_restore_upload(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    // Bei einem zu grossen POST sind $_POST und $_FILES leer; dann greift
    // die CSRF-Pruefung nicht und wir melden den Grund direkt.
    $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    $postMax = backup_parse_ini_bytes((string)ini_get('post_max_size'));
    if (($contentLength > 0 && $postMax > 0 && $contentLength > $postMax)
        || ($_POST === [] && $_FILES === [] && $contentLength > 0)) {
        flash('error', t('backup_err_upload_too_large'));
        redirect(url('admin/backups'));
        return;
    }
    require_csrf();
    if ((string)($_POST['confirm'] ?? '') !== '1') {
        flash('error', t('backup_confirm_required'));
        redirect(url('admin/backups'));
        return;
    }
    $requireDemo = (string)($_POST['kind'] ?? '') === 'demo';
    if ($requireDemo && !demo_feature_guard()) {
        redirect(url('admin/backups'));
        return;
    }
    if ($requireDemo) {
        // Demo-Import: hochgeladene Datei oder eine Demo aus dem Ordner demos/.
        $source = demo_pick_source(
            $_FILES['backup'] ?? null,
            (string)($_POST['demo_choice'] ?? '')
        );
        if (isset($source['error'])) {
            flash('error', $source['error'] === 'library_not_demo'
                ? t('demo_err_library_not_demo')
                : t('demo_err_library'));
            redirect(url('admin/backups'));
            return;
        }
        if (empty($source['upload']) && !isset($source['path'])) {
            flash('error', t('backup_err_upload'));
            redirect(url('admin/backups'));
            return;
        }
        set_time_limit(300);
        admin_backup_finish_restore(!empty($source['upload'])
            ? backup_restore_uploaded_file($source['file'], true)
            : backup_restore_from_zip((string)$source['path'], true));
        return;
    }
    if (!isset($_FILES['backup']) || !is_array($_FILES['backup'])) {
        flash('error', t('backup_err_upload'));
        redirect(url('admin/backups'));
        return;
    }
    set_time_limit(300);
    admin_backup_finish_restore(backup_restore_uploaded_file($_FILES['backup'], false));
}

function handle_admin_backup_delete(): void
{
    require_role('admin');
    if (!is_post()) {
        http_response_code(405);
        return;
    }
    require_csrf();
    $name = (string)($_POST['name'] ?? '');
    if (backup_snapshot_path($name) === null) {
        flash('error', t('backup_snapshot_not_found'));
    } elseif (backup_delete_snapshot($name)) {
        flash('success', sprintf(t('backup_snapshot_deleted'), $name));
    } else {
        flash('error', t('backup_snapshot_delete_failed'));
    }
    redirect(url('admin/backups'));
}

function handle_admin_backup_snapshot_download(): void
{
    require_role('admin');
    $name = (string)($_GET['name'] ?? '');
    $path = backup_snapshot_path($name);
    if ($path === null) {
        flash('error', t('backup_snapshot_not_found'));
        redirect(url('admin/backups'));
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', $name) . '"');
    header('Content-Length: ' . (string)filesize($path));
    readfile($path);
    exit;
}

function admin_backup_finish_restore(array $result): void
{
    if (empty($result['ok'])) {
        $message = admin_backup_error_message((string)($result['error'] ?? ''));
        if (!empty($result['rollback_failed'])) {
            $message .= ' ' . t('backup_rollback_failed');
        }
        flash('error', $message);
        redirect(url('admin/backups'));
        return;
    }

    if (!backup_revalidate_session()) {
        flash('error', t('backup_restored_logged_out'));
        redirect(url('admin/login'));
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }
    if (!empty($result['demo'])) {
        $title = trim((string)($result['demo_title'] ?? ''));
        $uploads = (int)($result['uploads'] ?? 0);
        $snapshot = (string)($result['snapshot'] ?? '');
        flash('success', $title !== ''
            ? sprintf(t('demo_import_ok_title'), $title, demo_upload_note($uploads))
            : sprintf(t('demo_import_ok'), demo_upload_note($uploads), $snapshot));
        redirect(url('admin/backups'));
        return;
    }
    flash('success', sprintf(
        t('backup_restore_ok'),
        (int)($result['files'] ?? 0),
        (int)($result['uploads'] ?? 0),
        (string)($result['snapshot'] ?? '')
    ));
    $user = current_user();
    redirect(url((($user['role'] ?? '') === 'admin') ? 'admin/backups' : 'admin'));
}

function admin_backup_error_message(string $code): string
{
    $map = [
        'zip_unavailable' => 'backup_err_zip_unavailable',
        'upload_missing' => 'backup_err_upload',
        'upload_error' => 'backup_err_upload',
        'upload_too_large' => 'backup_err_upload_too_large',
        'upload_type' => 'backup_err_upload_type',
        'locked' => 'backup_err_locked',
        'pre_snapshot_failed' => 'backup_err_snapshot',
        'snapshot_dir' => 'backup_err_snapshot',
        'snapshot_write' => 'backup_err_snapshot',
        'zip_invalid' => 'backup_err_zip',
        'zip_empty' => 'backup_err_zip',
        'zip_encrypted' => 'backup_err_zip',
        'zip_duplicate' => 'backup_err_zip',
        'zip_open' => 'backup_err_zip',
        'zip_read' => 'backup_err_zip',
        'zip_too_many' => 'backup_err_too_large',
        'zip_too_large' => 'backup_err_too_large',
        'zip_unsafe' => 'backup_err_unsafe',
        'file_type' => 'backup_err_unsafe',
        'core_missing' => 'backup_err_core_missing',
        'json_invalid' => 'backup_err_json',
        'no_admin' => 'backup_err_no_admin',
        'not_demo' => 'demo_err_not_demo',
        'demo_invalid' => 'demo_err_invalid',
        'demo_no_pages' => 'demo_err_no_pages',
        'extract_failed' => 'backup_err_write',
        'apply_failed' => 'backup_err_write',
        'write_failed' => 'backup_err_write',
        'zip_write' => 'backup_err_write',
    ];
    return t($map[$code] ?? 'backup_err_generic');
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

/** Dashboard-Karten: Reihenfolge, sichtbare Karten und Offen-Stand sofort speichern (JSON, CSRF). */
function handle_admin_dashboard_cards(): void
{
    if (!is_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'unauthorized']);
        exit;
    }
    if (!is_post()) {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
        exit;
    }
    require_csrf();
    $username = (string)((current_user() ?? [])['username'] ?? '');
    $order = $_POST['order'] ?? [];
    $visible = $_POST['visible'] ?? [];
    $open = isset($_POST['open']) ? (string)$_POST['open'] === '1' : true;
    $ok = dashboard_cards_save($username, [
        'order' => is_array($order) ? $order : [],
        'visible' => is_array($visible) ? $visible : [],
        'open' => $open,
    ]);
    header('Content-Type: application/json');
    echo json_encode(['ok' => $ok]);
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
    if (!backup_zip_available()) {
        flash('error', t('zip_unavailable'));
        redirect(url('admin/backups'));
        return;
    }
    $lock = backup_acquire_lock();
    if ($lock === false) {
        flash('error', t('backup_err_locked'));
        redirect(url('admin/backups'));
        return;
    }
    $stamp = date('Y-m-d-His');
    $zipPath = sys_get_temp_dir() . '/wikiwise-full-backup-' . $stamp . '-' . bin2hex(random_bytes(4)) . '.zip';
    $zip = new ZipArchive();
    if (@$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        backup_release_lock($lock);
        flash('error', t('backup_failed_create'));
        redirect(url('admin/backups'));
        return;
    }
    $root = rtrim(ROOT, DIRECTORY_SEPARATOR);
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    $count = 0;
    try {
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->isLink()) {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root) + 1);
            $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
            // Snapshots sind selbst Backups und wuerden das Komplett-Backup
            // nur unnoetig aufblaehen. .git gehoert nicht zur Installation.
            if (strpos($relative, '.git/') === 0
                || strpos($relative, 'data/snapshots/') === 0
                || $relative === 'data/snapshots'
                || strpos($relative, 'data/' . WW_INTEGRITY_CORRUPT_DIR . '/') === 0
                || $relative === 'data/' . WW_INTEGRITY_CORRUPT_DIR
                || $relative === 'data/.backup.lock') {
                continue;
            }
            $zip->addFile($file->getPathname(), $relative);
            $count++;
        }
    } catch (Throwable $e) {
        // ignore
    }
    $zip->close();
    backup_release_lock($lock);
    if (!is_file($zipPath) || (int)filesize($zipPath) === 0) {
        @unlink($zipPath);
        flash('error', t('backup_failed'));
        redirect(url('admin/backups'));
        return;
    }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="wikiwise-full-backup-' . $stamp . '.zip"');
    header('Content-Length: ' . (string)filesize($zipPath));
    readfile($zipPath);
    flush();
    @unlink($zipPath);
    exit;
}
