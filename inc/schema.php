<?php
declare(strict_types=1);

const SAMPLE_POST = [
    'Contoh tulisan blog',
    'Ini contoh tampilan blog. Edit atau hapus lewat dashboard.',
    "Tulis isi blog di sini. Beri satu baris kosong untuk memulai paragraf baru.\n\n## Contoh subjudul\n\nBaris yang diawali tanda ## akan tampil sebagai subjudul.",
];

function install_schema(PDO $pdo): void
{
    $pdo->beginTransaction();
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT NOT NULL UNIQUE, password TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS menu_items (
            id INTEGER PRIMARY KEY, name TEXT NOT NULL, category TEXT NOT NULL, description TEXT NOT NULL DEFAULT "",
            price INTEGER NOT NULL DEFAULT 0, photo TEXT, available INTEGER NOT NULL DEFAULT 1,
            featured INTEGER NOT NULL DEFAULT 0, sort INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS posts (
            id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL DEFAULT "",
            title TEXT NOT NULL, intro TEXT NOT NULL DEFAULT "", body TEXT NOT NULL DEFAULT "",
            quote TEXT NOT NULL DEFAULT "", qa TEXT NOT NULL DEFAULT "[]", photo TEXT,
            published INTEGER NOT NULL DEFAULT 0, date TEXT NOT NULL
        );
    ');

    $set = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ([
        'tagline'   => "Coffee & Matcha Bar",
        'hours'     => "Setiap hari\n08.00 – 22.00",
        'address'   => "North CBD Kota Wisata, NC.10 No.03\nCiangsana, Kec. Gn. Putri\nKabupaten Bogor, Jawa Barat 16968",
        'maps_url'  => 'https://www.google.com/maps?q=SANOMA+Coffee+%26+Matcha+Bar,+North+CBD+Kota+Wisata,+NC.10+No.03,+Ciangsana,+Kec.+Gn.+Putri,+Kabupaten+Bogor,+Jawa+Barat+16968&ftid=0x2e699300349163df:0xd24570abd6f9fd56',
        'instagram' => '',
        'whatsapp'  => '',
        'about'     => "Sanōma adalah bar kopi dan matcha.\n\nCeritakan kisah toko kamu di sini — teks ini bisa diubah lewat dashboard, menu Pengaturan.",
        'hero'      => '',
        'about_photo' => '',
    ] as $k => $v) {
        $set->execute([$k, $v]);
    }

    if (!$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn()) {
        $item = $pdo->prepare('INSERT INTO menu_items (name, category, description, price, featured, sort) VALUES (?,?,?,?,?,?)');
        foreach ([
            ['Espresso', 'Coffee', 'Contoh menu — ganti lewat dashboard.', 20000, 0, 1],
            ['Es Kopi Susu Sanōma', 'Coffee', 'Espresso, susu segar, gula aren.', 28000, 1, 2],
            ['Americano', 'Coffee', 'Panas atau dingin.', 25000, 0, 3],
            ['Matcha Latte', 'Matcha', 'Matcha dan susu segar.', 35000, 1, 4],
            ['Usucha', 'Matcha', 'Matcha tipis yang diaduk dengan chasen.', 32000, 0, 5],
            ['Butter Croissant', 'Pastry', 'Contoh menu pendamping.', 27000, 0, 6],
        ] as $row) {
            $item->execute($row);
        }
    }

    if (!$pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn()) {
        $pdo->prepare('INSERT INTO posts (slug, title, intro, body, published, date) VALUES (?,?,?,?,?,?)')
            ->execute(['contoh-blog', ...SAMPLE_POST, 1, date('Y-m-d')]);
    }
    $pdo->exec('PRAGMA user_version = 2');
    $pdo->commit();
}

/** Version 1 stored barista interviews; version 2 is a general blog. Existing entries are kept. */
function migrate_to_blog(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    // Another request may have migrated while this one waited for the lock.
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 2) {
        $pdo->exec('COMMIT');
        return;
    }
    $pdo->exec('ALTER TABLE interviews RENAME TO posts');
    $pdo->exec('ALTER TABLE posts ADD COLUMN body TEXT NOT NULL DEFAULT ""');

    // Replace the untouched sample interview with a sample blog post.
    $pdo->prepare("UPDATE posts SET slug = 'contoh-blog', name = '', title = ?, intro = ?, body = ?, quote = '', qa = '[]'
                   WHERE slug = 'contoh-wawancara' AND name = 'Nama Barista' AND qa LIKE '%Jawaban barista ditulis di sini%'")
        ->execute(SAMPLE_POST);

    $pdo->exec("INSERT OR IGNORE INTO settings (key, value) SELECT 'show_blog', value FROM settings WHERE key = 'show_barista'");
    $pdo->exec("INSERT OR IGNORE INTO settings (key, value) SELECT 'nav_blog', value FROM settings WHERE key = 'nav_barista' AND value <> 'Barista'");
    $pdo->exec("DELETE FROM settings WHERE key IN ('show_barista', 'nav_barista')");
    $pdo->exec('PRAGMA user_version = 2');
    $pdo->exec('COMMIT');
}

/** Version 3 adds the link-in-bio page (links.php). */
function add_links(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 3) {
        $pdo->exec('COMMIT');
        return;
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS links (
        id INTEGER PRIMARY KEY, title TEXT NOT NULL, subtitle TEXT NOT NULL DEFAULT "", url TEXT NOT NULL DEFAULT "",
        children TEXT NOT NULL DEFAULT "", active INTEGER NOT NULL DEFAULT 1, sort INTEGER NOT NULL DEFAULT 0
    )');
    $add = $pdo->prepare('INSERT INTO links (title, subtitle, url, sort) VALUES (?,?,?,?)');
    $add->execute(['Website', 'Kenalan dengan Sanōma', 'index.php', 1]);
    $add->execute(['Menu', 'Kopi, matcha, dan pastry', 'menu.php', 2]);
    $pdo->exec('PRAGMA user_version = 3');
    $pdo->exec('COMMIT');
}

/** Version 4 adds booking, store, press and events, and translates untouched starter content to English. */
function add_sections_in_english(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 4) {
        $pdo->exec('COMMIT');
        return;
    }
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS bookings (id INTEGER PRIMARY KEY, name TEXT NOT NULL, phone TEXT NOT NULL, date TEXT NOT NULL,
            time TEXT NOT NULL, guests INTEGER NOT NULL, notes TEXT NOT NULL DEFAULT "", confirmed INTEGER NOT NULL DEFAULT 0, created TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, title TEXT NOT NULL, description TEXT NOT NULL DEFAULT "",
            price INTEGER NOT NULL DEFAULT 0, photo TEXT, active INTEGER NOT NULL DEFAULT 1);
        CREATE TABLE IF NOT EXISTS press (id INTEGER PRIMARY KEY, title TEXT NOT NULL, outlet TEXT NOT NULL DEFAULT "",
            url TEXT NOT NULL DEFAULT "", date TEXT NOT NULL, photo TEXT, active INTEGER NOT NULL DEFAULT 1);
        CREATE TABLE IF NOT EXISTS events (id INTEGER PRIMARY KEY, title TEXT NOT NULL, description TEXT NOT NULL DEFAULT "",
            date TEXT NOT NULL, time TEXT NOT NULL DEFAULT "", photo TEXT, active INTEGER NOT NULL DEFAULT 1);
    ');
    // Only rows that still hold the original Indonesian starter text are changed.
    $swap = function (string $table, string $column, string $old, string $new) use ($pdo): void {
        $pdo->prepare("UPDATE $table SET $column = ? WHERE $column = ?")->execute([$new, $old]);
    };
    $swap('settings', 'value', "Setiap hari\n08.00 – 22.00", "Every day\n08:00 – 22:00");
    $swap('settings', 'value', "Alamat toko\n(isi lewat dashboard)", "Shop address\n(add it in the dashboard)");
    $swap('settings', 'value', "Sanōma adalah bar kopi dan matcha.\n\nCeritakan kisah toko kamu di sini — teks ini bisa diubah lewat dashboard, menu Pengaturan.", "Sanōma is a coffee and matcha bar.\n\nTell your story here. You can edit this text in the dashboard, under Settings.");
    $swap('menu_items', 'name', 'Es Kopi Susu Sanōma', 'Sanōma Iced Milk Coffee');
    foreach ([
        'Contoh menu — ganti lewat dashboard.' => 'Sample item. Replace it in the dashboard.',
        'Espresso, susu segar, gula aren.' => 'Espresso, fresh milk, palm sugar.',
        'Panas atau dingin.' => 'Hot or iced.',
        'Matcha dan susu segar.' => 'Matcha and fresh milk.',
        'Matcha tipis yang diaduk dengan chasen.' => 'Thin matcha, whisked with a chasen.',
        'Contoh menu pendamping.' => 'Sample pastry.',
    ] as $old => $new) $swap('menu_items', 'description', $old, $new);
    $swap('links', 'subtitle', 'Kenalan dengan Sanōma', 'Get to know Sanōma');
    $swap('links', 'subtitle', 'Kopi, matcha, dan pastry', 'Coffee, matcha, and pastry');
    $pdo->prepare("UPDATE posts SET slug = 'sample-post', title = ?, intro = ?, body = ? WHERE slug = 'contoh-blog' AND title = ?")
        ->execute(['Sample journal post', 'This shows how a post looks. Edit or delete it in the dashboard.',
            "Write your post here. Leave a blank line to start a new paragraph.\n\n## Sample subheading\n\nA line starting with ## becomes a subheading.", 'Contoh tulisan blog']);
    $pdo->exec('PRAGMA user_version = 4');
    $pdo->exec('COMMIT');
}

