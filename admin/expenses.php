<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/admin.php';
require_login();

const EXPENSE_TYPES = ['Ingredients', 'Pastry supplier', 'Packaging', 'Salary', 'Rent', 'Utilities', 'Equipment', 'Marketing', 'Other'];

$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');
$error = '';
if (is_post()) {
    csrf_check();
    if (post('action') === 'delete') {
        q('DELETE FROM expenses WHERE id = ?', [(int) post('id')]);
        flash('Expense deleted.');
        redirect('admin/expenses.php?month=' . $month);
    }
    $amount = post('amount');
    $type = post('category');
    if (!ctype_digit($amount) || (int) $amount < 1) {
        $error = 'Enter the amount as digits only, for example 150000.';
    } elseif (!in_array($type, EXPENSE_TYPES, true)) {
        $error = 'Choose a category.';
    } else {
        $date = valid_date($_POST['date'] ?? null, date('Y-m-d'));
        q('INSERT INTO expenses (date, category, note, amount) VALUES (?,?,?,?)', [$date, $type, mb_substr(post('note'), 0, 200), (int) $amount]);
        flash('Expense saved: ' . rupiah((int) $amount) . '.');
        redirect('admin/expenses.php?month=' . substr($date, 0, 7));
    }
}

$list = q('SELECT * FROM expenses WHERE date BETWEEN ? AND ? ORDER BY date DESC, id DESC', ["$month-01", "$month-31"])->fetchAll();

admin_start('Expenses', 'expenses');
show_error($error);
?>
<form method="post" action="<?= url('admin/expenses.php?month=' . $month) ?>" class="card">
    <?= csrf_field() ?>
    <div class="cols">
        <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" required value="<?= e(post('date') ?: date('Y-m-d')) ?>"></div>
        <div class="field"><label for="category">Category</label><select id="category" name="category"><?php foreach (EXPENSE_TYPES as $t): ?><option<?= post('category') === $t ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="amount">Amount (Rp)</label><input type="number" id="amount" name="amount" required min="1" step="1" inputmode="numeric" value="<?= e(post('amount')) ?>"></div>
    </div>
    <div class="field"><label for="note">Note</label><input id="note" name="note" maxlength="200" value="<?= e(post('note')) ?>" placeholder="Fresh milk, 12 litres"></div>
    <button class="btn">Add expense</button>
</form>

<form class="toolbar" method="get">
    <input type="month" name="month" value="<?= e($month) ?>" aria-label="Month">
    <button class="btn plain">Show month</button>
</form>
<p><strong><?= rupiah((int) array_sum(array_column($list, 'amount'))) ?></strong> spent this month shown.</p>
<div class="table"><table>
    <thead><tr><th>Date</th><th>Category</th><th>Note</th><th class="num">Amount</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($list as $x): ?>
        <tr>
            <td><?= e(format_date($x['date'])) ?></td>
            <td><?= e($x['category']) ?></td>
            <td><?= e($x['note'] ?: '—') ?></td>
            <td class="num"><?= rupiah((int) $x['amount']) ?></td>
            <td class="ops"><form method="post" action="<?= url('admin/expenses.php?month=' . $month) ?>" data-confirm="Delete this expense of <?= e(rupiah((int) $x['amount'])) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button name="action" value="delete" class="link danger">Delete</button></form></td>
        </tr>
    <?php endforeach ?>
    <?php if (!$list): ?><tr><td colspan="5">No expenses in this month.</td></tr><?php endif ?>
    </tbody>
</table></div>
<?php admin_end();
