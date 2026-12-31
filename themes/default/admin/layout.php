<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – <?= e($settings['site_title'] ?? 'WikiWise CMS') ?></title>
    <?= favicon_links() ?>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/background.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/tree.css')) ?>">
    <?= mode_color_scheme_meta($settings) ?>
</head>
<?php
$palette = current_palette();
$dark = current_dark_mode();
$bgImage = $dark ? (string)($settings['bg_dark'] ?? '') : (string)($settings['bg_light'] ?? '');
$bgOpacity = $dark ? (int)($settings['bg_dark_opacity'] ?? 100) : (int)($settings['bg_light_opacity'] ?? 100);
$hasBg = $bgImage !== '';
$adminBodyClass = palette_body_class($palette, $dark, trim('admin-body ' . ($hasBg ? 'hat-hintergrund' : '')), $settings);
$adminCustomStyle = palette_css_vars($settings, $dark, false, $palette);
$paletteLabel = available_palettes()[$palette] ?? $palette;
if ($palette === 'eigene') {
    $base = custom_base_palette($settings);
    $paletteLabel .= ' (' . (available_palettes()[$base] ?? $base) . ')';
}
// Der Umschalter soll auf Login/Installation auf derselben Seite landen.
$adminBack = request_path();
$adminBack = (strpos($adminBack, '/admin') === 0) ? ltrim($adminBack, '/') : 'admin';
$themeHref = url('theme/mode?to=' . ($dark ? 'light' : 'dark') . '&redirect=' . urlencode($adminBack));
$modeLocked = dark_mode_locked($settings);
$brandSlogan = trim((string)($settings['site_slogan'] ?? ''));
$logoFile = !empty($settings['site_logo_enabled']) ? basename(str_replace('\\', '/', trim((string)($settings['site_logo'] ?? '')))) : '';
$logoShown = $logoFile !== '' && is_file(ROOT . '/data/uploads/' . $logoFile);
$logoRight = $logoShown && ((string)($settings['site_logo_position'] ?? 'left') === 'right');
$logoMaxHeight = min(30, max(20, (int)($settings['site_logo_max_height'] ?? 40)));
$brandClass = 'brand' . ($logoRight ? ' brand-logo-right' : '');
$brandTitle = (string)($settings['site_title'] ?? 'WikiWise CMS');
$brandHtml = ($logoShown ? '<img class="brand-logo" src="' . e(url('data/uploads/' . $logoFile)) . '" alt="" style="max-height: ' . $logoMaxHeight . 'px;">' : '')
    . '<span class="brand-text">'
    . '<span class="brand-title" title="' . e($brandTitle) . '">' . e($brandTitle) . '</span>'
    . ($brandSlogan !== '' ? '<span class="brand-slogan">' . e($brandSlogan) . '</span>' : '')
    . '</span>';
?>
<body class="<?= e($adminBodyClass) ?>" style="<?= e($adminCustomStyle) ?>">
<?php if (is_logged_in()): ?>
    <a class="skip-link" href="#main"><?= e(t('skip_to_content')) ?></a>
<?php endif; ?>
<?php if ($hasBg): ?>
    <div class="sw-bg-bild" style="background-image: url('<?= e(url('data/uploads/' . $bgImage)) ?>'); opacity: <?= e((string)(max(0, min(100, $bgOpacity)) / 100)) ?>;"></div>
