<h1><?= $page ? 'Seite bearbeiten' : 'Neue Seite' ?></h1>
<form method="post" action="<?= e(url('admin/pages/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="original_slug" value="<?= e($page['slug'] ?? '') ?>">

    <label>Titel
        <input type="text" name="title" value="<?= e($page['title'] ?? '') ?>" required id="title">
    </label>

    <label>Slug (URL), leer = aus Titel
        <input type="text" name="slug" value="<?= e($page['slug'] ?? '') ?>">
    </label>

    <label>Status
        <select name="status">
            <option value="draft" <?= (($page['status'] ?? '') === 'draft') ? 'selected' : '' ?>>Entwurf</option>
            <option value="published" <?= (($page['status'] ?? '') === 'published') ? 'selected' : '' ?>>Veröffentlicht</option>
        </select>
    </label>

    <label>Inhalt
        <textarea name="content" id="content" rows="18"><?= e($page['content'] ?? '') ?></textarea>
    </label>

    <fieldset>
        <legend>Menü</legend>
        <label><input type="checkbox" name="in_menu" <?= !empty($page['in_menu']) ? 'checked' : '' ?>> Im Menü anzeigen</label>
        <label>Menü-Label
            <input type="text" name="menu_label" value="<?= e($page['menu_label'] ?? '') ?>">
        </label>
        <label>Reihenfolge
            <input type="number" name="order" value="<?= (int)($page['order'] ?? 0) ?>">
        </label>
        <label>Übergeordnete Seite (Slug, optional)
            <input type="text" name="parent" value="<?= e($page['parent'] ?? '') ?>">
        </label>
    </fieldset>

    <button type="submit">Speichern</button>
    <a href="<?= e(url('admin/pages')) ?>">Abbrechen</a>
</form>

<script src="<?= e(url('assets/tinymce/tinymce.min.js')) ?>"></script>
<script>
tinymce.init({
    selector: '#content',
    base_url: '<?= e(url('assets/tinymce')) ?>',
    suffix: '.min',
    height: 420,
    menubar: true,
    plugins: 'lists link image table code fullscreen help wordcount',
    toolbar: 'undo redo | styles | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | code fullscreen',
    branding: false,
    promotion: false
});
</script>
