<?php
$homeSlug = (string)($settings['home_slug'] ?? '');
$pageCount = count($pages ?? []);
$hasTags = !empty(all_page_tags($pages ?? []));
$filterLangs = available_langs();
foreach (($pages ?? []) as $pg) {
    $pl = (string)($pg['lang'] ?? 'de');
    if ($pl !== '' && !in_array($pl, $filterLangs, true)) {
        $filterLangs[] = $pl;
    }
}
// Startseite je Sprache: streng ueber den hinterlegten Eltern-Slug
// (home_slug) und dessen Uebersetzungen (translations[lang]) ermittelt -
// dieselbe Quelle wie die Uebersetzungsfelder im Seitenformular. Kein
// Fallback auf die erste veroeffentlichte Seite einer Sprache: Ist die
// deutsche Startseite z. B. noch Entwurf, bleibt sie die markierte
// Startseite (und nicht etwa das Impressum). Sprachen ohne eingetragene
// Uebersetzung bekommen einfach kein Badge.
$homeSlugsByLang = [];
if ($homeSlug !== '' && isset($pages[$homeSlug])) {
    $homePrimaryLang = (string)($pages[$homeSlug]['lang'] ?? 'de');
    if ($homePrimaryLang === '') {
        $homePrimaryLang = 'de';
    }
    $homeSlugsByLang[$homePrimaryLang] = $homeSlug;
    if (is_array($pages[$homeSlug]['translations'] ?? null)) {
        foreach ($pages[$homeSlug]['translations'] as $trLang => $trSlug) {
            $trLang = (string)$trLang;
            $trSlug = (string)$trSlug;
            if ($trLang !== '' && $trSlug !== '' && isset($pages[$trSlug])) {
                $homeSlugsByLang[$trLang] = $trSlug;
            }
        }
    }
    // Rueckwaerts eingetragene Uebersetzungen ergaenzen: Eine Seite in
    // Sprache X, deren translations[primaer] auf home_slug zeigt, ist die
    // Startseite ihrer Sprache, auch wenn der Eltern-Slug sie nicht kennt.
    foreach (($pages ?? []) as $candSlug => $candPage) {
        $candLang = (string)($candPage['lang'] ?? '');
        if ($candLang === '' || isset($homeSlugsByLang[$candLang])) {
            continue;
        }
        if ((string)($candPage['translations'][$homePrimaryLang] ?? '') === $homeSlug) {
            $homeSlugsByLang[$candLang] = (string)$candSlug;
        }
    }
}
$homeSlugs = array_values(array_filter(array_unique($homeSlugsByLang)));
$lower = static function (string $value): string {
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
};
// Direkte Unterseiten je Seite zaehlen (fuer das Abzeichen in der Elternzeile).
$childCounts = [];
foreach (($pages ?? []) as $pgSlug => $pg) {
    $pgParent = trim((string)($pg['parent'] ?? ''));
    if ($pgParent !== '' && $pgParent !== (string)$pgSlug && isset($pages[$pgParent])) {
        $childCounts[$pgParent] = ($childCounts[$pgParent] ?? 0) + 1;
    }
}
?>
<h1><?= e(t('pages')) ?></h1>
<div class="pages-sticky-bar is-sticky" data-page-actions data-actions-storage="ww_pages_actions_sticky">
    <p class="pages-actions">
        <a class="btn" href="<?= e(url('admin/pages/new')) ?>"><?= e(t('new_page')) ?></a>
        <a class="btn secondary" href="<?= e(url('admin/translations')) ?>"><?= e(t('translations_overview')) ?></a>
        <?php if ($hasTags): ?>
            <a class="btn secondary" href="<?= e(url('admin/tags')) ?>"><?= e(t('edit_tags')) ?></a>
        <?php endif; ?>
        <label class="page-actions-pin" title="<?= e(t('page_actions_pin_hint')) ?>">
            <span><?= e(t('page_actions_pin')) ?></span>
            <span class="switch">
                <input type="checkbox" data-page-actions-pin checked>
                <span class="slider"></span>
            </span>
        </label>
    </p>
    <div class="pages-tools">
        <select class="pages-lang-filter" data-pages-lang-filter aria-label="<?= e(t('pages_filter_lang')) ?>">
            <option value=""><?= e(t('all_languages')) ?></option>
            <?php foreach ($filterLangs as $fl): ?>
                <option value="<?= e($fl) ?>"><?= e(lang_label($fl)) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="pages-search">
            <input type="search" data-pages-search placeholder="<?= e(t('pages_search')) ?>" aria-label="<?= e(t('pages_search')) ?>">
        </label>
        <span class="pages-count" data-pages-count data-label="<?= e(t('pages_count')) ?>" aria-live="polite"><?= $pageCount ?> <?= e(t('pages_count')) ?></span>
    </div>
