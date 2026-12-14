<?php
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../templates/fields.php';

$error = '';
$email = strtolower(input($_POST, 'email'));

if (is_post()) {
    require_post_with_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $account = query('SELECT id, password_hash FROM users WHERE email = ? AND is_active = 1', [$email])->fetch();

    if ($account && password_verify($password, $account['password_hash'])) {
        log_in((int) $account['id']);
        flash('You are logged in.');
        redirect('index.php');
    }
    $error = 'Wrong e-mail or password.'; // same message for both, so e-mails are not revealed
    error_log('Failed login attempt');
}

render_header('Log in');
?>
<section class="section">
    <div class="container narrow">
        <h1>Log in</h1>
        <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <?php
            text_field('email', 'E-mail', $email, [], 'email', 'autocomplete="email" required');
            text_field('password', 'Password', '', [], 'password', 'autocomplete="current-password" required');
            ?>
            <button class="btn" type="submit">Log in</button>
        </form>
        <p>New courier? <a href="register.php">Create an account</a></p>
    </div>
</section>
<?php render_footer(); ?>
