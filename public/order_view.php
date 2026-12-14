<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_login();
$order = find_order((int) input($_GET, 'id'), $user) ?? abort(404, 'That order does not exist.');
render_header('Order details', 'orders');
?>
<section class="section">
    <div class="container narrow">
        <h1>Order details</h1>
        <div class="example">
            <dl class="example-list">
                <?php
                $rows = [
                    'Courier' => $order['courier'],
                    'Platform' => $order['platform'],
                    'Delivered' => substr($order['delivered_at'], 0, 16),
                    'Area' => $order['area'],
                    'Duration' => $order['duration_min'] . ' min',
                    'Distance' => $order['distance_km'] . ' km',
                    'Base pay' => money($order['base_pay']),
                    $order['bonus_label'] => money($order['bonus']),
                    'Tip' => money($order['tip']),
                ];
                foreach ($rows as $label => $value): ?>
                <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
                <?php endforeach ?>
                <div class="example-total"><dt>Total</dt><dd><?= money($order['total']) ?></dd></div>
            </dl>
        </div>
        <p class="toolbar"><a href="orders.php">Back to orders</a></p>
    </div>
</section>
<?php render_footer(); ?>
