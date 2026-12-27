<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));

$allPages = read_pages();
$currentSlug = (string)($page['slug'] ?? '');
$currentLang = (string)($page['lang'] ?? ($GLOBALS['WW_CURRENT_LANG'] ?? current_lang()));

// Lesezeit aus Wortanzahl schaetzen (~200 Woerter pro Minute, mindestens 1 Min.).
$plainText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($page['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
$wordCount = $plainText === '' ? 0 : count(preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
$readingMinutes = max(1, (int)ceil($wordCount / 200));

// Tagebuch-Datum: primaer das Veroeffentlichungs-/Erstelldatum der Seite,
// sonst das Aenderungsdatum. Anzeige als "27. Dezember 2026".
$diaryRaw = (string)(($page['created'] ?? '') !== '' ? $page['created'] : ($page['updated'] ?? ''));
$diaryTs = $diaryRaw !== '' ? strtotime($diaryRaw) : false;
$diaryDate = ($diaryTs !== false && $diaryTs > 0) ? date('d. F Y', $diaryTs) : '';
$diaryParent = $parentCrumb['title'] ?? '';


// Uebergeordnete Seite (fuer dezente Rubrik/Breadcrumb-Zeile).
$parentCrumb = null;
$parentSlug = (string)($page['parent'] ?? '');
if ($parentSlug !== '' && isset($allPages[$parentSlug]) && page_is_published($allPages[$parentSlug])) {
    $parentCrumb = [
        'slug' => $parentSlug,
        'title' => (string)($allPages[$parentSlug]['title'] ?? $parentSlug),
    ];
}

// Vorherige / Naechste Seite: nur Geschwister mit gleichem Theme
// (gleiche Elternseite UND gleiches Seitenthema, gleiche Sprache,
// veroeffentlicht), sortiert nach Reihenfolge. So bleiben fremde
// Root-Seiten (z. B. Impressum, Handbuch) aus dem Tagebuch heraus,
// und zwei Tagebuecher unter verschiedenen Elternseiten vermischen
// sich nicht. Eine Tagebuch-Uebersicht im Root ohne zweites
// Tagebuch im Root hat schlicht keinen Pager.
$currentParent = trim((string)($page['parent'] ?? ''));
$currentTheme = function_exists('page_theme_for_page') ? page_theme_for_page($page) : '';
$siblings = [];
foreach ($allPages as $pSlug => $pRow) {
    if (!page_is_publicly_visible($pRow, $allPages)) {
        continue;
    }
    if ((string)($pRow['lang'] ?? $currentLang) !== $currentLang) {
        continue;
    }
    if (trim((string)($pRow['parent'] ?? '')) !== $currentParent) {
        continue;
    }
    if ($currentTheme !== '' && function_exists('page_theme_for_page') && page_theme_for_page($pRow) !== $currentTheme) {
        continue;
    }
    $pRow['slug'] = (string)$pSlug;
    $siblings[$pSlug] = $pRow;
}
usort($siblings, static function (array $a, array $b): int {
    $order = ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
    return $order !== 0 ? $order : strcmp((string)($a['slug'] ?? ''), (string)($b['slug'] ?? ''));
});
$orderedItems = array_values($siblings);
$prevPage = null;
$nextPage = null;
foreach ($orderedItems as $idx => $item) {
    if ((string)($item['slug'] ?? '') === $currentSlug) {
        if ($idx > 0) {
            $prevPage = $orderedItems[$idx - 1];
        }
        if ($idx + 1 < count($orderedItems)) {
            $nextPage = $orderedItems[$idx + 1];
        }
        break;
    }
}
// Pager zeigt die Menue-Beschriftung aus /admin/menus statt des
// Seitentitels, wie in Menues/Fluss/Suche: gespeicherte Labels aus
// menus.json (rekursiv, header -> footer -> sidebar, erster Eintrag
// gewinnt), sonst pages[].menu_label, erst dann der Titel.
$tagebuchMenuLabels = function_exists('search_menu_labels') ? search_menu_labels() : [];
$tagebuchPagerTitle = static function (array $pagerPage) use ($tagebuchMenuLabels): string {
    $pagerSlug = (string)($pagerPage['slug'] ?? '');
    $pagerLabel = trim((string)($tagebuchMenuLabels[$pagerSlug] ?? ''));
    if ($pagerLabel !== '') {
        return $pagerLabel;
    }
    $pagerOwnLabel = trim((string)($pagerPage['menu_label'] ?? ''));
    if ($pagerOwnLabel !== '') {
        return $pagerOwnLabel;
    }
    return (string)($pagerPage['title'] ?? $pagerSlug);
};
?>
<article class="page tagebuch-page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <div class="tagebuch-meta">
        <?php if ($parentCrumb !== null): ?>
            <a href="<?= e(url($parentCrumb['slug'])) ?>"><?= e($parentCrumb['title']) ?></a>
            <span class="tagebuch-meta-dot" aria-hidden="true">·</span>
        <?php endif; ?>
        <?php if ($diaryDate !== ''): ?>
            <time datetime="<?= e(date('Y-m-d', $diaryTs)) ?>"><?= e($diaryDate) ?></time>
            <span class="tagebuch-meta-dot" aria-hidden="true">·</span>
        <?php endif; ?>
        <span><?= e(sprintf(t('reading_time'), $readingMinutes)) ?></span>
    </div>

    <?php if ($showPageTitle): ?>
        <h1><?= e($page['title'] ?? '') ?></h1>
    <?php endif; ?>

    <?php $pageTags = frontend_tags_enabled(isset($settings) && is_array($settings) ? $settings : null) ? normalize_tags($page['tags'] ?? []) : []; ?>
    <?php if ($pageTags): ?>
        <div class="page-tags">
            <?php foreach ($pageTags as $tag): ?>
                <a class="page-tag" href="<?= e(tag_river_url($tag, (string)($page['slug'] ?? ''))) ?>" title="<?= e(t('tag_open')) ?>"><?= e($tag) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="tagebuch-ornament" aria-hidden="true">✦ ✦ ✦</div>

    <div class="page-content">
        <?php
        $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
        $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
        echo $pageContent;
        ?>
    </div>

    <div class="tagebuch-ornament tagebuch-ornament-bottom" aria-hidden="true">✦</div>

    <?php if ($prevPage !== null || $nextPage !== null): ?>
        <nav class="tagebuch-pager" aria-label="Pagination">
            <?php if ($prevPage !== null): ?>
                <a class="tagebuch-pager-link tagebuch-pager-prev" href="<?= e(url((string)$prevPage['slug'])) ?>">
                    <span class="tagebuch-pager-label">← <?= e(t('prev_page')) ?></span>
                    <span class="tagebuch-pager-title"><?= e($tagebuchPagerTitle($prevPage)) ?></span>
                </a>
            <?php endif; ?>
            <?php if ($nextPage !== null): ?>
                <a class="tagebuch-pager-link tagebuch-pager-next" href="<?= e(url((string)$nextPage['slug'])) ?>">
                    <span class="tagebuch-pager-label"><?= e(t('next_page')) ?> →</span>
                    <span class="tagebuch-pager-title"><?= e($tagebuchPagerTitle($nextPage)) ?></span>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
    <?php endif; ?>
</article>
