<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (setting('show_booking') !== '1') not_found();

$values = ['name' => '', 'phone' => '', 'date' => '', 'time' => '', 'guests' => '2', 'notes' => ''];
$error = '';
$max = max(1, (int) setting('booking_max'));
if (is_post()) {
    csrf_check();
    foreach ($values as $k => $v) $values[$k] = mb_substr(post($k), 0, $k === 'notes' ? 500 : 80);
    $day = DateTime::createFromFormat('!Y-m-d', $values['date']);

    if (post('website') !== '') {
        redirect('booking.php'); // hidden field that only bots fill in
    } elseif (time() - ($_SESSION['booked_at'] ?? 0) < 60) {
        $error = 'You just sent a request. Wait a minute before sending another.';
    } elseif ($values['name'] === '') {
        $error = 'Enter your name.';
    } elseif (!preg_match('/^\+?[\d\s-]{8,20}$/', $values['phone'])) {
        $error = 'Enter a phone number with at least 8 digits.';
    } elseif (!$day || $day->format('Y-m-d') !== $values['date'] || $values['date'] < date('Y-m-d')) {
        $error = 'Choose today or a later date.';
    } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $values['time'])) {
        $error = 'Choose a time.';
    } elseif (!ctype_digit($values['guests']) || $values['guests'] < 1 || $values['guests'] > $max) {
        $error = "Choose between 1 and $max guests.";
    } else {
        q('INSERT INTO bookings (name, phone, date, time, guests, notes, created) VALUES (?,?,?,?,?,?,?)',
            [...array_values($values), date('Y-m-d H:i')]);
        $_SESSION['booked_at'] = time();
        $_SESSION['booking_slip'] = $values;
        flash('Request received for ' . format_date($values['date']) . ' at ' . $values['time'] . '. ' . setting('text_booking_done'));
        redirect('booking.php');
    }
}
$flash = flash();
// Shown once, after the redirect: the entry as it was written into the book.
$slip = $_SESSION['booking_slip'] ?? null;
unset($_SESSION['booking_slip']);

page_start(setting('nav_booking'), 'booking');
?>
<div class="content reserve">
    <div class="book">
        <section class="leaf left">
            <span class="mark mark-wordmark leaf-logo" aria-hidden="true"></span>
            <h1><?= e(setting('nav_booking')) ?></h1>
            <p><?= nl2br(e(setting('text_booking_intro'))) ?></p>
            <dl>
                <dt><?= e(setting('hours_title')) ?></dt><dd><?= nl2br(e(setting('hours'))) ?></dd>
                <dt><?= e(setting('location_title')) ?></dt><dd><?= nl2br(e(setting('address'))) ?></dd>
            </dl>
            <span class="mark art-hand" aria-hidden="true"></span>
        </section>

        <section class="leaf right" aria-labelledby="entry">
        <?php if ($slip && $flash): ?>
            <div class="slip" role="status">
                <h2 id="entry">Written in the book</h2>
                <dl>
                    <dt>Name</dt><dd><?= e($slip['name']) ?></dd>
                    <dt>Date</dt><dd><?= e(format_date($slip['date'])) ?></dd>
                    <dt>Time</dt><dd><?= e($slip['time']) ?></dd>
                    <dt>Guests</dt><dd><?= (int) $slip['guests'] ?></dd>
                </dl>
                <p class="stamp">Requested</p>
                <p><?= e(setting('text_booking_done')) ?></p>
                <p><a class="u" href="<?= url('booking.php') ?>">Write another reservation</a></p>
            </div>
        <?php else: ?>
            <h2 id="entry">Reservation</h2>
            <?php if ($error): ?><p class="slipped" role="alert"><?= e($error) ?></p><?php endif ?>
            <form method="post" class="entry">
                <?= csrf_field() ?>
                <label class="sr" aria-hidden="true">Website <input name="website" tabindex="-1" autocomplete="off"></label>
                <label>Name <input name="name" required maxlength="80" autocomplete="name" value="<?= e($values['name']) ?>"></label>
                <label>Phone or WhatsApp <input type="tel" name="phone" required autocomplete="tel" value="<?= e($values['phone']) ?>"></label>
                <div class="pair">
                    <label>Date <input type="date" name="date" required min="<?= date('Y-m-d') ?>" value="<?= e($values['date']) ?>"></label>
                    <label>Time <input type="time" name="time" required value="<?= e($values['time']) ?>"></label>
                </div>
                <label>Guests <input type="number" name="guests" required min="1" max="<?= $max ?>" inputmode="numeric" value="<?= e($values['guests']) ?>"></label>
                <label>Notes (optional) <textarea name="notes" rows="3" maxlength="500"><?= e($values['notes']) ?></textarea></label>
                <button class="sign"><?= e(setting('text_booking_button')) ?></button>
            </form>
        <?php endif ?>
        </section>
    </div>
</div>
<?php page_end();
