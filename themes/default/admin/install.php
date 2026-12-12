<div class="auth-box">
    <h1><?= e(t('install')) ?></h1>
    <p><?= e(t('install_intro')) ?></p>
    <?php foreach (($errors ?? []) as $err): ?>
        <div class="flash error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('admin/install')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <label><?= e(t('site_title_label')) ?>
            <input type="text" name="site_title" value="<?= e($old['site_title'] ?? 'WikiWise CMS') ?>">
        </label>
        <label><?= e(t('username')) ?>
            <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" required>
        </label>
        <label><?= e(t('email')) ?> (optional)
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>">
        </label>
        <label><?= e(t('password')) ?>
            <input type="password" name="password" required minlength="8">
        </label>
        <label><?= e(t('password_repeat')) ?>
            <input type="password" name="password2" required minlength="8">
        </label>
        <fieldset class="install-demo">
            <legend><?= e(t('install_demo_legend')) ?></legend>
            <p class="hint"><?= e(t('install_demo_hint')) ?></p>
            <?php $demoLib = demo_library_list(); ?>
            <?php if ($demoLib !== []): ?>
                <label><?= e(t('demo_choice_label')) ?>
                    <select name="demo_choice">
                        <option value=""><?= e(t('demo_choice_none')) ?></option>
                        <?php foreach ($demoLib as $demo): ?>
                            <option value="<?= e($demo['file']) ?>"><?= e(sprintf(t('demo_choice_option'), $demo['title'], (int)$demo['pages'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <p class="hint"><?= e(t('demo_choice_or')) ?></p>
            <?php endif; ?>
            <label><?= e(t('install_demo_file')) ?>
                <input type="file" name="demo" accept=".zip,application/zip">
            </label>
        </fieldset>
        <button type="submit"><?= e(t('install_button')) ?></button>
    </form>
</div>
