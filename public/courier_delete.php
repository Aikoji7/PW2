<?php
require __DIR__ . '/../src/bootstrap.php';
require_role('manager');

$courier = query("SELECT id, name FROM users WHERE id = ? AND role = 'courier'", [(int) input($_GET, 'id')])
    ->fetch() ?: abort(404, 'That courier does not exist.');

if (is_post()) {
    require_post_with_csrf();
    query("DELETE FROM users WHERE id = ? AND role = 'courier'", [$courier['id']]); // orders and costs cascade
    flash('Courier deleted.');
    redirect('couriers.php');
}

render_header('Delete courier', 'couriers');
$what = "{$courier['name']} together with all of their orders and costs";
$back = 'couriers.php';
require __DIR__ . '/../templates/confirm_delete.php';
render_footer();
