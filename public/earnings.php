<?php
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_login();

$courierId = viewed_courier_id($user);
$period = chosen_period();
[$from, $to] = period_range($period);
$totals = summary($courierId, $from, $to);
$byPlatform = income_by_platform($courierId, $from, $to);

render_header('Earnings', 'earnings');
?>
<section class="section">
    <div class="container">
        <h1>Earnings</h1>
        <?php require __DIR__ . '/../templates/period_form.php'; ?>

        <div class="card-grid">
            <article class="card"><h2>Income</h2><p class="big"><?= money($totals['income']) ?></p></article>
            <article class="card"><h2>Per delivery hour</h2><p class="big"><?= money($totals['per_hour']) ?></p></article>
            <article class="card"><h2>Orders</h2><p class="big"><?= $totals['orders'] ?></p></article>
        </div>
        <p class="example-note">Per delivery hour = income ÷ total delivery time (<?= number_format($totals['hours'], 1) ?> h). Waiting time between orders is not counted.</p>

        <h2>By platform</h2>
        <?php if (!$byPlatform): ?>
            <p class="empty">No orders in this period.</p>
        <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Income by platform">
            <table>
                <thead><tr><th scope="col">Platform</th><th scope="col">Orders</th><th scope="col">Hours</th><th scope="col">Income</th></tr></thead>
                <tbody>
                <?php foreach ($byPlatform as $row): ?>
                    <tr><td><?= e($row['name']) ?></td><td><?= (int) $row['orders'] ?></td><td><?= number_format((float) $row['hours'], 1) ?></td><td><?= money($row['income']) ?></td></tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php endif ?>
    </div>
</section>
<?php render_footer(); ?>
