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
        $breadcrumbs[] = ['slug' => $parentSlug, 'title' => page_display_title($pRow, $parentSlug)];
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
        'title' => page_display_title($cPage, (string)$cSlug),
        'excerpt' => $plain,
        'order' => (int)($cPage['order'] ?? 0),
    ];
}
usort($childCards, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);

// Erstes Bild je Unterseite (fuer Karten-Vorschaubilder) aus dem Content-HTML holen.
// Das Kopfbild kommt NICHT mehr blind aus dem Inhalt (das ergab Duplikate):
// Nur wenn ein Portfolio-Ordner gewaehlt ist, wird dessen erstes Bild zum
// Overlay-Kopfbild; die uebrigen Ordner-Bilder bilden die Portfolio-Galerie.
// Ohne Ordner bleibt der Inhalt unveraendert (kein Cover, kein Duplikat).
$firstImageOf = static function (string $html): ?string {
    if (preg_match("/<img\\b[^>]*\\bsrc\\s*=\\s*[\"']([^\"']+)[\"']/i", $html, $m)) {
        return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return null;
};
foreach ($childCards as &$card) {
    // Kartenbild: zuerst das Overlay-Kopfbild aus dem Portfolio-Ordner der
    // Unterseite (aeltestes Bild), erst dann das erste Bild im Inhalt.
    $card['image'] = null;
    $cardFolder = trim((string)($allPages[$card['slug']]['portfolio_folder'] ?? ''));
    if ($cardFolder !== '' && function_exists('gallery_is_valid_folder') && gallery_is_valid_folder($cardFolder)
        && function_exists('gallery_list_images')) {
        $cardImages = gallery_list_images($cardFolder);
        if ($cardImages !== []) {
            usort($cardImages, static function (array $a, array $b): int {
                $ma = (int)($a['modified'] ?? 0); $mb = (int)($b['modified'] ?? 0);
                return $ma !== $mb ? $ma <=> $mb : strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
            });
            $card['image'] = (string)($cardImages[0]['url'] ?? '');
        }
    }
    if ($card['image'] === null) {
        $cardContent = (string)($allPages[$card['slug']]['content'] ?? '');
        $card['image'] = $cardContent !== '' ? $firstImageOf(content_upload_urls_absolute($cardContent)) : null;
    }
}
unset($card);

$portfolioFolder = trim((string)($page['portfolio_folder'] ?? ''));
$portfolioImages = [];
$portfolioHero = null;
$portfolioRest = [];
if ($portfolioFolder !== '' && function_exists('gallery_is_valid_folder') && gallery_is_valid_folder($portfolioFolder)
    && function_exists('gallery_list_images')) {
    $portfolioImages = gallery_list_images($portfolioFolder);
    // Aelteste zuerst: Das zuerst hochgeladene Bild wird das Kopfbild,
    // die Reihenfolge im Ordner bleibt die Anzeige-Reihenfolge.
    usort($portfolioImages, static function (array $a, array $b): int {
        $ma = (int)($a['modified'] ?? 0); $mb = (int)($b['modified'] ?? 0);
        return $ma !== $mb ? $ma <=> $mb : strcasecmp((string)($a['name'] ?? ''), (string)($b['name'] ?? ''));
    });
    if ($portfolioImages !== []) {
        $portfolioHero = $portfolioImages[0];
        $portfolioRest = array_slice($portfolioImages, 1);
    }
}
// Unterschrift/Alt fuer Ordner-Bilder: nur lesbare Dateinamen bekommen eine.
// Zufalls-Hashes aus dem Upload (z. B. 10610b5074706805.webp) zeigen nichts.
$portfolioLabel = static function (array $img): string {
    $stem = (string)(pathinfo((string)($img['name'] ?? ''), PATHINFO_FILENAME) ?? '');
    $label = trim(preg_replace('/[-_]+/', ' ', $stem) ?? '');
    if ($label === '') {
        return '';
    }
    $compact = preg_replace('/\s+/', '', $label) ?? '';
    // Hex-/Zufallsnamen: lang, ohne Vokale-Gefuehl, v. a. 16-stellige Upload-IDs.
    if (preg_match('/^[a-f0-9]{12,}$/i', $compact)) {
        return '';
    }
    if (preg_match('/^[a-z0-9]{16,}$/i', $compact) && !preg_match('/[aeiou]/i', $compact)) {
        return '';
    }
    return function_exists('mb_strtoupper') && function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($label, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($label, 1, null, 'UTF-8')
        : ucfirst($label);
};
// Alt-Text fuer Screenreader: lesbare Beschriftung oder Seitentitel, nie der Hash.
$portfolioAlt = static function (array $img) use ($portfolioLabel): string {
    $label = $portfolioLabel($img);
    return $label !== '' ? $label : '';
};

?>
<article class="page portfolio-page">
    <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
    <?php if (!empty($breadcrumbs)): ?>
        <nav class="portfolio-breadcrumb" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $crumb): ?>
                <a href="<?= e(url($crumb['slug'])) ?>"><?= e($crumb['title']) ?></a>
                <span class="portfolio-breadcrumb-sep" aria-hidden="true">›</span>
            <?php endforeach; ?>
            <span><?= e(page_display_title($page)) ?></span>
        </nav>
    <?php endif; ?>

    <?php if ($portfolioHero !== null): ?>
        <div class="portfolio-overlay-hero">
            <img class="portfolio-overlay-hero-img" src="<?= e($portfolioHero['url'] ?? '') ?>" alt="<?= e($portfolioAlt($portfolioHero)) ?>" loading="eager">
            <div class="portfolio-overlay-hero-shade" aria-hidden="true"></div>
            <?php if ($titleMode !== 'hide'): ?>
                <h1 class="portfolio-overlay-hero-title"><?= e(page_display_title($page)) ?></h1>
            <?php endif; ?>
        </div>
    <?php elseif ($showPageTitle): ?>
        <h1><?= e(page_display_title($page)) ?></h1>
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

    <?php if ($portfolioRest !== []): ?>
        <section class="portfolio-folder-gallery" aria-label="<?= e(t('portfolio_gallery_title')) ?>">
            <h2 class="portfolio-folder-gallery-heading"><?= e(t('portfolio_gallery_title')) ?></h2>
            <div class="ww-gallery portfolio-own-gallery" data-mode="grid">
                <?php foreach ($portfolioRest as $img): ?>
                    <figure class="ww-gallery-item">
                        <a class="ww-gallery-open" href="<?= e($img['url'] ?? '') ?>">
                            <img src="<?= e($img['url'] ?? '') ?>" alt="<?= e($portfolioAlt($img)) ?>" loading="lazy">
                        </a>
                        <?php $cap = $portfolioLabel($img); if ($cap !== ''): ?>
                            <figcaption><?= e($cap) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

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

    <?php [$pagerPrev, $pagerNext] = page_pager_neighbors(read_pages(), $page); ?>
    <?= render_page_pager($pagerPrev, $pagerNext) ?>

    <?php if (is_logged_in() && empty($revisionPreview)): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
    <?php endif; ?>
</article>
