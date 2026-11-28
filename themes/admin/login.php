<div class="auth-box">
    <h1>Anmelden</h1>
    <form method="post" action="<?= e(url('admin/login')) ?>">
        <?= csrf_field() ?>
        <label>Benutzername
            <input type="text" name="username" required autofocus>
        </label>
        <label>Passwort
            <input type="password" name="password" required>
        </label>
        <button type="submit">Anmelden</button>
    </form>
</div>
