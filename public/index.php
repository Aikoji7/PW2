<?php
require __DIR__ . '/../src/bootstrap.php';
$user = current_user();
$isManager = $user && $user['role'] === 'manager';
render_header('Home', 'index');
?>
<section class="hero">
    <div class="container">
        <p class="eyebrow">For Wolt and Bolt couriers</p>
        <h1><?= $user ? 'Hello, ' . e($user['name']) . '.' : 'Know what you really earn.' ?></h1>
        <p class="lead">
            Log every delivery, see your income by hour, week and month,
            and subtract costs like bike rental to get your real profit.
        </p>
        <div class="hero-actions">
            <?php if ($isManager): ?>
                <a class="btn btn-light" href="couriers.php">See all couriers</a>
                <a class="btn btn-outline" href="earnings.php">Team earnings</a>
            <?php elseif ($user): ?>
                <a class="btn btn-light" href="order_form.php">Log an order</a>
                <a class="btn btn-outline" href="earnings.php">See my earnings</a>
            <?php else: ?>
                <a class="btn btn-light" href="register.php">Create a courier account</a>
                <a class="btn btn-outline" href="login.php">Log in</a>
            <?php endif ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2>What you can do</h2>
        <div class="card-grid">
            <article class="card">
                <h3>Log orders</h3>
                <p>Add each order as you finish it, with base pay, bonus and tip from Wolt or Bolt.</p>
            </article>
            <article class="card">
                <h3>Track income</h3>
                <p>See what you made per delivery hour, per week and per month, split by platform.</p>
            </article>
            <article class="card">
                <h3>See real profit</h3>
                <p>Add costs such as bike rental and see what is left after paying for them.</p>
            </article>
        </div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <h2>How it works</h2>
        <ol class="steps">
            <li><span class="step-title">Add your orders</span><span>Pick Wolt or Bolt and enter the order details.</span></li>
            <li><span class="step-title">Add your costs</span><span>Enter your weekly bike rental or other costs.</span></li>
            <li><span class="step-title">Check your profit</span><span>Open the summary for any week or month.</span></li>
        </ol>
    </div>
</section>
<?php render_footer(); ?>
