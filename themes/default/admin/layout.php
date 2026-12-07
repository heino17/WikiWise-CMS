<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – <?= e($settings['site_title'] ?? 'WikiWise CMS') ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/background.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/tree.css')) ?>">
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
$brandSlogan = trim((string)($settings['site_slogan'] ?? ''));
$brandHtml = '<span class="brand-title">' . e($settings['site_title'] ?? 'WikiWise CMS') . '</span>'
    . ($brandSlogan !== '' ? '<span class="brand-slogan">' . e($brandSlogan) . '</span>' : '');
?>
<body class="<?= e($adminBodyClass) ?>" style="<?= e($adminCustomStyle) ?>">
<?php if ($hasBg): ?>
    <div class="sw-bg-bild" style="background-image: url('<?= e(url('data/uploads/' . $bgImage)) ?>');"></div>
    <div class="sw-bg-schleier" style="opacity: <?= e((string)((100 - $bgOpacity) / 100)) ?>;"></div>
<?php endif; ?>
    <aside class="admin-sidebar">
        <?php if (is_logged_in()): ?>
        <div class="brand"><?= $brandHtml ?></div>
        <nav>
            <a href="<?= e(url('admin')) ?>"><?= e(t('dashboard')) ?></a>
            <a href="<?= e(url('admin/pages')) ?>"><?= e(t('pages')) ?></a>
            <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('admin/menus')) ?>"><?= e(t('menus')) ?></a>
                <a href="<?= e(url('admin/users')) ?>"><?= e(t('users')) ?></a>
                <a href="<?= e(url('admin/files')) ?>"><?= e(t('files')) ?></a>
                <a href="<?= e(url('admin/settings')) ?>"><?= e(t('settings')) ?></a>
                <a href="<?= e(url('admin/backups')) ?>"><?= e(t('backups')) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>"><?= e(t('view_site')) ?></a>
        </nav>
        <?php else: ?>
        <div class="brand"><?= $brandHtml ?></div>
        <?php endif; ?>
        <div class="admin-theme">
            <?php if (is_logged_in()): ?>
            <a class="admin-logout" href="<?= e(url('admin/logout')) ?>"><?= e(t('logout')) ?></a>
            <?php endif; ?>
            <div class="admin-theme-info">
                <?= e(t('palette')) ?>: <?= e($paletteLabel) ?> · <?= e($dark ? t('dark') : t('light')) ?>
            </div>
            <a class="theme-toggle admin-theme-toggle" href="<?= e($themeHref) ?>" title="<?= e($dark ? t('switch_to_light') : t('switch_to_dark')) ?>">
                <span aria-hidden="true"><?= $dark ? '☀️' : '🌙' ?></span>
                <span><?= e($dark ? t('light') : t('dark')) ?></span>
            </a>
        </div>
        <?php if (is_logged_in()): ?>
        <?php
        $langLabels = ['de' => '🇩🇪 Deutsch', 'en' => '🇺🇸 American'];
        ?>
        <form method="get" action="<?= e(url('lang/switch')) ?>" class="admin-lang">
            <input type="hidden" name="from" value="">
            <input type="hidden" name="redirect" value="admin">
            <select name="to" onchange="this.form.submit()">
                <?php foreach (available_langs() as $l): ?>
                    <option value="<?= e($l) ?>" <?= (current_lang() === $l) ? 'selected' : '' ?>><?= e($langLabels[$l] ?? $l) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>
    </aside>
    <main class="admin-main">
        <?php if ($msg = flash('success')): ?>
            <div class="flash success"><?= e($msg) ?></div>
        <?php endif; ?>
        <?php if ($msg = flash('error')): ?>
            <div class="flash error"><?= e($msg) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
<script>
window.WW_CSRF = <?= json_encode(csrf_token()) ?>;
window.WW_BASE = <?= json_encode(base_url()) ?>;
</script>
<script src="<?= e(url('assets/js/page-tree.js')) ?>"></script>
</body>
</html>
