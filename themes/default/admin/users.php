<h1><?= e(t('users')) ?></h1>
<details class="new-user-details">
    <summary><?= e(t('new')) ?> <?= e(t('users')) ?></summary>
    <form method="post" action="<?= e(url('admin/users/save')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="original_username" value="">
        <label><?= e(t('username')) ?>
            <input type="text" name="username" required>
        </label>
        <label><?= e(t('email')) ?>
            <input type="email" name="email">
        </label>
        <label><?= e(t('role')) ?>
            <select name="role">
                <option value="editor"><?= e(t('editor')) ?></option>
                <option value="admin"><?= e(t('admin')) ?></option>
            </select>
        </label>
        <label><?= e(t('password')) ?>
            <input type="password" name="password" required minlength="8">
        </label>
        <button type="submit"><?= e(t('new')) ?></button>
    </form>
</details>

<h2>Vorhandene Benutzer</h2>
<table class="table">
    <thead><tr><th><?= e(t('username')) ?></th><th><?= e(t('role')) ?></th><th><?= e(t('email')) ?></th><th><?= e(t('actions')) ?></th></tr></thead>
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
                        <option value="editor" <?= (($u['role'] ?? '') === 'editor') ? 'selected' : '' ?>><?= e(t('editor')) ?></option>
                        <option value="admin" <?= (($u['role'] ?? '') === 'admin') ? 'selected' : '' ?>><?= e(t('admin')) ?></option>
                    </select>
                    <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>" placeholder="<?= e(t('email')) ?>">
                    <input type="password" name="password" placeholder="<?= e(t('password')) ?> (optional)">
                    <button type="submit"><?= e(t('save')) ?></button>
                </form>
                <?php if ($uname !== (current_user()['username'] ?? '')): ?>
                <form method="post" action="<?= e(url('admin/users/delete')) ?>" style="display:inline" onsubmit="return confirm('Benutzer löschen?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="username" value="<?= e($uname) ?>">
                    <button type="submit" class="link-btn"><?= e(t('delete')) ?></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>