<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

const SUM_SALES = 'cash + qris + card + transfer';

$today = date('Y-m-d');
$error = '';
if (is_post()) {
    csrf_check();
    $date = min(valid_date($_POST['date'] ?? null, $today), $today);
    if (post('action') === 'delete') {
        q('DELETE FROM daily_sales WHERE date = ?', [$date]);
        flash('Report of ' . format_date($date) . ' deleted.');
        redirect('admin/sales.php');
    }
    $row = [];
    foreach ([...array_keys(PAYMENTS), 'transactions'] as $k) {
        $v = post($k) === '' ? '0' : post($k);
        if (!ctype_digit($v) || strlen($v) > 12) { $error = 'Use digits only, for example 1500000.'; break; }
        $row[$k] = (int) $v;
    }
    if (!$error && !array_sum(array_intersect_key($row, PAYMENTS))) $error = 'Enter the sales of at least one payment method.';
    if (!$error) {
        // One report per day: saving the same date again replaces it.
        q('INSERT OR REPLACE INTO daily_sales (date, cash, qris, card, transfer, transactions, note) VALUES (?,?,?,?,?,?,?)',
            [$date, ...array_values($row), mb_substr(post('note'), 0, 200)]);
        flash('Report of ' . format_date($date) . ' saved.');
        redirect('admin/sales.php');
    }
}

// The form holds the saved figures of the day being entered or corrected.
$day = min(valid_date($_POST['date'] ?? $_GET['day'] ?? null, $today), $today);
$form = $error ? $_POST : (q('SELECT * FROM daily_sales WHERE date = ?', [$day])->fetch() ?: []);
$field = fn(string $k) => e(is_scalar($form[$k] ?? null) && $form[$k] !== 0 ? (string) $form[$k] : '');

$ranges = [
    '7d' => ['7 days', date('Y-m-d', strtotime('-6 days'))],
    '30d' => ['30 days', date('Y-m-d', strtotime('-29 days'))],
    'month' => ['This month', date('Y-m-01')],
];
$range = is_string($_GET['range'] ?? null) && isset($ranges[$_GET['range']]) ? $_GET['range'] : '7d';
$from = $ranges[$range][1];
$to = $today;
if (isset($_GET['from'])) {
    $range = '';
    $to = valid_date($_GET['to'] ?? null, $today);
    $from = valid_date($_GET['from'], $to);
    if ($from > $to) [$from, $to] = [$to, $from];
    // A year at most, so the daily table stays readable.
    $from = max($from, (new DateTime($to))->modify('-365 days')->format('Y-m-d'));
}
$span = [$from, $to];

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"sales-$from-to-$to.csv\"");
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Date', ...array_values(PAYMENTS), 'Total sales', 'Transactions', 'Note'], ',', '"', '');
    foreach (q('SELECT * FROM daily_sales WHERE date BETWEEN ? AND ? ORDER BY date', $span) as $r) {
        $sum = $r['cash'] + $r['qris'] + $r['card'] + $r['transfer'];
        // A leading = + - @ would be run as a formula by spreadsheets.
        $note = preg_match('/^[=+\-@\t\r]/', $r['note']) ? "'" . $r['note'] : $r['note'];
        fputcsv($out, [$r['date'], $r['cash'], $r['qris'], $r['card'], $r['transfer'], $sum, $r['transactions'], $note], ',', '"', '');
    }
    exit;
}

$days = (int) (new DateTime($from))->diff(new DateTime($to))->days + 1;
$before = [(new DateTime($from))->modify("-$days days")->format('Y-m-d'), (new DateTime($from))->modify('-1 day')->format('Y-m-d')];

