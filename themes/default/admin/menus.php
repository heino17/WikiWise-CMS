<?php
$pages = $pages ?? [];
$menus = $menus ?? [];
$positions = [
    'header' => t('menu_header'),
    'sidebar' => t('menu_sidebar'),
    'footer' => t('menu_footer'),
];
$treeLangs = available_langs();
foreach ($pages as $p) {
    $pLang = (string)($p['lang'] ?? '');
    if ($pLang !== '' && !in_array($pLang, $treeLangs, true)) {
        $treeLangs[] = $pLang;
    }
}
?>
<h1><?= e(t('menus')) ?></h1>
<p class="hint"><?= e(t('menus_hint')) ?></p>

<fieldset>
    <legend><?= e(t('page_tree')) ?></legend>
    <p class="hint"><?= e(t('tree_hint')) ?></p>
    <p class="hint"><?= e(t('tree_keyboard_hint')) ?></p>
    <p class="hint"><?= e(t('tree_autosave_hint')) ?></p>
    <?php if (count($treeLangs) > 1): ?>
    <div class="tree-toolbar">
        <label for="tree-lang-filter"><?= e(t('language')) ?>:</label>
        <select id="tree-lang-filter" class="tree-lang-filter" data-tree-lang-filter>
            <option value=""><?= e(t('tree_lang_all')) ?></option>
            <?php foreach ($treeLangs as $l): ?>
                <option value="<?= e($l) ?>"><?= e(lang_label($l)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div class="tree-status" data-tree-status></div>
    <?= render_page_tree(page_tree_items($pages), 'admin') ?>
</fieldset>

<form method="post" action="<?= e(url('admin/menus/save')) ?>">
    <?= csrf_field() ?>
    <p class="hint"><?= e(t('menus_table_hint')) ?></p>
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
                <thead><tr><th><?= e(t('page')) ?></th><th><?= e(t('menu_include')) ?></th><th><?= e(t('menu_label')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($pages as $slug => $p): ?>
                    <?php if (!page_is_published($p)) continue; ?>
                    <?php
                    // Die Checkbox folgt demselben Schalter wie das Seitenformular.
                    $checked = !empty($p['show_in_' . $pos]);
                    ?>
                    <tr data-menu-lang-row data-lang="<?= e((string)($p['lang'] ?? 'de')) ?>">
                        <td><?= e($p['title'] ?? $slug) ?></td>
                        <td><input type="checkbox" name="menu[<?= e($pos) ?>][]" value="<?= e($slug) ?>" <?= $checked ? 'checked' : '' ?>></td>
                        <td><input type="text" name="label[<?= e($pos) ?>][<?= e($slug) ?>]" value="<?= e($selected[$slug]['label'] ?? ($p['menu_label'] ?? $p['title'] ?? $slug)) ?>"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </fieldset>
    <?php endforeach; ?>
    <button type="submit"><?= e(t('save')) ?></button>
</form>
