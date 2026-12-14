<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('courier');
$order = find_order((int) input($_GET, 'id'), $user) ?? abort(404, 'That order does not exist.');

if (is_post()) {
    require_post_with_csrf();
    query('DELETE FROM orders WHERE id = ? AND user_id = ?', [$order['id'], $user['id']]);
    flash('Order deleted.');
    redirect('orders.php');
}

render_header('Delete order', 'orders');
$what = "the {$order['platform']} order from " . substr($order['delivered_at'], 0, 16);
$back = 'orders.php';
require __DIR__ . '/../templates/confirm_delete.php';
render_footer();
