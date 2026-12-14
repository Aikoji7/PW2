<?php
declare(strict_types=1);

/** Escape text before printing it into HTML (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(mixed $amount): string
{
    $amount = (float) $amount;
    return ($amount < 0 ? '−' : '') . '€' . number_format(abs($amount), 2);
}

/** Read a text value from GET or POST. Arrays and missing values become ''. */
function input(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Message shown once on the next page (used with Post/Redirect/Get). */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Every state-changing request calls this first. */
function require_post_with_csrf(): void
{
    if (!is_post()) {
        abort(405, 'This action must be sent from a form.');
    }
    if (!hash_equals(csrf_token(), input($_POST, 'csrf'))) {
        abort(400, 'Your form expired. Go back, reload the page and try again.');
    }
}

function abort(int $status, string $message): never
{
    http_response_code($status);
    $title = [403 => 'Permission denied', 404 => 'Not found'][$status] ?? 'Request refused';
    render_header($title);
    echo '<section class="section"><div class="container narrow"><h1>' . e($title) . '</h1><p>' . e($message)
        . '</p><a class="btn" href="index.php">Back to home</a></div></section>';
    render_footer();
    exit;
}

function render_header(string $title, string $current = ''): void
{
    $user = current_user();
    require __DIR__ . '/../templates/header.php';
}

function render_footer(): void
{
    require __DIR__ . '/../templates/footer.php';
}

/** 'week' or 'month': from the address bar, otherwise the saved cookie. */
function chosen_period(): string
{
    $period = input($_GET, 'period') ?: input($_COOKIE, 'period');
    return $period === 'month' ? 'month' : 'week';
}

/** First and last day of the week (Mon-Sun) or month containing ?date= */
function period_range(string $period): array
{
    $date = input($_GET, 'date');
    $day = new DateTimeImmutable(valid_date($date) ? $date : 'today');
    $from = $day->modify($period === 'week' ? 'monday this week' : 'first day of this month');
    $to = $day->modify($period === 'week' ? 'sunday this week' : 'last day of this month');
    return [$from->format('Y-m-d'), $to->format('Y-m-d')];
}
