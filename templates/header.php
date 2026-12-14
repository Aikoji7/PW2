<?php
/** @var string $title  @var string $current  @var ?array $user */
$links = ['index' => 'Home', 'orders' => 'Orders'];
if ($user && $user['role'] === 'manager') {
    $links['couriers'] = 'Couriers';
} else {
    $links['costs'] = 'Costs';
}
$links += ['earnings' => 'Earnings', 'profit' => 'Profit'];
$message = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Courier Ledger</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="index.php">Courier Ledger</a>

            <nav class="main-nav" aria-label="Main">
                <ul>
                    <?php foreach ($links as $page => $label): ?>
                    <li><a href="<?= $page ?>.php"<?= $current === $page ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
                    <?php endforeach ?>
                </ul>
            </nav>

            <?php if ($user): ?>
            <form method="post" action="logout.php">
                <?= csrf_field() ?>
                <button class="btn btn-small" type="submit">Log out</button>
            </form>
            <?php else: ?>
            <a class="btn btn-small" href="login.php">Log in</a>
            <?php endif ?>
        </div>
    </header>

    <main id="main">
    <?php if ($message): ?>
        <div class="container"><p class="flash" role="status"><?= e($message) ?></p></div>
    <?php endif ?>
