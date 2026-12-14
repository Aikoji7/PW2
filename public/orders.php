<?php
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_login();

$filter = [];
foreach (['platform', 'from', 'to', 'area'] as $key) {
    $filter[$key] = input($_GET, $key);
}
$courierId = viewed_courier_id($user);
$orders = find_orders($courierId, $filter);

// app.js asks for just the results while the user changes filters.
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
    require __DIR__ . '/../templates/order_table.php';
    exit;
}

render_header('Orders', 'orders');
?>
<section class="section">
    <div class="container">
        <h1>Orders</h1>
        <?php if ($user['role'] === 'courier'): ?>
        <p class="toolbar">
            <a class="btn" href="order_form.php">Log an order</a>
            <a href="import.php">Import CSV</a>
            <a href="export.php">Export CSV</a>
        </p>
        <?php else: ?>
        <p class="toolbar"><a href="export.php">Export CSV</a></p>
        <?php endif ?>

        <form method="get" class="filters" id="order-filters">
            <?php
            if ($user['role'] === 'manager') {
                select_field('courier', 'Courier', couriers(), (string) $courierId, [], 'All couriers');
            }
            select_field('platform', 'Platform', array_column(platforms(), 'name', 'id'), $filter['platform'], [], 'All platforms');
            text_field('from', 'From', $filter['from'], [], 'date');
            text_field('to', 'To', $filter['to'], [], 'date');
            text_field('area', 'Area contains', $filter['area'], [], 'search', 'maxlength="60"');
            ?>
            <button class="btn" type="submit">Filter</button>
            <a href="orders.php">Clear</a>
        </form>

        <div id="results" aria-live="polite">
            <?php require __DIR__ . '/../templates/order_table.php'; ?>
        </div>
    </div>
</section>
<?php render_footer(); ?>
