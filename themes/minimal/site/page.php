<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));

$allPages = read_pages();
$currentSlug = (string)($page['slug'] ?? '');
$currentLang = (string)($page['lang'] ?? ($GLOBALS['WW_CURRENT_LANG'] ?? current_lang()));

// Breadcrumb-Pfad ueber parent-Verweise aufbauen (mit Zyklusschutz).
$breadcrumbs = [];
$seenCrumb = [$currentSlug => true];
$parentSlug = (string)($page['parent'] ?? '');
while ($parentSlug !== '' && isset($allPages[$parentSlug]) && !isset($seenCrumb[$parentSlug])) {
    $seenCrumb[$parentSlug] = true;
    $pRow = $allPages[$parentSlug];
    if (page_is_published($pRow)) {
        $breadcrumbs[] = ['slug' => $parentSlug, 'title' => (string)($pRow['title'] ?? $parentSlug)];
    }
    $parentSlug = (string)($pRow['parent'] ?? '');
}
$breadcrumbs = array_reverse($breadcrumbs);

// Veroeffentlichte direkte Unterseiten fuer das Karten-Grid sammeln.
$childCards = [];
foreach ($allPages as $cSlug => $cPage) {
    if ((string)($cPage['parent'] ?? '') !== $currentSlug) {
        continue;
    }
    if (!page_is_publicly_visible($cPage, $allPages)) {
        continue;
    }
    if ((string)($cPage['lang'] ?? $currentLang) !== $currentLang) {
        continue;
    }
    $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($cPage['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    if (function_exists('mb_strlen') && mb_strlen($plain, 'UTF-8') > 135) {
        $plain = rtrim(mb_substr($plain, 0, 132, 'UTF-8')) . '…';
    } elseif (strlen($plain) > 135) {
        $plain = rtrim(substr($plain, 0, 132)) . '…';
    }
    $childCards[] = [
        'slug' => (string)$cSlug,
        'title' => (string)($cPage['title'] ?? $cSlug),
        'excerpt' => $plain,
        'order' => (int)($cPage['order'] ?? 0),
    ];
}
usort($childCards, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);

// Vorherige / Naechste Seite: nur Geschwister (gleiche Elternseite,
// gleiche Sprache, veroeffentlicht), sortiert nach Reihenfolge.
// Im Root (ohne Elternseite) ist das die einfache Kette durch alle
// Root-Eintraege; ein Theme-Filter greift hier bewusst nicht, damit
// alle Root-Seiten durchklickbar sind.
$currentParentM = trim((string)($page['parent'] ?? ''));
$siblingsM = [];
foreach ($allPages as $mSlug => $mRow) {
    if (!page_is_published($mRow)) {
        continue;
    }
    if ((string)($mRow['lang'] ?? $currentLang) !== $currentLang) {
        continue;
    }
    if (trim((string)($mRow['parent'] ?? '')) !== $currentParentM) {
        continue;
    }
    $mRow['slug'] = (string)$mSlug;
    $siblingsM[$mSlug] = $mRow;
}
usort($siblingsM, static function (array $a, array $b): int {
    $order = ((int)($a['order'] ?? 0)) <=> ((int)($b['order'] ?? 0));
    return $order !== 0 ? $order : strcmp((string)($a['slug'] ?? ''), (string)($b['slug'] ?? ''));
});
$prevPageM = null;
$nextPageM = null;
foreach ($siblingsM as $mIdx => $mItem) {
    if ((string)($mItem['slug'] ?? '') === $currentSlug) {
        if ($mIdx > 0) {
            $prevPageM = $siblingsM[$mIdx - 1];
        }
        if ($mIdx + 1 < count($siblingsM)) {
            $nextPageM = $siblingsM[$mIdx + 1];
        }
        break;
    }
}
// Pager zeigt die Menue-Beschriftung aus /admin/menus statt des
// Seitentitels, wie in Menues/Fluss/Suche/Tagebuch: gespeicherte
// Labels aus menus.json (rekursiv, header -> footer -> sidebar,
// erster Eintrag gewinnt), sonst pages[].menu_label, erst Titel.
$minimalMenuLabels = function_exists('search_menu_labels') ? search_menu_labels() : [];
$minimalPagerTitle = static function (array $pagerPage) use ($minimalMenuLabels): string {
    $pagerSlug = (string)($pagerPage['slug'] ?? '');
    $pagerLabel = trim((string)($minimalMenuLabels[$pagerSlug] ?? ''));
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
<article class="page minimal-page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <?php if (!empty($breadcrumbs)): ?>
        <nav class="minimal-breadcrumb" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $crumb): ?>
                <a href="<?= e(url($crumb['slug'])) ?>"><?= e($crumb['title']) ?></a>
                <span class="minimal-breadcrumb-sep" aria-hidden="true">›</span>
            <?php endforeach; ?>
            <span><?= e($page['title'] ?? '') ?></span>
        </nav>
    <?php endif; ?>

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

    <div class="page-content">
        <?php
        $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
        $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
        echo $pageContent;
        ?>
    </div>

    <?php if (!empty($childCards)): ?>
        <section class="minimal-subpages" aria-label="<?= e(t('subpages')) ?>">
            <h2 class="minimal-subpages-heading"><?= e(t('subpages')) ?></h2>
            <div class="minimal-cards">
                <?php foreach ($childCards as $card): ?>
                    <a class="minimal-card" href="<?= e(url($card['slug'])) ?>">
                        <h3 class="minimal-card-title"><?= e($card['title']) ?></h3>
                        <?php if ($card['excerpt'] !== ''): ?>
                            <p class="minimal-card-excerpt"><?= e($card['excerpt']) ?></p>
                        <?php endif; ?>
                        <span class="minimal-card-more"><?= e(t('read_more')) ?> →</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($prevPageM !== null || $nextPageM !== null): ?>
        <nav class="minimal-pager" aria-label="Pagination">
            <?php if ($prevPageM !== null): ?>
                <a class="minimal-pager-link minimal-pager-prev" href="<?= e(url((string)$prevPageM['slug'])) ?>">
                    <span class="minimal-pager-label">← <?= e(t('prev_page')) ?></span>
                    <span class="minimal-pager-title"><?= e($minimalPagerTitle($prevPageM)) ?></span>
                </a>
            <?php endif; ?>
            <?php if ($nextPageM !== null): ?>
                <a class="minimal-pager-link minimal-pager-next" href="<?= e(url((string)$nextPageM['slug'])) ?>">
                    <span class="minimal-pager-label"><?= e(t('next_page')) ?> →</span>
                    <span class="minimal-pager-title"><?= e($minimalPagerTitle($nextPageM)) ?></span>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
    <?php endif; ?>
</article>