/** Version 5 adds the home page slideshow. */
function add_slides(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS slides (id INTEGER PRIMARY KEY, title TEXT NOT NULL DEFAULT "", url TEXT NOT NULL DEFAULT "",
        photo TEXT, sort INTEGER NOT NULL DEFAULT 0, active INTEGER NOT NULL DEFAULT 1)');
    $pdo->exec('PRAGMA user_version = 5');
}

/**
 * Version 6: uploads/ is not in git, so a new server gets the photos in assets/img/slides as its first slides.
 * A site that already has slides is left alone.
 */
function add_starter_slides(PDO $pdo): void
{
    // Try again on a later request if the photos cannot be copied yet.
    if (!is_writable(UPLOAD_DIR)) return;
    $pdo->exec('BEGIN IMMEDIATE');
    if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() < 6) {
        if (!$pdo->query('SELECT COUNT(*) FROM slides')->fetchColumn()) {
            $add = $pdo->prepare('INSERT INTO slides (photo, sort) VALUES (?, ?)');
            // Order of the slideshow.
            foreach (['479e1a14ddbcad36a6269376.jpg', '62510e11145d7ee4ea27ff0d.jpg', '09773421ac8a9dd1af4e0c60.jpg'] as $n => $name) {
                if (copy(ROOT . "/assets/img/slides/$name", UPLOAD_DIR . "/$name")) $add->execute([$name, $n + 1]);
            }
        }
        $pdo->exec('PRAGMA user_version = 6');
    }
    $pdo->exec('COMMIT');
}

