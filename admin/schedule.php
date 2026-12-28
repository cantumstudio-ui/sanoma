<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login(true);

$monday = (new DateTime(valid_date($_GET['week'] ?? null, date('Y-m-d'))))->modify('monday this week');
$week = [];
for ($i = 0; $i < 7; $i++) $week[] = (clone $monday)->modify("+$i days")->format('Y-m-d');
$here = 'admin/schedule.php?week=' . $week[0];
$people = q('SELECT id, username, name FROM users ORDER BY name, username')->fetchAll();
$names = [];
foreach ($people as $p) $names[$p['id']] = $p['name'] ?: $p['username'];

$error = '';
if (is_post()) {
    require_login(); // staff may only read
    csrf_check();
    $action = post('action');
    if ($action === 'delete') {
        q('DELETE FROM shifts WHERE id = ?', [(int) post('id')]);
        flash('Shift removed.');
        redirect($here);
    }
    if ($action === 'copy') {
        if (q('SELECT 1 FROM shifts WHERE date BETWEEN ? AND ?', [$week[0], $week[6]])->fetch()) {
            flash('This week already has shifts. Remove them before copying.', 'err');
            redirect($here);
        }
        $n = q("INSERT INTO shifts (user_id, date, start, end, note) SELECT user_id, date(date, '+7 days'), start, end, note FROM shifts
                WHERE date BETWEEN date(?, '-7 days') AND date(?, '-7 days')", [$week[0], $week[6]])->rowCount();
        flash($n ? "$n shifts copied from last week." : 'Last week has no shifts to copy.', $n ? 'ok' : 'err');
        redirect($here);
    }
    $user = (int) post('user');
    $start = post('start');
    $end = post('end');
    $days = array_intersect($week, (array) ($_POST['days'] ?? []));
    $clock = '/^([01]\d|2[0-3]):[0-5]\d$/';
    if (!isset($names[$user])) {
        $error = 'Choose a person.';
    } elseif (!$days) {
        $error = 'Tick at least one day.';
    } elseif (!preg_match($clock, $start) || !preg_match($clock, $end) || $end <= $start) {
        $error = 'The shift has to end after it starts.';
    } else {
        $added = 0;
        foreach ($days as $day) {
            // The same person cannot work two overlapping shifts.
            if (q('SELECT 1 FROM shifts WHERE user_id = ? AND date = ? AND start < ? AND end > ?', [$user, $day, $end, $start])->fetch()) continue;
            q('INSERT INTO shifts (user_id, date, start, end, note) VALUES (?,?,?,?,?)', [$user, $day, $start, $end, mb_substr(post('note'), 0, 100)]);
            $added++;
        }
        $skipped = count($days) - $added;
        flash($added . ' shift(s) added.' . ($skipped ? " $skipped skipped because they overlap an existing shift." : ''), $added ? 'ok' : 'err');
        redirect($here);
    }
}

$byDay = [];
foreach (q('SELECT * FROM shifts WHERE date BETWEEN ? AND ? ORDER BY start, end', [$week[0], $week[6]])->fetchAll() as $s) $byDay[$s['date']][] = $s;
$canEdit = is_admin();
$other = fn(string $by) => url('admin/schedule.php?week=' . (clone $monday)->modify($by)->format('Y-m-d'));

admin_start('Schedule', 'schedule');
show_error($error);
?>
<div class="filters">
    <nav class="seg" aria-label="Week">
        <a href="<?= $other('-7 days') ?>">← Previous</a>
        <a href="<?= url('admin/schedule.php') ?>">This week</a>
        <a href="<?= $other('+7 days') ?>">Next →</a>
    </nav>
    <strong><?= e(format_date($week[0])) ?> – <?= e(format_date($week[6])) ?></strong>
</div>

<ol class="week">
<?php foreach ($week as $day): ?>
    <li class="<?= $day === date('Y-m-d') ? 'today' : '' ?>">
        <h2><?= date('D j M', strtotime($day)) ?><?= $day === date('Y-m-d') ? ' <span class="badge">today</span>' : '' ?></h2>
        <?php foreach ($byDay[$day] ?? [] as $s): $mine = (int) $s['user_id'] === (int) $_SESSION['uid']; ?>
            <div class="shift<?= $mine ? ' mine' : '' ?>">
                <span><strong><?= e($names[$s['user_id']] ?? 'Removed account') ?><?= $mine ? ' (you)' : '' ?></strong>
                    <?= e($s['start']) ?>–<?= e($s['end']) ?><?php if ($s['note'] !== ''): ?><small><?= e($s['note']) ?></small><?php endif ?></span>
                <?php if ($canEdit): ?>
                    <form method="post" action="<?= url($here) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button name="action" value="delete" class="link danger" aria-label="Remove shift of <?= e($names[$s['user_id']] ?? '') ?> on <?= e($day) ?>">✕</button></form>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        <?php if (empty($byDay[$day])): ?><p class="none">No shifts</p><?php endif ?>
    </li>
<?php endforeach ?>
</ol>

<?php if ($canEdit): ?>
<form method="post" action="<?= url($here) ?>" class="card">
    <?= csrf_field() ?>
    <h2>Add shifts</h2>
    <div class="cols">
        <div class="field"><label for="user">Person</label><select id="user" name="user"><?php foreach ($names as $id => $n): ?><option value="<?= (int) $id ?>"<?= (int) post('user') === (int) $id ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="start">Starts</label><input type="time" id="start" name="start" required value="<?= e(post('start') ?: '08:00') ?>"></div>
        <div class="field"><label for="end">Ends</label><input type="time" id="end" name="end" required value="<?= e(post('end') ?: '15:00') ?>"></div>
    </div>
    <fieldset class="field"><legend>Days this week</legend>
        <div class="days"><?php foreach ($week as $day): ?><label class="check"><input type="checkbox" name="days[]" value="<?= $day ?>"<?= in_array($day, (array) ($_POST['days'] ?? []), true) ? ' checked' : '' ?>> <?= date('D j', strtotime($day)) ?></label><?php endforeach ?></div>
    </fieldset>
    <div class="field"><label for="note">Note (optional)</label><input id="note" name="note" maxlength="100" value="<?= e(post('note')) ?>" placeholder="Opening, bar, cashier…"></div>
    <p class="actions"><button class="btn" name="action" value="add">Add shifts</button></p>
</form>
<form method="post" action="<?= url($here) ?>"><?= csrf_field() ?><button class="btn plain" name="action" value="copy">Copy last week into this week</button></form>
<?php endif ?>
<?php admin_end();
