<?php
// Sprache: auf der Fluss-Seite gibt es keine Einzelseite; dort kommt sie
// aus den Render-Daten. Sonst gilt die Sprache der Seite bzw. der Standard.
$riverLang = isset($riverLang) ? (string)$riverLang : '';
$GLOBALS['WW_CURRENT_LANG'] = translation_display_lang($riverLang, $page ?? null);

// Frontend-Seitenleiste: global an/aus und Standard beim ersten Besuch.
// Der Admin-Baum bleibt immer offen, das Phone startet immer eingeklappt
// (das erledigt das kleine Skript im Kopf, noch bevor etwas gezeichnet wird).
$isOfflineView = !empty($siteOfflineView);
// Nach-oben-Knopf: erscheint erst nach dem Scrollen (das Skript blendet ihn
// ein). Ohne gespeicherten Wert ist er an.
$toTopEnabled = !isset($settings['to_top_enabled']) || !empty($settings['to_top_enabled']);
$sidebarEnabled = !empty($settings['sidebar_enabled']);
$sidebarPages = $isOfflineView ? [] : menu_pages('sidebar');
$sidebarAdmin = is_logged_in() && (current_user()['role'] ?? '') === 'admin';
$sidebarShown = !$isOfflineView && $sidebarEnabled && ($sidebarAdmin || !empty($sidebarPages));
$sidebarTree = $sidebarShown && $sidebarAdmin;
$sidebarDefaultOpen = $sidebarTree || !empty($settings['sidebar_auto_open']);
$sidebarCollapsed = $sidebarShown && !$sidebarDefaultOpen;

// Werkzeugleiste im Kopf: Schalter unter Einstellungen -> Darstellung.
// Ohne jedes Werkzeug entfallen Panel und Griff ganz (der Admin-Link bleibt).
$navModeToggle = !isset($settings['nav_mode_toggle']) || !empty($settings['nav_mode_toggle']);
$navPaletteToggle = !isset($settings['nav_palette_toggle']) || !empty($settings['nav_palette_toggle']);
$riverEnabled = river_enabled($settings);
// Fluss: eigene Ansicht unter /fluss. Der Kopf-Knopf springt hin und wieder
// zurueck auf die Seite, von der er geoeffnet wurde. Ist der Fluss aus,
// antwortet /fluss mit 404 und wird nicht als Fluss-Ansicht gewertet.
$riverActive = request_path() === '/fluss' && $riverEnabled;
$riverCurrentSlug = '';
if ($riverActive) {
    $riverCurrentSlug = trim((string)($riverFrom ?? ''));
} elseif (isset($page) && is_array($page)) {
    $riverCurrentSlug = (string)($page['slug'] ?? '');
}
$riverHomeSlug = home_slug_for_lang((string)$GLOBALS['WW_CURRENT_LANG']);
if ($riverCurrentSlug !== '' && $riverCurrentSlug === $riverHomeSlug) {
    $riverCurrentSlug = '';
}
$riverCloseLabel = t('river_close');
$riverOpenLabel = t('river_open');
$langs = available_langs();
$showLangSwitcher = !isset($settings['show_lang_switcher']) || !empty($settings['show_lang_switcher']);
$langSwitcherShown = $showLangSwitcher && count($langs) > 1;
$searchBoxShown = !$isOfflineView && search_enabled();
// RSS-Knopf im Kopf: nur wenn der Feed an ist und nicht der Offline-Modus laeuft.
$feedShown = !$isOfflineView && function_exists('feed_button_enabled') && feed_button_enabled($settings);
$navToolsVisible = $searchBoxShown || $riverEnabled || $navModeToggle || $navPaletteToggle || $langSwitcherShown || $feedShown;
// Standard beim ersten Besuch (leerer Browser-Speicher) am Desktop.
$navToolsAutoOpen = !isset($settings['nav_tools_auto_open']) || !empty($settings['nav_tools_auto_open']);
?>
<!DOCTYPE html>
<html lang="<?= e($GLOBALS['WW_CURRENT_LANG']) ?>"<?= $sidebarCollapsed ? ' class="sb-collapsed"' : '' ?><?= $sidebarTree ? ' data-sidebar-tree="1"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($settings['site_title'] ?? 'WikiWise CMS') ?><?php if (isset($page['title'])): ?> – <?= e($page['title']) ?><?php elseif ($riverActive): ?> – <?= e(t('river_title')) ?><?php endif; ?></title>
    <?php require ROOT . '/' . theme_path('site', 'head_meta'); ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/background.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/tree.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('themes/minimal/style.css')) ?>">
    <?php if ($sidebarShown): ?>
    <script>
    // Zuklapp-Zustand vor dem ersten Zeichnen setzen: Desktop folgt dem
    // gespeicherten Zustand bzw. dem Admin-Standard, das Phone startet immer
    // eingeklappt. Auch der Admin-Baum merkt sich eine eigene Wahl.
    (function () {
        var root = document.documentElement;
        // Merker fuer "JavaScript ist da": Ohne ihn bleibt die Seitenleiste
        // auf schmalen Fenstern verborgen (siehe site.css), damit sie den
        // Inhalt nicht ohne Bedienmoeglichkeit ueberdeckt.
        root.classList.add('sb-js');
        var narrow = false;
        try { narrow = window.matchMedia('(max-width: 720px)').matches; } catch (e) {}
        var stored = null;
        try {
            stored = localStorage.getItem(narrow ? 'ww-sidebar-collapsed-narrow' : 'ww-sidebar-collapsed');
        } catch (e) {}
        if (narrow) {
            if (stored !== '0') root.classList.add('sb-collapsed');
            else root.classList.remove('sb-collapsed');
        } else if (stored === '1') {
            root.classList.add('sb-collapsed');
        } else if (stored === '0') {
            root.classList.remove('sb-collapsed');
        }
    })();
    </script>
    <?php endif; ?>
    <?php if ($navToolsVisible): ?>
    <script>
    (function () {
        var root = document.documentElement;
        var narrow = false;
        try { narrow = window.matchMedia('(max-width: 720px)').matches; } catch (e) {}
        var autoOpen = <?= $navToolsAutoOpen ? 'true' : 'false' ?>;
        var stored = null;
        try { stored = localStorage.getItem(narrow ? 'ww-nav-right-collapsed-narrow' : 'ww-nav-right-collapsed'); } catch (e) {}
        var collapsed = narrow ? (stored !== '0') : (stored === '1' || (stored !== '0' && !autoOpen));
        if (collapsed) {
            root.classList.add('nav-right-collapsed');
        } else {
            root.classList.remove('nav-right-collapsed');
        }
    })();
    </script>
    <?php endif; ?>
