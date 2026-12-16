<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));

$allPages = read_pages();
$currentSlug = (string)($page['slug'] ?? '');
$homeSlug = (string)($settings['home_slug'] ?? 'home');

// Breadcrumb-Pfad (Startseite › Bereich › Aktuelle Seite) mit Zyklusschutz.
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
$isHomePage = ($currentSlug === $homeSlug || $currentSlug === 'home');
?>
<div class="docs-shell" data-docs-shell>
    <article class="page docs-page">
        <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
        <nav class="docs-breadcrumb" aria-label="Breadcrumb">
            <?php if (!$isHomePage): ?>
                <a href="<?= e(url('/')) ?>"><?= e(t('home_breadcrumb')) ?></a>
                <span class="docs-breadcrumb-sep" aria-hidden="true">›</span>
            <?php endif; ?>
            <?php foreach ($breadcrumbs as $crumb): ?>
                <?php if ($crumb['slug'] === $homeSlug) continue; ?>
                <a href="<?= e(url($crumb['slug'])) ?>"><?= e($crumb['title']) ?></a>
                <span class="docs-breadcrumb-sep" aria-hidden="true">›</span>
            <?php endforeach; ?>
            <span class="docs-breadcrumb-current"><?= e($page['title'] ?? '') ?></span>
        </nav>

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

        <div class="page-content" data-docs-content>
            <?php
            $pageContent = (string)($page['content'] ?? '');
            $pageContent = preg_replace('#src="(?:\.\./)+data/uploads/#', 'src="' . e(url('data/uploads/')), $pageContent) ?? $pageContent;
            $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
            echo $pageContent;
            ?>
        </div>

        <?php if (is_logged_in()): ?>
            <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
        <?php endif; ?>
    </article>

    <aside class="docs-toc" data-docs-toc hidden aria-label="<?= e(t('on_this_page')) ?>">
        <div class="docs-toc-title"><?= e(t('on_this_page')) ?></div>
        <ul class="docs-toc-list" data-docs-toc-list></ul>
    </aside>
</div>

<script>
(function () {
    var shell = document.querySelector('[data-docs-shell]');
    var content = document.querySelector('[data-docs-content]');
    var toc = document.querySelector('[data-docs-toc]');
    var list = document.querySelector('[data-docs-toc-list]');
    if (!shell || !content || !toc || !list) return;

    var headings = Array.prototype.slice.call(content.querySelectorAll('h2, h3'));
    if (!headings.length) {
        shell.classList.add('no-toc');
        return;
    }

    var usedIds = {};
    var slugify = function (text) {
        var base = (text || '').toLowerCase()
            .replace(/ä/g, 'ae').replace(/ö/g, 'oe').replace(/ü/g, 'ue').replace(/ß/g, 'ss')
            .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'section';
        var id = base;
        var n = 2;
        while (usedIds[id] || document.getElementById(id)) {
            id = base + '-' + (n++);
        }
        usedIds[id] = true;
        return id;
    };

    var links = [];
    headings.forEach(function (h) {
        var text = (h.textContent || '').trim();
        if (!text) return;
        if (!h.id) {
            h.id = slugify(text);
        } else {
            usedIds[h.id] = true;
        }
        var li = document.createElement('li');
        li.className = h.tagName === 'H3' ? 'toc-level-3' : 'toc-level-2';
        var a = document.createElement('a');
        a.href = '#' + h.id;
        a.textContent = text;
        li.appendChild(a);
        list.appendChild(li);
        links.push({ heading: h, link: a });
    });

    if (!links.length) {
        shell.classList.add('no-toc');
        return;
    }
    toc.hidden = false;

    var setActive = function () {
        var active = links[0];
        // Die Markierung sitzt knapp unter dem sticky Header. Dessen Hoehe
        // steht als scroll-padding-top am <html>-Element (header-offset.js).
        var pad = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        var threshold = pad + 20;
        for (var i = 0; i < links.length; i++) {
            if (links[i].heading.getBoundingClientRect().top <= threshold) {
                active = links[i];
            } else {
                break;
            }
        }
        links.forEach(function (item) {
            item.link.classList.toggle('is-active', item === active);
        });
    };
    window.addEventListener('scroll', setActive, { passive: true });
    setActive();
})();
</script>
