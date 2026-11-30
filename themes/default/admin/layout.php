<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – <?= e($settings['site_title'] ?? 'WikiWise CMS') ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/palettes.css')) ?>">
</head>
<?php
$palette = (string)($settings['palette'] ?? 'pergament');
$dark = current_dark_mode();
$adminBodyClass = palette_body_class($palette, $dark, 'admin-body');
$adminCustomStyle = palette_css_vars($settings, $dark);
$paletteLabel = available_palettes()[$palette] ?? $palette;
// Der Umschalter soll auf Login/Installation auf derselben Seite landen.
$adminBack = request_path();
$adminBack = (strpos($adminBack, '/admin') === 0) ? ltrim($adminBack, '/') : 'admin';
$themeHref = url('theme/mode?to=' . ($dark ? 'light' : 'dark') . '&redirect=' . urlencode($adminBack));
?>
<body class="<?= e($adminBodyClass) ?>" style="<?= e($adminCustomStyle) ?>">
    <aside class="admin-sidebar">
        <?php if (is_logged_in()): ?>
        <div class="brand"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></div>
        <nav>
            <a href="<?= e(url('admin')) ?>"><?= e(t('dashboard')) ?></a>
            <a href="<?= e(url('admin/pages')) ?>"><?= e(t('pages')) ?></a>
            <?php if ((current_user()['role'] ?? '') === 'admin'): ?>
                <a href="<?= e(url('admin/users')) ?>"><?= e(t('users')) ?></a>
                <a href="<?= e(url('admin/settings')) ?>"><?= e(t('settings')) ?></a>
                <a href="<?= e(url('admin/backup')) ?>"><?= e(t('backup_data')) ?></a>
                <a href="<?= e(url('admin/backup-full')) ?>"><?= e(t('backup_full')) ?></a>
            <?php endif; ?>
            <a href="<?= e(url('/')) ?>">Seite ansehen</a>
            <a href="<?= e(url('admin/logout')) ?>"><?= e(t('logout')) ?></a>
        </nav>
        <?php else: ?>
        <div class="brand"><?= e($settings['site_title'] ?? 'WikiWise CMS') ?></div>
        <?php endif; ?>
        <div class="admin-theme">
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
</body>
</html>
