<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/seo.php';
header('Content-Type: text/plain; charset=utf-8');
$line = fn(string $s) => trim(preg_replace('/\s*\n\s*/', ', ', $s));
echo '# ', setting('site_name'), ' ', setting('tagline'), "\n\n> ", preg_replace('/\s+/', ' ', about_text()), "\n\n";
echo '- Address: ', $line(setting('address')), "\n";
echo '- Opening hours: ', $line(setting('hours')), "\n";
if (safe_link(setting('maps_url'))) echo '- Map: ', setting('maps_url'), "\n";
echo '- Menu: ', absolute('menu.php'), "\n";
if (setting('show_booking') === '1') echo '- Table booking: ', absolute('booking.php'), "\n";
echo "\n## Menu\n\n", $line(setting('menu_note')), "\n";
foreach (menu_groups() as $cat => $items) {
    echo "\n### $cat\n\n";
    foreach ($items as $i) echo '- ', $i['name'], $i['description'] ? " ({$i['description']})" : '', ': IDR ', menu_price($i), " thousand\n";
}
