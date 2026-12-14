<?php
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
require_role('manager');

$courier = query("SELECT id, name, is_active FROM users WHERE id = ? AND role = 'courier'", [(int) input($_GET, 'id')])
    ->fetch() ?: abort(404, 'That courier does not exist.');

$errors = [];
$name = $courier['name'];
$active = (string) $courier['is_active'];

if (is_post()) {
    require_post_with_csrf();
    $name = input($_POST, 'name');
    $active = input($_POST, 'is_active');
    if ($name === '' || mb_strlen($name) > 80) {
        $errors['name'] = 'Required, at most 80 characters.';
    }
    if (!in_array($active, ['0', '1'], true)) {
        $errors['is_active'] = 'Choose a status.';
    }
    if (!$errors) {
        query('UPDATE users SET name = ?, is_active = ? WHERE id = ?', [$name, $active, $courier['id']]);
        flash('Courier updated.');
        redirect('couriers.php');
    }
}

render_header('Edit courier', 'couriers');
?>
<section class="section">
    <div class="container narrow">
        <h1>Edit courier</h1>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <?php
            text_field('name', 'Full name', $name, $errors, 'text', 'maxlength="80" required');
            select_field('is_active', 'Status', ['1' => 'Active', '0' => 'Deactivated (cannot log in)'], $active, $errors);
            ?>
            <button class="btn" type="submit">Save</button>
            <a href="couriers.php">Cancel</a>
        </form>
    </div>
</section>
<?php render_footer(); ?>
