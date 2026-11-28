<h1>Benutzer</h1>
<h2>Neuer Benutzer</h2>
<form method="post" action="<?= e(url('admin/users/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="original_username" value="">
    <label>Benutzername
        <input type="text" name="username" required>
    </label>
    <label>E-Mail
        <input type="email" name="email">
    </label>
    <label>Rolle
        <select name="role">
            <option value="editor">Editor</option>
            <option value="admin">Admin</option>
        </select>
    </label>
    <label>Passwort
        <input type="password" name="password" required minlength="8">
    </label>
    <button type="submit">Anlegen</button>
</form>

<h2>Vorhandene Benutzer</h2>
<table class="table">
    <thead><tr><th>Name</th><th>Rolle</th><th>E-Mail</th><th>Aktionen</th></tr></thead>
    <tbody>
    <?php foreach (($users ?? []) as $uname => $u): ?>
        <tr>
            <td><?= e($uname) ?></td>
            <td><?= e($u['role'] ?? '') ?></td>
            <td><?= e($u['email'] ?? '') ?></td>
            <td>
                <form method="post" action="<?= e(url('admin/users/save')) ?>" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="original_username" value="<?= e($uname) ?>">
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <select name="role">
                        <option value="editor" <?= (($u['role'] ?? '') === 'editor') ? 'selected' : '' ?>>Editor</option>
                        <option value="admin" <?= (($u['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>" placeholder="E-Mail">
                    <input type="password" name="password" placeholder="Neues Passwort (optional)">
                    <button type="submit">Speichern</button>
                </form>
                <?php if ($uname !== (current_user()['username'] ?? '')): ?>
                <form method="post" action="<?= e(url('admin/users/delete')) ?>" style="display:inline" onsubmit="return confirm('Benutzer löschen?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <button type="submit" class="link-btn">Löschen</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
