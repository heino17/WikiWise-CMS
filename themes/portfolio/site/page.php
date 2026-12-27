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

// Erstes Bild im Inhalt (fuer die Kopfansicht / Cover) und erstes Bild je
// Unterseite (fuer Karten-Vorschaubilder) aus dem Content-HTML holen.
$firstImageOf = static function (string $html): ?string {
    if (preg_match("/<img\\b[^>]*\\bsrc\\s*=\\s*[\"']([^\"']+)[\"']/i", $html, $m)) {
        return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return null;
};
$coverImage = null;
$rawContent = (string)($page['content'] ?? '');
if ($rawContent !== '') {
    $coverAbs = content_upload_urls_absolute($rawContent);
    $coverImage = $firstImageOf($coverAbs);
}
foreach ($childCards as &$card) {
    $cardContent = (string)($allPages[$card['slug']]['content'] ?? '');
    $card['image'] = $cardContent !== '' ? $firstImageOf(content_upload_urls_absolute($cardContent)) : null;
}
unset($card);

?>
<article class="page portfolio-page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <?php if (!empty($breadcrumbs)): ?>
        <nav class="portfolio-breadcrumb" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $crumb): ?>
                <a href="<?= e(url($crumb['slug'])) ?>"><?= e($crumb['title']) ?></a>
                <span class="portfolio-breadcrumb-sep" aria-hidden="true">›</span>
            <?php endforeach; ?>
            <span><?= e($page['title'] ?? '') ?></span>
        </nav>
    <?php endif; ?>

    <?php if ($showPageTitle): ?>
        <h1><?= e($page['title'] ?? '') ?></h1>
    <?php endif; ?>

    <?php if ($coverImage !== null && $coverImage !== ''): ?>
        <figure class="portfolio-cover">
            <img src="<?= e($coverImage) ?>" alt="<?= e($page['title'] ?? '') ?>" loading="lazy">
        </figure>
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
        <section class="portfolio-subpages" aria-label="<?= e(t('subpages')) ?>">
            <h2 class="portfolio-subpages-heading"><?= e(t('subpages')) ?></h2>
            <div class="portfolio-cards">
                <?php foreach ($childCards as $card): ?>
                    <a class="portfolio-card" href="<?= e(url($card['slug'])) ?>">
                        <?php if (!empty($card['image'])): ?>
                            <span class="portfolio-card-thumb"><img src="<?= e($card['image']) ?>" alt="" loading="lazy"></span>
                        <?php endif; ?>
                        <h3 class="portfolio-card-title"><?= e($card['title']) ?></h3>
                        <?php if ($card['excerpt'] !== ''): ?>
                            <p class="portfolio-card-excerpt"><?= e($card['excerpt']) ?></p>
                        <?php endif; ?>
                        <span class="portfolio-card-more"><?= e(t('read_more')) ?> →</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
    <?php endif; ?>
</article>
