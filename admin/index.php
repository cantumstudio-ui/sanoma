<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

const SUM_SALES = 'cash + qris + card + transfer';
$value = fn(string $sql, array $p = []) => (int) q($sql, $p)->fetchColumn();
$sales = fn(string $from, string $to) => $value('SELECT COALESCE(SUM(' . SUM_SALES . '), 0) FROM daily_sales WHERE date BETWEEN ? AND ?', [$from, $to]);
$spent = fn(string $from, string $to) => $value('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE date BETWEEN ? AND ?', [$from, $to]);

$today = date('Y-m-d');
$month = date('Y-m-01');
$yesterday = date('Y-m-d', strtotime('-1 day'));
// The same number of days of last month, so a month in progress is compared fairly.
$lastFrom = date('Y-m-01', strtotime('first day of last month'));
$lastTo = date('Y-m-d', min(strtotime('last day of last month'), strtotime($lastFrom . ' +' . (date('j') - 1) . ' days')));

$todaySales = $sales($today, $today);
$reported = (bool) q('SELECT 1 FROM daily_sales WHERE date = ?', [$today])->fetch();
$monthSales = $sales($month, $today);
$monthSpent = $spent($month, $today);
$kpis = [
    ['Sales today', $todaySales, $sales($yesterday, $yesterday), 'yesterday', false],
    ['Sales this month', $monthSales, $sales($lastFrom, $lastTo), 'last month', false],
    ['Expenses this month', $monthSpent, $spent($lastFrom, $lastTo), 'last month', true],
    ['Profit this month', $monthSales - $monthSpent, $sales($lastFrom, $lastTo) - $spent($lastFrom, $lastTo), 'last month', false],
];

$found = [];
foreach (q('SELECT date, ' . SUM_SALES . ' money FROM daily_sales WHERE date >= ?', [date('Y-m-d', strtotime('-13 days'))])->fetchAll() as $r) $found[$r['date']] = (int) $r['money'];
$trend = [];
for ($i = 13; $i >= 0; $i--) {
    $time = strtotime("-$i days");
    $d = date('Y-m-d', $time);
    $trend[] = ['label' => date('j M', $time), 'full' => date('D, j M Y', $time), 'money' => $found[$d] ?? 0, 'href' => url('admin/sales.php?day=' . $d)];
}

$shifts = q('SELECT s.start, s.end, s.note, COALESCE(NULLIF(u.name, \'\'), u.username) who FROM shifts s JOIN users u ON u.id = s.user_id WHERE s.date = ? ORDER BY s.start', [$today])->fetchAll();
$bookings = q('SELECT * FROM bookings WHERE date >= ? ORDER BY date, time LIMIT 5', [$today])->fetchAll();
$waiting = $value('SELECT COUNT(*) FROM bookings WHERE confirmed = 0 AND date >= ?', [$today]);
$soldOut = q('SELECT id, name FROM menu_items WHERE available = 0 ORDER BY name')->fetchAll();
$items = $value('SELECT COUNT(*) FROM menu_items');

admin_start('Overview', 'index');
?>
<p class="hint"><?= date('l, j F Y') ?></p>
<?php if (!$reported): ?>
    <div class="todo"><p><strong>Today's sales are not filled in yet.</strong> Add them when the shop closes.</p><a class="btn" href="<?= url('admin/sales.php') ?>">Fill in today</a></div>
<?php endif ?>

<div class="kpis four">
    <?php foreach ($kpis as [$label, $now, $before, $than, $lessIsGood]):
        $pending = $label === 'Sales today' && !$reported;
        $change = $before && !$pending ? (int) round(($now - $before) / abs($before) * 100) : null;
        $good = $change !== null && $change !== 0 && ($lessIsGood ? $change < 0 : $change > 0); ?>
        <div>
            <span><?= $label ?></span>
            <strong><?= ($now < 0 ? '−' : '') . rupiah((int) abs($now)) ?></strong>
            <small class="<?= $change ? ($good ? 'up' : 'down') : '' ?>"><?= $change === null ? ($pending ? 'Not filled in yet' : "Nothing to compare $than") : ($change > 0 ? '▲ ' : ($change < 0 ? '▼ ' : '')) . abs($change) . "% vs $than" ?></small>
        </div>
    <?php endforeach ?>
</div>

<div class="board">
    <section class="card charts-one">
        <header><h2>Sales, last 14 days</h2><a href="<?= url('admin/sales.php') ?>">Full report</a></header>
        <div class="charts"><div class="wide" data-chart="trend" data-kind="columns"></div></div>
    </section>

    <section class="card">
        <header><h2>On shift today</h2><a href="<?= url('admin/schedule.php') ?>">Schedule</a></header>
        <ul class="list">
            <?php foreach ($shifts as $s): ?><li><span><strong><?= e($s['who']) ?></strong><small><?= e($s['note']) ?></small></span><span><?= e($s['start']) ?>–<?= e($s['end']) ?></span></li><?php endforeach ?>
        </ul>
        <?php if (!$shifts): ?><p class="none">No shifts today.</p><?php endif ?>
    </section>

    <section class="card">
        <header><h2>Upcoming bookings<?php if ($waiting): ?> <span class="badge"><?= $waiting ?> new</span><?php endif ?></h2><a href="<?= url('admin/bookings.php') ?>">All bookings</a></header>
        <ul class="list">
            <?php foreach ($bookings as $b): ?><li><span><strong><?= e($b['name']) ?></strong><small><?= (int) $b['guests'] ?> guests · <?= $b['confirmed'] ? 'Confirmed' : 'Not confirmed' ?></small></span><span><?= e(date('j M', strtotime($b['date'])) . ' ' . $b['time']) ?></span></li><?php endforeach ?>
        </ul>
        <?php if (!$bookings): ?><p class="none">No upcoming bookings.</p><?php endif ?>
    </section>

    <section class="card">
        <header><h2>Menu</h2><a href="<?= url('admin/menu.php') ?>">Edit menu</a></header>
        <p><?= $items ?> items, <?= count($soldOut) ?> sold out.</p>
        <ul class="list">
            <?php foreach ($soldOut as $m): ?><li><strong><?= e($m['name']) ?></strong><a href="<?= url('admin/menu.php?edit=' . (int) $m['id']) ?>">Edit</a></li><?php endforeach ?>
        </ul>
    </section>
</div>

<script type="application/json" id="report"><?= json_encode(['trend' => $trend], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('assets/js/sales.js') ?>"></script>
<?php admin_end();