</div>
<table class="table pages-table" data-pages-table>
    <thead>
        <tr>
            <?php foreach (['title' => t('title'), 'slug' => t('slug'), 'language' => t('language'), 'status' => t('status'), 'updated' => t('pages_updated'), 'menu' => t('menu')] as $sortKey => $sortLabel): ?>
                <th scope="col" class="sortable-th" aria-sort="none">
                    <button type="button" class="table-sort" data-page-sort="<?= e($sortKey) ?>" title="<?= e(sprintf(t('sort_by'), $sortLabel)) ?>">
                        <span><?= e($sortLabel) ?></span><span class="sort-indicator" aria-hidden="true">↕</span>
                    </button>
                </th>
            <?php endforeach; ?>
            <th scope="col"><?= e(t('actions')) ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (($pages ?? []) as $slug => $p): ?>
        <?php
        $pageLang = (string)($p['lang'] ?? 'de');
        $pageLangName = lang_name($pageLang);
        $pageTitle = (string)($p['title'] ?? $slug);
        $statusLabel = page_status_label($p);
        $statusNote = page_status_note($p);
        $menuLabel = !empty($p['in_menu']) ? t('yes') : t('no');
        $isHome = in_array((string)$slug, $homeSlugs, true);
        // Wo die Seite im Menue steht (Header/Sidebar/Footer) fuer den Tooltip.
        $menuPlaces = [];
        if (!empty($p['show_in_header'])) { $menuPlaces[] = t('menu_header'); }
        if (!empty($p['show_in_sidebar'])) { $menuPlaces[] = t('menu_sidebar'); }
        if (!empty($p['show_in_footer'])) { $menuPlaces[] = t('menu_footer'); }
        $menuTitle = $menuPlaces !== [] ? sprintf(t('pages_menu_in'), implode(', ', $menuPlaces)) : '';
        // Uebergeordnete Seite (Unterseite einer anderen Seite).
        $parentSlug = trim((string)($p['parent'] ?? ''));
        $hasParent = $parentSlug !== '' && $parentSlug !== (string)$slug;
        $parentTitle = '';
        $parentLink = '';
        if ($hasParent) {
            if (isset($pages[$parentSlug])) {
                $parentTitle = (string)($pages[$parentSlug]['title'] ?? $parentSlug);
                $parentLink = url('admin/pages/edit?slug=' . urlencode($parentSlug));
            } else {
                $parentTitle = $parentSlug;
            }
        }
        $childCount = (int)($childCounts[$slug] ?? 0);
        $childLabel = $childCount === 1 ? t('pages_subpage_one') : sprintf(t('pages_subpages_count'), $childCount);
        // Uebersetzungen als kleine Flaggen neben der Sprachflagge.
        $translationLangs = [];
        $translationNames = [];
        if (is_array($p['translations'] ?? null)) {
            foreach (array_keys($p['translations']) as $trLang) {
                $trLang = (string)$trLang;
                if ($trLang === '' || $trLang === $pageLang) {
                    continue;
                }
                $translationLangs[] = $trLang;
                $translationNames[] = lang_name($trLang);
            }
        }
        $translationTitle = $translationNames !== [] ? sprintf(t('pages_translations_title'), implode(', ', $translationNames)) : '';
        // Zuletzt geaendert: Anzeige in Ortszeit, sortierbar ueber ISO-Wert.
        $updatedRaw = trim((string)($p['updated'] ?? ''));
        $updatedTs = $updatedRaw !== '' ? (int)strtotime($updatedRaw) : 0;
        $updatedLabel = $updatedTs > 0 ? date('d.m.Y H:i', $updatedTs) : '–';
        $updatedSort = $updatedTs > 0 ? date('Y-m-d H:i:s', $updatedTs) : '';
        $searchText = $lower(implode(' ', array_filter([
            $pageTitle,
            (string)$slug,
            $pageLangName,
            $statusLabel,
            $statusNote,
            $menuLabel,
            (string)($p['menu_label'] ?? ''),
            $isHome ? t('pages_home') : '',
            $parentTitle,
            implode(' ', $translationNames),
            $menuTitle,
            $updatedLabel,
        ], static fn(string $value): bool => $value !== '')));
        ?>
        <tr class="<?= $isHome ? 'is-home' : '' ?>" data-page-row
            data-title="<?= e($pageTitle) ?>"
            data-slug="<?= e((string)$slug) ?>"
            data-lang="<?= e($pageLang) ?>"
            data-language="<?= e($pageLangName) ?>"
            data-status="<?= e($statusLabel) ?>"
            data-updated="<?= e($updatedSort) ?>"
            data-menu="<?= e($menuLabel) ?>"
            data-search="<?= e($searchText) ?>">
            <td class="page-col-title">
                <span class="page-title-cell">
                    <a class="page-title-text page-title-link" href="<?= e(url('admin/pages/edit?slug=' . urlencode($slug))) ?>"><?= e($pageTitle) ?></a>
                    <?php if ($isHome): ?>
                        <span class="page-home-badge" title="<?= e(t('home_slug')) ?> (<?= e(lang_name($pageLang)) ?>)"><span aria-hidden="true">🏠</span> <?= e(t('pages_home')) ?></span>
                    <?php endif; ?>
                    <?php if ((string)($p['system'] ?? '') !== ''): ?>
                        <span class="page-home-badge page-system-badge" title="<?= e(t('page_system_title')) ?>"><span aria-hidden="true">✉️</span> <?= e(t('page_system_short')) ?></span>
                    <?php endif; ?>
                    <?php if ($childCount > 0): ?>
                        <span class="page-subpages-badge" title="<?= e($childLabel) ?>"><span aria-hidden="true">▾</span> <?= e($childLabel) ?></span>
                    <?php endif; ?>
                </span>
                <?php if ($hasParent): ?>
                    <span class="page-parent-line" title="<?= e(sprintf(t('pages_subpage_of'), $parentTitle)) ?>">
                        <span aria-hidden="true">↳</span>
                        <?php if ($parentLink !== ''): ?>
                            <a href="<?= e($parentLink) ?>" aria-label="<?= e(sprintf(t('pages_subpage_of'), $parentTitle)) ?>"><?= e($parentTitle) ?></a>
                        <?php else: ?>
                            <?= e($parentTitle) ?>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </td>
            <td data-label="<?= e(t('slug')) ?>"><?= e($slug) ?></td>
            <td class="page-lang" data-label="<?= e(t('language')) ?>">
                <span title="<?= e($pageLangName) ?>" aria-label="<?= e($pageLangName) ?>"><?= e(lang_flag($pageLang)) ?></span>
                <?php if ($translationLangs !== []): ?>
                    <span class="page-lang-translations" title="<?= e($translationTitle) ?>" aria-label="<?= e($translationTitle) ?>">
                        <?php foreach ($translationLangs as $trLang): ?>
                            <span class="page-translation-flag" title="<?= e(lang_name($trLang)) ?>"><?= e(lang_flag($trLang)) ?></span>
                        <?php endforeach; ?>
                    </span>
                <?php endif; ?>
            </td>
            <td data-label="<?= e(t('status')) ?>">
                <span class="status-pill <?= page_schedule_state($p)['pending'] ? 'is-scheduled' : (page_schedule_state($p)['expired'] ? 'is-expired' : '') ?>"><?= e($statusLabel) ?></span>
                <?php if ($statusNote !== ''): ?>
                    <span class="status-note"><?= e($statusNote) ?></span>
                <?php endif; ?>
            </td>
            <td class="page-col-updated" data-label="<?= e(t('pages_updated')) ?>">
                <?php if ($updatedTs > 0): ?>
                    <a class="page-updated-link" href="<?= e(url('admin/pages/revisions') . '?slug=' . urlencode((string)$slug)) ?>" title="<?= e(t('revisions_open')) ?>"><?= e($updatedLabel) ?></a>
                <?php else: ?>
                    <?= e($updatedLabel) ?>
                <?php endif; ?>
            </td>
            <td data-label="<?= e(t('menu')) ?>"<?= $menuTitle !== '' ? ' title="' . e($menuTitle) . '"' : '' ?>><?= e($menuLabel) ?></td>
            <td class="page-col-actions" data-label="<?= e(t('actions')) ?>">
                <div class="table-icon-actions">
                    <a class="icon-action" href="<?= e(url($slug)) ?>" target="_blank" rel="noopener" title="<?= e(t('view')) ?>" aria-label="<?= e(t('view')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">👁️</span></a>
                    <a class="icon-action" href="<?= e(url('admin/pages/edit?slug=' . urlencode($slug))) ?>" title="<?= e(t('edit')) ?>" aria-label="<?= e(t('edit')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">⚙️</span></a>
                    <form method="post" action="<?= e(url('admin/pages/delete')) ?>" onsubmit="return confirm(<?= e(json_encode(t('page_delete_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="slug" value="<?= e($slug) ?>">
                        <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('delete')) ?>" aria-label="<?= e(t('delete')) ?>: <?= e($pageTitle) ?>"><span aria-hidden="true">🗑️</span></button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($pages)): ?>
        <tr class="pages-empty-row"><td colspan="7"><?= e(t('no_pages')) ?></td></tr>
        <?php endif; ?>
    </tbody>
