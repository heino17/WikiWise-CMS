<h1>Seiten</h1>
<p><a class="btn" href="<?= e(url('admin/pages/new')) ?>">Neue Seite</a></p>
<table class="table">
    <thead>
        <tr><th>Titel</th><th>Slug</th><th>Status</th><th>Menü</th><th>Aktionen</th></tr>
    </thead>
    <tbody>
        <?php foreach (($pages ?? []) as $slug => $p): ?>
        <tr>
            <td><?= e($p['title'] ?? '') ?></td>
            <td><?= e($slug) ?></td>
            <td><?= e($p['status'] ?? '') ?></td>
            <td><?= !empty($p['in_menu']) ? 'ja' : 'nein' ?></td>
            <td>
                <a href="<?= e(url($slug)) ?>" target="_blank">Ansehen</a>
                <a href="<?= e(url('admin/pages/edit?slug=' . urlencode($slug))) ?>">Bearbeiten</a>
                <form method="post" action="<?= e(url('admin/pages/delete')) ?>" style="display:inline" onsubmit="return confirm('Seite löschen?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="slug" value="<?= e($slug) ?>">
                    <button type="submit" class="link-btn">Löschen</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($pages)): ?>
        <tr><td colspan="5">Keine Seiten vorhanden.</td></tr>
        <?php endif; ?>
    </tbody>
</table>
