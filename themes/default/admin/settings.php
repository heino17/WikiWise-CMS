<h1><?= e(t('settings')) ?></h1>
<form method="post" action="<?= e(url('admin/settings/save')) ?>">
    <?= csrf_field() ?>
    <label><?= e(t('site_title')) ?>
        <input type="text" name="site_title" value="<?= e($settings['site_title'] ?? '') ?>">
    </label>
    <label><?= e(t('home_slug')) ?>
        <input type="text" name="home_slug" value="<?= e($settings['home_slug'] ?? 'home') ?>">
    </label>
    <label>
        <input type="checkbox" name="sticky_header" value="1" <?= !empty($settings['sticky_header']) ? 'checked' : '' ?>>
        <?= e(t('sticky_header')) ?>
    </label>
    <label><?= e(t('theme')) ?>
        <select name="theme">
            <?php foreach (glob(ROOT . '/themes/*', GLOB_ONLYDIR) ?: [] as $dir): ?>
                <?php $name = basename($dir); ?>
                <option value="<?= e($name) ?>" <?= (($settings['theme'] ?? 'default') === $name) ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit"><?= e(t('save')) ?></button>
</form>