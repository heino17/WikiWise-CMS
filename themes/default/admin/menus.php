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
    <div class="tree-status" data-tree-status></div>
    <?= render_page_tree(page_tree_items($pages), 'admin') ?>
</fieldset>

<form method="post" id="menus-form" action="<?= e(url('admin/menus/save')) ?>">
    <?= csrf_field() ?>
    <?php
    $selectedByPos = [];
    foreach ($positions as $pos => $label) {
        $selectedByPos[$pos] = [];
        foreach (($menus[$pos] ?? []) as $item) {
            $selectedByPos[$pos][$item['slug']] = $item;
        }
    }
    $lower = static function (string $value): string {
        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    };
    ?>
    <fieldset class="menus-matrix-fieldset">
        <legend><?= e(t('menu_entries')) ?></legend>
        <p class="hint"><?= e(t('menus_table_hint')) ?></p>
        <div class="menus-tools">
            <label class="menus-search">
                <input type="search" data-menus-search placeholder="<?= e(t('menus_search')) ?>" aria-label="<?= e(t('menus_search')) ?>">
            </label>
            <label class="menus-only-assigned">
                <input type="checkbox" data-menus-only-assigned>
                <span><?= e(t('menus_only_assigned')) ?></span>
            </label>
            <span class="menus-counters" data-menus-counters aria-live="polite">
                <?php foreach ($positions as $pos => $label): ?>
                    <span class="menus-counter-item"><?= e($label) ?>: <strong data-menus-count="<?= e($pos) ?>">0</strong></span>
                <?php endforeach; ?>
            </span>
        </div>
        <div class="menus-matrix-wrap">
            <table class="table menus-matrix" data-menus-table>
                <thead>
                    <tr>
                        <th scope="col"><?= e(t('page')) ?></th>
                        <?php foreach ($positions as $pos => $label): ?>
                            <th scope="col" class="menus-pos-col"><?= e($label) ?></th>
                        <?php endforeach; ?>
                        <th scope="col"><?= e(t('menu_label')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pages as $slug => $p): ?>
                    <?php if (!page_is_published($p)) continue; ?>
                    <?php
                    $pageTitle = (string)($p['title'] ?? $slug);
                    $pageLang = (string)($p['lang'] ?? 'de');
                    $menuLabel = '';
                    foreach (array_keys($positions) as $pos) {
                        $candidate = trim((string)($selectedByPos[$pos][$slug]['label'] ?? ''));
                        if ($candidate !== '') {
                            $menuLabel = $candidate;
                            break;
                        }
                    }
                    if ($menuLabel === '') {
                        $menuLabel = (string)($p['menu_label'] ?? $pageTitle);
                    }
                    $anyAssigned = false;
                    foreach (array_keys($positions) as $pos) {
                        if (!empty($p['show_in_' . $pos])) {
                            $anyAssigned = true;
                            break;
                        }
                    }
                    $searchHaystack = $lower(trim($pageTitle . ' ' . $slug . ' ' . $menuLabel));
                    ?>
                    <tr class="menus-row<?= $anyAssigned ? ' is-assigned' : '' ?>" data-menu-lang-row data-menus-row data-lang="<?= e($pageLang) ?>" data-search="<?= e($searchHaystack) ?>">
                        <td class="menus-page-cell">
                            <span class="menus-page-title"><?= e($pageTitle) ?></span>
                            <span class="menus-page-slug muted"><?= e($slug) ?></span>
                        </td>
                        <?php foreach ($positions as $pos => $label): ?>
                            <?php $checked = !empty($p['show_in_' . $pos]); ?>
                            <td class="menus-pos-col">
                                <input type="checkbox" name="menu[<?= e($pos) ?>][]" value="<?= e($slug) ?>" data-menus-pos="<?= e($pos) ?>" aria-label="<?= e($pageTitle . ' – ' . $label) ?>" <?= $checked ? 'checked' : '' ?>>
                            </td>
                        <?php endforeach; ?>
                        <td class="menus-label-cell">
                            <input type="text" name="menu_label[<?= e($slug) ?>]" value="<?= e($menuLabel) ?>" aria-label="<?= e($pageTitle . ' – ' . t('menu_label')) ?>" data-menus-label>
                        </td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="menus-empty-row" data-menus-empty hidden>
                        <td colspan="<?= count($positions) + 2 ?>"><?= e(t('menus_no_matches')) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </fieldset>
</form>

<script>
(function () {
    var table = document.querySelector('[data-menus-table]');
    if (!table) return;
    var rows = Array.prototype.slice.call(table.querySelectorAll('[data-menus-row]'));
    var searchInput = document.querySelector('[data-menus-search]');
    var onlyAssigned = document.querySelector('[data-menus-only-assigned]');
    var emptyRow = table.querySelector('[data-menus-empty]');
    var countEls = {};
    document.querySelectorAll('[data-menus-count]').forEach(function (el) {
        countEls[el.getAttribute('data-menus-count')] = el;
    });
    var storageKey = 'ww_menus_only_assigned';

    if (onlyAssigned) {
        try {
            if (window.localStorage.getItem(storageKey) === '1') {
                onlyAssigned.checked = true;
            }
        } catch (e) {}
    }

    function rowAssigned(row) {
        return row.querySelectorAll('input[type="checkbox"]:checked').length > 0;
    }

    function updateCounters() {
        var counts = { header: 0, sidebar: 0, footer: 0 };
        rows.forEach(function (row) {
            if (row.classList.contains('sprach-versteckt')) return;
            row.querySelectorAll('input[data-menus-pos]:checked').forEach(function (cb) {
                var pos = cb.getAttribute('data-menus-pos');
                if (pos && Object.prototype.hasOwnProperty.call(counts, pos)) {
                    counts[pos] += 1;
                }
            });
        });
        Object.keys(counts).forEach(function (pos) {
            if (countEls[pos]) countEls[pos].textContent = String(counts[pos]);
        });
    }

    function applyFilters() {
        var q = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';
        var assignedOnly = onlyAssigned ? onlyAssigned.checked : false;
        var visible = 0;

        rows.forEach(function (row) {
            var isAssigned = rowAssigned(row);
            row.classList.toggle('is-assigned', isAssigned);
            var labelInput = row.querySelector('[data-menus-label]');
            var haystack = (row.getAttribute('data-search') || '') + ' ' + (labelInput ? (labelInput.value || '').toLowerCase() : '');
            var matchesSearch = q === '' || haystack.indexOf(q) !== -1;
            var matchesAssigned = !assignedOnly || isAssigned;
            var hideByFilter = !matchesSearch || !matchesAssigned;
            row.classList.toggle('menu-hidden', hideByFilter);
            if (!hideByFilter && !row.classList.contains('sprach-versteckt')) {
                visible += 1;
            }
        });

        if (emptyRow) {
            emptyRow.hidden = visible > 0;
        }
        updateCounters();
    }

    table.addEventListener('change', function (ev) {
        if (ev.target && ev.target.matches('input[data-menus-pos]')) {
            applyFilters();
        }
    });
    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
    if (onlyAssigned) {
        onlyAssigned.addEventListener('change', function () {
            try { window.localStorage.setItem(storageKey, onlyAssigned.checked ? '1' : '0'); } catch (e) {}
            applyFilters();
        });
    }
    var langSelect = document.querySelector('[data-tree-lang-filter]');
    if (langSelect) {
        langSelect.addEventListener('change', function () {
            window.setTimeout(applyFilters, 0);
        });
    }
    applyFilters();
})();
</script>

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
