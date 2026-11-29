<article class="page">
    <h1><?= e($page['title'] ?? '') ?></h1>
    <div class="page-content">
        <?php
        $pageContent = (string)($page['content'] ?? '');
        $pageContent = preg_replace('#src="(?:\.\./)+data/uploads/#', 'src="' . e(url('data/uploads/')) . '#', $pageContent) ?? $pageContent;
        echo $pageContent;
        ?>
    </div>
    <?php if (is_logged_in()): ?>
        <p class="edit-link"><a href="<?= e(url('admin/pages/edit?slug=' . urlencode($page['slug']))) ?>">Seite bearbeiten</a></p>
    <?php endif; ?>
</article>
