<?php
declare(strict_types=1);

/**
 * Extra-Schmankerl für die Startseite.
 *
 * - Besucher (nicht angemeldet) sehen eine Einladung, WikiWise CMS
 *   herunterzuladen und auszuprobieren.
 * - Angemeldete Admins sehen stattdessen eine Karte mit den ersten Schritten.
 * - Angemeldete Redakteure sehen eine kurze Übersicht ihrer Aufgaben.
 *
 * Die Karte erscheint nur auf der Startseite der jeweiligen Sprache und nicht
 * in der Entwurfsvorschau. Abschaltbar unter Einstellungen → Plugins.
 */

add_filter('page_content', 'ww_welcome_page_content', 10);

/**
 * Ist die Seite die Startseite ihrer Sprache? (home bzw. übersetzte Fassung)
 */
function ww_welcome_is_home(array $page, array $settings): bool
{
    $slug = (string)($page['slug'] ?? '');
    if ($slug === '') {
        return false;
    }
    $lang = (string)($page['lang'] ?? ($GLOBALS['WW_CURRENT_LANG'] ?? current_lang()));
    $home = function_exists('home_slug_for_lang') ? home_slug_for_lang($lang) : null;
    if ($home === null || $home === '') {
        $base = (string)($settings['home_slug'] ?? 'home');
        $pages = read_pages();
        if ($slug === $base) {
            $home = $slug;
        } elseif (isset($pages[$base]['translations'][$lang]) && (string)$pages[$base]['translations'][$lang] === $slug) {
            $home = $slug;
        }
    }
    return $home !== null && $home === $slug;
}

function ww_welcome_lang_is_de(string $lang): bool
{
    return $lang === 'de' || strncmp($lang, 'de-', 3) === 0;
}

/**
 * Texte je Sprache. Deutsch und Englisch sind ausformuliert, alle anderen
 * Sprachen fallen auf Englisch zurück.
 */
function ww_welcome_texts(string $lang): array
{
    if (ww_welcome_lang_is_de($lang)) {
        return [
            'aria_visit' => 'Über WikiWise CMS',
            'heading_visit' => '🛠️ Lust auf WikiWise CMS?',
            'lead_visit' => 'Diese Website läuft mit <strong>WikiWise CMS</strong> – einem schlanken, dateibasierten CMS in purem PHP. Keine Datenbank, keine externen Dienste: ein einziger Ordner zum Sichern und Umziehen.',
            'steps_title' => 'In drei Schritten online:',
            'steps' => [
                'ZIP herunterladen und auf einen Webspace mit <strong>PHP 8.1+</strong> hochladen,',
                'URL im Browser öffnen – der Installer erscheint von selbst,',
                'Admin anlegen, optional Demo-Inhalte wählen – fertig! 🎉',
            ],
            'github' => 'Auf GitHub ansehen',
            'download' => 'ZIP herunterladen',
            'docs' => 'Mehr erfahren',
            'aria_admin' => 'Erste Schritte',
            'heading_admin' => '👋 Willkommen im Adminbereich!',
            'lead_admin' => 'Die Installation steht. Hier sind ein paar erste Schritte:',
            'admin_items' => [
                ['admin/pages/new', 'Erste Seite anlegen', 'oder bestehende Seiten unter „Seiten“ bearbeiten'],
                ['admin/settings#appearance', 'Theme und Darstellung wählen', 'Layout, Farbwelt, Seitenleiste und Inhalte'],
                ['admin/backups', 'Demo-Inhalte verwalten', 'importieren, exportieren oder durch eigene Inhalte ersetzen'],
                ['admin/settings#plugins', 'Plugins prüfen', 'ein- und ausschalten unter Einstellungen → Plugins'],
                ['admin/security', 'Sicherheit einrichten', 'Anmeldeprotokoll, „Angemeldet bleiben“, alle Geräte abmelden'],
            ],
            'aria_editor' => 'Deine Aufgaben',
            'heading_editor' => '👋 Willkommen!',
            'lead_editor' => 'Schön, dass du da bist. Hier geht es direkt zu deinen Aufgaben:',
            'editor_items' => [
                ['admin/pages/new', 'Neue Seite anlegen', ''],
                ['admin/pages', 'Seiten bearbeiten', 'Liste mit Suche, Sprachfilter und Sortierung'],
                ['admin/translations', 'Übersetzungen im Blick behalten', 'fehlende Sprachfassungen direkt anlegen'],
                ['admin/tags', 'Schlagworte verwalten', ''],
            ],
            'outro' => 'Diese Karte sehen nur angemeldete Nutzer. Besucher der Website sehen stattdessen die Download-Einladung.',
        ];
    }
    return [
        'aria_visit' => 'About WikiWise CMS',
        'heading_visit' => '🛠️ Fancy trying WikiWise CMS?',
        'lead_visit' => 'This website runs on <strong>WikiWise CMS</strong> – a lightweight, file-based CMS written in pure PHP. No database, no external services: a single folder to back up and move.',
        'steps_title' => 'Up and running in three steps:',
        'steps' => [
            'Download the ZIP and upload it to web space with <strong>PHP 8.1+</strong>,',
            'open the URL in a browser – the installer appears by itself,',
            'create an admin, optionally pick demo content – done! 🎉',
        ],
        'github' => 'View on GitHub',
        'download' => 'Download ZIP',
        'docs' => 'Learn more',
        'aria_admin' => 'First steps',
        'heading_admin' => '👋 Welcome to the admin area!',
        'lead_admin' => 'Your installation is ready. Here are a few first steps:',
        'admin_items' => [
            ['admin/pages/new', 'Create your first page', 'or edit existing pages under “Pages”'],
            ['admin/settings#appearance', 'Choose theme and appearance', 'layout, colour palette, sidebar and titles'],
            ['admin/backups', 'Manage demo content', 'import, export or replace it with your own content'],
            ['admin/settings#plugins', 'Review plugins', 'switch them on or off under Settings → Plugins'],
            ['admin/security', 'Set up security', 'login log, “stay signed in”, sign out all devices'],
        ],
        'aria_editor' => 'Your tasks',
        'heading_editor' => '👋 Welcome!',
        'lead_editor' => 'Good to have you here. Jump straight to your tasks:',
        'editor_items' => [
            ['admin/pages/new', 'Create a new page', ''],
            ['admin/pages', 'Edit pages', 'list with search, language filter and sorting'],
            ['admin/translations', 'Keep translations in view', 'create missing language versions directly'],
            ['admin/tags', 'Manage tags', ''],
        ],
        'outro' => 'Only logged-in users see this card. Visitors to the website see the download invitation instead.',
    ];
}

