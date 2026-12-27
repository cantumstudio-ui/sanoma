<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';

if (has_user()) redirect('admin/login.php');

// The first account can be created from the server machine itself, or from elsewhere by someone who
// can put a file on the server: data/setup.key holding a secret, which is then asked for below.
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$keyFile = ROOT . '/data/setup.key';
$key = is_file($keyFile) ? trim((string) file_get_contents($keyFile)) : '';
if (!$local && strlen($key) < 12) {
    http_response_code(403);
    exit('To create the first admin account, open this page via http://localhost, or create the file data/setup.key on the server with a secret of at least 12 characters and reload.');
}

$error = '';
if (is_post()) {
    csrf_check();
    $user = post('username');
    $pass = (string) ($_POST['password'] ?? '');
    if (!$local && !hash_equals($key, post('setup_key'))) {
        sleep(2); // slows down guessing
        $error = 'The setup key does not match data/setup.key.';
    } elseif ($user === '' || strlen($pass) < 8) {
        $error = 'Enter a username and a password of at least 8 characters.';
    } elseif ($pass !== (string) ($_POST['confirm'] ?? '')) {
        $error = 'The passwords do not match.';
    } else {
        q('INSERT INTO users (username, password) VALUES (?, ?)', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
        if (is_file($keyFile)) @unlink($keyFile); // the key is for one use
        flash('Account created. You can log in now.');
        redirect('admin/login.php');
    }
}

admin_start('Create admin account', '', true);
show_error($error);
?>
<form method="post">
    <?= csrf_field() ?>
    <?php if (!$local): ?><div class="field"><label for="setup_key">Setup key (from data/setup.key)</label><input type="password" id="setup_key" name="setup_key" required autocomplete="off"></div><?php endif ?>
    <div class="field"><label for="username">Username</label><input id="username" name="username" required value="<?= e(post('username')) ?>" autocomplete="username"></div>
    <div class="field"><label for="password">Password (8+ characters)</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="confirm">Repeat password</label><input type="password" id="confirm" name="confirm" required minlength="8" autocomplete="new-password"></div>
    <button class="btn">Create account</button>
</form>
<?php admin_end();
