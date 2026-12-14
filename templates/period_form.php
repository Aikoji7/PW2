<?php /** @var array $user  @var string $period  @var string $from  @var string $to  @var ?int $courierId */ ?>
<form method="get" class="filters no-print">
    <?php
    if ($user['role'] === 'manager') {
        select_field('courier', 'Courier', couriers(), (string) $courierId, [], 'All couriers');
    }
    select_field('period', 'Period', ['week' => 'Week', 'month' => 'Month'], $period);
    text_field('date', 'Any day in it', $from, [], 'date');
    ?>
    <button class="btn" type="submit">Show</button>
</form>
<form method="post" action="preferences.php" class="no-print inline">
    <?= csrf_field() ?>
    <input type="hidden" name="period" value="<?= e($period) ?>">
    <button class="link-button" type="submit">Remember “<?= e($period) ?>” as my default view</button>
</form>
<p><strong><?= e($from) ?></strong> to <strong><?= e($to) ?></strong></p>