</head>
<?php
$palette = current_palette();
$dark = current_dark_mode();
$bgImage = $dark ? (string)($settings['bg_dark'] ?? '') : (string)($settings['bg_light'] ?? '');
$bgOpacity = $dark ? (int)($settings['bg_dark_opacity'] ?? 100) : (int)($settings['bg_light_opacity'] ?? 100);
$hasBg = $bgImage !== '';
$customStyle = palette_css_vars($settings, $dark, false, $palette);
$bodyClass = palette_body_class($palette, $dark, trim(($hasBg ? 'hat-hintergrund ' : '') . 'theme-minimal'), $settings);
if (!$sidebarShown) {
    $bodyClass .= ' no-sidebar';
}
if ($riverActive) {
    $bodyClass .= ' river-view';
}
// Breite der Frontend-Seitenleiste; der Wert kommt aus den Einstellungen.
$sidebarWidth = (int)($settings['sidebar_width'] ?? 250);
if ($sidebarWidth < 160 || $sidebarWidth > 480) {
    $sidebarWidth = 250;
}
// Breite der Textspalte (article.page); zentriert, damit lange Zeilen nicht
// ueber die ganze Fensterbreite laufen.
$pageWidth = (int)($settings['page_width'] ?? 1169);
if ($pageWidth < 320 || $pageWidth > 2400) {
    $pageWidth = 1169;
}
// Gesamtbreite des Frontend-Rahmens (Header, Inhalt, Footer). Mindestens
// so breit wie die Textspalte, damit die Artikelbreite erhalten bleibt.
$siteWidth = (int)($settings['site_width'] ?? 1500);
if ($siteWidth < 320 || $siteWidth > 3000) {
    $siteWidth = 1500;
}
if ($siteWidth < $pageWidth) {
    $siteWidth = $pageWidth;
}
$sidebarWidthCss = $sidebarAdmin ? ('calc(' . $sidebarWidth . 'px + 1.45rem)') : ($sidebarWidth . 'px');
$bodyStyle = trim($customStyle, " ;");
$bodyStyle .= ($bodyStyle !== '' ? '; ' : '') . '--sidebar-width: ' . $sidebarWidthCss;
$bodyStyle .= '; --page-width: ' . $pageWidth . 'px';
$bodyStyle .= '; --site-width: ' . $siteWidth . 'px';
?>
<body class="<?= e($bodyClass) ?>" style="<?= e($bodyStyle) ?>">
<a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>
<?php if (!empty($revisionPreview)): ?>
<div class="preview-banner revision-banner" role="status">
    <strong><?= e(t('revisions_preview_banner')) ?></strong>
    <span><?= e(sprintf(t('revisions_preview_banner_text'), (string)($revisionPreview['time'] ?? ''), (string)($revisionPreview['user'] ?? '—'))) ?></span>
    <a class="revision-banner-back" href="<?= e((string)($revisionPreview['back'] ?? url('admin/pages'))) ?>"><?= e(t('revisions_preview_back')) ?></a>
</div>
<?php elseif (!empty($previewMode)): ?>
<div class="preview-banner" role="status">
    <strong><?= e(t('preview_banner_title')) ?></strong>
    <span><?= e(t('preview_banner_text')) ?></span>
