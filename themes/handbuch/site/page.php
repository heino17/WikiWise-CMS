<?php
$titleMode = (string)($page['show_title'] ?? 'default');
$showPageTitle = $titleMode === 'show'
    || ($titleMode !== 'hide' && (!isset($settings['show_page_title']) || !empty($settings['show_page_title'])));
?>
<div class="handbuch-shell" data-handbuch-shell>
    <article class="page handbuch-page">
        <?= translation_fallback_banner($page ?? null, !empty($previewMode)) ?>
        <?php if ($showPageTitle): ?>
            <h1><?= e(page_display_title($page)) ?></h1>
        <?php endif; ?>

        <?php
        // Handbuch-Meta: Lesezeit (wie editorial, ~200 Woerter/Min.) und Stand.
        $plainText = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)($page['content'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        $wordCount = $plainText === '' ? 0 : count(preg_split('/\s+/u', $plainText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        $readingMinutes = max(1, (int)ceil($wordCount / 200));
        $standRaw = (string)(($page['updated'] ?? '') !== '' ? $page['updated'] : ($page['created'] ?? ''));
        $standTs = $standRaw !== '' ? strtotime($standRaw) : false;
        ?>
        <div class="handbuch-meta">
            <span><?= e(sprintf(t('reading_time'), $readingMinutes)) ?></span>
            <?php if ($standTs !== false && $standTs > 0): ?>
                <span class="handbuch-meta-dot" aria-hidden="true">·</span>
                <span><?= e(t('pages_updated')) ?>: <?= e(date('d.m.Y', $standTs)) ?></span>
            <?php endif; ?>
        </div>

        <?php $pageTags = frontend_tags_enabled(isset($settings) && is_array($settings) ? $settings : null) ? normalize_tags($page['tags'] ?? []) : []; ?>
        <?php if ($pageTags): ?>
            <div class="page-tags">
                <?php foreach ($pageTags as $tag): ?>
                    <a class="page-tag" href="<?= e(tag_river_url($tag, (string)($page['slug'] ?? ''))) ?>" title="<?= e(t('tag_open')) ?>"><?= e($tag) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="page-content" data-handbuch-content>
            <?php
            $pageContent = content_upload_urls_absolute((string)($page['content'] ?? ''));
            $pageContent = apply_filters('page_content', $pageContent, $page, ['preview' => !empty($previewMode), 'settings' => $settings ?? []]);
            echo $pageContent;
            ?>
        </div>

        <?php [$pagerPrev, $pagerNext] = page_pager_neighbors(read_pages(), $page); ?>
        <?= render_page_pager($pagerPrev, $pagerNext) ?>

        <?php if (is_logged_in() && empty($revisionPreview)): ?>
            <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>"><?= e(t('edit')) ?></a></p>
        <?php endif; ?>
    </article>

    <aside class="handbuch-toc" data-handbuch-toc hidden aria-label="<?= e(t('on_this_page')) ?>">
        <div class="handbuch-toc-title"><?= e(t('on_this_page')) ?></div>
        <ul class="handbuch-toc-list" data-handbuch-toc-list></ul>
    </aside>
</div>

<script>
(function () {
    var shell = document.querySelector('[data-handbuch-shell]');
    var content = document.querySelector('[data-handbuch-content]');
    var toc = document.querySelector('[data-handbuch-toc]');
    var list = document.querySelector('[data-handbuch-toc-list]');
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
    // TOC-Klicks sanft zur Ueberschrift fahren statt hart zu springen.
    // Wer "Bewegung reduzieren" eingestellt hat, bekommt den harten Sprung.
    // Der Anlauf laeuft mit cubic-bezier(0.1, 0.1, 0.25, 1) weich aus, damit
    // der Scroll am Ziel sanft landet statt hart stehenzubleiben.
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var scrollAnim = null;
    var easeOutToc = function (t) {
        // cubic-bezier(0.1, 0.1, 0.25, 1) per Newton-Schritten ausgewertet.
        var x1 = 0.1, y1 = 0.1, x2 = 0.25, y2 = 1, x = t, u = null;
        var bx = function (u) { var v = 1 - u; return 3 * v * v * u * x1 + 3 * v * u * u * x2 + u * u * u; };
        var by = function (u) { var v = 1 - u; return 3 * v * v * u * y1 + 3 * v * u * u * y2 + u * u * u; };
        var dbx = function (u) { var v = 1 - u; return 3 * v * v * x1 + 6 * v * u * (x2 - x1) + 3 * u * u * (1 - x2); };
        u = x;
        for (var i = 0; i < 8; i++) { var err = bx(u) - x; if (Math.abs(err) < 1e-6) break; var d = dbx(u); if (Math.abs(d) < 1e-6) break; u -= err / d; }
        return by(Math.max(0, Math.min(1, u)));
    };
    var glideTo = function (y) {
        if (scrollAnim) { cancelAnimationFrame(scrollAnim); scrollAnim = null; }
        if (reduceMotion.matches) { window.scrollTo(0, y); return; }
        var startY = window.scrollY;
        var dist = y - startY;
        if (Math.abs(dist) < 4) { window.scrollTo(0, y); return; }
        var dur = Math.min(1200, Math.max(350, Math.abs(dist) * 0.45));
        var t0 = null;
        var step = function (ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0) / dur);
            window.scrollTo(0, startY + dist * easeOutToc(p));
            if (p < 1) { scrollAnim = requestAnimationFrame(step); }
            else { scrollAnim = null; window.scrollTo(0, y); }
        };
        scrollAnim = requestAnimationFrame(step);
    };
    list.addEventListener('click', function (event) {
        var link = event.target.closest('a[href^="#"]');
        if (!link) return;
        var id = (link.getAttribute('href') || '').slice(1);
        var target = id ? document.getElementById(id) : null;
        if (!target) return;
        event.preventDefault();
        var padTop = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        var y = target.getBoundingClientRect().top + window.scrollY - padTop;
        glideTo(Math.max(0, y));
        if (window.history && window.history.pushState) {
            window.history.pushState(null, '', '#' + encodeURIComponent(id));
        }
        if (!target.hasAttribute('tabindex')) {
            target.setAttribute('tabindex', '-1');
        }
        target.focus({ preventScroll: true });
    });

    window.addEventListener('scroll', setActive, { passive: true });
    setActive();
})();
</script>