function totals(array $span): array
{
    [$sales, $count] = q('SELECT COALESCE(SUM(' . SUM_SALES . '), 0), COALESCE(SUM(transactions), 0) FROM daily_sales WHERE date BETWEEN ? AND ?', $span)->fetch(PDO::FETCH_NUM);
    // The average only counts days that have a transaction count.
    $counted = q('SELECT COALESCE(SUM(' . SUM_SALES . '), 0) FROM daily_sales WHERE transactions > 0 AND date BETWEEN ? AND ?', $span)->fetchColumn();
    $spent = q('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE date BETWEEN ? AND ?', $span)->fetchColumn();
    return ['Sales' => (int) $sales, 'Expenses' => (int) $spent, 'Profit' => $sales - $spent,
        'Transactions' => (int) $count, 'Average sale' => $count ? (int) round($counted / $count) : 0];
}
$now = totals($span);
$prev = totals($before);
$money = ['Sales', 'Expenses', 'Profit', 'Average sale'];

$rows = fn(string $sql) => q($sql, $span)->fetchAll();

// Trend: days up to three months, months beyond that.
$unit = $days <= 92 ? 'day' : 'month';
$key = $unit === 'day' ? 'date' : 'substr(date, 1, 7)';
$found = [];
foreach ($rows("SELECT $key k, SUM(" . SUM_SALES . ") money FROM daily_sales WHERE date BETWEEN ? AND ? GROUP BY k") as $r) $found[$r['k']] = (int) $r['money'];
$trend = [];
for ($d = new DateTime($unit === 'month' ? substr($from, 0, 7) . '-01' : $from); $d->format('Y-m-d') <= $to; $d->modify("+1 $unit")) {
    $k = $d->format($unit === 'day' ? 'Y-m-d' : 'Y-m');
    $p = ['label' => $d->format($unit === 'day' ? 'j M' : 'M y'), 'full' => $d->format($unit === 'day' ? 'D, j M Y' : 'F Y'), 'money' => $found[$k] ?? 0];
    if ($unit === 'day') $p['href'] = url('admin/sales.php?day=' . $k);
    $trend[] = $p;
}

$payments = [];
foreach (PAYMENTS as $column => $label) {
    $sum = (int) q("SELECT COALESCE(SUM($column), 0) FROM daily_sales WHERE date BETWEEN ? AND ?", $span)->fetchColumn();
    if ($sum) $payments[] = ['label' => $label, 'money' => $sum];
}
$spending = array_map(fn($r) => ['label' => $r['category'], 'money' => (int) $r['money']],
    $rows('SELECT category, SUM(amount) money FROM expenses WHERE date BETWEEN ? AND ? GROUP BY category ORDER BY money DESC'));
$data = ['trend' => $trend, 'payment' => $payments, 'expense' => $spending];

$daily = $rows('SELECT date, SUM(sales) sales, SUM(spent) spent, SUM(n) n, SUM(reported) reported, MAX(note) note FROM (
    SELECT date, ' . SUM_SALES . ' sales, 0 spent, transactions n, 1 reported, note FROM daily_sales
    UNION ALL SELECT date, 0, amount, 0, 0, \'\' FROM expenses
) WHERE date BETWEEN ? AND ? GROUP BY date ORDER BY date DESC');

admin_start('Daily report', 'sales');
show_error($error);
?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <h2><?= $day === $today ? "Today's sales" : 'Sales of ' . e(format_date($day)) ?></h2>
    <div class="cols">
        <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" required max="<?= $today ?>" value="<?= e($day) ?>" data-day="<?= url('admin/sales.php?day=') ?>"></div>
        <?php foreach (PAYMENTS as $k => $label): ?>
            <div class="field"><label for="<?= $k ?>"><?= e($label) ?> (Rp)</label><input type="number" id="<?= $k ?>" name="<?= $k ?>" min="0" step="1" inputmode="numeric" value="<?= $field($k) ?>"></div>
        <?php endforeach ?>
        <div class="field"><label for="transactions">Transactions (optional)</label><input type="number" id="transactions" name="transactions" min="0" step="1" inputmode="numeric" value="<?= $field('transactions') ?>"></div>
    </div>
    <div class="field"><label for="note">Note (optional)</label><input id="note" name="note" maxlength="200" value="<?= $field('note') ?>"></div>
    <button class="btn">Save report</button>
