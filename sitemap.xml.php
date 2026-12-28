<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/seo.php';
$pages = ['', ...array_values(public_pages())];
if (setting('show_blog') === '1') {
    foreach (q('SELECT slug FROM posts WHERE published = 1')->fetchAll(PDO::FETCH_COLUMN) as $slug) $pages[] = 'post.php?slug=' . rawurlencode($slug);
}
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($pages as $page) echo '<url><loc>', e(absolute($page)), "</loc></url>\n";
echo "</urlset>\n";
