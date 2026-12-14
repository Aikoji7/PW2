<?php
declare(strict_types=1);

/** Reads the user from the database on each request, so deactivation works immediately. */
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $user = query('SELECT id, name, email, role FROM users WHERE id = ? AND is_active = 1', [$_SESSION['user_id']])
                ->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        abort(403, "Only a $role can open this page.");
    }
    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true); // protects against session fixation
    $_SESSION = ['user_id' => $userId];
}

/**
 * Whose data should be shown?
 * A courier always gets their own id. A manager can pick ?courier=ID, or null for everyone.
 */
function viewed_courier_id(array $user): ?int
{
    if ($user['role'] === 'courier') {
        return (int) $user['id'];
    }
    $id = (int) input($_GET, 'courier');
    return $id > 0 ? $id : null;
}
