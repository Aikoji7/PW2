<?php
// Manager: create, rename and delete cost categories.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';
require_role('manager');

$categories = cost_categories();
$id = (int) input($_GET, 'id') ?: null;
if ($id !== null && !isset($categories[$id])) {
    abort(404, 'That category does not exist.');
}
$name = $id !== null ? $categories[$id] : '';
$errors = [];

if (is_post()) {
    require_post_with_csrf();
    if (input($_POST, 'action') === 'delete') {
        $target = (int) input($_POST, 'category');
        if (query('SELECT 1 FROM costs WHERE category_id = ? LIMIT 1', [$target])->fetch()) {
            flash('Not deleted: couriers have costs in that category.');
        } else {
            query('DELETE FROM cost_categories WHERE id = ?', [$target]);
            flash('Category deleted.');
        }
        redirect('categories.php');
    }

    $name = input($_POST, 'name');
    if ($name === '' || mb_strlen($name) > 40) {
        $errors['name'] = 'Required, at most 40 characters.';
    } elseif (query('SELECT 1 FROM cost_categories WHERE name = ? AND id <> ?', [$name, $id ?? 0])->fetch()) {
        $errors['name'] = 'That category already exists.';
    } else {
        if ($id === null) {
            query('INSERT INTO cost_categories (name) VALUES (?)', [$name]);
        } else {
            query('UPDATE cost_categories SET name = ? WHERE id = ?', [$name, $id]);
        }
        flash('Category saved.');
        redirect('categories.php');
    }
}

// Deleting needs a second, confirming step.
$confirm = (int) input($_GET, 'delete');

render_header('Cost categories', 'couriers');
?>
<section class="section">
    <div class="container narrow">
        <h1>Cost categories</h1>

        <?php if (isset($categories[$confirm])): ?>
        <form method="post" class="flash toolbar">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="category" value="<?= $confirm ?>">
            <span>Delete “<?= e($categories[$confirm]) ?>”?</span>
            <button class="btn btn-small" type="submit">Yes, delete</button>
            <a href="categories.php">Cancel</a>
        </form>
        <?php endif ?>

        <form method="post" class="form">
            <?= csrf_field() ?>
            <?php text_field('name', $id === null ? 'New category' : 'Rename category', $name, $errors, 'text', 'maxlength="40" required'); ?>
            <button class="btn" type="submit">Save</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">Category</th><th scope="col">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $categoryId => $categoryName): ?>
                    <tr>
                        <td><?= e($categoryName) ?></td>
                        <td class="actions">
                            <a href="categories.php?id=<?= (int) $categoryId ?>">Rename</a>
                            <a href="categories.php?delete=<?= (int) $categoryId ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php render_footer(); ?>
