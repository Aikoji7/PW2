<?php /** @var array $orders  @var array $user */ ?>
<?php if (!$orders): ?>
    <p class="empty">No orders match. Change the filters or log a new order.</p>
<?php else: ?>
    <p><?= count($orders) ?> orders, <strong><?= money(array_sum(array_column($orders, 'total'))) ?></strong> in total.</p>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Orders table">
        <table>
            <thead>
                <tr>
                    <th scope="col">Delivered</th>
                    <?php if ($user['role'] === 'manager'): ?><th scope="col">Courier</th><?php endif ?>
                    <th scope="col">Platform</th>
                    <th scope="col">Area</th>
                    <th scope="col">Total</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?= e(substr($order['delivered_at'], 0, 16)) ?></td>
                    <?php if ($user['role'] === 'manager'): ?><td><?= e($order['courier']) ?></td><?php endif ?>
                    <td><?= e($order['platform']) ?></td>
                    <td><?= e($order['area']) ?></td>
                    <td><?= money($order['total']) ?></td>
                    <td class="actions">
                        <a href="order_view.php?id=<?= (int) $order['id'] ?>">View</a>
                        <?php if ($user['role'] === 'courier'): ?>
                        <a href="order_form.php?id=<?= (int) $order['id'] ?>">Edit</a>
                        <a href="order_delete.php?id=<?= (int) $order['id'] ?>">Delete</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
