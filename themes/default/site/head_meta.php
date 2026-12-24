<?php
/**
 * Meta-Angaben für Suchmaschinen und zum Teilen.
 *
 * Wird aus den Site-Layouts direkt nach dem <title> eingebunden. Erwartet
 * $settings; $page fehlt auf der 404-Seite, der Suche, dem Fluss und der
 * Offline-Seite – dort gibt es dann nur die Angaben zur ganzen Seite.
 *
 * Vorschau-Links bekommen nichts davon: Sie sind nicht öffentlich und
 * tragen bereits einen noindex-Kopf.
 */
// Favicon gilt überall – auch in Vorschau und Offline-Ansicht.
echo favicon_links();
// Bei ausgeschaltetem Hell/Dunkel-Umschalter ist der Modus fest: dem Browser
// per color-scheme sagen, dass er nicht selbst auf Dunkel umschalten soll.
echo mode_color_scheme_meta(isset($settings) && is_array($settings) ? $settings : null);
echo header_bg_image_css(isset($settings) && is_array($settings) ? $settings : []);
$bubblePalettes = available_palettes();
$bubblePaletteKey = current_palette();
$bubblePaletteLabel = (string)($bubblePalettes[$bubblePaletteKey] ?? $bubblePaletteKey);
?>
<script src="<?= e(url('assets/js/theme-bubble.js')) ?>" defer data-mode-light="<?= e(t('light')) ?>" data-mode-dark="<?= e(t('dark')) ?>" data-palette-label="<?= e($bubblePaletteLabel) ?>"></script>
<?php

// Privater Entwurf: keine Angaben nach außen, auch keine allgemeinen.
if (!empty($previewMode)) {
    return;
}
$metaSettings = (isset($settings) && is_array($settings)) ? $settings : [];
$metaSiteTitle = trim((string)($metaSettings['site_title'] ?? 'WikiWise CMS'));
$metaPage = (isset($page) && is_array($page) && empty($previewMode)) ? $page : null;

$metaTitle = $metaSiteTitle;
$metaDescription = '';
$metaCanonical = '';
$metaAlternates = [];
$metaImage = '';
$metaImageAlt = '';
$metaType = 'website';
$metaLocale = '';

if ($metaPage !== null) {
    $metaDescription = seo_description($metaPage, $metaSettings);
    $metaCanonical = seo_canonical_url($metaPage);
    $metaAlternates = seo_alternates($metaPage);
    $metaImage = seo_og_image($metaPage, $metaSettings);
    $metaLocale = seo_og_locale((string)($metaPage['lang'] ?? current_lang()));
    $pageTitle = trim((string)($metaPage['title'] ?? ''));
    if ($pageTitle !== '') {
        $metaTitle = $metaSiteTitle . ' – ' . $pageTitle;
        $metaImageAlt = $pageTitle;
    }
    // Die Startseite einer Sprache ist die Titelseite, alles andere ein
    // einzelner Beitrag.
    $isHome = $pageTitle !== ''
        && (string)($metaPage['slug'] ?? '') === (string)(home_slug_for_lang((string)($metaPage['lang'] ?? '')) ?? '');
    $metaType = $isHome ? 'website' : 'article';
} else {
    $metaLocale = seo_og_locale(current_lang());
}

if ($metaDescription !== '') {
    echo '    <meta name="description" content="' . e($metaDescription) . '">' . "\n";
}
if ($metaCanonical !== '') {
    echo '    <link rel="canonical" href="' . e($metaCanonical) . '">' . "\n";
}
if (count($metaAlternates) > 1) {
    foreach ($metaAlternates as $metaAlt) {
        echo '    <link rel="alternate" hreflang="' . e($metaAlt['lang']) . '" href="' . e($metaAlt['href']) . '">' . "\n";
    }
}
if ($metaPage !== null && count($metaAlternates) > 1) {
    // x-default zeigt auf die Standardsprache; fehlt sie, auf diese Seite.
    $metaDefaultLang = (string)($metaSettings['default_lang'] ?? '');
    $metaDefaultHref = '';
    foreach ($metaAlternates as $metaAlt) {
        if ((string)$metaAlt['lang'] === $metaDefaultLang) {
            $metaDefaultHref = (string)$metaAlt['href'];
        }
    }
    if ($metaDefaultHref === '' && isset($metaAlternates[0])) {
        $metaDefaultHref = (string)$metaAlternates[0]['href'];
    }
    if ($metaDefaultHref !== '') {
        echo '    <link rel="alternate" hreflang="x-default" href="' . e($metaDefaultHref) . '">' . "\n";
    }
}

// RSS/Atom zur Seite selbst bekanntmachen: Feed-Leser finden den Feed einer
// Sprachfassung ueber den Seitenkopf. Bei ausgeschaltetem Feed bleibt es weg.
if (function_exists('feed_enabled') && feed_enabled($metaSettings)) {
    $metaFeedLang = $metaPage !== null ? (string)($metaPage['lang'] ?? '') : '';
    if ($metaFeedLang === '' || !in_array($metaFeedLang, available_langs(), true)) {
        $metaFeedLang = current_lang();
    }
    echo '    <link rel="alternate" type="application/rss+xml" title="' . e($metaSiteTitle . ' (RSS)') . '" href="' . e(feed_href('rss', $metaFeedLang)) . '">' . "\n";
    echo '    <link rel="alternate" type="application/atom+xml" title="' . e($metaSiteTitle . ' (Atom)') . '" href="' . e(feed_href('atom', $metaFeedLang)) . '">' . "\n";
}

echo '    <meta property="og:site_name" content="' . e($metaSiteTitle) . '">' . "\n";
echo '    <meta property="og:title" content="' . e($metaTitle) . '">' . "\n";
if ($metaDescription !== '') {
    echo '    <meta property="og:description" content="' . e($metaDescription) . '">' . "\n";
}
if ($metaCanonical !== '') {
    echo '    <meta property="og:url" content="' . e($metaCanonical) . '">' . "\n";
}
echo '    <meta property="og:type" content="' . e($metaType) . '">' . "\n";
if ($metaLocale !== '') {
    echo '    <meta property="og:locale" content="' . e($metaLocale) . '">' . "\n";
}
if ($metaImage !== '') {
    echo '    <meta property="og:image" content="' . e($metaImage) . '">' . "\n";
    if ($metaImageAlt !== '') {
        echo '    <meta property="og:image:alt" content="' . e($metaImageAlt) . '">' . "\n";
    }
}
echo '    <meta name="twitter:card" content="' . ($metaImage !== '' ? 'summary_large_image' : 'summary') . '">' . "\n";
if ($metaImage !== '') {
    echo '    <meta name="twitter:image" content="' . e($metaImage) . '">' . "\n";
}
echo '    <meta name="twitter:title" content="' . e($metaTitle) . '">' . "\n";
if ($metaDescription !== '') {
    echo '    <meta name="twitter:description" content="' . e($metaDescription) . '">' . "\n";
}
if ($metaPage !== null) {
    $metaJsonLd = seo_json_ld($metaPage, $metaSettings);
    if ($metaJsonLd !== '') {
        echo '    <script type="application/ld+json">' . $metaJsonLd . '</script>' . "\n";
    }
}
