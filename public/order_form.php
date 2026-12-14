<?php
// Create (no id) and update (with id) an order.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_role('courier');

$id = (int) input($_GET, 'id') ?: null;
$data = array_fill_keys(ORDER_FIELDS, '');
$data = ['delivered_at' => date('Y-m-d\TH:i'), 'bonus' => '0', 'tip' => '0'] + $data;

if ($id !== null) {
    $order = find_order($id, $user) ?? abort(404, 'That order does not exist.');
    foreach (ORDER_FIELDS as $field) {
        $data[$field] = (string) $order[$field];
    }
    $data['delivered_at'] = str_replace(' ', 'T', substr($order['delivered_at'], 0, 16));
}

$errors = [];
if (is_post()) {
    require_post_with_csrf();
    foreach (ORDER_FIELDS as $field) {
        $data[$field] = input($_POST, $field);
    }
    $errors = validate_order($data);
    if (!$errors) {
        save_order($data, (int) $user['id'], $id);
        flash($id === null ? 'Order added.' : 'Order updated.');
        redirect('orders.php');
    }
}

$title = $id === null ? 'Log an order' : 'Edit order';
render_header($title, 'orders');
?>
<section class="section">
    <div class="container narrow">
        <h1><?= $title ?></h1>
        <?php if ($errors): ?><p class="flash flash-error" role="alert">Please fix the highlighted fields.</p><?php endif ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <?php
            select_field('platform_id', 'Platform', array_column(platforms(), 'name', 'id'), $data['platform_id'], $errors);
            text_field('delivered_at', 'Delivered at', $data['delivered_at'], $errors, 'datetime-local', 'required');
            text_field('duration_min', 'Duration (minutes)', $data['duration_min'], $errors, 'number', 'min="1" max="600" required');
            text_field('distance_km', 'Distance (km)', $data['distance_km'], $errors, 'number', 'min="0" max="200" step="0.01" required');
            text_field('area', 'Delivery area', $data['area'], $errors, 'text', 'maxlength="60" required');
            text_field('base_pay', 'Base pay (€)', $data['base_pay'], $errors, 'number', 'min="0" max="1000" step="0.01" required');
            text_field('bonus', 'Bonus (€): Wolt distance bonus or Bolt surge', $data['bonus'], $errors, 'number', 'min="0" max="1000" step="0.01" required');
            text_field('tip', 'Tip (€)', $data['tip'], $errors, 'number', 'min="0" max="1000" step="0.01" required');
            ?>
            <button class="btn" type="submit">Save order</button>
            <a href="orders.php">Cancel</a>
        </form>
    </div>
</section>
<?php render_footer(); ?>
