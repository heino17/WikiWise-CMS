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
    <label>
        <input type="checkbox" name="dark_mode" value="1" <?= !empty($settings['dark_mode']) ? 'checked' : '' ?>>
        Dunkelmodus
    </label>

    <label>Farbwelt
        <select name="palette">
            <?php
            $palettes = [
                'pergament' => 'Pergament',
                'nord' => 'Nord',
                'wacholder' => 'Wacholder',
                'sol' => 'Sol',
                'flexoki' => 'Flexoki',
                'vanille' => 'Vanille',
                'wueste' => 'Wüste',
                'daemmerung' => 'Dämmerung',
            ];
            foreach ($palettes as $id => $label):
            ?>
                <option value="<?= e($id) ?>" <?= (($settings['palette'] ?? 'pergament') === $id) ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <fieldset>
        <legend>Hintergrundbild (Dateiname aus data/uploads)</legend>
        <label>Hell – Dateiname
            <input type="text" name="bg_light" value="<?= e($settings['bg_light'] ?? '') ?>" placeholder="z. B. bild.jpg">
        </label>
        <label>Hell – Deckkraft (%)
            <input type="number" name="bg_light_opacity" min="0" max="100" value="<?= (int)($settings['bg_light_opacity'] ?? 100) ?>">
        </label>
        <label>Dunkel – Dateiname
            <input type="text" name="bg_dark" value="<?= e($settings['bg_dark'] ?? '') ?>" placeholder="z. B. bild.jpg">
        </label>
        <label>Dunkel – Deckkraft (%)
            <input type="number" name="bg_dark_opacity" min="0" max="100" value="<?= (int)($settings['bg_dark_opacity'] ?? 100) ?>">
        </label>
    </fieldset>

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