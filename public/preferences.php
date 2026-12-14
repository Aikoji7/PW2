<?php
// Stores one non-sensitive preference in a cookie: week or month view, for 90 days.
require __DIR__ . '/../src/bootstrap.php';
require_login();
require_post_with_csrf();

$period = input($_POST, 'period') === 'month' ? 'month' : 'week';
setcookie('period', $period, [
    'expires' => time() + 90 * 24 * 3600,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
flash("Saved: you will see the $period view by default.");
redirect('earnings.php');