/**
 * Filter callback: hängt die passende Karte an den Seiteninhalt der Startseite.
 */
function ww_welcome_page_content(string $content, mixed $page = null, mixed $context = []): string
{
    if (!is_array($page)) {
        return $content;
    }
    $context = is_array($context) ? $context : [];
    if (!empty($context['preview'])) {
        return $content;
    }
    $settings = isset($context['settings']) && is_array($context['settings']) ? $context['settings'] : read_settings();
    if (!ww_welcome_is_home($page, $settings)) {
        return $content;
    }
    $lang = (string)($page['lang'] ?? ($GLOBALS['WW_CURRENT_LANG'] ?? current_lang()));
    $t = ww_welcome_texts($lang);

    if (function_exists('is_logged_in') && is_logged_in()) {
        $user = function_exists('current_user') ? current_user() : null;
        $role = is_array($user) ? (string)($user['role'] ?? 'editor') : 'editor';
        if ($role === 'admin') {
            return $content . ww_welcome_list_card('ww-welcome-admin', $t['aria_admin'], $t['heading_admin'], $t['lead_admin'], $t['admin_items'], $t['outro']);
        }
        return $content . ww_welcome_list_card('ww-welcome-editor', $t['aria_editor'], $t['heading_editor'], $t['lead_editor'], $t['editor_items'], $t['outro']);
    }

    return $content . ww_welcome_visitor_card($t, $lang);
}

function ww_welcome_visitor_card(array $t, string $lang): string
{
    $repo = 'https://github.com/heino17/WikiWise-CMS';
    $zip = 'https://github.com/heino17/WikiWise-CMS/archive/refs/heads/main.zip';
    $docsSlug = ww_welcome_lang_is_de($lang) ? 'cms-readme' : 'cms-readme-en';

    $steps = '';
    foreach ($t['steps'] as $step) {
        $steps .= '<li>' . $step . '</li>';
    }

    return '<section class="ww-welcome ww-welcome-visit" aria-label="' . e($t['aria_visit']) . '">'
        . '<h2>' . e($t['heading_visit']) . '</h2>'
        . '<p>' . $t['lead_visit'] . '</p>'
        . '<p><strong>' . e($t['steps_title']) . '</strong></p>'
        . '<ol class="ww-welcome-steps">' . $steps . '</ol>'
        . '<p class="ww-welcome-actions">'
        . '<a class="ww-welcome-btn" href="' . e($repo) . '" rel="noopener">' . e($t['github']) . '</a>'
        . '<a class="ww-welcome-btn ww-welcome-btn-secondary" href="' . e($zip) . '" rel="noopener">' . e($t['download']) . '</a>'
        . '<a class="ww-welcome-more" href="' . e(url($docsSlug)) . '">' . e($t['docs']) . ' →</a>'
        . '</p></section>';
}

/**
 * Karte mit Linkliste (Admin- und Redakteurs-Variante).
 *
 * @param array<int,array{0:string,1:string,2:string}> $items [Pfad, Label, Hinweis]
 */
function ww_welcome_list_card(string $class, string $aria, string $heading, string $lead, array $items, string $outro): string
{
    $list = '';
    foreach ($items as $item) {
        $list .= '<li><a href="' . e(url((string)$item[0])) . '">' . e((string)$item[1]) . '</a>';
        if (($item[2] ?? '') !== '') {
            $list .= ' <span class="ww-welcome-hint">– ' . e((string)$item[2]) . '</span>';
        }
        $list .= '</li>';
    }
    return '<section class="ww-welcome ' . e($class) . '" aria-label="' . e($aria) . '">'
        . '<h2>' . e($heading) . '</h2>'
        . '<p>' . e($lead) . '</p>'
        . '<ul class="ww-welcome-list">' . $list . '</ul>'
        . '<p class="ww-welcome-outro">' . e($outro) . '</p>'
        . '</section>';
}
