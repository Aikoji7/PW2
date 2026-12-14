<?php
// Profit summary. This page is also the print-friendly report (see @media print).
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_login();

$courierId = viewed_courier_id($user);
$period = chosen_period();
[$from, $to] = period_range($period);
$totals = summary($courierId, $from, $to);
$costRows = costs_by_category($courierId, $from, $to);

$who = $user['role'] === 'courier' ? $user['name'] : (couriers()[$courierId] ?? 'All couriers');

render_header('Profit', 'profit');
?>
<section class="section">
    <div class="container narrow">
        <h1>Profit report</h1>
        <?php require __DIR__ . '/../templates/period_form.php'; ?>
        <p><?= e($who) ?>. Generated <?= date('Y-m-d H:i') ?>.</p>

        <div class="example">
            <dl class="example-list">
                <div><dt>Income from <?= $totals['orders'] ?> orders</dt><dd><?= money($totals['income']) ?></dd></div>
                <?php foreach ($costRows as $row): ?>
                <div><dt><?= e($row['name']) ?></dt><dd><?= money(-$row['amount']) ?></dd></div>
                <?php endforeach ?>
                <div class="example-total"><dt>Profit</dt><dd><?= money($totals['profit']) ?></dd></div>
            </dl>
        </div>
        <p class="example-note">Profit = order income − costs dated inside this period.</p>
        <p class="toolbar no-print"><button class="btn" type="button" id="print">Print report</button></p>
    </div>
</section>
<?php render_footer(); ?>
