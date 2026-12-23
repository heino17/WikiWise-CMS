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

<div class="form-actions page-form-actions is-sticky" data-page-actions data-actions-storage="ww_menus_actions_sticky">
    <button type="submit" form="menus-form"><?= e(t('save')) ?></button>
    <label class="page-actions-pin" title="<?= e(t('page_actions_pin_hint')) ?>">
        <span><?= e(t('page_actions_pin')) ?></span>
        <span class="switch">
            <input type="checkbox" data-page-actions-pin checked>
            <span class="slider"></span>
        </span>
    </label>
</div>

<fieldset>
    <legend><?= e(t('page_tree')) ?></legend>
    <p class="hint"><?= e(t('tree_hint')) ?></p>
    <p class="hint"><?= e(t('tree_keyboard_hint')) ?></p>
    <p class="hint"><?= e(t('tree_autosave_hint')) ?></p>
    <?php if (count($treeLangs) > 1): ?>
    <div class="tree-toolbar">
        <label for="tree-lang-filter"><b><?= e(t('language')) ?>:</b></label>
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

<form method="post" id="menus-form" action="<?= e(url('admin/menus/save')) ?>">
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
</form>

<script>
(function () {
    var bar = document.querySelector('[data-page-actions]');
    var pin = document.querySelector('[data-page-actions-pin]');
    if (!bar || !pin) return;
    var storageKey = bar.getAttribute('data-actions-storage') || 'ww_menus_actions_sticky';
    function apply(sticky) {
        bar.classList.toggle('is-sticky', sticky);
        pin.checked = sticky;
    }
    var initial = true;
    try {
        var saved = window.localStorage.getItem(storageKey);
        if (saved === '0') initial = false;
        else if (saved === '1') initial = true;
    } catch (e) {}
    apply(initial);
    pin.addEventListener('change', function () {
        apply(pin.checked);
        try { window.localStorage.setItem(storageKey, pin.checked ? '1' : '0'); } catch (e) {}
    });
})();
</script>
