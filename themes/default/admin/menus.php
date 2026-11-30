<?php
$pages = $pages ?? [];
$menus = $menus ?? [];
$positions = ['header' => 'Header', 'footer' => 'Footer', 'sidebar' => 'Sidebar'];
?>
<h1><?= e(t('menus')) ?></h1>

<fieldset>
    <legend><?= e(t('page_tree')) ?></legend>
    <p class="hint"><?= e(t('tree_hint')) ?></p>
    <p class="hint"><?= e(t('tree_autosave_hint')) ?></p>
    <div class="tree-status" data-tree-status></div>
    <?= render_page_tree(page_tree_items($pages), 'admin') ?>
</fieldset>

<form method="post" action="<?= e(url('admin/menus/save')) ?>">
    <?= csrf_field() ?>
    <?php foreach ($positions as $pos => $label): ?>
        <?php
        $selected = [];
        foreach (($menus[$pos] ?? []) as $item) {
            $selected[$item['slug']] = $item;
        }
        ?>
        <fieldset>
            <legend><?= e($label) ?></legend>
            <table class="table">
                <thead><tr><th>Seite</th><th>Aufnehmen</th><th>Label</th></tr></thead>
                <tbody>
                <?php foreach ($pages as $slug => $p): ?>
                    <?php if (($p['status'] ?? '') !== 'published') continue; ?>
                    <tr>
                        <td><?= e($p['title'] ?? $slug) ?></td>
                        <td><input type="checkbox" name="menu[<?= e($pos) ?>][]" value="<?= e($slug) ?>" <?= isset($selected[$slug]) ? 'checked' : '' ?>></td>
                        <td><input type="text" name="label[<?= e($pos) ?>][<?= e($slug) ?>]" value="<?= e($selected[$slug]['label'] ?? ($p['menu_label'] ?? $p['title'] ?? $slug)) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </fieldset>
    <?php endforeach; ?>
    <button type="submit"><?= e(t('save')) ?></button>
</form>