/**
 * Adds price_label (for prices such as "27 / 29") and loads the printed menu.
 * The starter sample items are replaced; anything added or edited in the dashboard is kept.
 */
function add_printed_menu(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    if (has_price_label($pdo)) {
        $pdo->exec('COMMIT');
        return;
    }
    $pdo->exec('ALTER TABLE menu_items ADD COLUMN price_label TEXT NOT NULL DEFAULT ""');

    // A database made before the address was known still holds the placeholder. A typed address is kept.
    $old = ["Shop address\n(add it in the dashboard)", "Alamat toko\n(isi lewat dashboard)"];
    $fill = $pdo->prepare('UPDATE settings SET value = ? WHERE key = ? AND value IN (?, ?)');
    $fill->execute(["North CBD Kota Wisata, NC.10 No.03\nCiangsana, Kec. Gn. Putri\nKabupaten Bogor, Jawa Barat 16968", 'address', ...$old]);
    if ($fill->rowCount()) {
        $pdo->prepare("UPDATE settings SET value = ? WHERE key = 'maps_url' AND value = ''")
            ->execute(['https://www.google.com/maps?q=SANOMA+Coffee+%26+Matcha+Bar,+North+CBD+Kota+Wisata,+NC.10+No.03,+Ciangsana,+Kec.+Gn.+Putri,+Kabupaten+Bogor,+Jawa+Barat+16968&ftid=0x2e699300349163df:0xd24570abd6f9fd56']);
    }

    $drop = $pdo->prepare('DELETE FROM menu_items WHERE name = ? AND description = ? AND price = ? AND photo IS NULL');
    foreach ([
        ['Espresso', 'Sample item. Replace it in the dashboard.', 20000],
        ['Sanōma Iced Milk Coffee', 'Espresso, fresh milk, palm sugar.', 28000],
        ['Americano', 'Hot or iced.', 25000],
        ['Matcha Latte', 'Matcha and fresh milk.', 35000],
        ['Usucha', 'Thin matcha, whisked with a chasen.', 32000],
        ['Butter Croissant', 'Sample pastry.', 27000],
    ] as $row) $drop->execute($row);

    if (!$pdo->query('SELECT COUNT(*) FROM menu_items')->fetchColumn()) {
        $add = $pdo->prepare('INSERT INTO menu_items (name, category, description, price, price_label, sort) VALUES (?,?,?,?,?,?)');
        $sort = 0;
        foreach ([
            'Coffee' => [
                ['Espresso', 'Single/Double', 27000],
                ['Black', 'Hot/Ice', 27000, '27/29'],
                ['White', 'Hot/Ice', 36000, '36/38'],
                ['Mocha', 'Hot/Ice', 48000, '48/51'],
                ['Cafe Orange', 'Ice Only', 36000],
                ['Montblanc', 'Single/Double', 38000],
                ['Dirty Latte', '', 43000],
                ['Sanoma Aren Latte', 'Ice Only', 33000],
                ['Sanoma Cloud Latte', 'Hot/Ice', 36000],
                ['Coffee Filter', 'Hand Drip', 45000, 'Tier 1 45 · Tier 2 65 · Tier 3 ask'],
            ],
            'Matcha' => [
                ['Usucha', 'Hot/Ice', 52000, '52/55'],
                ['Ceremonial Matcha', 'Ice Only', 62000],
                ['Ube Matcha', 'Ice Only', 73000],
                ['Ceremonial Cloud Matcha', 'Hot/Ice', 70000],
                ['Hojicha Latte', 'Ice Only', 58000],
                ['Alt Milk', '', 8000, 'Oat 8 · Soy 10'],
            ],
            'Others' => [
                ['Chocolate', 'Hot/Ice', 35000, '35/38'],
                ['Choco-Nut Cloud', 'Ice Only', 43000],
                ['Cascara Fizz', 'Ice', 33000],
                ['Mineral Water', 'Mineral Bottle', 10000],
            ],
            'Pastry by BRAUD' => [
                ['Plain Croissant', '', 30000],
                ['Pain au Choco', '', 35000],
                ['Glazed Cinnamon Roll', '', 35000],
                ['Kouign Amann', '', 35000],
                ['Banana Bread', '', 30000],
            ],
        ] as $category => $items) {
            foreach ($items as $item) $add->execute([$item[0], $category, $item[1], $item[2], $item[3] ?? '', ++$sort]);
        }
        $set = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
        $set->execute(['category_order', json_encode(['Coffee', 'Matcha', 'Others', 'Pastry by BRAUD'])]);
    }

    $set = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    $set->execute(['menu_note', 'All prices are exclusive of 10% tax and 2.5% service charge.']);
    $set->execute(['menu_story', "every selection begins with thoughtful choices of ingredients and products that we believe are worth sharing. Our classic coffee-based beverages are made using coffee beans from Two Hands Full, a specialty coffee roastery based in Bandung.\n\nFor our matcha selection, we use ceremonial-grade matcha as the foundation of both our traditional and fusion creations.\n\nAlongside our beverages, we have chosen BRAUD as our pastry partner, offering a selection of pastries to accompany your everyday coffee and matcha moments.\n\nWe believe that a good experience comes from the little things — carefully chosen ingredients, good products, and thoughtful preparation."]);
    $pdo->exec('COMMIT');
}

