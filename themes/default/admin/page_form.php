<?php
$editorDark = current_dark_mode();
$editorPalette = current_palette();
$editorBodyClass = palette_body_class($editorPalette, $editorDark, '', $settings);
$editorCustom = palette_css_vars($settings, $editorDark, true, $editorPalette);
$editorStyle = $editorCustom !== '' ? 'body.custom-palette { ' . $editorCustom . ' }' : '';
?>
<h1><?= $page ? 'Seite bearbeiten' : 'Neue Seite' ?></h1>
<form method="post" action="<?= e(url('admin/pages/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="original_slug" value="<?= e($page['slug'] ?? '') ?>">

    <div class="form-row">
        <label><?= e(t('title')) ?>
            <input type="text" name="title" value="<?= e($page['title'] ?? '') ?>" required id="title">
        </label>

        <label><?= e(t('slug')) ?>, leer = aus Titel
            <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>">
        </label>

        <label><?= e(t('parent_page')) ?>
            <input type="text" name="parent" value="<?= e($page['parent'] ?? '') ?>" list="parent-slugs" autocomplete="off">
            <datalist id="parent-slugs">
                <?php foreach (($pages ?? []) as $s => $pp): ?>
                    <?php if ($s === ($page['slug'] ?? '')) continue; ?>
                    <option value="<?= e($s) ?>"><?= e($pp['title'] ?? $s) ?></option>
                <?php endforeach; ?>
            </datalist>
        </label>
    </div>

    <div class="form-row">
        <label><?= e(t('status')) ?>
            <select name="status">
                <option value="draft" <?= (($page['status'] ?? '') === 'draft') ? 'selected' : '' ?>><?= e(t('draft')) ?></option>
                <option value="published" <?= (($page['status'] ?? '') === 'published') ? 'selected' : '' ?>><?= e(t('published')) ?></option>
            </select>
        </label>

        <label><?= e(t('language')) ?>
            <select name="lang">
                <?php
                $langLabels = ['de' => '🇩🇪 Deutsch', 'en' => '🇺🇸 American'];
                foreach (($settings['languages'] ?? ['de','en']) as $l):
                ?>
                    <option value="<?= e($l) ?>" <?= (($page['lang'] ?? ($settings['default_lang'] ?? 'de')) === $l) ? 'selected' : '' ?>><?= e($langLabels[$l] ?? $l) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php foreach (($settings['languages'] ?? ['de','en']) as $l): ?>
            <?php if ($l === ($page['lang'] ?? ($settings['default_lang'] ?? 'de'))) continue; ?>
            <label>Übersetzung (<?= e($l) ?>)
                <input type="text" name="translations[<?= e($l) ?>]" value="<?= e($page['translations'][$l] ?? '') ?>">
            </label>
        <?php endforeach; ?>
    </div>

    <label>Inhalt
        <textarea name="content" id="content" rows="18"><?= e($page['content'] ?? '') ?></textarea>
    </label>

    <fieldset>
        <legend>In Menü anzeigen</legend>
        <div class="form-row menu-switches">
            <label class="switch-label">Header
                <span class="switch">
                    <input type="checkbox" name="show_in_header" value="1" <?= !empty($page['show_in_header']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label">Sidebar
                <span class="switch">
                    <input type="checkbox" name="show_in_sidebar" value="1" <?= !empty($page['show_in_sidebar']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
            <label class="switch-label">Footer
                <span class="switch">
                    <input type="checkbox" name="show_in_footer" value="1" <?= !empty($page['show_in_footer']) ? 'checked' : '' ?>>
                    <span class="slider"></span>
                </span>
            </label>
        </div>
        <input type="hidden" name="order" value="<?= (int)($page['order'] ?? 0) ?>">
    </fieldset>

    <button type="submit"><?= e(t('save')) ?></button>
    <a href="<?= e(url('admin/pages')) ?>"><?= e(t('cancel')) ?></a>
</form>

<script src="<?= e(url('assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
tinymce.init({
    selector: '#content',
    base_url: '<?= e(url('assets/tinymce')) ?>',
    suffix: '.min',
    skin: <?= json_encode($editorDark ? 'oxide-dark' : 'oxide') ?>,
    content_css: [<?= json_encode(url('assets/css/palettes.css')) ?>, <?= json_encode(url('assets/css/editor.css')) ?>],
    body_class: <?= json_encode($editorBodyClass) ?>,
    content_style: <?= json_encode($editorStyle) ?>,
    height: 600,
    menubar: true,
    plugins: 'lists link image table code fullscreen help wordcount',
    toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | code fullscreen',
    branding: false,
    promotion: false,
    relative_urls: false,
    remove_script_host: false,
    convert_urls: false,
    images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', '<?= e(url('admin/upload')) ?>?ajax=1');
        xhr.onload = () => {
            if (xhr.status < 200 || xhr.status >= 300) { reject('HTTP ' + xhr.status); return; }
            let json;
            try { json = JSON.parse(xhr.responseText); } catch (e) { reject('Invalid JSON'); return; }
            if (!json || typeof json.location !== 'string') { reject(json && json.error ? json.error : 'Upload fehlgeschlagen'); return; }
            resolve(json.location);
        };
        xhr.onerror = () => reject('Netzwerkfehler');
        const formData = new FormData();
        formData.append('file', blobInfo.blob(), blobInfo.filename());
        formData.append('csrf', '<?= e(csrf_token()) ?>');
        xhr.send(formData);
    })
});
</script>
