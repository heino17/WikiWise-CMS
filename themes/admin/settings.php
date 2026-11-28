<h1>Einstellungen</h1>
<form method="post" action="<?= e(url('admin/settings/save')) ?>">
    <?= csrf_field() ?>
    <label>Seitentitel
        <input type="text" name="site_title" value="<?= e($settings['site_title'] ?? '') ?>">
    </label>
    <label>Startseiten-Slug
        <input type="text" name="home_slug" value="<?= e($settings['home_slug'] ?? 'home') ?>">
    </label>
    <button type="submit">Speichern</button>
</form>
