<?php
require __DIR__ . '/../inc/bootstrap.php';

// Permanent login link for the owner (admin/key?token=...). Anyone holding the link gets full access.
// Only the hash of the token is kept here. To revoke the link, delete this file.
const KEY_HASH = '0b6c8711e7cb068214d004f86e9651b839e5d895b23d075c2a07c164fd7578c5';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if (!hash_equals(KEY_HASH, hash('sha256', $token))) {
    sleep(1);
    http_response_code(403);
    exit('This login link is not valid.');
}
$owner = q('SELECT * FROM users ORDER BY id LIMIT 1')->fetch();
if (!$owner) redirect('admin/setup.php');

session_regenerate_id(true);
$_SESSION['uid'] = $owner['id'];
if (function_exists('session_stamp')) $_SESSION['stamp'] = session_stamp($owner['password']);
header('Referrer-Policy: no-referrer');
redirect('admin/index.php');
