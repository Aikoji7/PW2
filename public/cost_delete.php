<?php
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('courier');
$cost = query('SELECT * FROM costs WHERE id = ? AND user_id = ?', [(int) input($_GET, 'id'), $user['id']])->fetch()
    ?: abort(404, 'That cost does not exist.');

if (is_post()) {
    require_post_with_csrf();
    query('DELETE FROM costs WHERE id = ? AND user_id = ?', [$cost['id'], $user['id']]);
    flash('Cost deleted.');
    redirect('costs.php');
}

render_header('Delete cost', 'costs');
$what = 'the cost of ' . money($cost['amount']) . ' from ' . $cost['spent_on'];
$back = 'costs.php';
require __DIR__ . '/../templates/confirm_delete.php';
render_footer();
