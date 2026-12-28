<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/seo.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: " . url('admin/') . "\n\nSitemap: " . site_origin() . url('sitemap.xml') . "\n";