</form>
<div class="filters">
    <nav class="seg" aria-label="Period">
        <?php foreach ($ranges as $k => [$label]): ?><a href="<?= url("admin/sales.php?range=$k") ?>"<?= $range === $k ? ' aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach ?>
    </nav>
    <form method="get">
        <input type="date" name="from" value="<?= e($from) ?>" max="<?= $today ?>" aria-label="From date">
        <input type="date" name="to" value="<?= e($to) ?>" max="<?= $today ?>" aria-label="To date">
        <button class="btn plain">Apply</button>
    </form>
</div>
<p class="hint period"><?= e(format_date($from)) ?><?= $from === $to ? '' : ' – ' . e(format_date($to)) ?>, compared with the <?= $days ?> day<?= $days > 1 ? 's' : '' ?> before.</p>

<div class="kpis">
    <?php foreach ($now as $label => $value):
        $old = $prev[$label];
        $change = $old ? (int) round(($value - $old) / abs($old) * 100) : null;
        // More spending is not good news.
        $good = $change !== null && $change !== 0 && ($label === 'Expenses' ? $change < 0 : $change > 0); ?>
        <div>
            <span><?= $label ?></span>
            <strong><?= $value < 0 ? '−' : '' ?><?= in_array($label, $money, true) ? rupiah((int) abs($value)) : number_format(abs($value), 0, ',', '.') ?></strong>
            <small class="<?= $change ? ($good ? 'up' : 'down') : '' ?>"><?= $change === null ? 'No earlier data' : ($change > 0 ? '▲ ' : ($change < 0 ? '▼ ' : '')) . abs($change) . '%' ?></small>
        </div>
    <?php endforeach ?>
</div>

<div class="charts">
    <section class="card wide"><h2>Sales per <?= $unit ?></h2><div data-chart="trend" data-kind="columns"></div></section>
    <section class="card"><h2>Payment methods</h2><div data-chart="payment" data-kind="bars"></div></section>
    <section class="card"><h2>Expenses by category</h2><div data-chart="expense" data-kind="bars"></div></section>
</div>
<noscript><p class="card">Turn on JavaScript to see the charts. The tables below have the same figures.</p></noscript>

<h2 class="section">Day by day</h2>
<div class="table"><table>
    <thead><tr><th>Date</th><th class="num">Transactions</th><th class="num">Sales</th><th class="num">Expenses</th><th class="num">Profit</th><th>Note</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($daily as $d): $profit = $d['sales'] - $d['spent']; ?>
        <tr>
            <td><?= e(format_date($d['date'])) ?></td><td class="num"><?= (int) $d['n'] ?: '—' ?></td>
            <td class="num"><?= $d['reported'] ? rupiah((int) $d['sales']) : '—' ?></td><td class="num"><?= rupiah((int) $d['spent']) ?></td>
            <td class="num"><?= ($profit < 0 ? '−' : '') . rupiah((int) abs($profit)) ?></td>
            <td><?= e($d['note'] ?: '—') ?></td>
            <td class="ops"><a href="<?= url('admin/sales.php?day=' . $d['date']) ?>"><?= $d['reported'] ? 'Edit' : 'Add sales' ?></a>
                <?php if ($d['reported']): ?><form method="post" data-confirm="Delete the report of <?= e(format_date($d['date'])) ?>?"><?= csrf_field() ?><input type="hidden" name="date" value="<?= e($d['date']) ?>"><button name="action" value="delete" class="link danger">Delete</button></form><?php endif ?></td>
        </tr>
    <?php endforeach ?>
    <?php if (!$daily): ?><tr><td colspan="7">Nothing recorded in this period.</td></tr><?php endif ?>
    </tbody>
</table></div>
<p class="actions"><a class="btn plain" href="<?= url('admin/sales.php?from=' . $from . '&to=' . $to . '&export=csv') ?>">Download CSV</a></p>

<script type="application/json" id="report"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= asset('assets/js/sales.js') ?>"></script>
<?php admin_end();
