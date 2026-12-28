<?php
declare(strict_types=1);

/** Scheme and host of this request, for the absolute addresses search engines need. */
function site_origin(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) $host = 'sanomacoffee.com';
    $secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($secure ? 'https' : 'http') . '://' . $host;
}

function absolute(string $path = ''): string { return site_origin() . url($path); }

function share_image(): string
{
    $photo = setting('about_photo') ?: (string) q('SELECT photo FROM slides WHERE active = 1 AND photo IS NOT NULL ORDER BY sort, id LIMIT 1')->fetchColumn();
    return site_origin() . ($photo ? photo_url($photo) : url('assets/img/stacked.png'));
}

/** The shop as structured data (schema.org), filled from Settings. */
function business_data(): array
{
    $lines = array_values(array_filter(array_map('trim', explode("\n", setting('address')))));
    $address = implode(', ', $lines);
    preg_match('/\b\d{5}\b/', $address, $postal);
    $data = [
        '@context' => 'https://schema.org',
        '@type' => 'CafeOrCoffeeShop',
        '@id' => absolute() . '#shop',
        'name' => setting('site_name') . ' ' . setting('tagline'),
        'alternateName' => ['Sanoma Coffee', setting('site_name')],
        'description' => setting('description'),
        'url' => absolute(),
        'image' => share_image(),
        'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $address, 'postalCode' => $postal[0] ?? '', 'addressCountry' => 'ID']),
        'servesCuisine' => ['Coffee', 'Matcha', 'Pastry'],
        'hasMenu' => absolute('menu.php'),
        'currenciesAccepted' => 'IDR',
        'acceptsReservations' => setting('show_booking') === '1',
    ];
    if (safe_link(setting('maps_url'))) $data['hasMap'] = setting('maps_url');
    $wa = preg_replace('/\D/', '', setting('whatsapp'));
    if ($wa) $data['telephone'] = '+' . $wa;
    $ig = ltrim(setting('instagram'), '@');
    if ($ig) $data['sameAs'] = ['https://instagram.com/' . rawurlencode($ig)];
    // Only the plain "every day, from – to" form is turned into data; anything else would be a guess.
    if (preg_match('/^\s*(every day|setiap hari)\s+(\d{1,2})[:.](\d\d)\s*[–-]\s*(\d{1,2})[:.](\d\d)\s*$/iu', setting('hours'), $h)) {
        $data['openingHoursSpecification'] = ['@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens' => sprintf('%02d:%s', $h[2], $h[3]), 'closes' => sprintf('%02d:%s', $h[4], $h[5])];
    }
    return $data;
}

function menu_groups(): array
{
    $groups = [];
    foreach (q('SELECT * FROM menu_items WHERE available = 1 ORDER BY sort, name')->fetchAll() as $row) $groups[$row['category']][] = $row;
    $sorted = [];
    foreach (ordered_categories(array_map('strval', array_keys($groups))) as $cat) $sorted[$cat] = $groups[$cat];
    return $sorted;
}

function menu_data(): array
{
    $sections = [];
    foreach (menu_groups() as $cat => $items) {
        $sections[] = ['@type' => 'MenuSection', 'name' => $cat, 'hasMenuItem' => array_map(fn($i) => array_filter([
            '@type' => 'MenuItem', 'name' => $i['name'], 'description' => $i['description'],
            'offers' => ['@type' => 'Offer', 'price' => (int) $i['price'], 'priceCurrency' => 'IDR'],
        ]), $items)];
    }
    return ['@context' => 'https://schema.org', '@type' => 'Menu', 'name' => setting('site_name') . ' menu', 'url' => absolute('menu.php'), 'hasMenuSection' => $sections];
}

/** Meta tags for the page being shown. */
function seo_head(string $title, string $active, string $description): void
{
    $path = (string) strtok((string) ($_SERVER['REQUEST_URI'] ?? '/'), '?');
    $slug = is_string($_GET['slug'] ?? null) ? '?slug=' . rawurlencode($_GET['slug']) : '';
    $canonical = site_origin() . $path . $slug;
    $meta = ['og:type' => 'website', 'og:site_name' => setting('site_name'), 'og:title' => $title, 'og:description' => $description,
        'og:url' => $canonical, 'og:image' => share_image(), 'og:locale' => 'en_US'];
    echo '<link rel="canonical" href="' . e($canonical) . "\">\n";
    foreach ($meta as $k => $v) echo '<meta property="' . $k . '" content="' . e($v) . "\">\n";
    echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo "<meta name=\"geo.region\" content=\"ID-JB\">\n<meta name=\"geo.placename\" content=\"Kabupaten Bogor\">\n";
    $blocks = [];
    if (in_array($path, [url(), url() . 'index'], true) || $active === 'tentang') $blocks[] = business_data();
    if ($active === 'menu') $blocks[] = menu_data();
    foreach ($blocks as $block) {
        echo '<script type="application/ld+json">' . json_encode($block, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    }
}
