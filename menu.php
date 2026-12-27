<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$groups = [];
foreach (q('SELECT * FROM menu_items ORDER BY sort, name') as $item) {
    $groups[$item['category']][] = $item;
}
$names = ordered_categories(array_map('strval', array_keys($groups)));
$story = trim(setting('menu_story'));

page_start(setting('nav_menu'), 'menu');
?>
<div class="content menu">
    <h1 class="heading"><?= e(setting('nav_menu')) ?></h1>
    <?php if (!$groups): ?><p><?= e(setting('text_menu_empty')) ?></p><?php else: ?>
    <nav class="jump" aria-label="Menu categories">
        <?php foreach ($names as $n => $cat): ?><a href="#cat-<?= $n + 1 ?>"><?= e($cat) ?></a><?php endforeach ?>
    </nav>

    <div class="courses">
    <?php foreach ($names as $n => $cat): ?>
    <section class="course" id="cat-<?= $n + 1 ?>" aria-labelledby="title-<?= $n + 1 ?>">
        <h2 id="title-<?= $n + 1 ?>"><?= e($cat) ?></h2>
        <ul>
        <?php foreach ($groups[$cat] as $item): $prices = explode(' · ', menu_price($item)); ?>
            <li class="dish<?= $item['available'] ? '' : ' soldout' ?>">
                <?php if ($item['photo']): ?><img src="<?= e(photo_url($item['photo'])) ?>" alt="" loading="lazy" width="64" height="64"><?php endif ?>
                <div class="what">
                    <h3><?= e($item['name']) ?></h3>
                    <?php if ($item['description']): ?><p class="desc"><?= e($item['description']) ?></p><?php endif ?>
                    <?php if (!$item['available']): ?><span class="tag">Sold out</span>
                    <?php elseif ($item['featured']): ?><span class="tag">Favourite</span><?php endif ?>
                </div>
                <p class="price"><?php foreach ($prices as $price): ?><span><?= e($price) ?></span><?php endforeach ?></p>
            </li>
        <?php endforeach ?>
        </ul>
    </section>
    <?php endforeach ?>
    </div>

    <?php if (setting('menu_note') !== ''): ?><p class="menu-note"><?= e(setting('menu_note')) ?></p><?php endif ?>
    <?php if ($story !== ''): ?>
    <div class="story-note"><?php foreach (preg_split('/\n\s*\n/', $story) as $p): ?><p><?= nl2br(e($p)) ?></p><?php endforeach ?></div>
    <?php endif ?>
    <?php endif ?>
</div>
<?php page_end();
