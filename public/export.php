<?php
// Download orders as CSV (a courier gets only their own).
require __DIR__ . '/../src/bootstrap.php';
$user = require_login();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="orders.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['platform', 'delivered_at', 'duration_min', 'distance_km', 'area', 'base_pay', 'bonus', 'tip', 'courier'], ',', '"', '');

/** Stops spreadsheet programs from running text that looks like a formula. */
$safe = fn (string $text) => preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;

foreach (find_orders(viewed_courier_id($user)) as $o) {
    fputcsv($out, [$o['platform'], substr($o['delivered_at'], 0, 16), $o['duration_min'], $o['distance_km'],
        $safe($o['area']), $o['base_pay'], $o['bonus'], $o['tip'], $safe($o['courier'])], ',', '"', '');
}