</table>
<p class="ww-media-empty pages-no-results" data-pages-no-results hidden><?= e(t('pages_no_results')) ?></p>

<form class="revisions-limit-form" id="revisions-limit" method="post" action="<?= e(url('admin/pages/revisions-limit')) ?>">
    <?= csrf_field() ?>
    <label class="revisions-limit-label"><?= e(t('revisions_limit_label')) ?>
        <input type="number" name="revisions_limit" value="<?= (int)($revisionsLimit ?? 20) ?>" min="0" max="500" step="1" required>
    </label>
    <button type="submit" class="btn secondary"><?= e(t('save')) ?></button>
    <span class="hint revisions-limit-current"><?= e(sprintf(t('revisions_limit_current'), (int)($revisionsCountAll ?? 0), (string)($revisionsSizeLabel ?? '0 B'))) ?></span>
    <p class="hint revisions-limit-hint"><?= e(t('revisions_limit_hint')) ?></p>
</form>

<script>
(function () {
    'use strict';
    var table = document.querySelector('[data-pages-table]');
    if (!table || !table.tBodies.length) return;

    var tbody = table.tBodies[0];
    var rows = Array.prototype.slice.call(tbody.querySelectorAll('[data-page-row]'));
    var langFilter = document.querySelector('[data-pages-lang-filter]');
    if (langFilter) {
        // Sprache des Filters im Browser merken, wie in der Seitenleiste/den Menüs.
        var langFilterKey = 'ww_pages_lang_filter';
        try {
            var savedLang = window.localStorage.getItem(langFilterKey);
            if (savedLang && Array.prototype.some.call(langFilter.options, function (o) { return o.value === savedLang; })) {
                langFilter.value = savedLang;
            }
        } catch (e) {}
        langFilter.addEventListener('change', function () {
            try { window.localStorage.setItem(langFilterKey, langFilter.value || ''); } catch (e) {}
        });
    }
    var search = document.querySelector('[data-pages-search]');
    var count = document.querySelector('[data-pages-count]');
    var noResults = document.querySelector('[data-pages-no-results]');
    var countLabel = count ? (count.dataset.label || '') : '';
    var sortButtons = Array.prototype.slice.call(document.querySelectorAll('[data-page-sort]'));
    var collator = new Intl.Collator(document.documentElement.lang || undefined, { numeric: true, sensitivity: 'base' });
    var sortKey = '';
    var sortDirection = 'asc';
    var sortStorageKey = 'ww_pages_sort';

    function applySearch() {
        var query = search ? search.value.trim().toLowerCase() : '';
        var selectedLang = langFilter ? langFilter.value : '';
        var visible = 0;
        rows.forEach(function (row) {
            var haystack = (row.dataset.search || '').toLowerCase();
            var langOk = selectedLang === '' || (row.dataset.lang || '') === selectedLang;
            var textOk = query === '' || haystack.indexOf(query) !== -1;
            var show = langOk && textOk;
            row.hidden = !show;
            if (show) visible++;
        });
        var filtered = query !== '' || selectedLang !== '';
        if (count) {
            count.textContent = !filtered
                ? rows.length + ' ' + countLabel
                : visible + ' / ' + rows.length + ' ' + countLabel;
        }
        if (noResults) {
            noResults.hidden = rows.length === 0 || visible !== 0;
        }
    }

    function sortRows(key, direction) {
        rows.sort(function (a, b) {
            var aValue = a.dataset[key] || '';
            var bValue = b.dataset[key] || '';
            var compared = collator.compare(aValue, bValue);
            if (compared === 0) {
                compared = collator.compare(a.dataset.title || '', b.dataset.title || '');
            }
            return direction === 'desc' ? -compared : compared;
        });
        rows.forEach(function (row) {
            tbody.appendChild(row);
        });
    }

    function applySortIndicators(activeKey, direction) {
        sortButtons.forEach(function (other) {
            var active = (other.dataset.pageSort || '') === activeKey;
            var indicator = other.querySelector('.sort-indicator');
            var header = other.closest('th');
            if (indicator) {
                indicator.textContent = active ? (direction === 'asc' ? '▲' : '▼') : '↕';
            }
            if (header) {
                header.setAttribute('aria-sort', active ? (direction === 'asc' ? 'ascending' : 'descending') : 'none');
            }
        });
    }

    function saveSortState() {
        try {
            window.sessionStorage.setItem(sortStorageKey, JSON.stringify({ key: sortKey, direction: sortDirection }));
        } catch (e) {}
    }

    sortButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var key = button.dataset.pageSort || '';
            if (key === '') return;
            sortDirection = (sortKey === key && sortDirection === 'asc') ? 'desc' : 'asc';
            sortKey = key;
            sortRows(key, sortDirection);
            applySortIndicators(sortKey, sortDirection);
            saveSortState();
            applySearch();
        });
    });

    // Sortierung fuer die Sitzung merken (sessionStorage, gilt fuer diesen Tab).
    try {
        var savedSort = JSON.parse(window.sessionStorage.getItem(sortStorageKey) || 'null');
        if (
            savedSort &&
            typeof savedSort.key === 'string' &&
            (savedSort.direction === 'asc' || savedSort.direction === 'desc') &&
            sortButtons.some(function (b) { return (b.dataset.pageSort || '') === savedSort.key; })
        ) {
            sortKey = savedSort.key;
            sortDirection = savedSort.direction;
            sortRows(sortKey, sortDirection);
            applySortIndicators(sortKey, sortDirection);
        }
    } catch (e) {}

    if (search) {
        search.addEventListener('input', applySearch);
    }
    if (langFilter) {
        langFilter.addEventListener('change', applySearch);
    }
    applySearch();
})();
</script>
<script>
(function () {
    var bar = document.querySelector('[data-page-actions]');
    var pin = document.querySelector('[data-page-actions-pin]');
    if (!bar || !pin) return;
    var storageKey = bar.getAttribute('data-actions-storage') || 'ww_pages_actions_sticky';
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

<details class="files-upload markdown-import" data-remember-details="ww_pages_md_import">
    <summary><?= e(t('markdown_import')) ?></summary>
    <form method="post" action="<?= e(url('admin/pages/import')) ?>" enctype="multipart/form-data" class="files-upload-form">
        <?= csrf_field() ?>
        <div class="files-upload-row">
            <label class="files-dropzone" data-files-dropzone>
                <input type="file" name="files[]" accept=".md,.markdown,text/markdown,text/plain" multiple required class="files-dropzone-input" data-files-input>
                <span class="files-dropzone-icon" aria-hidden="true">⬆️</span>
                <span class="files-dropzone-text"><?= e(t('files_dropzone_label')) ?></span>
                <span class="files-dropzone-selected" data-files-selected hidden></span>
            </label>
            <button type="submit"><?= e(t('markdown_import_button')) ?></button>
        </div>
    </form>
    <p class="hint"><?= e(t('markdown_import_hint')) ?></p>
</details>

<script>
(function () {
    'use strict';
    var dropzone = document.querySelector('[data-files-dropzone]');
    var fileInput = document.querySelector('[data-files-input]');
    var fileSelected = document.querySelector('[data-files-selected]');
    var selectedTpl = <?= json_encode(t('files_dropzone_selected'), JSON_UNESCAPED_UNICODE) ?>;
    if (!dropzone || !fileInput) return;

    function updateSelectedLabel() {
        if (!fileSelected) return;
        var list = fileInput.files ? Array.prototype.slice.call(fileInput.files) : [];
        if (list.length === 0) {
            fileSelected.textContent = '';
            fileSelected.hidden = true;
            return;
        }
        var names = list.slice(0, 4).map(function (f) { return f.name; }).join(', ');
        var suffix = list.length > 4 ? ', …' : '';
        fileSelected.textContent = selectedTpl.replace('%d', String(list.length)) + ': ' + names + suffix;
        fileSelected.hidden = false;
    }

    var dragDepth = 0;
    fileInput.addEventListener('change', updateSelectedLabel);
    dropzone.addEventListener('dragenter', function (e) {
        e.preventDefault();
        dragDepth++;
        dropzone.classList.add('is-dragover');
    });
    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        if (e.dataTransfer) {
            e.dataTransfer.dropEffect = 'copy';
        }
        dropzone.classList.add('is-dragover');
    });
    dropzone.addEventListener('dragleave', function (e) {
        e.preventDefault();
        dragDepth = Math.max(0, dragDepth - 1);
        if (dragDepth === 0) {
            dropzone.classList.remove('is-dragover');
        }
    });
    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dragDepth = 0;
        dropzone.classList.remove('is-dragover');
        if (!e.dataTransfer || !e.dataTransfer.files || e.dataTransfer.files.length === 0) {
            return;
        }
        if (typeof DataTransfer === 'function') {
            var dt = new DataTransfer();
            Array.prototype.slice.call(e.dataTransfer.files).forEach(function (file) {
                dt.items.add(file);
            });
            fileInput.files = dt.files;
        }
        updateSelectedLabel();
    });
})();
</script>

