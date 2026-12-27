<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$groups = [];
foreach (q('SELECT * FROM menu_items ORDER BY sort, name') as $item) {
    $groups[$item['category']][] = $item;
}
$names = ordered_categories(array_map('strval', array_keys($groups)));
$story = trim(setting('menu_story'));
// Three panels, as on the printed card: the first category, the middle ones, then pastry.
$panels = [[], [], []];
foreach ($names as $n => $cat) $panels[stripos($cat, 'pastry') === 0 ? 2 : ($n === 0 ? 0 : 1)][] = $cat;

// Names set apart in the printed story.
$marks = ['Two Hands Full' => '<strong>Two Hands Full</strong>', 'ceremonial-grade matcha' => '<strong>ceremonial-grade matcha</strong>',
          'BRAUD' => '<strong>BRAUD</strong>', 'Bandung' => '<em>Bandung</em>'];

/** A mask image, so the artwork takes the text colour. */
function art(string $class, string $label = ''): string
{
    return '<span class="mark ' . $class . '"' . ($label ? ' role="img" aria-label="' . e($label) . '"' : ' aria-hidden="true"') . '></span>';
}

function course(string $cat, array $items): void
{
    // "Pastry by BRAUD" shows the partner's logo in place of its name.
    $title = str_replace('BRAUD', art('art-braud', 'BRAUD'), e($cat));
    ?>
    <section class="course">
        <h2><?= $title ?></h2>
        <ul>
        <?php foreach ($items as $item): $prices = explode(' · ', menu_price($item)); ?>
            <li class="dish<?= $item['available'] ? '' : ' soldout' ?>">
                <?php if ($item['photo']): ?><img src="<?= e(photo_url($item['photo'])) ?>" alt="" loading="lazy" width="48" height="48"><?php endif ?>
                <div class="what">
                    <h3><?= e($item['name']) ?></h3>
                    <?php if ($item['description']): ?><p class="desc"><?= e($item['description']) ?></p><?php endif ?>
                    <?php if (!$item['available']): ?><span class="tag">Sold out</span><?php endif ?>
                </div>
                <p class="price"><?php foreach ($prices as $price):
                    // In a list such as "Oat 8 · Soy 10" the label is small and the figure large.
                    $cut = count($prices) > 1 ? strrpos($price, ' ') : false; ?>
                    <span><?php if ($cut !== false): ?><small><?= e(substr($price, 0, $cut)) ?></small> <?= e(substr($price, $cut + 1)) ?><?php else: ?><?= e($price) ?><?php endif ?></span>
                <?php endforeach ?></p>
            </li>
        <?php endforeach ?>
        </ul>
    </section>
    <?php
}

page_start(setting('nav_menu'), 'menu');
?>
<div class="content menu">
    <?php if (!$groups): ?><h1 class="sr"><?= e(setting('nav_menu')) ?></h1><p class="menu-empty"><?= e(setting('text_menu_empty')) ?></p><?php else: ?>
    <div class="deck">
    <div class="deck-bar" hidden>
        <button type="button" class="arrow" data-step="-1" aria-label="Previous card">&#8592;</button>
        <?php foreach (array_values(array_filter($panels)) as $n => $cats): ?>
        <button type="button" data-to="<?= $n ?>"><?= e(preg_replace('/\s+by\s.*$/i', '', $cats[0])) ?></button>
        <?php endforeach ?>
        <button type="button" class="arrow" data-step="1" aria-label="Next card">&#8594;</button>
    </div>
    <div class="card-menu" tabindex="0" role="group" aria-label="Menu cards">
        <?php if ($panels[0]): ?><div class="sheet">
            <?= art('mark-stacked sheet-logo', setting('site_name')) ?>
            <h1><?= e(setting('nav_menu')) ?></h1>
            <?php foreach ($panels[0] as $cat) course($cat, $groups[$cat]) ?>
        </div><?php endif ?>
        <?php if ($panels[1]): ?><div class="sheet">
            <?php foreach ($panels[1] as $cat) course($cat, $groups[$cat]) ?>
            <div class="sheet-foot">
                <?= art('art-hand') ?>
                <?php if (setting('menu_note') !== ''): ?><p class="menu-note"><?= e(setting('menu_note')) ?></p><?php endif ?>
            </div>
        </div><?php endif ?>
        <?php if ($panels[2]): ?><div class="sheet">
            <?php foreach ($panels[2] as $cat) course($cat, $groups[$cat]) ?>
            <?= art('mark-wordmark sheet-wordmark', setting('site_name')) ?>
            <?php if ($story !== ''): ?>
            <div class="story-note"><?php foreach (preg_split('/\n\s*\n/', $story) as $p): ?><p><?= strtr(nl2br(e($p)), $marks) ?></p><?php endforeach ?></div>
            <?php endif ?>
            <div class="partners"><?= art('art-braud', 'BRAUD') . art('art-twohands', 'Two Hands Full') ?></div>
        </div><?php endif ?>
    </div>
    </div>
    <script src="<?= asset('assets/js/menu.js') ?>" defer></script>
    <?php endif ?>
</div>
<?php page_end();
