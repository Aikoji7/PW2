<?php
// List, create, update and delete the courier's own costs.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
$user = require_role('courier');

$id = (int) input($_GET, 'id') ?: null;
$data = ['category_id' => '', 'spent_on' => date('Y-m-d'), 'amount' => '', 'note' => ''];

if ($id !== null) {
    $cost = query('SELECT * FROM costs WHERE id = ? AND user_id = ?', [$id, $user['id']])->fetch()
        ?: abort(404, 'That cost does not exist.');
    foreach (COST_FIELDS as $field) {
        $data[$field] = (string) $cost[$field];
    }
}

$errors = [];
if (is_post()) {
    require_post_with_csrf();
    foreach (COST_FIELDS as $field) {
        $data[$field] = input($_POST, $field);
    }
    $errors = validate_cost($data);
    if (!$errors) {
        save_cost($data, (int) $user['id'], $id);
        flash($id === null ? 'Cost added.' : 'Cost updated.');
        redirect('costs.php');
    }
}

$costs = find_costs((int) $user['id']);
render_header('Costs', 'costs');
?>
<section class="section">
    <div class="container narrow">
        <h1><?= $id === null ? 'Costs' : 'Edit cost' ?></h1>
        <?php if ($errors): ?><p class="flash flash-error" role="alert">Please fix the highlighted fields.</p><?php endif ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <?php
            select_field('category_id', 'Category', cost_categories(), $data['category_id'], $errors);
            text_field('spent_on', 'Date', $data['spent_on'], $errors, 'date', 'required');
            text_field('amount', 'Amount (€)', $data['amount'], $errors, 'number', 'min="0.01" max="5000" step="0.01" required');
            text_field('note', 'Note (optional)', $data['note'], $errors, 'text', 'maxlength="120"');
            ?>
            <button class="btn" type="submit"><?= $id === null ? 'Add cost' : 'Save changes' ?></button>
            <?php if ($id !== null): ?><a href="costs.php">Cancel</a><?php endif ?>
        </form>

        <h2>Your costs</h2>
        <?php if (!$costs): ?>
            <p class="empty">No costs yet. Add your bike rental above.</p>
        <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Costs table">
            <table>
                <thead><tr><th scope="col">Date</th><th scope="col">Category</th><th scope="col">Note</th><th scope="col">Amount</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($costs as $row): ?>
                    <tr>
                        <td><?= e($row['spent_on']) ?></td>
                        <td><?= e($row['category']) ?></td>
                        <td><?= e($row['note']) ?></td>
                        <td><?= money($row['amount']) ?></td>
                        <td class="actions">
                            <a href="costs.php?id=<?= (int) $row['id'] ?>">Edit</a>
                            <a href="cost_delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php endif ?>
    </div>
</section>
<?php render_footer(); ?>
