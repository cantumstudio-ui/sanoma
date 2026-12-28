<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_tentang') !== '1') not_found();
// The About photo first, then the home page slides.
$photo = setting('about_photo');
$photos = array_values(array_unique(array_filter([$photo,
    ...q('SELECT photo FROM slides WHERE active = 1 AND photo IS NOT NULL ORDER BY sort, id')->fetchAll(PDO::FETCH_COLUMN)])));
$story = about_text();
page_start(setting('nav_tentang'), 'tentang', 'paper', mb_strimwidth(preg_replace('/\s+/', ' ', $story), 0, 160, '…'));
$maps = safe_link(setting('maps_url'));
?>
<div class="content article">
    <h1 class="<?= setting('about_title') === '' ? 'sr' : 'title' ?>"><?= e(setting('about_title') ?: setting('nav_tentang')) ?></h1>
    <?php if ($photos): ?>
        <div class="about-slides">
            <div class="slides" data-seconds="<?= max(3, (int) setting('slide_seconds')) ?>" aria-roledescription="carousel" aria-label="Photos">
            <?php foreach ($photos as $n => $file): ?>
                <figure class="slide<?= $n ? '' : ' on' ?>"><img src="<?= e(photo_url($file)) ?>" alt="Inside <?= e(setting('site_name')) ?>"<?= $n ? ' loading="lazy"' : '' ?>></figure>
            <?php endforeach ?>
            <?php if (count($photos) > 1): ?>
                <div class="controls" hidden>
                    <button type="button" data-step="-1" aria-label="Previous photo">‹</button>
                    <button type="button" data-play>Pause</button>
                    <button type="button" data-step="1" aria-label="Next photo">›</button>
                </div>
            <?php endif ?>
            </div>
        </div>
    <?php else: ?>
        <div class="banner"><span class="mark mark-stacked"></span></div>
    <?php endif ?>
    <p class="lead"><?= nl2br(e($story)) ?></p>

    <section class="visit">
        <div><h2><?= e(setting('hours_title')) ?></h2><p><?= nl2br(e(setting('hours'))) ?></p></div>
        <div><h2><?= e(setting('location_title')) ?></h2><p><?= nl2br(e(setting('address'))) ?></p>
            <?php if ($maps): ?><p><a class="u" href="<?= e($maps) ?>" target="_blank" rel="noopener">Open in Google Maps</a></p><?php endif ?>
        </div>
    </section>
    <?php if (social_links()): ?>
        <p class="contact"><?php foreach (social_links() as $label => $href): ?><a class="button" href="<?= e($href) ?>" target="_blank" rel="noopener"><?= $label ?></a><?php endforeach ?></p>
    <?php endif ?>
</div>
<?php page_end();
