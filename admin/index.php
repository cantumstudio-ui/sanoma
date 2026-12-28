<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

$count = fn(string $sql) => (int) q($sql)->fetchColumn();

admin_start('Overview', 'index');
?>
<div class="stats">
    <a href="<?= url('admin/sales.php') ?>"><strong class="money"><?= e(rupiah($count("SELECT COALESCE(SUM(cash + qris + card + transfer), 0) FROM daily_sales WHERE date = '" . date('Y-m-d') . "'"))) ?></strong>Sales today</a>
    <a href="<?= url('admin/bookings.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM bookings WHERE confirmed = 0') ?></strong>New bookings</a>
    <a href="<?= url('admin/menu.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM menu_items') ?></strong>Menu</a>
    <a href="<?= url('admin/menu.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM menu_items WHERE available = 0') ?></strong>Sold out</a>
    <a href="<?= url('admin/blog.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM posts WHERE published = 1') ?></strong>Published posts</a>
    <a href="<?= url('admin/blog.php') ?>"><strong><?= $count('SELECT COUNT(*) FROM posts WHERE published = 0') ?></strong>Drafts</a>
</div>
<p class="actions">
    <a class="btn" href="<?= url('admin/sales.php') ?>">Daily report</a>
    <a class="btn plain" href="<?= url('admin/menu.php?edit=new') ?>">Add item</a>
    <a class="btn plain" href="<?= url('admin/blog.php?edit=new') ?>">Write post</a>
    <a class="btn plain" href="<?= url('admin/pengaturan.php') ?>">Edit shop info</a>
</p>
<?php admin_end();
