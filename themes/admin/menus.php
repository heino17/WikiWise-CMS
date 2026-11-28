<h1>Menüs</h1>
<form method="post" action="<?= e(url('admin/menus/save')) ?>">
    <?= csrf_field() ?>
    <?php
    $pages = $pages ?? [];
    $menus = $menus ?? [];
    $positions = ['header' => 'Header', 'footer' => 'Footer', 'sidebar' => 'Sidebar'];
    foreach ($positions as $pos => $label):
        $selected = [];
        foreach (($menus[$pos] ?? []) as $item) {
            $selected[$item['slug']] = $item;
        }
    ?>
    <fieldset>
        <legend><?= e($label) ?></legend>
        <table class="table">
            <thead><tr><th>Seite</th><th>Aufnehmen</th><th>Label</th><th>Reihenfolge</th></tr></thead>
            <tbody>
            <?php foreach ($pages as $slug => $p): ?>
                <?php if (($p['status'] ?? '') !== 'published') continue; ?>
                <tr>
                    <td><?= e($p['title'] ?? $slug) ?></td>
                    <td><input type="checkbox" name="menu[<?= e($pos) ?>][]" value="<?= e($slug) ?>" <?= isset($selected[$slug]) ? 'checked' : '' ?>></td>
                    <td><input type="text" name="label[<?= e($pos) ?>][<?= e($slug) ?>]" value="<?= e($selected[$slug]['label'] ?? ($p['menu_label'] ?? $p['title'])) ?>"></td>
                    <td><input type="number" name="order[<?= e($pos) ?>][<?= e($slug) ?>]" value="<?= (int)($selected[$slug]['order'] ?? ($p['order'] ?? 0)) ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </fieldset>
    <?php endforeach; ?>
    <button type="submit">Speichern</button>
</form>
