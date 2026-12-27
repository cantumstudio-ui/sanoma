<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';

if (has_user()) redirect('admin/login.php');

// The first account can be created from the server machine itself, or through a one-time link
// (admin/setup?token=...). Only the hash of the token is kept here. The link stops working at the
// expiry time, and as soon as an account exists (see has_user above).
const SETUP_HASH = 'b99c4109604a2b166033e42759ab9ced4c86c5b42f5ca91789902c7974e58d3a';
const SETUP_EXPIRES = 1798481862;

$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if (!$local && (time() > SETUP_EXPIRES || !hash_equals(SETUP_HASH, hash('sha256', $token)))) {
    http_response_code(403);
    exit('To create the first admin account, open this page via http://localhost, or use a setup link that has not expired.');
}

$error = '';
if (is_post()) {
    csrf_check();
    $user = post('username');
    $pass = (string) ($_POST['password'] ?? '');
    if ($user === '' || strlen($pass) < 8) {
        $error = 'Enter a username and a password of at least 8 characters.';
    } elseif ($pass !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'The passwords do not match.';
    } else {
        q('INSERT INTO users (username, password) VALUES (?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('Account created. You can log in now.');
        redirect('admin/login.php');
    }
}

admin_start('Create admin account', '', true);
show_error($error);
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" required value="<?= e(post('username')) ?>" autocomplete="username"></div>
    <div class="field"><label for="password">Password (8+ characters)</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="confirm">Repeat password</label><input type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
    <button class="btn">Create account</button>
</form>
<?php admin_end();
