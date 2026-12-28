<?php
declare(strict_types=1);

const NAV_ICONS = [
    'index' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'sales' => 'M4 20V10M10 20V4M16 20v-7M22 20H2',
    'expenses' => 'M3 6h18v13H3zM3 10h18M7 15h4',
    'schedule' => 'M4 5h16v16H4zM4 10h16M8 2v5M16 2v5',
    'bookings' => 'M5 4h11a3 3 0 013 3v13H8a3 3 0 01-3-3zM9 8h6M9 12h6',
    'menu' => 'M4 8h13v6a5 5 0 01-5 5H9a5 5 0 01-5-5zM17 9h2a3 3 0 010 6h-2M8 2v3M12 2v3',
    'qr' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 18v2',
    'content.php?type=slides' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6',
    'pengaturan.php#about' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 11v6M12 7.5v.5',
    'content.php?type=products' => 'M5 8h14l-1 13H6zM9 8V6a3 3 0 016 0v2',
    'content.php?type=press' => 'M4 5h13v15H6a2 2 0 01-2-2zM17 9h3v9a2 2 0 01-2 2M7 9h7M7 13h7M7 17h4',
    'blog' => 'M4 20h4L19 9l-4-4L4 16zM13 7l4 4',
    'content.php?type=events' => 'M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6-5.3-3-5.3 3 1.2-6L3.4 9.3l6-.7z',
    'links' => 'M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3A4 4 0 0011 18.7l1-1',
    'team' => 'M9 11a4 4 0 100-8 4 4 0 000 8zM2 21a7 7 0 0114 0M16 4a4 4 0 010 7M22 21a7 7 0 00-5-6.700',
    'pengaturan' => 'M4 6h9M19 6h1M4 12h3M13 12h7M4 18h11M21 18h-1M16 4v4M10 10v4M18 16v4',
];

function admin_start(string $title, string $active = '', bool $bare = false): void
{
    $me = $bare ? null : current_user();
    // Grouped by the job they are for; the empty name is the group without a heading.
    $groups = [
        '' => ['index' => 'Overview'],
        'Daily work' => ['sales' => 'Daily report', 'expenses' => 'Expenses', 'schedule' => 'Schedule', 'bookings' => 'Bookings'],
        'Menu' => ['menu' => 'Menu', 'qr' => 'QR code'],
        'Website' => ['content.php?type=slides' => 'Slides', 'pengaturan.php#about' => 'About page', 'content.php?type=products' => 'Store',
            'content.php?type=press' => 'Press', 'blog' => 'Journal', 'content.php?type=events' => 'Events', 'links' => 'Bio links'],
        'Shop' => ['team' => 'Accounts', 'pengaturan' => 'Settings'],
    ];
    if ($me && $me['role'] !== 'owner') unset($groups['Shop']['team']);
    if ($me && $me['role'] === 'staff') $groups = ['' => ['schedule' => 'Schedule']];
    $flash = flash();
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="noindex">
<title><?= e($title) ?> — Dashboard <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= asset('assets/img/favicon.png') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
<style><?= accent_style() ?></style>
</head>
<body class="<?= $bare ? 'bare' : '' ?>">
<?php if (!$bare): ?>
<aside>
    <a class="logo" href="<?= url('admin/index.php') ?>" aria-label="Sanōma dashboard"></a>
    <nav>
        <?php foreach ($groups as $group => $links): ?>
            <div class="group"<?php if ($group !== ''): ?> role="group" aria-label="<?= $group ?>"<?php endif ?>>
                <?php if ($group !== ''): ?><p aria-hidden="true"><?= $group ?></p><?php endif ?>
                <?php foreach ($links as $key => $label): ?>
                    <a href="<?= url('admin/' . (str_contains($key, '.php') ? $key : "$key.php")) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= NAV_ICONS[$key] ?>"/></svg><?= $label ?></a>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
    </nav>
    <div class="foot">
        <a href="<?= url() ?>" target="_blank">View website ↗</a>
        <form method="post" action="<?= url('admin/logout.php') ?>"><?= csrf_field() ?><button class="link">Log out</button></form>
    </div>
</aside>
<?php endif ?>
<main id="main">
    <?php if ($bare): ?><div class="logo"></div><?php endif ?>
    <h1><?= e($title) ?></h1>
    <?php if (!$bare && is_admin() && setting('lock') === '1'): ?><p class="flash err">The website is locked. <a href="<?= url('admin/pengaturan.php#lock') ?>">Change site lock</a></p><?php endif ?>
    <?php if ($flash): ?><p class="flash <?= e($flash[0]) ?>" role="status"><?= e($flash[1]) ?></p><?php endif ?>
<?php
}

function admin_end(): void
{
    ?>
</main>
<dialog id="confirm" aria-labelledby="confirm-title">
    <h2 id="confirm-title"></h2>
    <p>This can't be undone.</p>
    <form method="dialog">
        <button class="btn plain" value="no" autofocus>Cancel</button>
        <button class="btn destructive" value="yes">Delete</button>
    </form>
</dialog>
<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
<?php
}

/** A real calendar date in Y-m-d, or the fallback. */
function valid_date(mixed $value, string $fallback): string
{
    $d = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
    return $d && $d->format('Y-m-d') === $value ? $value : $fallback;
}

/** Column in daily_sales => label. */
const PAYMENTS = ['cash' => 'Cash', 'qris' => 'QRIS', 'card' => 'Debit/Credit card', 'transfer' => 'Bank transfer'];

function show_error(string $error): void
{
    if ($error) echo '<p class="flash err" role="alert">' . e($error) . '</p>';
}

function switch_field(string $name, string $label, bool $on, string $hint = ''): void
{
    ?>
    <label class="switch">
        <span><?= e($label) ?><?php if ($hint): ?><small><?= e($hint) ?></small><?php endif ?></span>
        <input type="checkbox" role="switch" name="<?= $name ?>" value="1"<?= $on ? ' checked' : '' ?>>
    </label>
    <?php
}

function text_field(string $name, string $label, string $value, string $extra = ''): void
{
    ?>
    <div class="field"><label for="<?= $name ?>"><?= e($label) ?></label><input id="<?= $name ?>" name="<?= $name ?>" value="<?= e($value) ?>" <?= $extra ?>></div>
    <?php
}

/** File input with preview of the current photo and an option to remove it. */
function photo_field(string $field, string $label, ?string $current, string $accept = 'image/jpeg,image/png,image/webp', string $hint = 'JPG, PNG, or WEBP. Up to 10 MB.'): void
{
    ?>
    <div class="field">
        <label for="<?= $field ?>"><?= e($label) ?></label>
        <?php if ($current): ?>
            <img class="preview" src="<?= e(photo_url($current)) ?>" alt="Current photo">
            <label class="check"><input type="checkbox" name="remove_<?= $field ?>" value="1"> Remove this photo</label>
        <?php endif ?>
        <img class="preview" data-preview-for="<?= $field ?>" alt="New photo preview" hidden>
        <input type="file" id="<?= $field ?>" name="<?= $field ?>" accept="<?= $accept ?>">
        <small><?= e($hint) ?></small>
    </div>
    <?php
}

/** Returns [new value, old file to delete after the DB write succeeded]. */
function photo_change(string $field, ?string $current, string $upload = 'upload_image'): array
{
    $new = $upload($field);
    if ($new) return [$new, $current];
    if (!empty($_POST["remove_$field"])) return [null, $current];
    return [$current, null];
}