/** Matches the wording of an already loaded menu to the printed card. Only untouched starter text is changed. */
function match_printed_menu(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    $swap = function (string $table, string $column, array $pairs) use ($pdo): void {
        $change = $pdo->prepare("UPDATE $table SET $column = ? WHERE $column = ?");
        foreach ($pairs as $old => $new) $change->execute([$new, $old]);
    };
    $swap('menu_items', 'name', ['Sanōma Aren Latte' => 'Sanoma Aren Latte', 'Sanōma Cloud Latte' => 'Sanoma Cloud Latte']);
    $swap('menu_items', 'description', ['Single / Double' => 'Single/Double', 'Hot / Ice' => 'Hot/Ice', 'Ice only' => 'Ice Only',
        'Hand drip' => 'Hand Drip', 'Mineral bottle' => 'Mineral Bottle']);
    $swap('menu_items', 'price_label', ['27 / 29' => '27/29', '36 / 38' => '36/38', '48 / 51' => '48/51', '52 / 55' => '52/55', '35 / 38' => '35/38']);
    $swap('settings', 'value', ['Prices in thousands of rupiah, exclusive of 10% tax and 2.5% service charge.'
        => 'All prices are exclusive of 10% tax and 2.5% service charge.']);
    $pdo->exec("UPDATE settings SET value = 'every' || substr(value, 6) WHERE key = 'menu_story' AND value LIKE 'Every selection begins%'");
    $pdo->exec("INSERT OR IGNORE INTO settings (key, value) VALUES ('menu_wording', '1')");
    $pdo->exec('COMMIT');
}

