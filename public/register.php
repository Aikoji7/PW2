<?php
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';

$errors = [];
$name = input($_POST, 'name');
$email = strtolower(input($_POST, 'email'));

if (is_post()) {
    require_post_with_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($name === '' || mb_strlen($name) > 80) {
        $errors['name'] = 'Required, at most 80 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors['email'] = 'Enter a valid e-mail address.';
    } elseif (query('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $errors['email'] = 'This e-mail is already registered.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors['password'] = 'Use 8 to 72 characters.';
    }

    if (!$errors) {
        // The role is fixed here, so nobody can register themselves as a manager.
        query("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'courier')",
            [$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        log_in((int) db()->lastInsertId());
        flash('Welcome! Your account is ready.');
        redirect('index.php');
    }
}

render_header('Create account');
?>
<section class="section">
    <div class="container narrow">
        <h1>Create a courier account</h1>
        <form method="post" class="form" novalidate>
            <?= csrf_field() ?>
            <?php
            text_field('name', 'Full name', $name, $errors, 'text', 'autocomplete="name" maxlength="80" required');
            text_field('email', 'E-mail', $email, $errors, 'email', 'autocomplete="email" required');
            text_field('password', 'Password (at least 8 characters)', '', $errors, 'password', 'autocomplete="new-password" required');
            ?>
            <button class="btn" type="submit">Create account</button>
        </form>
        <p>Already registered? <a href="login.php">Log in</a></p>
    </div>
</section>
<?php render_footer(); ?>
