<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_owner();

const ROLES = ['staff' => 'Staff (schedule only)', 'admin' => 'Admin (full dashboard, no accounts)'];

$error = '';
if (is_post()) {
    csrf_check();
    $action = post('action');
    $pass = (string) ($_POST['password'] ?? '');
    $role = post('role');
    // The owner's own account is changed under Settings, never here.
    $target = q('SELECT * FROM users WHERE id = ? AND id <> ?', [(int) post('id'), $_SESSION['uid']])->fetch();

    if ($action === 'add') {
        $user = post('username');
        if ($user === '' || strlen($pass) < 8) {
            $error = 'Enter a username and a password of at least 8 characters.';
        } elseif (!isset(ROLES[$role])) {
            $error = 'Choose a role.';
        } elseif (q('SELECT 1 FROM users WHERE lower(username) = lower(?)', [$user])->fetch()) {
            $error = 'That username is taken.';
        } else {
            q('INSERT INTO users (username, password, name, role) VALUES (?,?,?,?)', [$user, password_hash($pass, PASSWORD_DEFAULT), post('name'), $role]);
            flash('Account "' . $user . '" created.');
            redirect('admin/team.php');
        }
    } elseif ($target && $action === 'save' && isset(ROLES[$role])) {
        if ($pass !== '' && strlen($pass) < 8) {
            $error = 'A new password needs at least 8 characters.';
        } else {
            q('UPDATE users SET name = ?, role = ?, password = ? WHERE id = ?', [post('name'), $role, $pass === '' ? $target['password'] : password_hash($pass, PASSWORD_DEFAULT), $target['id']]);
            flash('Account "' . $target['username'] . '" saved.');
            redirect('admin/team.php');
        }
    } elseif ($target && $action === 'delete') {
        q('DELETE FROM shifts WHERE user_id = ?', [$target['id']]);
        q('DELETE FROM users WHERE id = ?', [$target['id']]);
        flash('Account "' . $target['username'] . '" deleted.');
        redirect('admin/team.php');
    }
}

$people = q('SELECT * FROM users ORDER BY id')->fetchAll();
admin_start('Accounts', 'team');
show_error($error);
?>
<p class="hint">Only you, the owner, can see this page. Staff sign in at the same login page and see the schedule only.</p>
<?php foreach ($people as $p): $id = (int) $p['id']; ?>
    <?php if ($id === (int) $_SESSION['uid']): ?>
        <div class="card"><strong><?= e($p['name'] ?: $p['username']) ?></strong> <span class="badge on">Owner</span><small>Change your password under Settings.</small></div>
    <?php else: ?>
        <form method="post" class="card">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
            <h2><?= e($p['username']) ?></h2>
            <div class="cols">
                <div class="field"><label for="name<?= $id ?>">Name</label><input id="name<?= $id ?>" name="name" value="<?= e($p['name']) ?>"></div>
                <div class="field"><label for="role<?= $id ?>">Role</label><select id="role<?= $id ?>" name="role"><?php foreach (ROLES as $k => $label): ?><option value="<?= $k ?>"<?= $p['role'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
                <div class="field"><label for="pass<?= $id ?>">New password</label><input type="password" id="pass<?= $id ?>" name="password" autocomplete="new-password" placeholder="Leave empty to keep"></div>
            </div>
            <button class="btn" name="action" value="save">Save</button>
            <button class="link danger" form="del<?= $id ?>">Delete account</button>
        </form>
        <form method="post" id="del<?= $id ?>" data-confirm="Delete the account &quot;<?= e($p['username']) ?>&quot; and its shifts?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete"></form>
    <?php endif ?>
<?php endforeach ?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <h2>Add account</h2>
    <div class="cols">
        <div class="field"><label for="name">Name</label><input id="name" name="name" value="<?= e(post('action') === 'add' ? post('name') : '') ?>"></div>
        <div class="field"><label for="username">Username</label><input id="username" name="username" required autocomplete="off" value="<?= e(post('username')) ?>"></div>
        <div class="field"><label for="password">Password (8+ characters)</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
        <div class="field"><label for="role">Role</label><select id="role" name="role"><?php foreach (ROLES as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach ?></select></div>
    </div>
    <button class="btn" name="action" value="add">Add account</button>
</form>
<?php admin_end();