/**
 * Back office: roles, shifts, sales and expenses.
 * Accounts that already exist were full admins. The first account is the owner (see current_user).
 */
function add_back_office(PDO $pdo): void
{
    $pdo->exec('BEGIN IMMEDIATE');
    if (has_roles($pdo)) {
        $pdo->exec('COMMIT');
        return;
    }
    $pdo->exec('ALTER TABLE users ADD COLUMN name TEXT NOT NULL DEFAULT ""');
    $pdo->exec('ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT "staff"');
    $pdo->exec('UPDATE users SET role = "admin"');
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS shifts (id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL, date TEXT NOT NULL,
            start TEXT NOT NULL, end TEXT NOT NULL, note TEXT NOT NULL DEFAULT "");
        CREATE TABLE IF NOT EXISTS daily_sales (date TEXT PRIMARY KEY, cash INTEGER NOT NULL DEFAULT 0, qris INTEGER NOT NULL DEFAULT 0,
            card INTEGER NOT NULL DEFAULT 0, transfer INTEGER NOT NULL DEFAULT 0, transactions INTEGER NOT NULL DEFAULT 0,
            note TEXT NOT NULL DEFAULT "");
        CREATE TABLE IF NOT EXISTS expenses (id INTEGER PRIMARY KEY, date TEXT NOT NULL, category TEXT NOT NULL,
            note TEXT NOT NULL DEFAULT "", amount INTEGER NOT NULL);
        CREATE INDEX IF NOT EXISTS expenses_date ON expenses (date);
        CREATE INDEX IF NOT EXISTS shifts_date ON shifts (date);
    ');
    $pdo->exec('COMMIT');
}