<details class="files-upload markdown-export" data-remember-details="ww_pages_md_export">
    <summary><?= e(t('markdown_export')) ?></summary>
    <form method="post" action="<?= e(url('admin/pages/export')) ?>" class="files-upload-form">
        <?= csrf_field() ?>
        <div class="files-upload-row">
            <button type="submit"<?= empty($pages) ? ' disabled' : '' ?>><?= e(t('markdown_export_button')) ?></button>
        </div>
    </form>
    <p class="hint"><?= e(t('markdown_export_hint')) ?></p>
</details>

<?php $sitemapPages = (int)($sitemapCount ?? 0); ?>
<details class="files-upload sitemap-block"<?= $sitemapPages > 0 ? '' : ' open' ?>>
    <summary><?= e(t('sitemap')) ?><?= $sitemapPages > 0 ? ' (' . $sitemapPages . ' ' . e(t('sitemap_pages')) . ')' : '' ?></summary>
    <p class="hint"><?= e(t('sitemap_hint')) ?></p>
    <p class="sitemap-link-row">
        <a href="<?= e($sitemapUrl ?? url('sitemap.xml')) ?>" target="_blank" rel="noopener"><?= e($sitemapUrl ?? url('sitemap.xml')) ?></a>
        <?php if (!empty($sitemapStamp)): ?>
            <span class="sitemap-stamp"><?= e(sprintf(t('sitemap_newest'), date('d.m.Y H:i', (int)$sitemapStamp))) ?></span>
        <?php endif; ?>
    </p>
    <?php if ($sitemapPages === 0): ?>
        <p class="hint"><?= e(t('sitemap_empty')) ?></p>
    <?php endif; ?>
