<div class="auth-box">
    <h1>Installation</h1>
    <p>Erster Start – bitte Admin-Account anlegen.</p>
    <?php foreach (($errors ?? []) as $err): ?>
        <div class="flash error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('admin/install')) ?>">
        <?= csrf_field() ?>
        <label>Seitentitel
            <input type="text" name="site_title" value="<?= e($old['site_title'] ?? 'WikiWise CMS') ?>">
        </label>
        <label>Benutzername
            <input type="text" name="username" value="<?= e($old['username'] ?? '') ?>" required>
        </label>
        <label>E-Mail (optional)
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>">
        </label>
        <label>Passwort
            <input type="password" name="password" required minlength="8">
        </label>
        <label>Passwort wiederholen
            <input type="password" name="password2" required minlength="8">
        </label>
        <button type="submit">Installieren</button>
    </form>
</div>