</div>
<?php endif; ?>
<?php if ($hasBg): ?>
<div class="sw-bg-bild" style="background-image: url('<?= e(url('data/uploads/' . $bgImage)) ?>'); opacity: <?= e((string)(max(0, min(100, $bgOpacity)) / 100)) ?>;"></div>
<?php endif; ?>
<div class="site-shell">
    <header class="site-header <?= !empty($settings['sticky_header']) ? 'sticky' : '' ?>">
        <div class="container">
            <?php
            $logoFile = !empty($settings['site_logo_enabled']) ? basename(str_replace('\\', '/', trim((string)($settings['site_logo'] ?? '')))) : '';
            $logoShown = $logoFile !== '' && is_file(ROOT . '/data/uploads/' . $logoFile);
            $logoRight = $logoShown && ((string)($settings['site_logo_position'] ?? 'left') === 'right');
            $logoMaxHeight = max(20, min(120, (int)($settings['site_logo_max_height'] ?? 40)));
            ?>
            <a class="brand<?= $logoRight ? ' brand-logo-right' : '' ?>" href="<?= e(url('/')) ?>">
                <?php if ($logoShown): ?>
                    <img class="brand-logo" src="<?= e(url('data/uploads/' . $logoFile)) ?>" alt="" style="max-height: <?= $logoMaxHeight ?>px;">
                <?php endif; ?>
                <span class="brand-text">
                    <span class="brand-title"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></span>
                    <?php if (trim((string)($settings['site_slogan'] ?? '')) !== ''): ?>
                        <span class="brand-slogan"><?= e(trim((string)$settings['site_slogan'])) ?></span>
                    <?php endif; ?>
                </span>
            </a>
            <nav class="site-nav header-nav">
                <?php $activeSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
                <?php if (!$isOfflineView): ?>
                    <?= render_menu_tree(menu_pages('header'), null, false, $activeSlug) ?>
                <?php endif; ?>
            </nav>
            <?php if ($navToolsVisible || is_logged_in()): ?>
            <div class="nav-right-wrap">
                <?php if ($navToolsVisible): ?>
                <div class="nav-right" id="nav-right-panel">
                    <?php $isDark = current_dark_mode(); $fromSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
                    <?php // Suche im Frontend: steht nur da, wenn der Schalter
                          // unter Einstellungen -> Darstellung an ist. Das
                          // Formular ist ein normales GET-Formular, damit es
                          // auch ohne JavaScript funktioniert. ?>
                    <?php if ($searchBoxShown): ?>
                    <form class="kopf-suche" method="get" action="<?= e(search_url()) ?>" role="search">
                        <input type="search" name="q" value="<?= e($searchQuery ?? '') ?>" placeholder="<?= e(t('search_placeholder')) ?>" aria-label="<?= e(t('search_title')) ?>" autocomplete="off">
                        <button type="submit" class="kopf-suche-btn" title="<?= e(t('search_submit')) ?>" aria-label="<?= e(t('search_submit')) ?>">🔍</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($riverEnabled): ?>
                    <?php // Fluss-Knopf wie im Muster: ein echter Button mit
                          // aria-pressed. Das Formular drumherum macht ihn
                          // auch ohne JavaScript bedienbar (GET auf /fluss bzw.
                          // zurueck auf die Ausgangsseite). ?>
                    <form class="kopf-fluss-form" method="get" action="<?= e($riverActive ? url($riverCurrentSlug !== '' ? $riverCurrentSlug : '/') : url('fluss')) ?>">
                        <?php if (!$riverActive && $riverCurrentSlug !== ''): ?>
                            <input type="hidden" name="from" value="<?= e($riverCurrentSlug) ?>">
                        <?php endif; ?>
                        <button type="submit" class="new-page-btn kopf-fluss" title="<?= e($riverActive ? $riverCloseLabel : $riverOpenLabel) ?>" aria-label="<?= e($riverActive ? $riverCloseLabel : $riverOpenLabel) ?>" aria-pressed="<?= $riverActive ? 'true' : 'false' ?>">🌊 <span class="kopf-text"><?= e(t('river_button')) ?></span></button>
                    </form>
                    <?php endif; ?>
                    <?php if ($navModeToggle): ?>
                    <?php $modeToggleLabel = $isDark ? t('switch_to_light') : t('switch_to_dark'); ?>
                    <a class="theme-toggle" href="<?= e(url('theme/mode?to=' . ($isDark ? 'light' : 'dark') . '&from=' . urlencode($fromSlug))) ?>" title="<?= e($modeToggleLabel) ?>" aria-label="<?= e($modeToggleLabel) ?>">
                        <?= $isDark ? '🌙' : '☀️' ?>
                    </a>
                    <?php endif; ?>
                    <?php if ($navPaletteToggle): ?>
                    <?php $paletteLabel = available_palettes()[$palette] ?? $palette; ?>
                    <a class="theme-toggle palette-toggle" href="<?= e(url('theme/palette?from=' . urlencode($fromSlug))) ?>" title="<?= e(t('switch_palette')) ?> (<?= e($paletteLabel) ?>)">
                        🎨
                    </a>
                    <?php endif; ?>
                    <?php if ($feedShown): ?>
                    <?php
                    $feedLang = (isset($page) && is_array($page) && (string)($page['lang'] ?? '') !== '')
                        ? (string)$page['lang']
                        : (string)($GLOBALS['WW_CURRENT_LANG'] ?? current_lang());
                    ?>
                    <a class="theme-toggle feed-toggle" href="<?= e(feed_href('rss', $feedLang)) ?>" type="application/rss+xml" title="<?= e(t('feed_subscribe')) ?>" aria-label="<?= e(t('feed_subscribe')) ?>" aria-haspopup="dialog" data-feed-open target="_blank" rel="noopener">
                        <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1.7" fill="currentColor" stroke="none"/></svg>
                    </a>
                    <?php endif; ?>
                    <?php
                    $currentPage = (isset($page) && is_array($page)) ? $page : null;
                    $activeDropdownLang = ($currentPage && isset($currentPage['lang']) && (string)$currentPage['lang'] !== '')
                        ? (string)$currentPage['lang']
                        : (string)($GLOBALS['WW_CURRENT_LANG'] ?? current_lang());
                    $currentUrl = url(ltrim(request_path(), '/'));
                    ?>
                    <?php if ($langSwitcherShown): ?>
                    <select class="lang-dropdown" onchange="if (this.value) { window.location.href = this.value; }">
                        <?php foreach ($langs as $l): ?>
                            <?php
                            $fromSlug = ($currentPage && isset($currentPage['slug'])) ? (string)$currentPage['slug'] : '';
                            $langQuery = ['to' => $l, 'from' => $fromSlug];
                            // Im Fluss bleibt die Sprachwahl in der Fluss-Ansicht
                            // und nimmt den aktiven Schlagwort-Filter mit.
                            if ($riverActive) {
                                $langQuery['view'] = 'fluss';
                                if (isset($riverTag) && (string)$riverTag !== '') {
                                    $langQuery['tag'] = (string)$riverTag;
                                }
                            }
                            $href = url('lang/switch?' . http_build_query($langQuery, '', '&', PHP_QUERY_RFC3986));
                            $selected = ($activeDropdownLang === $l);
                            ?>
                            <option value="<?= e($href) ?>" <?= $selected ? 'selected' : '' ?> <?= $href === '' ? 'disabled' : '' ?>><?= e(lang_label($l)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if (is_logged_in()): ?>
                    <a href="<?= e(url('admin')) ?>" class="admin-link">Admin</a>
                <?php endif; ?>
                <?php if ($navToolsVisible): ?>
                <button type="button" class="nav-right-toggle" data-nav-right-toggle data-nav-right-auto-open="<?= $navToolsAutoOpen ? '1' : '0' ?>" aria-controls="nav-right-panel" aria-expanded="true" title="<?= e(t('nav_tools_toggle')) ?>" aria-label="<?= e(t('nav_tools_toggle')) ?>"><span class="nav-right-toggle-icon" aria-hidden="true"><span></span></span></button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </header>
    <script>
    (function () {
        var h = document.querySelector('.site-header');
        if (!h) return;
        var root = document.documentElement;
        root.style.setProperty('--sidebar-top', Math.max(0, Math.round(h.getBoundingClientRect().bottom)) + 'px');
        var shell = document.querySelector('.site-shell');
        if (shell) {
            var narrow = false;
            try { narrow = window.matchMedia('(max-width: 720px)').matches; } catch (e) {}
            var rect = shell.getBoundingClientRect();
            if (narrow) {
                root.style.setProperty('--site-left', '0px');
                root.style.setProperty('--site-right', '0px');
            } else {
                root.style.setProperty('--site-left', Math.max(0, Math.round(rect.left) + 1) + 'px');
                root.style.setProperty('--site-right', Math.max(0, Math.round(document.documentElement.clientWidth - rect.right) + 1) + 'px');
            }
        }
    })();
    </script>
    <div class="site-layout">
        <?php $activeSlug = (isset($page) && is_array($page)) ? (string)($page['slug'] ?? '') : ''; ?>
        <?php if ($sidebarShown): ?>
        <?php
        $sidebarExpandLabel = $sidebarTree ? t('sidebar_tree_expand') : t('sidebar_toc_expand');
        $sidebarCollapseLabel = $sidebarTree ? t('sidebar_tree_collapse') : t('sidebar_toc_collapse');
        $sidebarToggleLabel = $sidebarCollapsed ? $sidebarExpandLabel : $sidebarCollapseLabel;
        ?>
        <aside class="site-sidebar">
            <button type="button" class="sidebar-toggle" aria-label="<?= e($sidebarToggleLabel) ?>" title="<?= e($sidebarToggleLabel) ?>" aria-expanded="<?= $sidebarCollapsed ? 'false' : 'true' ?>"><span class="sidebar-toggle-burger" aria-hidden="true"><span></span><span></span><span></span></span></button>
            <div class="sidebar-content">
                <nav class="sidebar-nav" data-admin="<?= $sidebarAdmin ? '1' : '0' ?>">
                    <?php if ($sidebarAdmin): ?>
                        <?php
                        $sidebarLang = (string)($GLOBALS['WW_CURRENT_LANG'] ?? current_lang());
                        $sidebarDefaultLang = (string)($settings['default_lang'] ?? 'de');
                        $sidebarTreePages = array_filter(
                            read_pages(),
                            static fn(array $p): bool => (string)($p['lang'] ?? $sidebarDefaultLang) === $sidebarLang
                        );
                        ?>
                        <?= render_page_tree(page_tree_items($sidebarTreePages), 'sidebar', $activeSlug, true) ?>
                        <div class="tree-status" data-tree-status></div>
                    <?php else: ?>
                        <?= render_menu_tree($sidebarPages, null, false, $activeSlug, 0, true) ?>
                    <?php endif; ?>
                </nav>
            </div>
        </aside>
        <div class="sidebar-backdrop" aria-hidden="true"></div>
        <?php endif; ?>
        <main class="site-content" id="main" tabindex="-1">
            <?php
            $isMinimalHome = !$isOfflineView
                && !$riverActive
                && isset($page)
                && is_array($page)
                && (string)($page['slug'] ?? '') !== ''
                && ((string)($page['slug'] ?? '') === (string)$riverHomeSlug || (string)($page['slug'] ?? '') === (string)($settings['home_slug'] ?? ''));
            ?>
            <?php if ($isMinimalHome): ?>
                <section class="minimal-hero">
                    <h2 class="minimal-hero-title"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></h2>
                    <?php if (!empty($settings['site_slogan'])): ?>
                        <p class="minimal-hero-slogan"><?= e($settings['site_slogan']) ?></p>
                    <?php endif; ?>
                    <div class="minimal-hero-accent" aria-hidden="true"></div>
                </section>
            <?php endif; ?>
            <?php if ($msg = flash('success')): ?>
                <div class="flash success"><?= e($msg) ?></div>
            <?php endif; ?>
            <?php if ($msg = flash('error')): ?>
                <div class="flash error"><?= e($msg) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </main>
    </div>
    <footer class="site-footer">
        <div class="container minimal-footer-grid">
            <div class="minimal-footer-col">
                <div class="minimal-footer-brand"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></div>
                <?php if (!empty($settings['site_slogan'])): ?>
                    <p class="minimal-footer-slogan"><?= e($settings['site_slogan']) ?></p>
                <?php endif; ?>
            </div>
            <div class="minimal-footer-col minimal-footer-links">
                <?php if (!$isOfflineView): ?>
                    <?php foreach (menu_pages('footer') as $pg): ?>
                        <?php $footerLabel = trim((string)($pg['menu_label'] ?? '')); ?>
                        <a href="<?= e(url($pg['slug'])) ?>"><?= e($footerLabel !== '' ? $footerLabel : (string)($pg['title'] ?? $pg['slug'])) ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="minimal-footer-col minimal-footer-meta">
                <div class="minimal-footer-copy-row">
                    <span><?= apply_filters('site_footer_text', '© ' . date('Y') . ' ' . (string)($settings['site_title'] ?? '')) ?></span>
                    <?php if (!empty($settings['cookie_banner_enabled'])): ?>
                        <button type="button" class="footer-cookie-btn" data-cookie-open title="<?= e(t('cookie_reopen')) ?>" aria-label="<?= e(t('cookie_reopen')) ?>"><span aria-hidden="true">🍪</span></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php do_action('site_footer_after'); ?>
    </footer>
</div>
    <?php if ($toTopEnabled): ?>
    <button type="button" class="to-top" data-to-top hidden title="<?= e(t('to_top')) ?>" aria-label="<?= e(t('to_top')) ?>">
        <svg class="to-top-ring" viewBox="0 0 44 44" width="44" height="44" aria-hidden="true" focusable="false">
            <circle class="to-top-track" cx="22" cy="22" r="20"/>
            <circle class="to-top-progress" cx="22" cy="22" r="20"/>
        </svg>
        <svg class="to-top-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12 19V6"/><path d="m5.5 12.5 6.5-6.5 6.5 6.5"/></svg>
    </button>
    <?php endif; ?>
    <?php if (!empty($settings['cookie_banner_enabled'])): ?>
    <div class="cookie-flyout" id="ww-cookie-flyout" role="dialog" aria-modal="false" aria-labelledby="ww-cookie-title" aria-hidden="true" hidden>
        <div class="cookie-flyout-head">
            <h2 class="cookie-flyout-title" id="ww-cookie-title"><span aria-hidden="true">🍪</span> <?= e(t('cookie_title')) ?></h2>
            <button type="button" class="cookie-flyout-close" data-cookie-close aria-label="<?= e(t('close')) ?>" title="<?= e(t('close')) ?>" hidden>&times;</button>
        </div>
        <p class="cookie-flyout-text"><?= e(t('cookie_text')) ?></p>
        <p class="cookie-flyout-legal"><?= e(t('cookie_legal')) ?></p>
        <details class="cookie-flyout-details" data-cookie-details>
            <summary><?= e(t('cookie_details_toggle')) ?></summary>
            <div class="cookie-flyout-options">
                <label class="cookie-option">
                    <input type="checkbox" checked disabled>
                    <span>
                        <strong><?= e(t('cookie_necessary_label')) ?></strong>
                        <small><?= e(t('cookie_necessary_desc')) ?></small>
                    </span>
                </label>
                <label class="cookie-option">
                    <input type="checkbox" id="ww-cookie-optional" data-cookie-optional>
                    <span>
                        <strong><?= e(t('cookie_optional_label')) ?></strong>
                        <small><?= e(t('cookie_optional_desc')) ?></small>
                    </span>
                </label>
            </div>
        </details>
        <div class="cookie-flyout-actions">
            <button type="button" class="cookie-btn cookie-btn-secondary" data-cookie-necessary><?= e(t('cookie_necessary_only')) ?></button>
            <button type="button" class="cookie-btn cookie-btn-secondary cookie-btn-save" data-cookie-save hidden><?= e(t('cookie_save_selection')) ?></button>
            <button type="button" class="cookie-btn cookie-btn-primary" data-cookie-accept><?= e(t('cookie_accept_all')) ?></button>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($feedShown): ?>
    <?php require ROOT . '/' . theme_path('site', 'feed_dialog'); ?>
    <?php endif; ?>
<script>
window.WW_CSRF = <?= json_encode(csrf_token()) ?>;
window.WW_BASE = <?= json_encode(base_url()) ?>;
</script>
<script>
(function () {
    var sidebar = document.querySelector('.site-sidebar');
    var btn = document.querySelector('.sidebar-toggle');
    var backdrop = document.querySelector('.sidebar-backdrop');
    if (sidebar && btn) {
        var root = document.documentElement;
        var narrowMq = window.matchMedia('(max-width: 720px)');
        // Getrennte Speicher-Tasten: eine eigene Wahl auf dem Phone soll den
        // Desktop nicht mitziehen (und umgekehrt).
        var keys = { wide: 'ww-sidebar-collapsed', narrow: 'ww-sidebar-collapsed-narrow' };
        // Standard aus dem Admin-Schalter; das Phone startet immer zu.
        var serverCollapsed = <?= $sidebarCollapsed ? 'true' : 'false' ?>;
        var labelExpand = <?= json_encode($sidebarExpandLabel ?? '', JSON_UNESCAPED_UNICODE) ?>;
        var labelCollapse = <?= json_encode($sidebarCollapseLabel ?? '', JSON_UNESCAPED_UNICODE) ?>;
        var keyFor = function (narrow) { return narrow ? keys.narrow : keys.wide; };
        var isCollapsed = function () { return root.classList.contains('sb-collapsed'); };
        function readKey(narrow) {
            try { return localStorage.getItem(keyFor(narrow)); } catch (e) { return null; }
        }
        function writeKey(narrow, collapsed) {
            try { localStorage.setItem(keyFor(narrow), collapsed ? '1' : '0'); } catch (e) {}
        }
        function updateToggle() {
            var collapsed = isCollapsed();
            var label = collapsed ? labelExpand : labelCollapse;
            btn.setAttribute('aria-label', label);
            btn.title = label;
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            // Drawer auf dem Phone: Hintergrund fixieren, solange er offen ist.
            document.body.classList.toggle('sidebar-drawer-open', !collapsed && narrowMq.matches);
        }
        function apply(collapsed) {
            root.classList.toggle('sb-collapsed', collapsed);
            updateToggle();
        }
        updateToggle();
        btn.addEventListener('click', function () {
            var collapsed = !isCollapsed();
            apply(collapsed);
            writeKey(narrowMq.matches, collapsed);
            if (collapsed) {
                btn.focus();
            } else if (narrowMq.matches) {
                var first = sidebar.querySelector('.sidebar-content a, .sidebar-content button');
                if (first) first.focus();
            }
        });
        if (backdrop) {
            backdrop.addEventListener('click', function () { apply(true); });
        }
        // Auf dem Phone schliesst ein Navigations-Klick den Drawer, damit der
        // geoeffnete Inhalt direkt sichtbar ist. Modifikatoren/Downloads/Mailto
        // bleiben unangetastet. Der geschlossene Zustand wird fuer Phone
        // gespeichert, damit der Drawer nach der Navigation nicht wieder aufgeht.
        sidebar.addEventListener('click', function (e) {
            if (!narrowMq.matches || isCollapsed()) return;
            if (e.defaultPrevented) return;
            if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            var link = e.target.closest ? e.target.closest('a[href]') : null;
            if (!link || link.closest('.sidebar-toggle')) return;
            var href = link.getAttribute('href') || '';
            if (href === '' || href === '#') return;
            if (link.target && link.target !== '_self') return;
            if (link.hasAttribute('download')) return;
            if (/^(mailto:|tel:|javascript:)/i.test(href)) return;
            apply(true);
            writeKey(true, true);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && narrowMq.matches && !isCollapsed()) {
                apply(true);
                btn.focus();
            }
        });
        // Beim Wechsel der Fensterbreite gilt der Zustand der neuen Breite.
        var onBreakpoint = function () {
            var narrow = narrowMq.matches;
            var stored = readKey(narrow);
            if (narrow) {
                apply(stored !== '0');
            } else if (stored === '1') {
                apply(true);
            } else if (stored === '0') {
                apply(false);
            } else {
                apply(serverCollapsed);
            }
        };
        if (narrowMq.addEventListener) narrowMq.addEventListener('change', onBreakpoint);
        else if (narrowMq.addListener) narrowMq.addListener(onBreakpoint);
    }

    // Frostiger Kopf erst beim Scrollen: Am Seitenanfang bleibt der Kopf
    // durchsichtig (das Hintergrundbild scheint klar durch), beim Scrollen
    // legt sich eine milchige Schicht darueber, damit der Inhalt dahinter
    // nicht mehr durch den Kopf scheint. Auf dem Phone ist der Header nicht
    // sticky (CSS), daher dort keinen Frost aktivieren.
    var stickyHeader = document.querySelector('.site-header.sticky');
    if (stickyHeader) {
        var frostMq = window.matchMedia('(max-width: 720px)');
        var updateHeaderFrost = function () {
            stickyHeader.classList.toggle('is-scrolled', !frostMq.matches && window.scrollY > 4);
        };
        window.addEventListener('scroll', updateHeaderFrost, { passive: true });
        window.addEventListener('pageshow', updateHeaderFrost);
        if (frostMq.addEventListener) frostMq.addEventListener('change', updateHeaderFrost);
        else if (frostMq.addListener) frostMq.addListener(updateHeaderFrost);
        updateHeaderFrost();
    }

    // Sidebar unter dem Header halten. Die Hoehe wird gemessen, weil der
    // Header je nach Menue umbrechen kann; ist er nicht sticky, wandert die
    // Sidebar beim Scrollen nach oben, sobald der Header aus dem Bild ist.
    // Die Startposition wurde schon vor dem Layout-Block gesetzt (siehe
    // Inline-Skript direkt nach </header>), damit die Sidebar beim ersten
    // Zeichnen nicht von 4rem zur echten Position springt.
    var header = document.querySelector('.site-header');
    if (sidebar && header) {
        var rootStyle = document.documentElement.style;
        var shell = document.querySelector('.site-shell');
        var syncSidebarTop = function () {
            var top = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
            rootStyle.setProperty('--sidebar-top', top + 'px');
            if (shell) {
                var rect = shell.getBoundingClientRect();
                if (narrowMq.matches) {
                    rootStyle.setProperty('--site-left', '0px');
                    rootStyle.setProperty('--site-right', '0px');
                } else {
                    var left = Math.max(0, Math.round(rect.left) + 1);
                    var right = Math.max(0, Math.round(document.documentElement.clientWidth - rect.right) + 1);
                    rootStyle.setProperty('--site-left', left + 'px');
                    rootStyle.setProperty('--site-right', right + 'px');
                }
            }
        };
        window.addEventListener('load', syncSidebarTop);
        window.addEventListener('pageshow', syncSidebarTop);
        window.addEventListener('scroll', syncSidebarTop, { passive: true });
        window.addEventListener('resize', syncSidebarTop);
        if (typeof ResizeObserver === 'function') {
            new ResizeObserver(syncSidebarTop).observe(header);
            if (shell) new ResizeObserver(syncSidebarTop).observe(shell);
        }
        // Uebergaenge erst nach dem ersten Zeichnen aktivieren, damit
        // Seitenleiste und Griff beim Laden nicht seitlich nachziehen.
        var markSidebarReady = function () { document.documentElement.classList.add('sb-ready'); };
        if (typeof requestAnimationFrame === 'function') {
            requestAnimationFrame(function () { requestAnimationFrame(markSidebarReady); });
        } else {
            setTimeout(markSidebarReady, 0);
        }
    }

    // Das aufgeklappte Menue samt seiner Untermenues so verschieben, dass
    // alles im Fenster bleibt. Auf schmalen Fenstern wuerde sonst der
    // rechts aufgehende Fluegel herausragen. Gemessen wird die sichtbare
    // Breite (clientWidth) ohne Scrollleiste.
    var sichtbareBreite = function () { return document.documentElement.clientWidth; };
    var PAD = 8;
    var platzierer = [];
    document.querySelectorAll('.site-nav.header-nav .menu-item.has-children').forEach(function (item) {
        // Nur die oberste Ebene verschiebt sich; tiefere Ebenen bleiben an
        // der Kante ihres Elternmenues und erben die Verschiebung nicht.
        if (item.closest('.menu-children')) return;
        var dd = item.querySelector(':scope > .menu-children');
        if (!dd) return;
        var fluegel = dd.querySelectorAll('.menu-children');
        var place = function () {
            dd.style.transition = 'none';
            dd.style.setProperty('--dd-shift', '0px');
            var rect = dd.getBoundingClientRect();
            var rechts = rect.right;
            fluegel.forEach(function (f) {
                rechts = Math.max(rechts, f.getBoundingClientRect().right);
            });
            var shift = 0;
            if (rechts > sichtbareBreite() - PAD) shift = sichtbareBreite() - PAD - rechts;
            if (rect.left + shift < PAD) shift = PAD - rect.left;
            dd.style.setProperty('--dd-shift', Math.round(shift) + 'px');
            void dd.offsetWidth;
            dd.style.transition = '';
        };
        item.addEventListener('mouseenter', place);
        item.addEventListener('focusin', place);
        window.addEventListener('resize', place);
        window.addEventListener('load', place);
        platzierer.push(place);
        // Auch im zugeklappten Zustand einmal messen: Das unsichtbare
        // Untermenue ragt sonst rechts heraus und erzeugt einen
        // waagerechten Scrollbalken, obwohl es gar nicht offen ist.
        place();
    });
    // Bricht der Header erst nach dem Skript um (Schrift, Bild, spaete
    // Breitaenderung), wird die Verschiebung noch einmal berechnet.
    var neuMessen = function () {
        platzierer.forEach(function (f) { f(); });
    };
    window.addEventListener('pageshow', neuMessen);
    if (window.requestAnimationFrame) {
        requestAnimationFrame(neuMessen);
    }
    if (window.ResizeObserver) {
        var beobachter = new ResizeObserver(neuMessen);
        document.querySelectorAll('.site-nav.header-nav .menu-item.has-children').forEach(function (i) {
            beobachter.observe(i);
        });
    }

    // Ein-/Ausklappen der klassischen Menueseiten in der Sidebar:
    // Dreieck oder freie Zeilenflaeche klappen direkt auf/zu.
    // Ein Klick auf den Titel ruft die Seite auf (ihr Untermenue bleibt dann
    // als aktive Seite offen); ist die Seite schon aktiv, klappt der Klick zu/auf.
    document.querySelectorAll('.sidebar-nav ul.menu-list .menu-item.has-children').forEach(function (li) {
        li.addEventListener('click', function (e) {
            var target = e.target;
            if (!target || !target.closest || target.closest('.menu-item') !== li) return;
            var onLink = !!target.closest('a[href]');
            if (onLink && !li.classList.contains('active')) return;
            e.preventDefault();
            e.stopPropagation();
            li.classList.toggle('collapsed');
        });
    });
    // Cookie-Consent-Flyout (EU-Cookie-Richtlinien, DSGVO, TTDSG)
    var cookieFlyout = document.getElementById('ww-cookie-flyout');
    if (cookieFlyout) {
        var COOKIE_KEY = 'ww_consent';
        var optCheckbox = cookieFlyout.querySelector('[data-cookie-optional]');
        var detailsEl = cookieFlyout.querySelector('[data-cookie-details]');
        var saveBtn = cookieFlyout.querySelector('[data-cookie-save]');
        var closeBtn = cookieFlyout.querySelector('[data-cookie-close]');
        var acceptBtn = cookieFlyout.querySelector('[data-cookie-accept]');
        var necessaryBtn = cookieFlyout.querySelector('[data-cookie-necessary]');
        var hideTimer = null;

        var readConsent = function () {
            var raw = '';
            try {
                var m = document.cookie.match(/(?:^|;\s*)ww_consent=([^;]+)/);
                if (m) raw = decodeURIComponent(m[1]);
            } catch (e) {}
            if (!raw) {
                try { raw = localStorage.getItem(COOKIE_KEY) || ''; } catch (e) {}
            }
            if (!raw) return null;
            try {
                var parsed = JSON.parse(raw);
                if (parsed && typeof parsed === 'object' && parsed.necessary === true) {
                    return { necessary: true, optional: !!parsed.optional, v: 1 };
                }
            } catch (e) {}
            return null;
        };

        var writeConsent = function (optional) {
            var data = { necessary: true, optional: !!optional, v: 1 };
            var serialized = JSON.stringify(data);
            var secure = window.location.protocol === 'https:' ? '; Secure' : '';
            try {
                document.cookie = COOKIE_KEY + '=' + encodeURIComponent(serialized) + '; path=/; max-age=31536000; SameSite=Lax' + secure;
            } catch (e) {}
            try { localStorage.setItem(COOKIE_KEY, serialized); } catch (e) {}
            window.WW_CONSENT = data;
            try {
                window.dispatchEvent(new CustomEvent('ww:consent-changed', { detail: data }));
            } catch (e) {}
            return data;
        };

        var showFlyout = function (allowClose) {
            if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
            var current = readConsent();
            if (optCheckbox) optCheckbox.checked = !!(current && current.optional);
            if (closeBtn) closeBtn.hidden = !allowClose;
            cookieFlyout.hidden = false;
            cookieFlyout.setAttribute('aria-hidden', 'false');
            var activate = function () { cookieFlyout.classList.add('is-open'); };
            if (window.requestAnimationFrame) {
                requestAnimationFrame(function () { requestAnimationFrame(activate); });
            } else {
                setTimeout(activate, 20);
            }
        };

        var hideFlyout = function () {
            cookieFlyout.classList.remove('is-open');
            cookieFlyout.setAttribute('aria-hidden', 'true');
            if (hideTimer) clearTimeout(hideTimer);
            hideTimer = setTimeout(function () {
                cookieFlyout.hidden = true;
                hideTimer = null;
            }, 340);
        };

        if (detailsEl && saveBtn) {
            detailsEl.addEventListener('toggle', function () {
                saveBtn.hidden = !detailsEl.open;
            });
        }
        if (acceptBtn) {
            acceptBtn.addEventListener('click', function () {
                writeConsent(true);
                hideFlyout();
            });
        }
        if (necessaryBtn) {
            necessaryBtn.addEventListener('click', function () {
                writeConsent(false);
                hideFlyout();
            });
        }
        if (saveBtn) {
            saveBtn.addEventListener('click', function () {
                writeConsent(!!(optCheckbox && optCheckbox.checked));
                hideFlyout();
            });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', hideFlyout);
        }
        document.querySelectorAll('[data-cookie-open]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                showFlyout(true);
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !cookieFlyout.hidden && closeBtn && !closeBtn.hidden) {
                hideFlyout();
            }
        });

        var existingConsent = readConsent();
        if (existingConsent) {
            window.WW_CONSENT = existingConsent;
        } else {
            setTimeout(function () { showFlyout(false); }, 120);
        }
    }
})();
</script>
<script src="<?= e(url('assets/js/page-tree.js')) ?>"></script>
<script src="<?= e(url('assets/js/header-offset.js')) ?>"></script>
<script src="<?= e(url('assets/js/nav-right.js')) ?>"></script>
<?= gallery_assets() ?>
<script src="<?= e(url('assets/js/to-top.js')) ?>"></script>
</body>
</html>
