<?php
// Adds demo accounts with sample data. Run from the command line: php database/seed.php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../src/db.php';

$pdo = db();
if ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    exit("Users already exist. Re-import schema.sql first to reset.\n");
}

$hash = password_hash('Demo1234!', PASSWORD_DEFAULT);
$addUser = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
$addOrder = $pdo->prepare('INSERT INTO orders
    (user_id, platform_id, delivered_at, duration_min, distance_km, area, base_pay, bonus, tip)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$addCost = $pdo->prepare('INSERT INTO costs (user_id, category_id, spent_on, amount, note) VALUES (?, ?, ?, ?, ?)');

$addUser->execute(['Demo Manager', 'manager@example.com', $hash, 'manager']);

$areas = ['Old Town', 'Naujamiestis', 'Šilainiai', 'Žaliakalnis', 'Centras'];
$couriers = ['Anna Demo' => 'anna@example.com', 'Ben Demo' => 'ben@example.com'];
mt_srand(1); // same demo data every time

foreach ($couriers as $name => $email) {
    $addUser->execute([$name, $email, $hash, 'courier']);
    $userId = (int) $pdo->lastInsertId();

    for ($daysAgo = 27; $daysAgo >= 0; $daysAgo--) {
        $day = date('Y-m-d', strtotime("-$daysAgo days"));
        for ($i = mt_rand(0, 4); $i > 0; $i--) {
            $km = mt_rand(8, 60) / 10;
            $addOrder->execute([
                $userId,
                mt_rand(1, 2),
                sprintf('%s %02d:%02d:00', $day, mt_rand(11, 21), mt_rand(0, 59)),
                mt_rand(12, 40),
                $km,
                $areas[mt_rand(0, count($areas) - 1)],
                round(2 + $km * 0.4, 2),
                mt_rand(0, 3) === 0 ? mt_rand(50, 150) / 100 : 0,
                mt_rand(0, 4) === 0 ? mt_rand(50, 300) / 100 : 0,
            ]);
        }
        if ($daysAgo % 7 === 0) {
            $addCost->execute([$userId, 1, $day, 35, 'Weekly rental']);
        }
    }
}

echo "Demo data created. Password for all demo accounts: Demo1234!\n";
echo "manager@example.com, anna@example.com, ben@example.com\n";
