<h1><?= e(t('dashboard')) ?></h1>
<div class="cards">
    <div class="card">
        <div class="card-num"><?= (int)($page_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('page_count')) ?></div>
        <a href="<?= e(url('admin/pages')) ?>"><?= e(t('manage')) ?></a>
    </div>
    <div class="card">
        <div class="card-num"><?= (int)($user_count ?? 0) ?></div>
        <div class="card-label"><?= e(t('user_count')) ?></div>
        <a href="<?= e(url('admin/users')) ?>"><?= e(t('manage')) ?></a>
    </div>
</div>
<p><?= e(t('welcome_admin')) ?></p>
