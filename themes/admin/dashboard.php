<h1>Dashboard</h1>
<div class="cards">
    <div class="card">
        <div class="card-num"><?= (int)($page_count ?? 0) ?></div>
        <div class="card-label">Seiten</div>
        <a href="<?= e(url('admin/pages')) ?>">Verwalten</a>
    </div>
    <div class="card">
        <div class="card-num"><?= (int)($user_count ?? 0) ?></div>
        <div class="card-label">Benutzer</div>
        <a href="<?= e(url('admin/users')) ?>">Verwalten</a>
    </div>
</div>
<p>Willkommen im Adminbereich von WikiWise CMS.</p>