</details>

<?php $redirectList = is_array($redirects ?? null) ? $redirects : []; ?>
<details class="files-upload redirects-block"<?= $redirectList === [] ? '' : ' open' ?>>
    <summary><?= e(t('redirects')) ?><?= $redirectList === [] ? '' : ' (' . count($redirectList) . ')' ?></summary>
    <p class="hint"><?= e(t('redirects_hint')) ?></p>
    <?php if ($redirectList === []): ?>
        <p class="hint"><?= e(t('redirects_empty')) ?></p>
    <?php else: ?>
        <table class="table redirects-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('redirect_from')) ?></th>
                    <th scope="col"><?= e(t('redirect_to')) ?></th>
                    <th scope="col"><?= e(t('redirect_created')) ?></th>
                    <th scope="col"><?= e(t('actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($redirectList as $from => $info): ?>
                    <?php
                    $toSlug = (string)($info['to'] ?? '');
                    $createdRaw = (string)($info['created'] ?? '');
                    $createdLabel = '';
                    if ($createdRaw !== '') {
                        $stamp = strtotime($createdRaw);
                        if ($stamp !== false) {
                            $createdLabel = date('d.m.Y', $stamp);
                        }
                    }
                    ?>
                    <tr>
                        <td data-label="<?= e(t('redirect_from')) ?>"><code><?= e($from) ?></code> <span aria-hidden="true">→</span></td>
                        <td data-label="<?= e(t('redirect_to')) ?>"><code><?= e($toSlug) ?></code></td>
                        <td data-label="<?= e(t('redirect_created')) ?>"><?= e($createdLabel) ?></td>
                        <td class="page-col-actions" data-label="<?= e(t('actions')) ?>">
                            <form method="post" action="<?= e(url('admin/redirects/delete')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="from" value="<?= e($from) ?>">
                                <button type="submit" class="icon-action icon-action-danger" title="<?= e(t('redirect_remove')) ?>" aria-label="<?= e(t('redirect_remove')) ?>: <?= e($from) ?>"><span aria-hidden="true">🗑️</span></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</details>

<script>
(function () {
    document.querySelectorAll('details[data-remember-details]').forEach(function (el) {
        var key = el.getAttribute('data-remember-details');
        if (!key) return;
        try {
            var saved = window.localStorage.getItem(key);
            if (saved === '1') el.open = true;
            else if (saved === '0') el.open = false;
        } catch (e) {}
        el.addEventListener('toggle', function () {
            try { window.localStorage.setItem(key, el.open ? '1' : '0'); } catch (e) {}
        });
    });
})();
</script>