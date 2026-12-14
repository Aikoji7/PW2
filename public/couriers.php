<?php
// Manager overview: every courier with this week's or month's numbers.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_role('manager');

$period = chosen_period();
[$from, $to] = period_range($period);
$list = query("SELECT id, name, email, is_active FROM users WHERE role = 'courier' ORDER BY name")->fetchAll();

render_header('Couriers', 'couriers');
?>
<section class="section">
    <div class="container">
        <h1>Couriers</h1>
        <p class="toolbar"><a href="categories.php">Manage cost categories</a></p>
        <form method="get" class="filters">
            <?php
            select_field('period', 'Period', ['week' => 'Week', 'month' => 'Month'], $period);
            text_field('date', 'Any day in it', $from, [], 'date');
            ?>
            <button class="btn" type="submit">Show</button>
        </form>
        <p><strong><?= e($from) ?></strong> to <strong><?= e($to) ?></strong></p>

        <?php if (!$list): ?>
            <p class="empty">No couriers have registered yet.</p>
        <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Couriers table">
            <table>
                <thead><tr><th scope="col">Courier</th><th scope="col">Status</th><th scope="col">Orders</th><th scope="col">Income</th><th scope="col">Costs</th><th scope="col">Profit</th><th scope="col">Per hour</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($list as $courier):
                    $totals = summary((int) $courier['id'], $from, $to);
                    $link = 'courier=' . (int) $courier['id'] . '&period=' . $period . '&date=' . $from; ?>
                    <tr>
                        <td><?= e($courier['name']) ?><br><small><?= e($courier['email']) ?></small></td>
                        <td><?= $courier['is_active'] ? 'Active' : 'Deactivated' ?></td>
                        <td><?= $totals['orders'] ?></td>
                        <td><?= money($totals['income']) ?></td>
                        <td><?= money($totals['costs']) ?></td>
                        <td><?= money($totals['profit']) ?></td>
                        <td><?= money($totals['per_hour']) ?></td>
                        <td class="actions">
                            <a href="profit.php?<?= e($link) ?>">Report</a>
                            <a href="orders.php?courier=<?= (int) $courier['id'] ?>">Orders</a>
                            <a href="courier_edit.php?id=<?= (int) $courier['id'] ?>">Edit</a>
                            <a href="courier_delete.php?id=<?= (int) $courier['id'] ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php endif ?>
    </div>
</section>
<?php render_footer(); ?>
