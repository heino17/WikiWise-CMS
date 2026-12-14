<div class="auth-box">
    <h1><?= e(t('login_title')) ?></h1>
    <form method="post" action="<?= e(url('admin/login')) ?>">
        <?= csrf_field() ?>
        <label><?= e(t('username')) ?>
            <input type="text" name="username" required autofocus>
        </label>
        <label><?= e(t('password')) ?>
            <input type="password" name="password" required>
        </label>
        <?php if (remember_enabled()): ?>
            <label class="auth-remember">
                <input type="checkbox" name="remember" value="1">
                <span><?= e(t('remember_me')) ?></span>
            </label>
        <?php endif; ?>
        <?= puzzle_render('login') ?>
        <button type="submit"><?= e(t('login_title')) ?></button>
    </form>
</div>