<?php endif; ?>
    <aside class="admin-sidebar">
        <?php if (is_logged_in()): ?>
        <div class="admin-sidebar-head">
        <div class="<?= e($brandClass) ?>"><?= $brandHtml ?></div>
        <button type="button" class="admin-nav-toggle" data-admin-nav-toggle aria-expanded="true" aria-controls="admin-nav-panel" title="<?= e(t('admin_nav_toggle')) ?>" aria-label="<?= e(t('admin_nav_toggle')) ?>"><span aria-hidden="true">☰</span></button>
        </div>
        <div class="admin-nav-panel" id="admin-nav-panel">
        <?php
        // Deko-Icons fuer die Admin-Navigation. Nur Anzeige (aria-hidden),
        // die Beschriftung bleibt daneben stehen. Zum Abschalten reicht es,
        // diesen Block zu leeren – dann verschiebt sich nichts.
        $wwNavIcons = [
            'dashboard' => '🏠',
            'pages' => '📄',
            'menus' => '🧭',
            'users' => '👥',
            'files' => '📁',
            'messages' => '✉️',
            'stats' => '📊',
            'settings' => '⚙️',
            'backups' => '💾',
            'update' => '🔄',
            'security' => '🛡️',
            'view_site' => '👁️',
        ];
        $wwNavIcon = static function (string $key) use ($wwNavIcons): string {
            $icon = $wwNavIcons[$key] ?? '';
            return '<span class="admin-nav-icon" aria-hidden="true">' . $icon . '</span>';
        };
        ?>
        <nav>
            <a href="<?= e(url('admin')) ?>"><?= $wwNavIcon('dashboard') ?><?= e(t('dashboard')) ?></a>
            <a href="<?= e(url('admin/pages')) ?>"><?= $wwNavIcon('pages') ?><?= e(t('pages')) ?></a>
            <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('admin/menus')) ?>"><?= $wwNavIcon('menus') ?><?= e(t('menus')) ?></a>
                <a href="<?= e(url('admin/users')) ?>"><?= $wwNavIcon('users') ?><?= e(t('users')) ?></a>
                <a href="<?= e(url('admin/files')) ?>"><?= $wwNavIcon('files') ?><?= e(t('files')) ?></a>
                <?php
                // Postfach nur zeigen, wenn das Kontaktformular an ist oder
                // schon Nachrichten vorliegen.
                $wwInboxShow = function_exists('contact_message_count')
                    && (contact_enabled() || contact_message_count() > 0);
                $wwInboxUnread = $wwInboxShow ? contact_unread_count() : 0;
                ?>
                <?php if ($wwInboxShow): ?>
                    <a href="<?= e(url('admin/messages')) ?>"><?= $wwNavIcon('messages') ?><?= e(t('messages')) ?><?php if ($wwInboxUnread > 0): ?> <span class="admin-nav-count"><?= (int)$wwInboxUnread ?></span><?php endif; ?></a>
                <?php endif; ?>
                <a href="<?= e(url('admin/stats')) ?>"><?= $wwNavIcon('stats') ?><?= e(t('stats')) ?></a>
                <a href="<?= e(url('admin/settings')) ?>"><?= $wwNavIcon('settings') ?><?= e(t('settings')) ?></a>
                <a href="<?= e(url('admin/backups')) ?>"><?= $wwNavIcon('backups') ?><?= e(t('backups')) ?></a>
                <?php
                // Badge am Update-Link: nur aus dem Zwischenspeicher lesen
                // (keine GitHub-Abfrage je Aufruf) – die frische Pruefung
                // loest das Dashboard beim Betreten aus (gecacht).
                $wwUpdateBadgeVersion = function_exists('update_available_cached') ? update_available_cached() : null;
                ?>
                <a href="<?= e(url('admin/update')) ?>"<?php if ($wwUpdateBadgeVersion !== null): ?> class="has-update-badge" aria-label="<?= e(t('update_title')) ?>: <?= e(sprintf(t('update_available'), $wwUpdateBadgeVersion)) ?>"<?php endif; ?>><?= $wwNavIcon('update') ?><?= e(t('update_title')) ?><?php if ($wwUpdateBadgeVersion !== null): ?> <span class="admin-update-badge" title="<?= e(sprintf(t('update_available'), $wwUpdateBadgeVersion)) ?>"><?= e(sprintf(t('update_badge_new'), $wwUpdateBadgeVersion)) ?> ✨</span><?php endif; ?></a>
                <a href="<?= e(url('admin/security')) ?>"><?= $wwNavIcon('security') ?><?= e(t('security')) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('admin/2fa')) ?>"><?= $wwNavIcon('security') ?><?= e(t('twofa_nav')) ?></a>
            <a href="<?= e(url('/')) ?>"><?= $wwNavIcon('view_site') ?><?= e(t('view_site')) ?></a>
        </nav>
        <?php else: ?>
        <div class="<?= e($brandClass) ?>"><?= $brandHtml ?></div>
        <?php endif; ?>
        <?php $adminLangs = available_langs(); ?>
        <div class="admin-footer">
            <div class="admin-theme">
                <?php if (is_logged_in()): ?>
                <a class="admin-logout" href="<?= e(url('admin/logout')) ?>"><?= e(t('logout')) ?></a>
                <?php endif; ?>
                <div class="admin-theme-info">
                    <?= e(t('palette')) ?>: <?= e($paletteLabel) ?> · <?= e($dark ? t('dark') : t('light')) ?>
                </div>
                <?php if (!$modeLocked): ?>
                <a class="theme-toggle admin-theme-toggle" href="<?= e($themeHref) ?>" title="<?= e($dark ? t('switch_to_light') : t('switch_to_dark')) ?>">
                    <span aria-hidden="true"><?= $dark ? '☀️' : '🌙' ?></span>
                    <span><?= e($dark ? t('light') : t('dark')) ?></span>
                </a>
                <?php endif; ?>
            </div>
            <?php if (count($adminLangs) > 1): ?>
            <form method="get" action="<?= e(url('lang/switch')) ?>" class="admin-lang">
                <input type="hidden" name="from" value="">
                <input type="hidden" name="redirect" value="<?= e($adminBack) ?>">
                <select name="to" aria-label="<?= e(t('language')) ?>" onchange="this.form.submit()">
                    <?php foreach ($adminLangs as $l): ?>
                        <option value="<?= e($l) ?>" <?= (current_lang() === $l) ? 'selected' : '' ?>><?= e(lang_label($l)) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php endif; ?>
            <div class="admin-version"><a href="https://github.com/heino17/WikiWise-CMS" target="_blank" rel="noopener noreferrer"><?= e(t('version')) ?> <?= e(WIKIWISE_VERSION) ?></a></div>
        </div>
        </div>
    </aside>
    <main class="admin-main" id="main" tabindex="-1">
        <?php if ($msg = flash('success')): ?>
            <div class="flash success"><?= e($msg) ?></div>
        <?php endif; ?>
        <?php if ($msg = flash('error')): ?>
            <div class="flash error"><?= e($msg) ?></div>
        <?php endif; ?>
        <?php
        // Integritätswarnung: kaputte JSON-Dateien in data/ deutlich melden.
        // Auf der Sicherheits- und Sicherungsseite steht dazu ein eigener Block.
        $wwIntegrity = (is_logged_in() && function_exists('integrity_scan')) ? integrity_scan() : null;
        $wwIntegrityPage = request_path();
        if (is_array($wwIntegrity) && empty($wwIntegrity['ok'])
            && !in_array($wwIntegrityPage, ['/admin/security', '/admin/backups'], true)):
            $wwBrokenFiles = array_values(array_filter(
                $wwIntegrity['files'],
                static fn(array $f): bool => empty($f['ok'])
            ));
        ?>
            <section class="integrity-alert" role="alert" aria-labelledby="integrity-alert-title">
                <h2 id="integrity-alert-title" class="integrity-alert-title">
                    ⚠️ <?= e((int)$wwIntegrity['broken'] === 1
                        ? t('integrity_broken_one')
                        : sprintf(t('integrity_broken_many'), (int)$wwIntegrity['broken'])) ?>
                </h2>
                <ul class="integrity-alert-list">
                    <?php foreach ($wwBrokenFiles as $f): ?>
                        <li>
                            <code><?= e((string)$f['name']) ?></code>
                            · <?= e(format_bytes((int)$f['bytes'])) ?>
                            · <?= e((int)$f['mtime'] > 0 ? date('d.m.Y H:i', (int)$f['mtime']) : '—') ?>
                            · <?= e(integrity_reason_label($f)) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <p class="integrity-alert-hint"><?= e(t('integrity_banner_hint')) ?></p>
                <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                    <p class="integrity-alert-links">
                        <a href="<?= e(url('admin/security#integrity')) ?>"><?= e(t('integrity_open_details')) ?></a>
                        · <a href="<?= e(url('admin/backups')) ?>"><?= e(t('integrity_open_backups')) ?></a>
                    </p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?= $content ?>
    </main>
<script>
window.WW_CSRF = <?= json_encode(csrf_token()) ?>;
window.WW_BASE = <?= json_encode(base_url()) ?>;
</script>
<script src="<?= e(url('assets/js/page-tree.js')) ?>"></script>
<?php if (is_logged_in()): ?><script src="<?= e(url('assets/js/admin-nav.js')) ?>"></script><?php endif; ?>
</body>
</html>
