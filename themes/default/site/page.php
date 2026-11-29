<article class="page">
    <?php $langs = $settings['languages'] ?? ['de','en']; ?>
    <?php if (count($langs) > 1): ?>
    <nav class="lang-switch">
        <?php foreach ($langs as $l): ?>
            <?php if ($l === ($page['lang'] ?? '')): ?>
                <span class="active"><?= e($l) ?></span>
            <?php elseif (isset($page['translations'][$l]) && $page['translations'][$l] !== ''): ?>
                <a href="<?= e(url($page['translations'][$l])) ?>"><?= e($l) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <h1><?= e($page['title'] ?? '') ?></h1>
    <div class="page-content">
        <?php
        $pageContent = (string)($page['content'] ?? '');
        $pageContent = preg_replace('#src="(?:\.\./)+data/uploads/#', 'src="' . e(url('data/uploads/')), $pageContent) ?? $pageContent;
        echo $pageContent;
        ?>
    </div>
    <?php if (is_logged_in()): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>">Seite bearbeiten</a></p>
    <?php endif; ?>
</article>
